<?php
/**
 * Bootable contract.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core\Contracts;

/**
 * Marks a service that knows how to attach its own WordPress hooks.
 *
 * Providers may resolve a bootable service and call {@see self::register_hooks()}
 * during their own boot phase, keeping hook wiring next to the behaviour it
 * drives instead of scattered across providers.
 */
interface Bootable {

	/**
	 * Attach this service's WordPress hooks. Must be idempotent.
	 */
	public function register_hooks(): void;
}
