<?php
/**
 * Tabs block.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Blocks;

use KMD\DocsPro\Services\RenderingService;
use KMD\DocsPro\Support\Paths;
use WP_Block;

/**
 * `kmd-docs-pro/tabs` — the block equivalent of `[kmd_tabs]`
 * (COMPONENT_LIBRARY.md #15). An InnerBlocks parent restricted to
 * {@see TabBlock} children. Server-renders as plain stacked sections
 * (readable without JS), the same progressive-enhancement contract the
 * shortcode uses — `assets/ts/frontend/tabs.ts` builds the ARIA tablist at
 * runtime regardless of which authoring surface produced the markup.
 */
final class TabsBlock extends AbstractBlock {

	protected const SLUG = 'tabs';

	private RenderingService $renderer;

	public function __construct( Paths $paths, RenderingService $renderer ) {
		parent::__construct( $paths );

		$this->renderer = $renderer;
	}

	/**
	 * {@inheritDoc}
	 */
	public function render( array $attributes, string $content, WP_Block $block ): string {
		return $this->renderer->render_component(
			'tabs',
			array(
				'group_id' => 'kmd-tabs-' . wp_unique_id(),
				'content'  => $content,
			)
		);
	}
}
