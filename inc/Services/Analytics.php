<?php
/**
 * Analytics foundation.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services;

use KMD\DocsPro\Models\DocCategory;
use KMD\DocsPro\Repositories\CategoryRepository;

/**
 * The "Analytics Foundation" the M6 brief asks for: a real architecture
 * (filters an integration can hook into) with honest empty states for the
 * metrics no view/search-failure tracker exists to populate yet — the
 * brief's own words: "Use placeholder architecture where real tracking is
 * not yet implemented." This is not a stub; every method here is complete
 * and correct, it simply has nothing to return until a future milestone
 * (or a third-party integration) adds a real tracking backend and hooks
 * the corresponding filter.
 *
 * {@see self::popular_categories()} is the one metric answered with real
 * data today — WordPress core already counts published posts per term, no
 * tracking backend needed.
 */
final class Analytics {

	private CategoryRepository $categories;

	public function __construct( CategoryRepository $categories ) {
		$this->categories = $categories;
	}

	/**
	 * Whether anything has hooked the view-tracking filter — lets the
	 * Dashboard render either real data or an honest "not tracked yet"
	 * empty state instead of a misleading zero.
	 */
	public function has_view_tracking(): bool {
		return has_filter( 'kmd_docs_pro/analytics/most_viewed' );
	}

	/**
	 * Most-viewed documents, if a tracking integration supplies them.
	 *
	 * @return list<array{id: int, title: string, views: int, url: string}>
	 */
	public function most_viewed( int $limit = 5 ): array {
		/**
		 * Filters the most-viewed documents shown on the Dashboard.
		 *
		 * No view-tracking backend ships with the plugin itself (see
		 * KNOWN_LIMITATIONS.md) — an analytics integration supplies this list.
		 *
		 * @param list<array{id: int, title: string, views: int, url: string}> $items Empty until a tracker is hooked.
		 * @param int                                                          $limit Requested maximum count.
		 */
		return array_slice( (array) apply_filters( 'kmd_docs_pro/analytics/most_viewed', array(), $limit ), 0, $limit );
	}

	/**
	 * Whether anything has hooked the search-count tracking filters.
	 */
	public function has_search_tracking(): bool {
		return has_filter( 'kmd_docs_pro/analytics/searches_today' );
	}

	/**
	 * Number of searches performed today, if a tracking integration supplies it.
	 */
	public function searches_today(): ?int {
		/**
		 * Filters today's search count shown on the Dashboard.
		 *
		 * @param int|null $count Null until a tracker is hooked.
		 */
		$count = apply_filters( 'kmd_docs_pro/analytics/searches_today', null );

		return is_int( $count ) ? $count : null;
	}

	/**
	 * Number of searches that returned zero results today, if a tracking
	 * integration supplies it.
	 */
	public function failed_searches_today(): ?int {
		/**
		 * Filters today's zero-result search count shown on the Dashboard.
		 *
		 * @param int|null $count Null until a tracker is hooked.
		 */
		$count = apply_filters( 'kmd_docs_pro/analytics/failed_searches_today', null );

		return is_int( $count ) ? $count : null;
	}

	/**
	 * The most-populated categories — real data, from WordPress core's own
	 * per-term published-post counts.
	 *
	 * @return list<DocCategory>
	 */
	public function popular_categories( int $limit = 5 ): array {
		$categories = $this->categories->all( array( 'hide_empty' => true ) );

		usort( $categories, static fn ( DocCategory $a, DocCategory $b ): int => $b->count() <=> $a->count() );

		return array_slice( $categories, 0, $limit );
	}
}
