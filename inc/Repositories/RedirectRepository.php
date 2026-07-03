<?php
/**
 * Redirect repository.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Repositories;

use KMD\DocsPro\Database\Schema;
use KMD\DocsPro\Models\Redirect;
use wpdb;

/**
 * Persistence for `{prefix}kmd_docs_redirects` (ROADMAP.md M8) — every query
 * uses `$wpdb->prepare()` (CODING_STANDARDS.md: "No SQL outside repositories").
 */
final class RedirectRepository {

	private wpdb $wpdb;

	public function __construct( wpdb $wpdb ) {
		$this->wpdb = $wpdb;
	}

	public function find( int $id ): ?Redirect {
		$wpdb  = $this->wpdb;
		$table = Schema::redirects_table( $wpdb->prefix );

		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', $table, $id ), ARRAY_A );

		return is_array( $row ) ? $this->to_redirect( $row ) : null;
	}

	public function find_by_source( string $source_path ): ?Redirect {
		$wpdb  = $this->wpdb;
		$table = Schema::redirects_table( $wpdb->prefix );

		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE source_path = %s', $table, $source_path ), ARRAY_A );

		return is_array( $row ) ? $this->to_redirect( $row ) : null;
	}

	/**
	 * @return array{items: list<Redirect>, total: int}
	 */
	public function all( int $per_page = 50, int $page = 1 ): array {
		$wpdb   = $this->wpdb;
		$table  = Schema::redirects_table( $wpdb->prefix );
		$offset = max( 0, ( max( 1, $page ) - 1 ) * $per_page );

		$rows = $wpdb->get_results(
			$wpdb->prepare( 'SELECT * FROM %i ORDER BY updated_at DESC LIMIT %d OFFSET %d', $table, $per_page, $offset ),
			ARRAY_A
		);

		$total = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $table ) );

		return array(
			'items' => is_array( $rows ) ? array_values( array_map( array( $this, 'to_redirect' ), $rows ) ) : array(),
			'total' => $total,
		);
	}

	/**
	 * Insert a new redirect and return its ID, or 0 on failure (e.g. a
	 * duplicate source path, which the table's UNIQUE KEY rejects).
	 */
	public function create( string $source_path, string $target_type, string $target_value, int $status_code ): int {
		$table = Schema::redirects_table( $this->wpdb->prefix );
		$now   = gmdate( 'Y-m-d H:i:s' );

		$inserted = $this->wpdb->insert(
			$table,
			array(
				'source_path'  => $source_path,
				'target_type'  => $target_type,
				'target_value' => $target_value,
				'status_code'  => $status_code,
				'hit_count'    => 0,
				'created_at'   => $now,
				'updated_at'   => $now,
			),
			array( '%s', '%s', '%s', '%d', '%d', '%s', '%s' )
		);

		return false !== $inserted ? (int) $this->wpdb->insert_id : 0;
	}

	/**
	 * Update a redirect's mutable fields.
	 *
	 * @param array<string, mixed> $fields Any of: source_path, target_type, target_value, status_code.
	 */
	public function update( int $id, array $fields ): bool {
		$table  = Schema::redirects_table( $this->wpdb->prefix );
		$data   = array( 'updated_at' => gmdate( 'Y-m-d H:i:s' ) );
		$format = array( '%s' );

		foreach ( array(
			'source_path'  => '%s',
			'target_type'  => '%s',
			'target_value' => '%s',
		) as $key => $placeholder ) {
			if ( array_key_exists( $key, $fields ) ) {
				$data[ $key ] = (string) $fields[ $key ];
				$format[]     = $placeholder;
			}
		}

		if ( array_key_exists( 'status_code', $fields ) ) {
			$data['status_code'] = (int) $fields['status_code'];
			$format[]            = '%d';
		}

		return false !== $this->wpdb->update( $table, $data, array( 'id' => $id ), $format, array( '%d' ) );
	}

	public function increment_hits( int $id ): void {
		$table = Schema::redirects_table( $this->wpdb->prefix );

		// @phpstan-ignore-next-line argument.type (prepare() only returns null for an empty $query, never for this literal).
		$this->wpdb->query( $this->wpdb->prepare( 'UPDATE %i SET hit_count = hit_count + 1 WHERE id = %d', $table, $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- %i is the identifier placeholder (WP 6.2+).
	}

	public function delete( int $id ): bool {
		$table = Schema::redirects_table( $this->wpdb->prefix );

		return false !== $this->wpdb->delete( $table, array( 'id' => $id ), array( '%d' ) );
	}

	public function count(): int {
		$wpdb  = $this->wpdb;
		$table = Schema::redirects_table( $wpdb->prefix );

		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $table ) );
	}

	/**
	 * Build a Redirect from a raw `$wpdb` associative row.
	 *
	 * @param array<string, mixed> $row Raw database row.
	 */
	private function to_redirect( array $row ): Redirect {
		return new Redirect(
			(int) ( $row['id'] ?? 0 ),
			(string) ( $row['source_path'] ?? '' ),
			(string) ( $row['target_type'] ?? 'post' ),
			(string) ( $row['target_value'] ?? '' ),
			(int) ( $row['status_code'] ?? 301 ),
			(int) ( $row['hit_count'] ?? 0 ),
			(string) ( $row['created_at'] ?? '' ),
			(string) ( $row['updated_at'] ?? '' )
		);
	}
}
