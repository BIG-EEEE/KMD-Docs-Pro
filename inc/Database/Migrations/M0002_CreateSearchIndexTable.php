<?php
/**
 * Migration: create the search index table.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Database\Migrations;

use KMD\DocsPro\Database\Schema;
use KMD\DocsPro\Interfaces\MigrationInterface;
use wpdb;

/**
 * Creates `{prefix}kmd_docs_search_index` (DATABASE.md), the inverted-index
 * table the Search Engine (ROADMAP.md M4) will populate and query. Only the
 * schema is created in M2; indexing logic is out of this milestone's scope.
 */
final class M0002_CreateSearchIndexTable implements MigrationInterface {

	private wpdb $wpdb;

	public function __construct( wpdb $wpdb ) {
		$this->wpdb = $wpdb;
	}

	public function version(): int {
		return 2;
	}

	public function description(): string {
		return 'Create the kmd_docs_search_index table.';
	}

	public function up(): void {
		if ( ! function_exists( 'dbDelta' ) ) {
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		}

		$table = Schema::search_index_table( $this->wpdb->prefix );
		$sql   = Schema::search_index_table_sql( $table, $this->wpdb->get_charset_collate() );

		dbDelta( $sql );
	}

	public function down(): void {
		$table = Schema::search_index_table( $this->wpdb->prefix );

		// @phpstan-ignore-next-line argument.type (prepare() only returns null for an empty $query, never for this literal).
		$this->wpdb->query( $this->wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- %i is the identifier placeholder (WP 6.2+).
	}
}
