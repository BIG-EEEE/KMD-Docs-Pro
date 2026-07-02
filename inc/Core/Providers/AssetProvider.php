<?php
/**
 * Asset provider.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core\Providers;

use KMD\DocsPro\Core\Container;
use KMD\DocsPro\Services\AssetService;
use KMD\DocsPro\Support\Filesystem;
use KMD\DocsPro\Support\IconSprite;
use KMD\DocsPro\Support\Paths;
use KMD\DocsPro\Support\Urls;

/**
 * Owns the asset pipeline *mechanism*: it binds {@see AssetService} (which reads
 * the Vite manifest and resolves hashed URLs) and installs the output filter
 * that marks the plugin's bundles as ES modules.
 *
 * *Policy* — deciding which context enqueues which bundle — lives in the
 * Frontend and Admin providers, so this provider has a single responsibility.
 */
final class AssetProvider extends AbstractServiceProvider {

	/**
	 * {@inheritDoc}
	 */
	public function register( Container $container ): void {
		$container->singleton(
			AssetService::class,
			static fn ( Container $c ): AssetService => new AssetService(
				$c->get( Paths::class ),
				$c->get( Urls::class ),
				$c->get( Filesystem::class ),
				KMD_DOCS_PRO_VERSION
			)
		);

		$container->singleton( IconSprite::class );
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot( Container $container ): void {
		$container->get( AssetService::class )->register_hooks();
	}
}
