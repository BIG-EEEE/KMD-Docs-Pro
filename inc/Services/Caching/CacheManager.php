<?php
/**
 * Cache manager.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services\Caching;

use KMD\DocsPro\Services\Cache;
use KMD\DocsPro\Services\Options;

/**
 * Central entry point for every named cache pool in the plugin (ROADMAP.md M9
 * "Enterprise Caching Layer"). Wraps the existing {@see Cache} (object cache)
 * service with:
 *
 * - **Pool-scoped invalidation.** WordPress's `wp_cache_*()` API has no
 *   "delete every key matching a prefix" primitive (only some external object
 *   cache backends support group-flush, via {@see Cache::flush_group()}, and
 *   that flushes *everything* the plugin caches, not one pool). Instead, each
 *   pool's actual cache key is stamped with an "epoch" counter
 *   (`{@see self::epoch()}`); {@see self::flush_pool()} simply increments that
 *   counter, so every previously-built key for that pool is immediately
 *   orphaned (unreachable, and left to expire via its own TTL) without a
 *   single `wp_cache_delete()` call per entry — the standard technique for
 *   prefix invalidation against a backend that can't enumerate its own keys.
 * - **A uniform "never cache for an editor" rule.** Every pool here holds
 *   content that can look different to someone who can see drafts/hidden
 *   documents (`edit_kmd_docs`) than to a public reader — rather than making
 *   every call site remember to check that, {@see self::remember()} itself
 *   bypasses the cache entirely (always computes fresh, never reads or
 *   writes) whenever the current user has that capability. This is the one
 *   rule that satisfies the brief's "never cache personalized or
 *   security-sensitive data" requirement for the whole caching layer at once.
 * - **Approximate hit/miss/invalidation stats** for the System Health
 *   dashboard, kept in a separate `kmd_docs_pro_stats` cache group so
 *   {@see self::flush_pool()}/{@see Cache::flush_group()} never wipes the
 *   counters they're reporting on. These only accumulate across requests on
 *   a persistent object cache backend (Redis/Memcached) — on the default
 *   per-request-only cache they still work, just reset every request, which
 *   is stated plainly on the Health page rather than presented as a true
 *   historical hit ratio (see KNOWN_LIMITATIONS.md).
 */
final class CacheManager {

	private const STATS_GROUP = 'kmd_docs_pro_stats';

	private const EPOCH_OPTION = 'cache_pool_epochs';

	/**
	 * Per-pool default TTL (seconds) when no live setting overrides it.
	 *
	 * @var array<string, int>
	 */
	private const DEFAULT_TTLS = array(
		CacheKeys::POOL_BREADCRUMB     => 3600,
		CacheKeys::POOL_TOC            => 3600,
		CacheKeys::POOL_NAV_TREE       => 3600,
		CacheKeys::POOL_SEARCH_RESULTS => 60,
		CacheKeys::POOL_RELATED        => 3600,
		CacheKeys::POOL_VERSION_META   => 3600,
		CacheKeys::POOL_SETTINGS       => 3600,
		CacheKeys::POOL_ICON_SPRITE    => 86400,
		CacheKeys::POOL_RENDER         => 300,
	);

	private Cache $cache;

	private Options $options;

	public function __construct( Cache $cache, Options $options ) {
		$this->cache   = $cache;
		$this->options = $options;
	}

	/**
	 * Resolve a value from the named pool, computing and storing it on a
	 * miss. Bypassed entirely (always recomputed, never cached) for a user
	 * who can see draft/hidden documentation content.
	 *
	 * @template T
	 * @param callable():T $callback Producer used on a miss.
	 * @return T
	 */
	public function remember( string $pool, string $suffix, callable $callback, ?int $ttl = null ) {
		if ( ! $this->is_cacheable() ) {
			return $callback();
		}

		$key      = $this->build_key( $pool, $suffix );
		$sentinel = "\0__kmd_cache_miss__\0";
		$value    = $this->cache->get( $key, $sentinel );

		if ( $sentinel !== $value ) {
			$this->bump_stat( $pool, 'hits' );

			/**
			 * Fires on a cache pool hit — developer instrumentation, not
			 * used by the plugin itself.
			 *
			 * @param string $pool Pool name.
			 * @param string $key  Fully-namespaced cache key.
			 */
			do_action( 'kmd_docs_pro/cache/hit', $pool, $key );

			return $value;
		}

		$this->bump_stat( $pool, 'misses' );

		$value = $callback();
		$this->cache->set( $key, $value, $ttl ?? $this->pool_ttl( $pool ) );

		/**
		 * Fires when a cache pool entry is computed after a miss.
		 *
		 * @param string $pool Pool name.
		 * @param string $key  Fully-namespaced cache key.
		 */
		do_action( 'kmd_docs_pro/cache/miss', $pool, $key );

		return $value;
	}

	/**
	 * Force-recompute and store a value regardless of what is currently
	 * cached — used by the cache-warming queue job so a warm run always
	 * refreshes rather than short-circuiting on its own prior result.
	 *
	 * @template T
	 * @param callable():T $callback Producer.
	 * @return T
	 */
	public function warm( string $pool, string $suffix, callable $callback, ?int $ttl = null ) {
		$key   = $this->build_key( $pool, $suffix );
		$value = $callback();

		$this->cache->set( $key, $value, $ttl ?? $this->pool_ttl( $pool ) );

		return $value;
	}

	/**
	 * Explicitly forget one entry (rarely needed — {@see self::flush_pool()}
	 * is the normal invalidation path; this exists for a single known key,
	 * e.g. one document's TOC, without bumping the whole pool's epoch).
	 */
	public function forget( string $pool, string $suffix ): void {
		$this->cache->delete( $this->build_key( $pool, $suffix ) );
	}

	/**
	 * Invalidate every entry in one pool by advancing its epoch counter.
	 */
	public function flush_pool( string $pool ): void {
		$epochs         = $this->epochs();
		$epochs[ $pool ] = ( $epochs[ $pool ] ?? 0 ) + 1;

		$this->options->set( self::EPOCH_OPTION, $epochs, false );
		$this->bump_stat( $pool, 'invalidations' );

		/**
		 * Fires after a cache pool has been invalidated.
		 *
		 * @param string $pool Pool name.
		 */
		do_action( 'kmd_docs_pro/cache/invalidated', $pool );
	}

	/**
	 * Invalidate every known pool.
	 */
	public function flush_all(): void {
		foreach ( CacheKeys::POOLS as $pool ) {
			$this->flush_pool( $pool );
		}

		$this->cache->flush_group();
	}

	/**
	 * Approximate hit/miss/invalidation counters for every pool, for the
	 * System Health dashboard.
	 *
	 * @return array<string, array{hits: int, misses: int, invalidations: int}>
	 */
	public function stats(): array {
		$stats = array();

		foreach ( CacheKeys::POOLS as $pool ) {
			$stats[ $pool ] = array(
				'hits'          => $this->read_stat( $pool, 'hits' ),
				'misses'        => $this->read_stat( $pool, 'misses' ),
				'invalidations' => $this->read_stat( $pool, 'invalidations' ),
			);
		}

		return $stats;
	}

	/**
	 * Whether the current request is eligible for caching at all — false for
	 * anyone who can see draft/hidden documentation content, so nothing this
	 * class manages ever serves stale-but-safe-for-a-public-reader content to
	 * someone who needs the live state.
	 */
	public function is_cacheable(): bool {
		return ! current_user_can( 'edit_kmd_docs' );
	}

	/**
	 * The effective TTL for a pool: a live Performance setting for the two
	 * pools that have one (`render`, `search_results`), else a fixed default.
	 */
	private function pool_ttl( string $pool ): int {
		$stored = $this->options->get( 'settings', array() );
		$stored = is_array( $stored ) ? $stored : array();

		if ( CacheKeys::POOL_RENDER === $pool ) {
			return max( 60, min( 3600, (int) ( $stored['render_cache_ttl'] ?? self::DEFAULT_TTLS[ $pool ] ) ) );
		}

		if ( CacheKeys::POOL_SEARCH_RESULTS === $pool ) {
			return max( 10, min( 600, (int) ( $stored['search_cache_ttl'] ?? self::DEFAULT_TTLS[ $pool ] ) ) );
		}

		return self::DEFAULT_TTLS[ $pool ] ?? 3600;
	}

	private function build_key( string $pool, string $suffix ): string {
		$epochs = $this->epochs();

		return CacheKeys::suffix( array( 'kmd', $pool, $epochs[ $pool ] ?? 0, $suffix ) );
	}

	/**
	 * @return array<string, int>
	 */
	private function epochs(): array {
		$stored = $this->options->get( self::EPOCH_OPTION, array() );

		return is_array( $stored ) ? $stored : array();
	}

	private function bump_stat( string $pool, string $metric ): void {
		$key     = $pool . '_' . $metric;
		$current = wp_cache_get( $key, self::STATS_GROUP );

		if ( false === $current ) {
			wp_cache_set( $key, 1, self::STATS_GROUP );

			return;
		}

		wp_cache_incr( $key, 1, self::STATS_GROUP );
	}

	private function read_stat( string $pool, string $metric ): int {
		$value = wp_cache_get( $pool . '_' . $metric, self::STATS_GROUP );

		return false !== $value ? (int) $value : 0;
	}
}
