<?php
/**
 * Migration: create the version-groups and redirects tables.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Database\Migrations;

use KMD\DocsPro\Database\Schema;
use KMD\DocsPro\Interfaces\MigrationInterface;
use wpdb;

/**
 * Creates `{prefix}kmd_docs_version_groups` and `{prefix}kmd_docs_redirects`
 * (ROADMAP.md M8 "Navigation Intelligence & Version Management") —
 * {@see \KMD\DocsPro\Services\VersionGroupService} and
 * {@see \KMD\DocsPro\Services\RedirectService} are the first code to read/
 * write them.
 */
final class M0003_CreateNavigationTables implements MigrationInterface {

	private wpdb $wpdb;

	public function __construct( wpdb $wpdb ) {
		$this->wpdb = $wpdb;
	}

	public function version(): int {
		return 3;
	}

	public function description(): string {
		return 'Create the kmd_docs_version_groups and kmd_docs_redirects tables.';
	}

	public function up(): void {
		if ( ! function_exists( 'dbDelta' ) ) {
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		}

		$charset_collate = $this->wpdb->get_charset_collate();

		dbDelta( Schema::version_groups_table_sql( Schema::version_groups_table( $this->wpdb->prefix ), $charset_collate ) );
		dbDelta( Schema::redirects_table_sql( Schema::redirects_table( $this->wpdb->prefix ), $charset_collate ) );
	}

	public function down(): void {
		$versions  = Schema::version_groups_table( $this->wpdb->prefix );
		$redirects = Schema::redirects_table( $this->wpdb->prefix );

		// @phpstan-ignore-next-line argument.type (prepare() only returns null for an empty $query, never for this literal).
		$this->wpdb->query( $this->wpdb->prepare( 'DROP TABLE IF EXISTS %i', $versions ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- %i is the identifier placeholder (WP 6.2+).
		// @phpstan-ignore-next-line argument.type (prepare() only returns null for an empty $query, never for this literal).
		$this->wpdb->query( $this->wpdb->prepare( 'DROP TABLE IF EXISTS %i', $redirects ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- %i is the identifier placeholder (WP 6.2+).
	}
}
