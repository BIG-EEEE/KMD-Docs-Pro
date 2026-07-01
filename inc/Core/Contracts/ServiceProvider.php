<?php
/**
 * Service provider contract.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core\Contracts;

use KMD\DocsPro\Core\Container;

/**
 * A service provider wires one subsystem into the plugin.
 *
 * The lifecycle is two-phase (see ARCHITECTURE.md §5):
 *
 *  1. {@see self::register()} — bind services into the container ONLY.
 *     No WordPress hooks, no side effects, no service resolution. This phase
 *     runs for every provider before any provider boots, so that any provider
 *     may depend on any other provider's bindings.
 *  2. {@see self::boot()} — attach WordPress hooks and perform wiring. Services
 *     may be resolved here because all bindings now exist.
 */
interface ServiceProvider {

	/**
	 * Register bindings into the container. No side effects.
	 *
	 * @param Container $container Plugin container.
	 */
	public function register( Container $container ): void;

	/**
	 * Attach hooks / perform wiring. Runs after every provider registered.
	 *
	 * @param Container $container Plugin container.
	 */
	public function boot( Container $container ): void;
}
