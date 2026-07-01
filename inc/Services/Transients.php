<?php
/**
 * Transient abstraction.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services;

/**
 * Wrapper over the WordPress transient API for persisted, expiring aggregates
 * (search stats, computed trees) — the durable cousin of {@see Cache}.
 *
 * Keys are automatically prefixed so plugin transients are namespaced and
 * enumerable, and {@see self::remember()} provides resolve-or-compute like the
 * object cache.
 */
final class Transients {

	private string $prefix;

	private int $default_ttl;

	/**
	 * @param string $prefix      Transient key prefix.
	 * @param int    $default_ttl Default expiry in seconds.
	 */
	public function __construct( string $prefix = 'kmd_docs_pro_', int $default_ttl = 3600 ) {
		$this->prefix      = $prefix;
		$this->default_ttl = $default_ttl;
	}

	/**
	 * Read a transient.
	 *
	 * @param string $key     Bare key.
	 * @param mixed  $default Returned on a miss/expiry.
	 * @return mixed
	 */
	public function get( string $key, mixed $default = null ): mixed {
		$value = get_transient( $this->key( $key ) );

		return false === $value ? $default : $value;
	}

	/**
	 * Write a transient.
	 *
	 * @param string   $key   Bare key.
	 * @param mixed    $value Value.
	 * @param int|null $ttl   Expiry seconds, or null for the default.
	 */
	public function set( string $key, mixed $value, ?int $ttl = null ): bool {
		return set_transient( $this->key( $key ), $value, $ttl ?? $this->default_ttl );
	}

	/**
	 * Delete a transient.
	 *
	 * @param string $key Bare key.
	 */
	public function delete( string $key ): bool {
		return delete_transient( $this->key( $key ) );
	}

	/**
	 * Resolve a transient, computing and storing it on a miss.
	 *
	 * @template T
	 * @param string       $key      Bare key.
	 * @param callable():T $callback Producer used on a miss.
	 * @param int|null     $ttl      Expiry seconds, or null for the default.
	 * @return T
	 */
	public function remember( string $key, callable $callback, ?int $ttl = null ): mixed {
		$value = get_transient( $this->key( $key ) );

		if ( false !== $value ) {
			return $value;
		}

		$value = $callback();
		$this->set( $key, $value, $ttl );

		return $value;
	}

	/**
	 * Fully-qualified transient name for a bare key.
	 *
	 * @param string $key Bare key.
	 */
	public function key( string $key ): string {
		return str_starts_with( $key, $this->prefix ) ? $key : $this->prefix . $key;
	}
}
