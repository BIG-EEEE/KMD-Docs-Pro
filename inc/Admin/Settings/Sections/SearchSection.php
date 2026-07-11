<?php
/**
 * Search settings section.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Admin\Settings\Sections;

use KMD\DocsPro\Admin\Settings\AbstractSettingsSection;

/**
 * Tunes the M4 search engine's runtime behavior: debounce, history, result
 * count, and highlighting. Every field here is read directly by
 * {@see \KMD\DocsPro\Services\SearchService} (result count, history,
 * highlighting) or the search modal's bootstrap data (debounce) — no
 * separate "foundation" fields in this section.
 */
final class SearchSection extends AbstractSettingsSection {

	public function slug(): string {
		return 'search';
	}

	public function label(): string {
		return __( 'Search', 'kmd-docs-pro' );
	}

	public function icon(): string {
		return 'search';
	}

	public function description(): string {
		return __( 'Debounce, history, result count, and highlighting for the search modal.', 'kmd-docs-pro' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function fields(): array {
		return array(
			'search_enabled'         => array(
				'type'        => 'bool',
				'label'       => __( 'Enable search', 'kmd-docs-pro' ),
				'description' => __( 'Turns off the search modal and its REST routes entirely. The index keeps building in the background, so re-enabling search later needs no rebuild.', 'kmd-docs-pro' ),
				'default'     => true,
			),
			'search_debounce_ms'     => array(
				'type'        => 'int',
				'label'       => __( 'Search debounce (ms)', 'kmd-docs-pro' ),
				'description' => __( 'How long to wait after typing stops before querying.', 'kmd-docs-pro' ),
				'default'     => 250,
				'min'         => 100,
				'max'         => 1000,
			),
			'search_history_enabled' => array(
				'type'        => 'bool',
				'label'       => __( 'Remember recent searches', 'kmd-docs-pro' ),
				'description' => __( 'Applies to both the signed-in server-side history and the visitor-local recent list.', 'kmd-docs-pro' ),
				'default'     => true,
			),
			'search_result_count'    => array(
				'type'    => 'int',
				'label'   => __( 'Results per search', 'kmd-docs-pro' ),
				'default' => 10,
				'min'     => 3,
				'max'     => 20,
			),
			'search_highlighting'    => array(
				'type'    => 'bool',
				'label'   => __( 'Highlight matched terms in results', 'kmd-docs-pro' ),
				'default' => true,
			),
		);
	}
}
