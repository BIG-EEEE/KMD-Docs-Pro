<?php
/**
 * Version-group repository.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Repositories;

use KMD\DocsPro\Database\Schema;
use KMD\DocsPro\Models\VersionGroup;
use wpdb;

/**
 * Persistence for `{prefix}kmd_docs_version_groups` (ROADMAP.md M8) — every
 * query uses `$wpdb->prepare()` (CODING_STANDARDS.md: "No SQL outside
 * repositories").
 */
final class VersionGroupRepository {

	private wpdb $wpdb;

	public function __construct( wpdb $wpdb ) {
		$this->wpdb = $wpdb;
	}

	/**
	 * All version groups, ordered for display (sort_order, then label).
	 *
	 * @return list<VersionGroup>
	 */
	public function all(): array {
		$wpdb  = $this->wpdb;
		$table = Schema::version_groups_table( $wpdb->prefix );

		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY sort_order ASC, label ASC', $table ), ARRAY_A );

		return is_array( $rows ) ? array_values( array_map( array( $this, 'to_version_group' ), $rows ) ) : array();
	}

	public function find( int $id ): ?VersionGroup {
		$wpdb  = $this->wpdb;
		$table = Schema::version_groups_table( $wpdb->prefix );

		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', $table, $id ), ARRAY_A );

		return is_array( $row ) ? $this->to_version_group( $row ) : null;
	}

	public function find_by_slug( string $slug ): ?VersionGroup {
		$wpdb  = $this->wpdb;
		$table = Schema::version_groups_table( $wpdb->prefix );

		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE slug = %s', $table, $slug ), ARRAY_A );

		return is_array( $row ) ? $this->to_version_group( $row ) : null;
	}

	public function default_group(): ?VersionGroup {
		$wpdb  = $this->wpdb;
		$table = Schema::version_groups_table( $wpdb->prefix );

		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE is_default = 1 LIMIT 1', $table ), ARRAY_A );

		return is_array( $row ) ? $this->to_version_group( $row ) : null;
	}

	/**
	 * Insert a new version group and return its ID, or 0 on failure (e.g. a
	 * duplicate slug, which the table's UNIQUE KEY rejects at the DB level).
	 */
	public function create( string $slug, string $label, string $status, bool $is_default, int $sort_order ): int {
		$table = Schema::version_groups_table( $this->wpdb->prefix );
		$now   = gmdate( 'Y-m-d H:i:s' );

		$inserted = $this->wpdb->insert(
			$table,
			array(
				'slug'       => $slug,
				'label'      => $label,
				'status'     => $status,
				'is_default' => $is_default ? 1 : 0,
				'sort_order' => $sort_order,
				'created_at' => $now,
				'updated_at' => $now,
			),
			array( '%s', '%s', '%s', '%d', '%d', '%s', '%s' )
		);

		return false !== $inserted ? (int) $this->wpdb->insert_id : 0;
	}

	/**
	 * Update a version group's mutable fields.
	 *
	 * @param array<string, mixed> $fields Any of: label, status, is_default, sort_order.
	 */
	public function update( int $id, array $fields ): bool {
		$table  = Schema::version_groups_table( $this->wpdb->prefix );
		$data   = array( 'updated_at' => gmdate( 'Y-m-d H:i:s' ) );
		$format = array( '%s' );

		if ( array_key_exists( 'label', $fields ) ) {
			$data['label'] = (string) $fields['label'];
			$format[]      = '%s';
		}

		if ( array_key_exists( 'status', $fields ) ) {
			$data['status'] = (string) $fields['status'];
			$format[]       = '%s';
		}

		if ( array_key_exists( 'is_default', $fields ) ) {
			$data['is_default'] = ( (bool) $fields['is_default'] ) ? 1 : 0;
			$format[]           = '%d';
		}

		if ( array_key_exists( 'sort_order', $fields ) ) {
			$data['sort_order'] = (int) $fields['sort_order'];
			$format[]           = '%d';
		}

		return false !== $this->wpdb->update( $table, $data, array( 'id' => $id ), $format, array( '%d' ) );
	}

	/**
	 * Clear the `is_default` flag on every version group (used before
	 * assigning a new default, so at most one row ever has it set).
	 */
	public function clear_default(): void {
		$table = Schema::version_groups_table( $this->wpdb->prefix );

		// @phpstan-ignore-next-line argument.type (prepare() only returns null for an empty $query, never for this literal).
		$this->wpdb->query( $this->wpdb->prepare( 'UPDATE %i SET is_default = 0', $table ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- %i is the identifier placeholder (WP 6.2+).
	}

	public function delete( int $id ): bool {
		$table = Schema::version_groups_table( $this->wpdb->prefix );

		return false !== $this->wpdb->delete( $table, array( 'id' => $id ), array( '%d' ) );
	}

	public function count(): int {
		$wpdb  = $this->wpdb;
		$table = Schema::version_groups_table( $wpdb->prefix );

		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $table ) );
	}

	/**
	 * Build a VersionGroup from a raw `$wpdb` associative row.
	 *
	 * @param array<string, mixed> $row Raw database row.
	 */
	private function to_version_group( array $row ): VersionGroup {
		return new VersionGroup(
			(int) ( $row['id'] ?? 0 ),
			(string) ( $row['slug'] ?? '' ),
			(string) ( $row['label'] ?? '' ),
			(string) ( $row['status'] ?? 'draft' ),
			(bool) ( (int) ( $row['is_default'] ?? 0 ) ),
			(int) ( $row['sort_order'] ?? 0 ),
			(string) ( $row['created_at'] ?? '' ),
			(string) ( $row['updated_at'] ?? '' )
		);
	}
}
