<?php
/**
 * Admin provider.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core\Providers;

use KMD\DocsPro\Core\Config;
use KMD\DocsPro\Core\Container;
use KMD\DocsPro\Core\ErrorHandler;
use KMD\DocsPro\Services\AssetService;

/**
 * Owns the admin request context.
 *
 * In M1 its concrete job is the admin asset enqueue *policy*: on
 * `admin_enqueue_scripts` it enqueues the admin bundle only on the plugin's own
 * screens (PERFORMANCE_GUIDE). The screen allowlist is filterable and empty
 * until the admin UI (M6) registers screens, so the guarded enqueue is a
 * complete, dormant code path rather than a stub. Admin menu and settings-page
 * registration attach here as M6 lands.
 */
final class AdminProvider extends AbstractServiceProvider {

	/**
	 * {@inheritDoc}
	 */
	public function boot( Container $container ): void {
		if ( ! is_admin() ) {
			return;
		}

		add_action(
			'admin_enqueue_scripts',
			static function ( string $hook_suffix ) use ( $container ): void {
				$container->get( ErrorHandler::class )->guard(
					static function () use ( $container, $hook_suffix ): void {
						if ( ! self::is_plugin_screen( $hook_suffix ) ) {
							return;
						}

						$assets = $container->get( AssetService::class );
						$config = $container->get( Config::class );

						$assets->enqueue_entry(
							'kmd-docs-pro-admin',
							(string) $config->get( 'app.assets.entries.admin', '' )
						);
						$assets->enqueue_style(
							'kmd-docs-pro-admin-style',
							(string) $config->get( 'app.assets.entries.admin_style', '' )
						);
					}
				);
			}
		);
	}

	/**
	 * Whether the given admin screen belongs to this plugin.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 */
	private static function is_plugin_screen( string $hook_suffix ): bool {
		/**
		 * Filters the admin screen hook suffixes that load plugin admin assets.
		 *
		 * @param list<string> $screens Empty until the admin UI registers screens (M6).
		 */
		$screens = (array) apply_filters( 'kmd_docs_pro/admin/screens', array() );

		return in_array( $hook_suffix, $screens, true );
	}
}
