<?php
/**
 * Abstract service provider.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core\Providers;

use KMD\DocsPro\Core\Container;
use KMD\DocsPro\Core\Contracts\ServiceProvider;

/**
 * Convenience base for service providers.
 *
 * Provides no-op default implementations of both lifecycle phases so a concrete
 * provider only overrides the phase it actually uses (a binding-only provider
 * skips {@see boot()}; a hook-only provider skips {@see register()}).
 */
abstract class AbstractServiceProvider implements ServiceProvider {

	/**
	 * {@inheritDoc}
	 */
	public function register( Container $container ): void {
		// No bindings by default.
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot( Container $container ): void {
		// No wiring by default.
	}
}
