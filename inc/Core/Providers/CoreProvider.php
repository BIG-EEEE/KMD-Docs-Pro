<?php
/**
 * Core provider.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core\Providers;

use KMD\DocsPro\Core\Container;
use KMD\DocsPro\Core\ErrorHandler;
use KMD\DocsPro\Core\Hooks;
use KMD\DocsPro\Core\Lifecycle\Upgrader;
use KMD\DocsPro\Core\Requirements;
use KMD\DocsPro\Database\Migrator;
use KMD\DocsPro\Interfaces\LoggerInterface;
use KMD\DocsPro\Security\Capabilities;
use KMD\DocsPro\Security\Nonces;
use KMD\DocsPro\Services\Cache;
use KMD\DocsPro\Services\Health;
use KMD\DocsPro\Services\Options;
use KMD\DocsPro\Services\Transients;
use KMD\DocsPro\Support\Filesystem;
use KMD\DocsPro\Support\Request;
use KMD\DocsPro\Support\Response;
use KMD\DocsPro\Support\Sanitizer;

/**
 * Registers the cross-cutting core services that the rest of the plugin builds
 * on: options, cache/transients, security, request/response, the hook manager,
 * the migration runner, and the health registry.
 *
 * On boot it loads translations and runs the in-place upgrade check so the
 * database stays in step with the code even when a plugin update bypasses the
 * activation hook.
 */
final class CoreProvider extends AbstractServiceProvider {

	/**
	 * {@inheritDoc}
	 */
	public function register( Container $container ): void {
		$container->singleton( Filesystem::class );
		$container->singleton( Sanitizer::class );
		$container->singleton( Response::class );
		$container->singleton( Hooks::class );
		$container->singleton( Capabilities::class );
		$container->singleton( Nonces::class );
		$container->singleton( Health::class );

		$container->singleton(
			Request::class,
			static fn ( Container $c ): Request => new Request( $c->get( Sanitizer::class ) )
		);

		$container->singleton(
			Options::class,
			static fn (): Options => new Options( 'kmd_docs_pro_' )
		);

		$container->singleton(
			Cache::class,
			static fn (): Cache => new Cache( Cache::GROUP, 0 )
		);

		$container->singleton(
			Transients::class,
			static fn (): Transients => new Transients( 'kmd_docs_pro_', HOUR_IN_SECONDS )
		);

		$container->singleton(
			Requirements::class,
			static fn (): Requirements => new Requirements(
				KMD_DOCS_PRO_MIN_PHP,
				KMD_DOCS_PRO_MIN_WP,
				array( 'json', 'mbstring' ),
				array( 'mb_strtolower' )
			)
		);

		$container->singleton(
			Migrator::class,
			static fn ( Container $c ): Migrator => new Migrator(
				$c->get( Options::class ),
				$c->get( LoggerInterface::class ),
				KMD_DOCS_PRO_DB_VERSION
			)
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot( Container $container ): void {
		$errors = $container->get( ErrorHandler::class );

		add_action(
			'init',
			static function (): void {
				load_plugin_textdomain(
					'kmd-docs-pro',
					false,
					dirname( KMD_DOCS_PRO_BASENAME ) . '/languages'
				);
			}
		);

		// Reconcile schema/version once WordPress is loaded; never fatal.
		$errors->guard(
			static function () use ( $container ): void {
				$container->get( Upgrader::class )->maybe_upgrade();
			}
		);
	}
}
