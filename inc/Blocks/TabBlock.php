<?php
/**
 * Tab block.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Blocks;

use KMD\DocsPro\Services\RenderingService;
use KMD\DocsPro\Support\Paths;
use KMD\DocsPro\Support\Sanitizer;
use WP_Block;

/**
 * `kmd-docs-pro/tab` — the block equivalent of `[kmd_tab]`. `title` is an
 * attribute, the body is InnerBlocks content.
 */
final class TabBlock extends AbstractBlock {

	protected const SLUG = 'tab';

	private RenderingService $renderer;

	private Sanitizer $sanitizer;

	public function __construct( Paths $paths, RenderingService $renderer, Sanitizer $sanitizer ) {
		parent::__construct( $paths );

		$this->renderer  = $renderer;
		$this->sanitizer = $sanitizer;
	}

	/**
	 * {@inheritDoc}
	 */
	public function render( array $attributes, string $content, WP_Block $block ): string {
		return $this->renderer->render_component(
			'tab',
			array(
				'tab_id'  => 'kmd-tab-' . wp_unique_id(),
				'title'   => $this->sanitizer->text( $attributes['title'] ?? '' ),
				'content' => $content,
			)
		);
	}
}
