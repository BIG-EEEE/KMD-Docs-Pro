<?php
/**
 * Optimization recommendation service.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services\Maintenance;

use KMD\DocsPro\Database\Schema;
use KMD\DocsPro\Services\Options;
use KMD\DocsPro\Services\SearchMaintenanceService;

/**
 * Turns raw environment/index/database signals into actionable, plain-English
 * recommendations for the System Health dashboard (ROADMAP.md M9
 * "Provide actionable recommendations rather than raw values") — every other
 * M9 service reports numbers; this is the one place that decides what a
 * number *means* for an installation of a given size.
 */
final class OptimizationService {

	/**
	 * Above this many documents, an installation is squarely in the
	 * "enterprise" range the brief targets, and recommendations get more
	 * insistent (`critical` rather than `recommended`).
	 */
	private const LARGE_LIBRARY_THRESHOLD = 5000;

	private DatabaseMaintenanceService $maintenance;

	private SearchMaintenanceService $search;

	private Options $options;

	public function __construct( DatabaseMaintenanceService $maintenance, SearchMaintenanceService $search, Options $options ) {
		$this->maintenance = $maintenance;
		$this->search      = $search;
		$this->options     = $options;
	}

	/**
	 * @return list<array{level: 'info'|'recommended'|'critical', message: string}>
	 */
	public function recommendations(): array {
		$recommendations  = array();
		$document_count   = $this->document_count();
		$is_large_library = $document_count >= self::LARGE_LIBRARY_THRESHOLD;

		if ( ! wp_using_ext_object_cache() && $is_large_library ) {
			$recommendations[] = array(
				'level'   => 'critical',
				'message' => __( 'No persistent object cache detected. A library this size should run behind Redis or Memcached so cached document trees, sidebars, and rendered pages survive between requests.', 'kmd-docs-pro' ),
			);
		} elseif ( ! wp_using_ext_object_cache() ) {
			$recommendations[] = array(
				'level'   => 'info',
				'message' => __( 'No persistent object cache detected — caching still works per-request, but a Redis/Memcached backend would let cached content survive across requests.', 'kmd-docs-pro' ),
			);
		}

		if ( ! $this->opcache_enabled() ) {
			$recommendations[] = array(
				'level'   => $is_large_library ? 'critical' : 'recommended',
				'message' => __( 'PHP OPcache is not enabled. Enabling it significantly reduces PHP execution time on every request.', 'kmd-docs-pro' ),
			);
		}

		$preview = $this->maintenance->preview();

		if ( $preview['orphaned_search_rows'] > 0 ) {
			$recommendations[] = array(
				'level'   => 'recommended',
				'message' => sprintf(
					/* translators: %d: number of orphaned search index rows. */
					__( '%d orphaned search index row(s) found. Run database cleanup to remove them.', 'kmd-docs-pro' ),
					$preview['orphaned_search_rows']
				),
			);
		}

		if ( $preview['orphaned_redirects'] > 0 ) {
			$recommendations[] = array(
				'level'   => 'info',
				'message' => sprintf(
					/* translators: %d: number of orphaned redirects. */
					__( '%d redirect(s) point at deleted documents. Run database cleanup to remove them.', 'kmd-docs-pro' ),
					$preview['orphaned_redirects']
				),
			);
		}

		$search_stats = $this->search->stats();

		if ( $search_stats['stale_count'] > 0 ) {
			$recommendations[] = array(
				'level'   => 'recommended',
				'message' => sprintf(
					/* translators: %d: number of stale search index entries. */
					__( '%d document(s) have changed since they were last indexed. Search results may be out of date until they reindex.', 'kmd-docs-pro' ),
					$search_stats['stale_count']
				),
			);
		}

		if ( ! $this->hierarchy_cache_enabled() && $is_large_library ) {
			$recommendations[] = array(
				'level'   => 'critical',
				'message' => __( 'The document tree cache is disabled. With a library this size, every sidebar/navigation render rebuilds the full tree from the database — re-enable caching in Performance settings.', 'kmd-docs-pro' ),
			);
		}

		if ( array() === $recommendations ) {
			$recommendations[] = array(
				'level'   => 'info',
				'message' => __( 'No optimization issues detected.', 'kmd-docs-pro' ),
			);
		}

		return $recommendations;
	}

	private function document_count(): int {
		$counts = wp_count_posts( Schema::POST_TYPE );
		$total  = 0;

		foreach ( array( 'publish', 'draft', 'pending', 'private', 'future' ) as $status ) {
			$total += (int) ( $counts->{$status} ?? 0 );
		}

		return $total;
	}

	private function opcache_enabled(): bool {
		if ( ! function_exists( 'opcache_get_status' ) || ! ini_get( 'opcache.enable' ) ) {
			return false;
		}

		$status = opcache_get_status( false );

		return is_array( $status ) && ! empty( $status['opcache_enabled'] );
	}

	private function hierarchy_cache_enabled(): bool {
		$stored = $this->options->get( 'settings', array() );

		return ! is_array( $stored ) || ! array_key_exists( 'hierarchy_cache_enabled', $stored )
			|| (bool) $stored['hierarchy_cache_enabled'];
	}
}
