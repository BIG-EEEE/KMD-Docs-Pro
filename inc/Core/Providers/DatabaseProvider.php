<?php
/**
 * Database provider.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core\Providers;

use KMD\DocsPro\Core\Container;
use KMD\DocsPro\Database\Migrations\M0001_CreateVersionsTable;
use KMD\DocsPro\Database\Migrations\M0002_CreateSearchIndexTable;
use KMD\DocsPro\Database\Migrations\M0003_CreateNavigationTables;
use KMD\DocsPro\Database\Migrations\M0004_CreateJobsQueueTable;
use KMD\DocsPro\Database\Migrator;
use KMD\DocsPro\Database\Schema;
use KMD\DocsPro\Repositories\CategoryRepository;
use KMD\DocsPro\Repositories\DocumentRepository;
use KMD\DocsPro\Repositories\DocVersionRepository;
use KMD\DocsPro\Repositories\JobRepository;
use KMD\DocsPro\Repositories\MaintenanceRepository;
use KMD\DocsPro\Repositories\RedirectRepository;
use KMD\DocsPro\Repositories\VersionGroupRepository;
use KMD\DocsPro\Services\Options;
use KMD\DocsPro\Services\SettingsService;
use wpdb;

/**
 * Owns the documentation data layer's schema: the `kmd_doc` post type, its two
 * taxonomies, its post-meta fields, the two custom tables, and the
 * repositories that read/write them (ROADMAP.md M2).
 *
 * Registered before {@see CoreProvider} in {@see \KMD\DocsPro\Core\Plugin}'s
 * provider list so this provider's {@see self::boot()} — which registers the
 * concrete migrations — always runs before CoreProvider's boot triggers
 * {@see \KMD\DocsPro\Core\Lifecycle\Upgrader::maybe_upgrade()}; otherwise an
 * in-place upgrade could check for pending migrations before any were
 * registered (see AI_MEMORY.md D-018).
 */
final class DatabaseProvider extends AbstractServiceProvider {

	/**
	 * {@inheritDoc}
	 */
	public function register( Container $container ): void {
		/** @var wpdb $wpdb */
		global $wpdb;

		$container->instance( wpdb::class, $wpdb );

		$container->singleton( DocumentRepository::class );
		$container->singleton( CategoryRepository::class );
		$container->singleton( DocVersionRepository::class );
		$container->singleton( VersionGroupRepository::class );
		$container->singleton( RedirectRepository::class );
		$container->singleton( JobRepository::class );
		$container->singleton( MaintenanceRepository::class );
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot( Container $container ): void {
		$migrator = $container->get( Migrator::class );
		$migrator->register( $container->get( M0001_CreateVersionsTable::class ) );
		$migrator->register( $container->get( M0002_CreateSearchIndexTable::class ) );
		$migrator->register( $container->get( M0003_CreateNavigationTables::class ) );
		$migrator->register( $container->get( M0004_CreateJobsQueueTable::class ) );

		add_action(
			'init',
			function () use ( $container ): void {
				$this->register_data_model( $container );
			}
		);

		add_filter(
			'kmd_docs_pro/is_reader_context',
			static fn ( bool $is_reader ): bool => $is_reader || is_singular( Schema::POST_TYPE )
		);
	}

	/**
	 * Register the post type, taxonomies, and post-meta fields.
	 *
	 * The documentation slug (M12 General setting `documentation_slug`) is
	 * read fresh on every request rather than cached in a constant — it can
	 * change at runtime via Settings, and a changed rewrite slug needs a
	 * one-time {@see flush_rewrite_rules()} the very next time it differs
	 * from what was last registered (tracked via {@see Options}, the same
	 * "detect a real change, act once" shape {@see \KMD\DocsPro\Core\Lifecycle\Upgrader}
	 * already uses for version bumps).
	 *
	 * @internal `init` callback.
	 */
	private function register_data_model( Container $container ): void {
		$slug = (string) $container->get( SettingsService::class )->get( 'documentation_slug', 'docs' );
		$slug = '' !== $slug ? $slug : 'docs';

		register_post_type( Schema::POST_TYPE, Schema::post_type_args( $slug ) );
		register_taxonomy( Schema::CATEGORY_TAXONOMY, array( Schema::POST_TYPE ), Schema::category_taxonomy_args( $slug ) );
		register_taxonomy( Schema::TAG_TAXONOMY, array( Schema::POST_TYPE ), Schema::tag_taxonomy_args( $slug ) );

		foreach ( Schema::meta_fields() as $meta_key => $args ) {
			register_post_meta( Schema::POST_TYPE, $meta_key, $args );
		}

		$this->maybe_flush_rewrite_rules( $container, $slug );

		/**
		 * Fires after the `kmd_doc` post type and its taxonomies are registered.
		 */
		do_action( 'kmd_docs_pro/document/registered_cpt' );
	}

	/**
	 * Flush rewrite rules exactly once, the next `init` after the
	 * documentation slug actually changes — never on every request (that
	 * would be a real performance regression, PERFORMANCE_GUIDE.md).
	 */
	private function maybe_flush_rewrite_rules( Container $container, string $slug ): void {
		$options       = $container->get( Options::class );
		$previous_slug = $options->get( 'registered_documentation_slug' );

		if ( $previous_slug === $slug ) {
			return;
		}

		$options->set( 'registered_documentation_slug', $slug, true );

		if ( null !== $previous_slug ) {
			add_action( 'wp_loaded', 'flush_rewrite_rules' );
		}
	}
}
