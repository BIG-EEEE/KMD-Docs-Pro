<?php
/**
 * Queue provider.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core\Providers;

use KMD\DocsPro\Core\Container;
use KMD\DocsPro\Repositories\DocumentRepository;
use KMD\DocsPro\Services\Caching\CacheKeys;
use KMD\DocsPro\Services\Caching\CacheManager;
use KMD\DocsPro\Services\Maintenance\DatabaseMaintenanceService;
use KMD\DocsPro\Services\NavigationService;
use KMD\DocsPro\Services\Queue\BackgroundProcessor;
use KMD\DocsPro\Services\Queue\JobHandlerRegistry;
use KMD\DocsPro\Services\Queue\QueueService;
use KMD\DocsPro\Services\SearchIndexer;
use KMD\DocsPro\Services\VersionGroupService;

/**
 * Background Processing Engine (ROADMAP.md M9): binds the queue services,
 * registers a custom 1-minute WP-Cron schedule (core's shortest built-in
 * interval is hourly) driving {@see BackgroundProcessor::process_batch()},
 * and registers every built-in job handler.
 *
 * Every handler closure resolves its dependencies from the container lazily,
 * inside the closure body, at the moment a job of that type actually runs —
 * not at registration time — so this provider has no boot-order constraint
 * relative to {@see SearchProvider}/{@see CacheProvider}/{@see MaintenanceProvider}
 * (same lazy-resolution reasoning {@see MediaProvider}/{@see BlocksProvider}
 * already established, AI_MEMORY.md D-026/D-028).
 */
final class QueueProvider extends AbstractServiceProvider {

	public const CRON_HOOK = 'kmd_docs_pro/queue/process';

	private const CRON_SCHEDULE = 'kmd_docs_pro_minutely';

	/**
	 * {@inheritDoc}
	 */
	public function register( Container $container ): void {
		$container->singleton( JobHandlerRegistry::class );
		$container->singleton( QueueService::class );
		$container->singleton( BackgroundProcessor::class );
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot( Container $container ): void {
		add_filter( 'cron_schedules', array( self::class, 'register_cron_schedule' ) ); // phpcs:ignore WordPress.WP.CronInterval.ChangeDetected -- Adds a new named interval; does not shorten an existing one.

		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time(), self::CRON_SCHEDULE, self::CRON_HOOK );
		}

		add_action(
			self::CRON_HOOK,
			static function () use ( $container ): void {
				$container->get( BackgroundProcessor::class )->process_batch();
			}
		);

		$this->register_handlers( $container );
	}

	/**
	 * @internal `cron_schedules` filter callback.
	 * @param array<string, array{interval: int, display: string}> $schedules Existing schedules.
	 * @return array<string, array{interval: int, display: string}>
	 */
	public static function register_cron_schedule( array $schedules ): array {
		$schedules[ self::CRON_SCHEDULE ] = array(
			'interval' => MINUTE_IN_SECONDS,
			'display'  => __( 'Every minute (KMD Docs Pro job queue)', 'kmd-docs-pro' ),
		);

		return $schedules;
	}

	/**
	 * Register every built-in job handler.
	 */
	private function register_handlers( Container $container ): void {
		$registry = $container->get( JobHandlerRegistry::class );

		$registry->register(
			'search_reindex_batch',
			static function ( array $payload ) use ( $container ): array {
				$offset = max( 0, (int) ( $payload['offset'] ?? 0 ) );
				$result = $container->get( SearchIndexer::class )->reindex_batch( $offset );

				return array(
					'done'         => $result['done'],
					'progress'     => $result['total'] > 0 ? (int) min( 100, round( ( $result['offset'] / max( 1, $result['total'] ) ) * 100 ) ) : 100,
					'result'       => $result,
					'next_payload' => array( 'offset' => $result['offset'] ),
				);
			}
		);

		$registry->register(
			'search_index_document',
			static function ( array $payload ) use ( $container ): array {
				$doc_id   = absint( $payload['doc_id'] ?? 0 );
				$document = $container->get( DocumentRepository::class )->find( $doc_id );

				if ( null === $document ) {
					return array(
						'done'   => true,
						'result' => array( 'skipped' => true ),
					);
				}

				$rows = $container->get( SearchIndexer::class )->index_document( $document );

				return array(
					'done'   => true,
					'result' => array( 'rows' => $rows ),
				);
			}
		);

		$registry->register(
			'cache_warm',
			static function ( array $payload ) use ( $container ): array {
				$cache    = $container->get( CacheManager::class );
				$nav      = $container->get( NavigationService::class );
				$versions = $container->get( VersionGroupService::class );

				$slugs = array( '' );

				foreach ( $versions->list() as $version ) {
					if ( ! $version->is_archived() ) {
						$slugs[] = $version->slug();
					}
				}

				$warmed = 0;

				foreach ( array_unique( $slugs ) as $slug ) {
					$cache->warm(
						CacheKeys::POOL_NAV_TREE,
						CacheKeys::nav_tree( $slug ),
						static fn (): array => $nav->tree_for( $slug )
					);
					++$warmed;
				}

				return array(
					'done'   => true,
					'result' => array( 'warmed_versions' => $warmed ),
				);
			}
		);

		$registry->register(
			'db_maintenance',
			static function ( array $payload ) use ( $container ): array {
				$result = $container->get( DatabaseMaintenanceService::class )->run_cleanup();

				return array(
					'done'   => true,
					'result' => $result,
				);
			}
		);
	}
}
