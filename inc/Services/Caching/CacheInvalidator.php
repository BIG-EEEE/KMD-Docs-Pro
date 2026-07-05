<?php
/**
 * Cache invalidator.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services\Caching;

use KMD\DocsPro\Database\Schema;

/**
 * The single place every cache-pool invalidation rule lives (ROADMAP.md M9
 * "dependency-based invalidation"). Every other service that mutates
 * documentation content or configuration fires an existing (or, for M9, a
 * newly added) plain WordPress action — this class is the only thing that
 * translates "what changed" into "which cache pools are now stale," so a
 * future content type never has to duplicate this reasoning at its own call
 * site.
 *
 * Invalidation here is deliberately coarse (a single document save flushes
 * the *whole* nav tree/sidebar/related pools, not just that one document's
 * entries) — correctness over precision: a document's sort position, parent,
 * or category can affect other documents' breadcrumbs/related lists/prev-next
 * in ways not worth re-deriving per edit. Pool-level flushing
 * ({@see CacheManager::flush_pool()}) is O(1) (an epoch bump), so this
 * coarseness costs nothing beyond slightly more frequent recomputation.
 */
final class CacheInvalidator {

	private CacheManager $cache;

	public function __construct( CacheManager $cache ) {
		$this->cache = $cache;
	}

	public function register_hooks(): void {
		add_action( 'save_post_' . Schema::POST_TYPE, array( $this, 'on_document_changed' ) );
		add_action( 'wp_trash_post', array( $this, 'on_document_trashed_or_deleted' ) );
		add_action( 'before_delete_post', array( $this, 'on_document_trashed_or_deleted' ) );

		add_action( 'created_' . Schema::CATEGORY_TAXONOMY, array( $this, 'on_taxonomy_changed' ) );
		add_action( 'edited_' . Schema::CATEGORY_TAXONOMY, array( $this, 'on_taxonomy_changed' ) );
		add_action( 'delete_' . Schema::CATEGORY_TAXONOMY, array( $this, 'on_taxonomy_changed' ) );
		add_action( 'created_' . Schema::TAG_TAXONOMY, array( $this, 'on_taxonomy_changed' ) );
		add_action( 'edited_' . Schema::TAG_TAXONOMY, array( $this, 'on_taxonomy_changed' ) );
		add_action( 'delete_' . Schema::TAG_TAXONOMY, array( $this, 'on_taxonomy_changed' ) );

		add_action( 'kmd_docs_pro/settings/updated', array( $this, 'on_settings_updated' ) );
		add_action( 'kmd_docs_pro/navigation/overrides_saved', array( $this, 'on_navigation_overrides_saved' ) );
		add_action( 'kmd_docs_pro/version_group/changed', array( $this, 'on_version_group_changed' ) );
		add_action( 'kmd_docs_pro/header/layout_saved', array( $this, 'on_header_layout_saved' ) );
	}

	/**
	 * @internal `save_post_{kmd_doc}` callback.
	 */
	public function on_document_changed(): void {
		$this->flush_content_pools();
	}

	/**
	 * @internal `wp_trash_post`/`before_delete_post` callback.
	 */
	public function on_document_trashed_or_deleted( int $post_id ): void {
		if ( Schema::POST_TYPE !== get_post_type( $post_id ) ) {
			return;
		}

		$this->flush_content_pools();
	}

	/**
	 * @internal `created_{taxonomy}`/`edited_{taxonomy}`/`delete_{taxonomy}` callback.
	 */
	public function on_taxonomy_changed(): void {
		$this->cache->flush_pool( CacheKeys::POOL_NAV_TREE );
		$this->cache->flush_pool( CacheKeys::POOL_BREADCRUMB );
		$this->cache->flush_pool( CacheKeys::POOL_RELATED );
		$this->cache->flush_pool( CacheKeys::POOL_SEARCH_RESULTS );
		$this->cache->flush_pool( CacheKeys::POOL_RENDER );
	}

	/**
	 * @internal `kmd_docs_pro/settings/updated` callback.
	 */
	public function on_settings_updated(): void {
		$this->cache->flush_pool( CacheKeys::POOL_RENDER );
		$this->cache->flush_pool( CacheKeys::POOL_TOC );
		$this->cache->flush_pool( CacheKeys::POOL_RELATED );
	}

	/**
	 * @internal `kmd_docs_pro/navigation/overrides_saved` callback.
	 */
	public function on_navigation_overrides_saved(): void {
		$this->cache->flush_pool( CacheKeys::POOL_NAV_TREE );
		$this->cache->flush_pool( CacheKeys::POOL_RENDER );
	}

	/**
	 * @internal `kmd_docs_pro/version_group/changed` callback.
	 */
	public function on_version_group_changed(): void {
		$this->cache->flush_pool( CacheKeys::POOL_NAV_TREE );
		$this->cache->flush_pool( CacheKeys::POOL_RENDER );
	}

	/**
	 * @internal `kmd_docs_pro/header/layout_saved` callback. The Header
	 * Builder's layout is rendered into the topbar, which is part of the
	 * cached full-page HTML, not a pool of its own.
	 */
	public function on_header_layout_saved(): void {
		$this->cache->flush_pool( CacheKeys::POOL_RENDER );
	}

	private function flush_content_pools(): void {
		$this->cache->flush_pool( CacheKeys::POOL_BREADCRUMB );
		$this->cache->flush_pool( CacheKeys::POOL_TOC );
		$this->cache->flush_pool( CacheKeys::POOL_RELATED );
		$this->cache->flush_pool( CacheKeys::POOL_NAV_TREE );
		$this->cache->flush_pool( CacheKeys::POOL_SEARCH_RESULTS );
		$this->cache->flush_pool( CacheKeys::POOL_RENDER );
	}
}
