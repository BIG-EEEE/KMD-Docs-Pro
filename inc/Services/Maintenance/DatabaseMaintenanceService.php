<?php
/**
 * Database maintenance service.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services\Maintenance;

use KMD\DocsPro\Database\Schema;
use KMD\DocsPro\Repositories\JobRepository;
use KMD\DocsPro\Repositories\MaintenanceRepository;
use KMD\DocsPro\Repositories\RedirectRepository;
use KMD\DocsPro\Repositories\SearchIndexRepository;
use wpdb;

/**
 * Routine database hygiene (ROADMAP.md M9 "Database Optimization"): removes
 * search-index rows and redirects left behind by documents that were
 * permanently deleted outside the normal write path, expired transients (core
 * has no bulk sweep for these), and old completed/cancelled job rows — run on
 * demand from the Tools page or automatically via the
 * `db_maintenance` queued job ({@see \KMD\DocsPro\Core\Providers\QueueProvider}),
 * scheduled daily by {@see \KMD\DocsPro\Core\Providers\MaintenanceProvider}
 * when the `automatic_maintenance_enabled` Performance setting is on.
 */
final class DatabaseMaintenanceService {

	private const TRANSIENT_PREFIX = 'kmd_docs_pro_';

	private const JOB_RETENTION_DAYS = 7;

	private SearchIndexRepository $search_index;

	private RedirectRepository $redirects;

	private JobRepository $jobs;

	private MaintenanceRepository $maintenance;

	private wpdb $wpdb;

	public function __construct(
		SearchIndexRepository $search_index,
		RedirectRepository $redirects,
		JobRepository $jobs,
		MaintenanceRepository $maintenance,
		wpdb $wpdb
	) {
		$this->search_index = $search_index;
		$this->redirects    = $redirects;
		$this->jobs         = $jobs;
		$this->maintenance  = $maintenance;
		$this->wpdb         = $wpdb;
	}

	/**
	 * Run every cleanup pass and return how much each one removed.
	 *
	 * @return array{orphaned_search_rows: int, orphaned_redirects: int, expired_transients: int, completed_jobs_purged: int}
	 */
	public function run_cleanup(): array {
		$orphaned_search_rows = 0;

		foreach ( $this->search_index->orphaned_doc_ids() as $doc_id ) {
			$this->search_index->delete_for_document( $doc_id );
			++$orphaned_search_rows;
		}

		$orphaned_redirects = 0;

		foreach ( $this->redirects->orphaned() as $redirect_id ) {
			$this->redirects->delete( $redirect_id );
			++$orphaned_redirects;
		}

		$expired_transients = 0;

		foreach ( $this->maintenance->expired_transient_keys( self::TRANSIENT_PREFIX ) as $key ) {
			delete_transient( $key );
			++$expired_transients;
		}

		$completed_jobs_purged = $this->jobs->purge_completed( self::JOB_RETENTION_DAYS );

		$result = array(
			'orphaned_search_rows'   => $orphaned_search_rows,
			'orphaned_redirects'     => $orphaned_redirects,
			'expired_transients'     => $expired_transients,
			'completed_jobs_purged'  => $completed_jobs_purged,
		);

		/**
		 * Fires after a database maintenance cleanup pass completes.
		 *
		 * @param array{orphaned_search_rows: int, orphaned_redirects: int, expired_transients: int, completed_jobs_purged: int} $result Cleanup counts.
		 */
		do_action( 'kmd_docs_pro/maintenance/cleanup_completed', $result );

		return $result;
	}

	/**
	 * Counts only — no deletion — for a "what would cleanup do" preview on
	 * the System Health page, without running it.
	 *
	 * @return array{orphaned_search_rows: int, orphaned_redirects: int, expired_transients: int}
	 */
	public function preview(): array {
		return array(
			'orphaned_search_rows' => count( $this->search_index->orphaned_doc_ids() ),
			'orphaned_redirects'   => count( $this->redirects->orphaned() ),
			'expired_transients'   => count( $this->maintenance->expired_transient_keys( self::TRANSIENT_PREFIX ) ),
		);
	}

	/**
	 * Row counts for every custom table, for the System Health "Database" panel.
	 *
	 * @return array<string, int>
	 */
	public function table_stats(): array {
		$prefix = $this->wpdb->prefix;

		return $this->maintenance->table_row_counts(
			array(
				Schema::versions_table( $prefix ),
				Schema::search_index_table( $prefix ),
				Schema::version_groups_table( $prefix ),
				Schema::redirects_table( $prefix ),
				Schema::jobs_table( $prefix ),
			)
		);
	}
}
