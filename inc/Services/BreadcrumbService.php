<?php
/**
 * Breadcrumb service.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services;

use KMD\DocsPro\Models\Document;
use KMD\DocsPro\Repositories\CategoryRepository;
use KMD\DocsPro\Services\Caching\CacheKeys;
use KMD\DocsPro\Services\Caching\CacheManager;

/**
 * Builds the full breadcrumb trail for a document (ROADMAP.md M8 "Upgrade
 * breadcrumbs"): Home → version (when the document belongs to a
 * non-default version) → primary category (when assigned) → hierarchy
 * ancestors ({@see HierarchyManager::breadcrumb()}, unchanged) → the
 * current document. `templates/partials/breadcrumb.php` only renders the
 * list this returns — it no longer assembles it inline, so a future crumb
 * source is a change to this one class, not the template.
 */
final class BreadcrumbService {

	private HierarchyManager $hierarchy;

	private VersionGroupService $versions;

	private CategoryRepository $categories;

	private CacheManager $cache;

	public function __construct( HierarchyManager $hierarchy, VersionGroupService $versions, CategoryRepository $categories, CacheManager $cache ) {
		$this->hierarchy  = $hierarchy;
		$this->versions   = $versions;
		$this->categories = $categories;
		$this->cache      = $cache;
	}

	/**
	 * Cached per document + modified time ({@see CacheManager} pool
	 * `breadcrumb`, ROADMAP.md M9 "breadcrumb caching") — the filter below
	 * still runs on every call, cached or not, so an integration hooking it
	 * never sees stale filtered output.
	 *
	 * @return list<array{label: string, url: string}>
	 */
	public function items_for( Document $document, string $home_url, string $home_label ): array {
		$items = $this->cache->remember(
			CacheKeys::POOL_BREADCRUMB,
			CacheKeys::breadcrumb( $document->id(), $document->date_modified() ),
			function () use ( $document, $home_url, $home_label ): array {
				return $this->build_items( $document, $home_url, $home_label );
			}
		);

		/**
		 * Filters the fully assembled breadcrumb trail for a document.
		 *
		 * @param list<array{label: string, url: string}> $items    Home first, current document last (empty url).
		 * @param Document                                 $document The document the trail was built for.
		 */
		return apply_filters( 'kmd_docs_pro/breadcrumb/items', $items, $document );
	}

	/**
	 * @return list<array{label: string, url: string}>
	 */
	private function build_items( Document $document, string $home_url, string $home_label ): array {
		$items = array(
			array(
				'label' => $home_label,
				'url'   => $home_url,
			),
		);

		$version_crumb = $this->version_crumb( $document );

		if ( null !== $version_crumb ) {
			$items[] = $version_crumb;
		}

		$category_crumb = $this->category_crumb( $document );

		if ( null !== $category_crumb ) {
			$items[] = $category_crumb;
		}

		foreach ( $this->hierarchy->breadcrumb( $document->id() ) as $ancestor ) {
			$link    = get_permalink( $ancestor->id() );
			$items[] = array(
				'label' => $ancestor->title(),
				'url'   => is_string( $link ) ? $link : '',
			);
		}

		$items[] = array(
			'label' => $document->title(),
			'url'   => '',
		);

		return $items;
	}

	/**
	 * A crumb for the document's version, when it belongs to a real,
	 * non-default version group — omitted entirely for unversioned content
	 * or content in the default version, so a site with no versions
	 * configured sees no change to its breadcrumb at all.
	 *
	 * @return array{label: string, url: string}|null
	 */
	private function version_crumb( Document $document ): ?array {
		if ( '' === $document->version_group() ) {
			return null;
		}

		$version = $this->versions->find_by_slug( $document->version_group() );

		if ( null === $version ) {
			return null;
		}

		$default = $this->versions->default_version();

		if ( null !== $default && $default->slug() === $version->slug() ) {
			return null;
		}

		return array(
			'label' => $version->label(),
			'url'   => '',
		);
	}

	/**
	 * A crumb for the document's first assigned category, when it has one.
	 *
	 * @return array{label: string, url: string}|null
	 */
	private function category_crumb( Document $document ): ?array {
		$category_ids = $document->category_ids();

		if ( array() === $category_ids ) {
			return null;
		}

		$category = $this->categories->find( $category_ids[0] );

		if ( null === $category ) {
			return null;
		}

		$link = get_term_link( $category->id() );

		return array(
			'label' => $category->name(),
			'url'   => is_string( $link ) ? $link : '',
		);
	}
}
