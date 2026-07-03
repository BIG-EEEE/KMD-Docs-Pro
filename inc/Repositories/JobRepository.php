<?php
/**
 * Job queue repository.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Repositories;

use KMD\DocsPro\Database\Schema;
use KMD\DocsPro\Models\Job;
use wpdb;

/**
 * All persistence for `{prefix}kmd_docs_jobs` (ROADMAP.md M9) — every query
 * uses `$wpdb->prepare()` (CODING_STANDARDS.md: "No SQL outside repositories"),
 * matching {@see RedirectRepository}'s pattern for the plugin's other custom
 * tables.
 *
 * {@see self::claim_batch()} is a claim-then-verify pattern (SELECT candidate
 * IDs, UPDATE them to `running` conditioned on still being `queued`, then
 * re-read only the rows the UPDATE actually touched) rather than a single
 * atomic `SELECT ... FOR UPDATE SKIP LOCKED` — MySOM/MariaDB versions old
 * enough to still be in support don't reliably support `SKIP LOCKED`. This is
 * safe for WP-Cron's own concurrency model (a `doing_cron` transient lock
 * already prevents two cron requests from running the queue processor at the
 * same instant on a single-server install) but is not a distributed lock — a
 * multi-server WP-Cron setup could theoretically double-claim a row in a race
 * window between the SELECT and the UPDATE. Documented as a known limitation
 * rather than solved with a dependency (e.g. Action Scheduler) this milestone
 * deliberately avoids adding (DEPENDENCIES.md: minimal runtime deps).
 */
final class JobRepository {

	private wpdb $wpdb;

	public function __construct( wpdb $wpdb ) {
		$this->wpdb = $wpdb;
	}

	/**
	 * Enqueue a new job and return its ID.
	 *
	 * @param array<string, mixed> $payload Job-type-specific input.
	 */
	public function create( string $type, array $payload, string $run_after, int $max_attempts = 3 ): int {
		$table = Schema::jobs_table( $this->wpdb->prefix );
		$now   = current_time( 'mysql', true );

		$encoded_payload = wp_json_encode( $payload );

		$inserted = $this->wpdb->insert(
			$table,
			array(
				'type'         => $type,
				'status'       => 'queued',
				'payload'      => false !== $encoded_payload ? $encoded_payload : '{}',
				'result'       => '{}',
				'progress'     => 0,
				'attempts'     => 0,
				'max_attempts' => max( 1, $max_attempts ),
				'error'        => '',
				'run_after'    => $run_after,
				'created_at'   => $now,
				'updated_at'   => $now,
			),
			array( '%s', '%s', '%s', '%s', '%d', '%d', '%d', '%s', '%s', '%s', '%s' )
		);

		return false !== $inserted ? (int) $this->wpdb->insert_id : 0;
	}

	public function find( int $id ): ?Job {
		$wpdb  = $this->wpdb;
		$table = Schema::jobs_table( $wpdb->prefix );

		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', $table, $id ), ARRAY_A );

		return is_array( $row ) ? $this->to_job( $row ) : null;
	}

	/**
	 * Claim up to `$limit` due, queued jobs by marking them `running`.
	 *
	 * @return list<Job>
	 */
	public function claim_batch( int $limit ): array {
		$wpdb  = $this->wpdb;
		$table = Schema::jobs_table( $wpdb->prefix );
		$now   = current_time( 'mysql', true );

		$candidate_ids = $wpdb->get_col(
			$wpdb->prepare( 'SELECT id FROM %i WHERE status = %s AND run_after <= %s ORDER BY id ASC LIMIT %d', $table, 'queued', $now, $limit )
		);

		if ( ! is_array( $candidate_ids ) || array() === $candidate_ids ) {
			return array();
		}

		$ids = array_map( 'absint', $candidate_ids );

		$placeholders = implode( ', ', array_fill( 0, count( $ids ), '%d' ) );
		$values       = array_merge( array( $table, 'running', $now ), $ids, array( 'queued' ) );

		$sql = "UPDATE %i SET status = %s, updated_at = %s WHERE id IN ({$placeholders}) AND status = %s"; // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- $placeholders is a run of %d placeholders filled by the prepare() call below.

		$prepared = $wpdb->prepare( $sql, $values ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql is built entirely from literal SQL plus a run of %i/%s/%d placeholders (see the ignore line above); $values supplies exactly one value per placeholder.

		// @phpstan-ignore-next-line argument.type (prepare() only returns null for an empty $query, never for this literal).
		$wpdb->query( $prepared ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $prepared is the direct, unmodified result of $wpdb->prepare() one line above; phpcs cannot trace that through the intermediate variable.

		$claimed_placeholders = implode( ', ', array_fill( 0, count( $ids ), '%d' ) );
		$claimed_values       = array_merge( array( $table, 'running' ), $ids );

		$claimed_sql = "SELECT * FROM %i WHERE status = %s AND id IN ({$claimed_placeholders})"; // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- $claimed_placeholders is a run of %d placeholders filled by the prepare() call below.

		$claimed_prepared = $wpdb->prepare( $claimed_sql, $claimed_values ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $claimed_sql is built entirely from literal SQL plus a run of %i/%s/%d placeholders (see the ignore line above); $claimed_values supplies exactly one value per placeholder.

		$rows = $wpdb->get_results( $claimed_prepared, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $claimed_prepared is the direct, unmodified result of $wpdb->prepare() one line above; phpcs cannot trace that through the intermediate variable.

		return is_array( $rows ) ? array_values( array_map( array( $this, 'to_job' ), $rows ) ) : array();
	}

	/**
	 * @param array<string, mixed> $result Job-type-specific output.
	 */
	public function mark_completed( int $id, array $result, int $progress = 100 ): void {
		$table   = Schema::jobs_table( $this->wpdb->prefix );
		$encoded = wp_json_encode( $result );

		$this->wpdb->update(
			$table,
			array(
				'status'     => 'completed',
				'result'     => false !== $encoded ? $encoded : '{}',
				'progress'   => max( 0, min( 100, $progress ) ),
				'updated_at' => current_time( 'mysql', true ),
			),
			array( 'id' => $id ),
			array( '%s', '%s', '%d', '%s' ),
			array( '%d' )
		);
	}

	/**
	 * Record a failed attempt. Re-queues with a backoff delay when attempts
	 * remain, otherwise marks the job permanently `failed`.
	 */
	public function mark_failed( int $id, string $error, int $backoff_seconds ): void {
		$job = $this->find( $id );

		if ( null === $job ) {
			return;
		}

		$attempts = $job->attempts() + 1;
		$table    = Schema::jobs_table( $this->wpdb->prefix );
		$now      = current_time( 'mysql', true );

		if ( $attempts < $job->max_attempts() ) {
			$this->wpdb->update(
				$table,
				array(
					'status'     => 'queued',
					'attempts'   => $attempts,
					'error'      => $error,
					'run_after'  => gmdate( 'Y-m-d H:i:s', strtotime( $now ) + $backoff_seconds ),
					'updated_at' => $now,
				),
				array( 'id' => $id ),
				array( '%s', '%d', '%s', '%s', '%s' ),
				array( '%d' )
			);

			return;
		}

		$this->wpdb->update(
			$table,
			array(
				'status'     => 'failed',
				'attempts'   => $attempts,
				'error'      => $error,
				'updated_at' => $now,
			),
			array( 'id' => $id ),
			array( '%s', '%d', '%s', '%s' ),
			array( '%d' )
		);
	}

	public function update_progress( int $id, int $progress ): void {
		$table = Schema::jobs_table( $this->wpdb->prefix );

		$this->wpdb->update(
			$table,
			array(
				'progress'   => max( 0, min( 100, $progress ) ),
				'updated_at' => current_time( 'mysql', true ),
			),
			array( 'id' => $id ),
			array( '%d', '%s' ),
			array( '%d' )
		);
	}

	/**
	 * Cancel a still-queued job. No-op (returns false) once it has started
	 * running or already reached a terminal status.
	 */
	public function cancel( int $id ): bool {
		$table = Schema::jobs_table( $this->wpdb->prefix );

		$updated = $this->wpdb->update(
			$table,
			array(
				'status'     => 'cancelled',
				'updated_at' => current_time( 'mysql', true ),
			),
			array(
				'id'     => $id,
				'status' => 'queued',
			),
			array( '%s', '%s' ),
			array( '%d', '%s' )
		);

		return is_int( $updated ) && $updated > 0;
	}

	/**
	 * Re-queue a failed job for another attempt, resetting its attempt counter.
	 */
	public function retry( int $id ): bool {
		$table = Schema::jobs_table( $this->wpdb->prefix );

		$updated = $this->wpdb->update(
			$table,
			array(
				'status'     => 'queued',
				'attempts'   => 0,
				'error'      => '',
				'run_after'  => current_time( 'mysql', true ),
				'updated_at' => current_time( 'mysql', true ),
			),
			array(
				'id'     => $id,
				'status' => 'failed',
			),
			array( '%s', '%d', '%s', '%s', '%s' ),
			array( '%d', '%s' )
		);

		return is_int( $updated ) && $updated > 0;
	}

	/**
	 * Paginated job listing, optionally filtered to one status, most recent first.
	 *
	 * @return array{items: list<Job>, total: int}
	 */
	public function all( int $per_page = 50, int $page = 1, string $status = '' ): array {
		$wpdb   = $this->wpdb;
		$table  = Schema::jobs_table( $wpdb->prefix );
		$offset = max( 0, ( max( 1, $page ) - 1 ) * $per_page );

		if ( '' !== $status ) {
			$rows  = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE status = %s ORDER BY id DESC LIMIT %d OFFSET %d', $table, $status, $per_page, $offset ), ARRAY_A );
			$total = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE status = %s', $table, $status ) );
		} else {
			$rows  = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY id DESC LIMIT %d OFFSET %d', $table, $per_page, $offset ), ARRAY_A );
			$total = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $table ) );
		}

		return array(
			'items' => is_array( $rows ) ? array_values( array_map( array( $this, 'to_job' ), $rows ) ) : array(),
			'total' => $total,
		);
	}

	/**
	 * Job counts grouped by status, always including every known status key
	 * (0 when none exist) so callers never need an `isset()` guard.
	 *
	 * @return array<string, int>
	 */
	public function counts_by_status(): array {
		$wpdb  = $this->wpdb;
		$table = Schema::jobs_table( $wpdb->prefix );

		$counts = array_fill_keys( Schema::JOB_STATUSES, 0 );

		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT status, COUNT(*) AS total FROM %i GROUP BY status', $table ), ARRAY_A );

		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				$status = (string) ( $row['status'] ?? '' );

				if ( isset( $counts[ $status ] ) ) {
					$counts[ $status ] = (int) ( $row['total'] ?? 0 );
				}
			}
		}

		return $counts;
	}

	/**
	 * Number of pending (queued, due-or-not-yet-due) jobs of a given type, or
	 * every type when `$type` is empty.
	 */
	public function pending_count( string $type = '' ): int {
		$wpdb  = $this->wpdb;
		$table = Schema::jobs_table( $wpdb->prefix );

		if ( '' !== $type ) {
			return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE status = %s AND type = %s', $table, 'queued', $type ) );
		}

		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE status = %s', $table, 'queued' ) );
	}

	/**
	 * Delete completed/cancelled jobs older than `$older_than_days`, keeping
	 * the table from growing unbounded on a busy, long-running install.
	 */
	public function purge_completed( int $older_than_days ): int {
		$wpdb   = $this->wpdb;
		$table  = Schema::jobs_table( $wpdb->prefix );
		$cutoff = gmdate( 'Y-m-d H:i:s', time() - ( $older_than_days * DAY_IN_SECONDS ) );

		// @phpstan-ignore-next-line argument.type (prepare() only returns null for an empty $query, never for this literal).
		$deleted = $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE status IN (%s, %s) AND updated_at < %s', $table, 'completed', 'cancelled', $cutoff ) );

		return is_int( $deleted ) ? $deleted : 0;
	}

	/**
	 * Build a Job from a raw `$wpdb` associative row.
	 *
	 * @param array<string, mixed> $row Raw database row.
	 */
	private function to_job( array $row ): Job {
		$payload = json_decode( (string) ( $row['payload'] ?? '{}' ), true );
		$result  = json_decode( (string) ( $row['result'] ?? '{}' ), true );

		return new Job(
			(int) ( $row['id'] ?? 0 ),
			(string) ( $row['type'] ?? '' ),
			(string) ( $row['status'] ?? 'queued' ),
			is_array( $payload ) ? $payload : array(),
			is_array( $result ) ? $result : array(),
			(int) ( $row['progress'] ?? 0 ),
			(int) ( $row['attempts'] ?? 0 ),
			(int) ( $row['max_attempts'] ?? 3 ),
			(string) ( $row['error'] ?? '' ),
			(string) ( $row['run_after'] ?? '' ),
			(string) ( $row['created_at'] ?? '' ),
			(string) ( $row['updated_at'] ?? '' )
		);
	}
}
