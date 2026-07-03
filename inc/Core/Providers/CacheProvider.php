<?php
/**
 * Cache provider.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core\Providers;

use KMD\DocsPro\Core\Container;
use KMD\DocsPro\Services\Caching\CacheInvalidator;
use KMD\DocsPro\Services\Caching\CacheManager;
use KMD\DocsPro\Services\Caching\RenderCache;

/**
 * Enterprise Caching Layer (ROADMAP.md M9): binds the pool-aware
 * {@see CacheManager}, the full-page {@see RenderCache}, and wires
 * {@see CacheInvalidator}'s hooks. Every dependency here
 * ({@see \KMD\DocsPro\Services\Cache}, {@see \KMD\DocsPro\Services\Options})
 * is a leaf service bound by {@see CoreProvider}, and every consumer resolves
 * these lazily at render/read time — like {@see MediaProvider}/
 * {@see BlocksProvider}, this provider has no boot-order constraint relative
 * to any other provider in {@see \KMD\DocsPro\Core\Plugin::PROVIDERS}.
 */
final class CacheProvider extends AbstractServiceProvider {

	/**
	 * {@inheritDoc}
	 */
	public function register( Container $container ): void {
		$container->singleton( CacheManager::class );
		$container->singleton( RenderCache::class );
		$container->singleton( CacheInvalidator::class );
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot( Container $container ): void {
		$container->get( CacheInvalidator::class )->register_hooks();
	}
}
