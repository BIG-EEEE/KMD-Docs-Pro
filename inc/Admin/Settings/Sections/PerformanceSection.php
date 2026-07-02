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
 * Tunes the caching/batching knobs that already exist rather than adding a
 * new caching layer — {@see \KMD\DocsPro\Services\SearchService}'s result
 * cache TTL, whether {@see \KMD\DocsPro\Services\HierarchyManager} caches
 * the document tree at all (useful to disable while debugging), and
 * {@see \KMD\DocsPro\Services\SearchIndexer}'s reindex batch size.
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
		);
	}
}
