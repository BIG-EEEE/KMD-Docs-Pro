<?php
/**
 * Document version repository.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Repositories;

use KMD\DocsPro\Database\Schema;
use KMD\DocsPro\Models\DocVersion;
use wpdb;

/**
 * Persistence for `{prefix}kmd_docs_versions` — the one repository that reads
 * a custom table directly (CODING_STANDARDS.md: "No SQL outside
 * repositories"; every query below uses `$wpdb->prepare()`).
 *
 * Versions are immutable, append-only snapshots (ROADMAP.md M2 "version-ready
 * architecture"), so this repository is intentionally create/read only; a
 * restore/rollback surface arrives with the full Version Engine (M7).
 */
final class DocVersionRepository {

	private wpdb $wpdb;

	public function __construct( wpdb $wpdb ) {
		$this->wpdb = $wpdb;
	}

	/**
	 * Insert a new version snapshot and return its ID.
	 *
	 * @param array<string, mixed> $meta Snapshotted metadata at capture time.
	 */
	public function create( int $doc_id, string $label, string $content, array $meta, int $created_by ): int {
		$table = Schema::versions_table( $this->wpdb->prefix );

		$encoded_meta = wp_json_encode( $meta );

		$this->wpdb->insert(
			$table,
			array(
				'doc_id'     => $doc_id,
				'label'      => $label,
				'content'    => $content,
				'meta'       => false !== $encoded_meta ? $encoded_meta : '{}',
				'created_by' => $created_by,
				'created_at' => gmdate( 'Y-m-d H:i:s' ),
			),
			array( '%d', '%s', '%s', '%s', '%d', '%s' )
		);

		return (int) $this->wpdb->insert_id;
	}

	/**
	 * Find a single version snapshot by ID.
	 */
	public function find( int $id ): ?DocVersion {
		$wpdb  = $this->wpdb;
		$table = Schema::versions_table( $wpdb->prefix );

		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', $table, $id ), ARRAY_A );

		return is_array( $row ) ? $this->to_version( $row ) : null;
	}

	/**
	 * All version snapshots for a document, newest first.
	 *
	 * @return list<DocVersion>
	 */
	public function for_document( int $doc_id ): array {
		$wpdb  = $this->wpdb;
		$table = Schema::versions_table( $wpdb->prefix );

		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE doc_id = %d ORDER BY created_at DESC', $table, $doc_id ), ARRAY_A );

		if ( ! is_array( $rows ) ) {
			return array();
		}

		return array_values( array_map( array( $this, 'to_version' ), $rows ) );
	}

	/**
	 * Total number of version snapshots across every document (Dashboard
	 * "Version overview" widget, M6).
	 */
	public function count_all(): int {
		$wpdb  = $this->wpdb;
		$table = Schema::versions_table( $wpdb->prefix );

		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $table ) );
	}

	/**
	 * Number of distinct documents that have at least one version snapshot.
	 */
	public function count_versioned_documents(): int {
		$wpdb  = $this->wpdb;
		$table = Schema::versions_table( $wpdb->prefix );

		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(DISTINCT doc_id) FROM %i', $table ) );
	}

	/**
	 * Build a DocVersion from a raw `$wpdb` associative row.
	 *
	 * @param array<string, mixed> $row Raw database row.
	 */
	private function to_version( array $row ): DocVersion {
		$decoded_meta = json_decode( (string) ( $row['meta'] ?? '' ), true );

		return new DocVersion(
			(int) ( $row['id'] ?? 0 ),
			(int) ( $row['doc_id'] ?? 0 ),
			(string) ( $row['label'] ?? '' ),
			(string) ( $row['content'] ?? '' ),
			is_array( $decoded_meta ) ? $decoded_meta : array(),
			(int) ( $row['created_by'] ?? 0 ),
			(string) ( $row['created_at'] ?? '' )
		);
	}
}
