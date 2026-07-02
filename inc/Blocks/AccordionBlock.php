<?php
/**
 * Accordion block.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Blocks;

use KMD\DocsPro\Services\RenderingService;
use KMD\DocsPro\Support\Paths;
use WP_Block;

/**
 * `kmd-docs-pro/accordion` — the block equivalent of `[kmd_accordion]`
 * (COMPONENT_LIBRARY.md #9). An InnerBlocks parent restricted to
 * {@see AccordionItemBlock} children. Renders through the same
 * zero-JS `<details>/<summary>` partial the shortcode uses.
 */
final class AccordionBlock extends AbstractBlock {

	protected const SLUG = 'accordion';

	private RenderingService $renderer;

	public function __construct( Paths $paths, RenderingService $renderer ) {
		parent::__construct( $paths );

		$this->renderer = $renderer;
	}

	/**
	 * {@inheritDoc}
	 */
	public function render( array $attributes, string $content, WP_Block $block ): string {
		return $this->renderer->render_component( 'accordion', array( 'content' => $content ) );
	}
}
