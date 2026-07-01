<?php
/**
 * Migration: create the document versions table.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Database\Migrations;

use KMD\DocsPro\Database\Schema;
use KMD\DocsPro\Interfaces\MigrationInterface;
use wpdb;

/**
 * Creates `{prefix}kmd_docs_versions` (DATABASE.md), the snapshot table
 * consumed by {@see \KMD\DocsPro\Services\VersionManager}.
 */
final class M0001_CreateVersionsTable implements MigrationInterface {

	private wpdb $wpdb;

	public function __construct( wpdb $wpdb ) {
		$this->wpdb = $wpdb;
	}

	public function version(): int {
		return 1;
	}

	public function description(): string {
		return 'Create the kmd_docs_versions table.';
	}

	public function up(): void {
		if ( ! function_exists( 'dbDelta' ) ) {
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		}

		$table = Schema::versions_table( $this->wpdb->prefix );
		$sql   = Schema::versions_table_sql( $table, $this->wpdb->get_charset_collate() );

		dbDelta( $sql );
	}

	public function down(): void {
		$table = Schema::versions_table( $this->wpdb->prefix );

		// @phpstan-ignore-next-line argument.type (prepare() only returns null for an empty $query, never for this literal).
		$this->wpdb->query( $this->wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- %i is the identifier placeholder (WP 6.2+).
	}
}
