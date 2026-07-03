<?php
/**
 * Performance settings section.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Admin\Settings\Sections;

use KMD\DocsPro\Admin\Settings\AbstractSettingsSection;

/**
 * Tunes every caching/batching/background-processing knob the plugin
 * exposes (ROADMAP.md M9 "Performance Settings"): the pre-existing
 * {@see \KMD\DocsPro\Services\SearchService} result-cache TTL, document-tree
 * caching, and reindex batch size (M6), plus the M9 enterprise-scale
 * additions — full-page render caching
 * ({@see \KMD\DocsPro\Services\Caching\RenderCache}), background/queued
 * indexing and job-batch size
 * ({@see \KMD\DocsPro\Services\Queue\BackgroundProcessor}), automatic daily
 * maintenance ({@see \KMD\DocsPro\Core\Providers\MaintenanceProvider}), and
 * developer query-timing instrumentation
 * ({@see \KMD\DocsPro\Services\Maintenance\QueryProfiler}).
 */
final class PerformanceSection extends AbstractSettingsSection {

	public function slug(): string {
		return 'performance';
	}

	public function label(): string {
		return __( 'Performance', 'kmd-docs-pro' );
	}

	public function icon(): string {
		return 'gauge';
	}

	public function description(): string {
		return __( 'Caching and batching for search and the document tree.', 'kmd-docs-pro' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function fields(): array {
		return array(
			'search_cache_ttl'        => array(
				'type'    => 'int',
				'label'   => __( 'Search result cache (seconds)', 'kmd-docs-pro' ),
				'default' => 60,
				'min'     => 10,
				'max'     => 600,
			),
			'hierarchy_cache_enabled' => array(
				'type'        => 'bool',
				'label'       => __( 'Cache the document tree', 'kmd-docs-pro' ),
				'description' => __( 'Disable only for debugging — every site should normally leave this on.', 'kmd-docs-pro' ),
				'default'     => true,
			),
			'reindex_batch_size'      => array(
				'type'        => 'int',
				'label'       => __( 'Reindex batch size', 'kmd-docs-pro' ),
				'description' => __( 'Documents processed per page during a full search reindex.', 'kmd-docs-pro' ),
				'default'     => 100,
				'min'         => 50,
				'max'         => 500,
			),
			'render_cache_enabled'             => array(
				'type'        => 'bool',
				'label'       => __( 'Cache rendered pages', 'kmd-docs-pro' ),
				'description' => __( 'Caches the complete rendered HTML of each document/archive page for anonymous visitors. Never applies to signed-in users who can see drafts.', 'kmd-docs-pro' ),
				'default'     => true,
			),
			'render_cache_ttl'                 => array(
				'type'        => 'int',
				'label'       => __( 'Rendered page cache (seconds)', 'kmd-docs-pro' ),
				'default'     => 300,
				'min'         => 60,
				'max'         => 3600,
			),
			'background_indexing_enabled'      => array(
				'type'        => 'bool',
				'label'       => __( 'Queue search indexing in the background', 'kmd-docs-pro' ),
				'description' => __( 'Indexes a saved document on the next job-queue tick instead of during the save request itself. Turn off to index inline (useful when WP-Cron is unreliable on this host).', 'kmd-docs-pro' ),
				'default'     => true,
			),
			'background_processing_batch_size' => array(
				'type'        => 'int',
				'label'       => __( 'Background jobs per queue tick', 'kmd-docs-pro' ),
				'description' => __( 'How many queued jobs (indexing, cache warming, maintenance) run per WP-Cron tick, roughly once a minute.', 'kmd-docs-pro' ),
				'default'     => 20,
				'min'         => 5,
				'max'         => 100,
			),
			'automatic_maintenance_enabled'    => array(
				'type'        => 'bool',
				'label'       => __( 'Run daily automatic maintenance', 'kmd-docs-pro' ),
				'description' => __( 'Once a day: cleans up orphaned search/redirect rows and expired transients, and repairs any stale search index entries.', 'kmd-docs-pro' ),
				'default'     => true,
			),
			'debug_profiling_enabled'          => array(
				'type'        => 'bool',
				'label'       => __( 'Enable query/render profiling', 'kmd-docs-pro' ),
				'description' => __( 'Surfaces query counts/timings on the System Health page when WordPress\'s own SAVEQUERIES constant is also enabled. Adds overhead — leave off in normal production use.', 'kmd-docs-pro' ),
				'default'     => false,
			),
		);
	}
}
