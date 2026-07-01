<?php
/**
 * Object cache abstraction.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services;

/**
 * Wrapper over the WordPress object cache, scoped to the plugin cache group.
 *
 * Using one group (`kmd_docs_pro`) lets the caching layer (M9) flush all plugin
 * caches in a single call and keeps keys from colliding with core. The
 * {@see self::remember()} helper is the primary API: resolve-or-compute in one
 * call so hot read paths (doc tree, settings) stay terse.
 */
final class Cache {

	public const GROUP = 'kmd_docs_pro';

	private string $group;

	private int $default_ttl;

	/**
	 * @param string $group       Cache group.
	 * @param int    $default_ttl Default expiry in seconds (0 = no expiry).
	 */
	public function __construct( string $group = self::GROUP, int $default_ttl = 0 ) {
		$this->group       = $group;
		$this->default_ttl = $default_ttl;
	}

	/**
	 * Read a cached value.
	 *
	 * @param string $key     Cache key.
	 * @param mixed  $default Returned on a miss.
	 * @return mixed
	 */
	public function get( string $key, mixed $default = null ): mixed {
		$found = false;
		$value = wp_cache_get( $key, $this->group, false, $found );

		return $found ? $value : $default;
	}

	/**
	 * Write a cached value.
	 *
	 * @param string   $key   Cache key.
	 * @param mixed    $value Value.
	 * @param int|null $ttl   Expiry seconds, or null for the default.
	 */
	public function set( string $key, mixed $value, ?int $ttl = null ): bool {
		return wp_cache_set( $key, $value, $this->group, $ttl ?? $this->default_ttl );
	}

	/**
	 * Delete a cached value.
	 *
	 * @param string $key Cache key.
	 */
	public function delete( string $key ): bool {
		return wp_cache_delete( $key, $this->group );
	}

	/**
	 * Resolve a value from cache, computing and storing it on a miss.
	 *
	 * @template T
	 * @param string       $key      Cache key.
	 * @param callable():T $callback Producer used on a miss.
	 * @param int|null     $ttl      Expiry seconds, or null for the default.
	 * @return T
	 */
	public function remember( string $key, callable $callback, ?int $ttl = null ): mixed {
		$found = false;
		$value = wp_cache_get( $key, $this->group, false, $found );

		if ( $found ) {
			return $value;
		}

		$value = $callback();
		$this->set( $key, $value, $ttl );

		return $value;
	}

	/**
	 * Flush the entire plugin cache group when supported by the backend.
	 */
	public function flush_group(): bool {
		if ( function_exists( 'wp_cache_flush_group' ) ) {
			return wp_cache_flush_group( $this->group );
		}

		return false;
	}
}
