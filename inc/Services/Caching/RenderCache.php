<?php
/**
 * Full-page render cache.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services\Caching;

use KMD\DocsPro\Services\Options;

/**
 * Caches the complete rendered HTML of a `kmd_doc` singular/archive page
 * (ROADMAP.md M9 "rendered document caching") — the single biggest rendering
 * win available, since by the time {@see \KMD\DocsPro\Core\Providers\RenderingProvider}
 * would otherwise re-run the whole view-model-build-and-template-render
 * pipeline, every expensive input (heading/TOC processing, the navigation
 * tree, breadcrumbs, related content) has *already* gone through its own
 * {@see CacheManager}-backed data cache — so this class deliberately does not
 * duplicate that: it caches the final assembled string once, on top of
 * already-cached inputs, rather than caching the same computation at two
 * layers.
 *
 * Gated by the `render_cache_enabled` Performance setting (read directly via
 * {@see Options}, the same "read one flag without pulling in the full
 * SettingsService" pattern {@see \KMD\DocsPro\Services\HierarchyManager}
 * established) — {@see CacheManager::remember()}'s own "never cache for an
 * editor" rule still applies underneath this, so turning the setting off is
 * only ever a debugging escape hatch, not a security control.
 */
final class RenderCache {

	private CacheManager $manager;

	private Options $options;

	public function __construct( CacheManager $manager, Options $options ) {
		$this->manager = $manager;
		$this->options = $options;
	}

	/**
	 * Resolve a fully-rendered page's HTML from cache, or compute and cache
	 * it via `$callback`.
	 *
	 * @param callable():string $callback Producer of the full page HTML.
	 */
	public function remember_page( string $suffix, callable $callback ): string {
		if ( ! $this->enabled() ) {
			return $callback();
		}

		return $this->manager->remember( CacheKeys::POOL_RENDER, $suffix, $callback );
	}

	/**
	 * Whether the render cache is turned on at all.
	 */
	public function enabled(): bool {
		$stored = $this->options->get( 'settings', array() );

		return ! is_array( $stored ) || ! array_key_exists( 'render_cache_enabled', $stored )
			|| (bool) $stored['render_cache_enabled'];
	}
}
