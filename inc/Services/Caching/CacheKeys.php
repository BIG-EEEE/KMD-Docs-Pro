<?php
/**
 * Cache key namespace.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services\Caching;

/**
 * The single source of truth for every cache pool name and key shape the
 * plugin uses (ROADMAP.md M9 "every cache key must follow a predictable
 * namespace"). A pool groups related cache entries so
 * {@see CacheManager::flush_pool()} can invalidate exactly one concern (e.g.
 * every cached sidebar, without touching cached search results) instead of
 * flushing everything on any change.
 *
 * This class only builds the *logical suffix* distinguishing one entry within
 * a pool (e.g. a document ID + its modified time) — {@see CacheManager} is
 * responsible for turning `(pool, suffix)` into the actual `wp_cache_*` key,
 * because it also has to fold in the pool's current invalidation "epoch" (see
 * that class's docblock for why a version-stamped key, not a literal
 * `wp_cache_delete()` per key, is how a whole pool gets invalidated at once).
 *
 * There is no separate "sidebar" pool: the sidebar partial is a pure
 * function of {@see CacheManager} pool `nav_tree` plus a couple of
 * view-only parameters (which node is "current") that don't need their own
 * cache dimension, so `nav_tree` caching already covers it — a second pool
 * caching the same underlying data would be exactly the duplicated-cache
 * anti-pattern this class exists to avoid.
 */
final class CacheKeys {

	public const POOL_BREADCRUMB     = 'breadcrumb';
	public const POOL_TOC            = 'toc';
	public const POOL_NAV_TREE       = 'nav_tree';
	public const POOL_SEARCH_RESULTS = 'search_results';
	public const POOL_RELATED        = 'related';
	public const POOL_VERSION_META   = 'version_meta';
	public const POOL_SETTINGS       = 'settings';
	public const POOL_ICON_SPRITE    = 'icon_sprite';
	public const POOL_RENDER         = 'render';

	/**
	 * Every pool this class knows about, for `flush_all()`/stats iteration.
	 *
	 * @var list<string>
	 */
	public const POOLS = array(
		self::POOL_BREADCRUMB,
		self::POOL_TOC,
		self::POOL_NAV_TREE,
		self::POOL_SEARCH_RESULTS,
		self::POOL_RELATED,
		self::POOL_VERSION_META,
		self::POOL_SETTINGS,
		self::POOL_ICON_SPRITE,
		self::POOL_RENDER,
	);

	/**
	 * Join key parts into one logical suffix.
	 *
	 * @param list<int|string> $parts Key parts, joined with `:`.
	 */
	public static function suffix( array $parts ): string {
		return implode( ':', array_map( 'strval', $parts ) );
	}

	public static function nav_tree( string $version_slug ): string {
		return self::suffix( array( '' !== $version_slug ? $version_slug : 'default' ) );
	}

	public static function breadcrumb( int $doc_id, string $modified ): string {
		return self::suffix( array( $doc_id, $modified ) );
	}

	public static function toc( int $doc_id, string $modified ): string {
		return self::suffix( array( $doc_id, $modified ) );
	}

	public static function related( int $doc_id, string $modified, int $limit ): string {
		return self::suffix( array( $doc_id, $modified, $limit ) );
	}

	public static function search_results( string $query, int $limit, bool $can_see_drafts ): string {
		return self::suffix( array( md5( $query ), $limit, $can_see_drafts ? 1 : 0 ) );
	}

	public static function version_meta(): string {
		return self::suffix( array( 'all' ) );
	}

	public static function render_page( int $doc_id, string $modified, string $version_slug ): string {
		return self::suffix( array( $doc_id, $modified, '' !== $version_slug ? $version_slug : 'default' ) );
	}

	public static function render_archive( string $version_slug ): string {
		return self::suffix( array( 'archive', '' !== $version_slug ? $version_slug : 'default' ) );
	}
}
