<?php
/**
 * Uninstall handler.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core\Lifecycle;

use KMD\DocsPro\Database\Migrations\M0001_CreateVersionsTable;
use KMD\DocsPro\Database\Migrations\M0002_CreateSearchIndexTable;
use KMD\DocsPro\Database\Migrations\M0003_CreateNavigationTables;
use KMD\DocsPro\Database\Migrations\M0004_CreateJobsQueueTable;
use KMD\DocsPro\Interfaces\LoggerInterface;
use KMD\DocsPro\Security\Capabilities;
use KMD\DocsPro\Services\Options;

/**
 * Performs data teardown on uninstall — but only when the operator opted in via
 * the `delete_data_on_uninstall` setting (see DATABASE.md, PRODUCT_REQUIREMENTS
 * NFR-7). Absent that opt-in, uninstalling the plugin leaves all content and
 * settings untouched so nothing is lost by accident.
 *
 * Migrations are registered with the `Database\Migrator` during
 * `DatabaseProvider::boot()`, which never runs during uninstall (the
 * bootstrap skips `Plugin::run()` under `WP_UNINSTALL_PLUGIN`), so every
 * migration is injected directly here and its `down()` — a `DROP TABLE IF
 * EXISTS` — is called explicitly rather than going through
 * `Migrator::rollback()`.
 */
final class Uninstaller {

	private Options $options;

	private Capabilities $capabilities;

	private M0001_CreateVersionsTable $versions_table;

	private M0002_CreateSearchIndexTable $search_index_table;

	private M0003_CreateNavigationTables $navigation_tables;

	private M0004_CreateJobsQueueTable $jobs_table;

	private LoggerInterface $logger;

	/**
	 * @param Options                     $options            Option store.
	 * @param Capabilities                $capabilities       Capability manager.
	 * @param M0001_CreateVersionsTable   $versions_table     Versions table migration.
	 * @param M0002_CreateSearchIndexTable $search_index_table Search index table migration.
	 * @param M0003_CreateNavigationTables $navigation_tables  Version-groups/redirects tables migration.
	 * @param M0004_CreateJobsQueueTable   $jobs_table         Job queue table migration.
	 * @param LoggerInterface             $logger             Logger.
	 */
	public function __construct(
		Options $options,
		Capabilities $capabilities,
		M0001_CreateVersionsTable $versions_table,
		M0002_CreateSearchIndexTable $search_index_table,
		M0003_CreateNavigationTables $navigation_tables,
		M0004_CreateJobsQueueTable $jobs_table,
		LoggerInterface $logger
	) {
		$this->options            = $options;
		$this->capabilities       = $capabilities;
		$this->versions_table     = $versions_table;
		$this->search_index_table = $search_index_table;
		$this->navigation_tables  = $navigation_tables;
		$this->jobs_table         = $jobs_table;
		$this->logger             = $logger;
	}

	/**
	 * Handle uninstall.
	 */
	public function uninstall(): void {
		if ( ! $this->should_delete_data() ) {
			$this->logger->info( 'Uninstall: data retention enabled — nothing removed.' );

			return;
		}

		$this->capabilities->uninstall();
		$this->versions_table->down();
		$this->search_index_table->down();
		$this->navigation_tables->down();
		$this->jobs_table->down();

		foreach ( array( 'settings', 'version', 'db_version', 'installed_at', 'cache_pool_epochs' ) as $key ) {
			$this->options->delete( $key );
		}

		/**
		 * Fires during uninstall when data deletion is enabled, so modules can
		 * remove their own tables/options.
		 */
		do_action( 'kmd_docs_pro/uninstall' );

		$this->logger->info( 'Uninstall: plugin data removed per operator setting.' );
	}

	/**
	 * Whether the operator enabled data deletion on uninstall.
	 */
	private function should_delete_data(): bool {
		$settings = $this->options->get( 'settings', array() );

		return is_array( $settings ) && ! empty( $settings['delete_data_on_uninstall'] );
	}
}
