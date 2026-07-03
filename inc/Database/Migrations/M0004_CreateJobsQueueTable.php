<?php
/**
 * Migration: create the background job queue table.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Database\Migrations;

use KMD\DocsPro\Database\Schema;
use KMD\DocsPro\Interfaces\MigrationInterface;
use wpdb;

/**
 * Creates `{prefix}kmd_docs_jobs` (ROADMAP.md M9 "Enterprise Performance,
 * Scalability & Production Optimization") — {@see \KMD\DocsPro\Repositories\JobRepository}
 * is the only code that reads/writes it.
 */
final class M0004_CreateJobsQueueTable implements MigrationInterface {

	private wpdb $wpdb;

	public function __construct( wpdb $wpdb ) {
		$this->wpdb = $wpdb;
	}

	public function version(): int {
		return 4;
	}

	public function description(): string {
		return 'Create the kmd_docs_jobs background job queue table.';
	}

	public function up(): void {
		if ( ! function_exists( 'dbDelta' ) ) {
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		}

		$charset_collate = $this->wpdb->get_charset_collate();

		dbDelta( Schema::jobs_table_sql( Schema::jobs_table( $this->wpdb->prefix ), $charset_collate ) );
	}

	public function down(): void {
		$table = Schema::jobs_table( $this->wpdb->prefix );

		// @phpstan-ignore-next-line argument.type (prepare() only returns null for an empty $query, never for this literal).
		$this->wpdb->query( $this->wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- %i is the identifier placeholder (WP 6.2+).
	}
}
