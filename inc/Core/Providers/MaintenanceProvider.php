<?php
/**
 * Maintenance provider.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core\Providers;

use KMD\DocsPro\Core\Container;
use KMD\DocsPro\Services\Maintenance\DatabaseMaintenanceService;
use KMD\DocsPro\Services\Maintenance\OptimizationService;
use KMD\DocsPro\Services\Maintenance\QueryProfiler;
use KMD\DocsPro\Services\Options;
use KMD\DocsPro\Services\Queue\QueueService;
use KMD\DocsPro\Services\SearchMaintenanceService;

/**
 * Database Optimization (ROADMAP.md M9): binds the maintenance services and,
 * when the `automatic_maintenance_enabled` Performance setting is on,
 * schedules one daily cron event that queues a `db_maintenance` job and runs
 * a search-index repair pass — the "automatic maintenance" the brief's
 * Performance Settings section asks for, expressed as one predictable daily
 * tick rather than a maintenance action buried inside unrelated request
 * handling.
 */
final class MaintenanceProvider extends AbstractServiceProvider {

	public const CRON_HOOK = 'kmd_docs_pro/maintenance/daily';

	/**
	 * {@inheritDoc}
	 */
	public function register( Container $container ): void {
		$container->singleton( DatabaseMaintenanceService::class );
		$container->singleton( OptimizationService::class );
		$container->singleton( QueryProfiler::class );
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot( Container $container ): void {
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time(), 'daily', self::CRON_HOOK );
		}

		add_action(
			self::CRON_HOOK,
			static function () use ( $container ): void {
				if ( ! self::automatic_maintenance_enabled( $container ) ) {
					return;
				}

				$container->get( QueueService::class )->dispatch( 'db_maintenance' );
				$container->get( SearchMaintenanceService::class )->repair();
			}
		);
	}

	/**
	 * Reads the raw stored setting directly via {@see Options} rather than
	 * the full `SettingsService` — the same "read one flag without pulling
	 * in the settings engine" pattern used throughout M9's new providers
	 * (AI_MEMORY.md D-027).
	 */
	private static function automatic_maintenance_enabled( Container $container ): bool {
		$stored = $container->get( Options::class )->get( 'settings', array() );

		return ! is_array( $stored ) || ! array_key_exists( 'automatic_maintenance_enabled', $stored )
			|| (bool) $stored['automatic_maintenance_enabled'];
	}
}
