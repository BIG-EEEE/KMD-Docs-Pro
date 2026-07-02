<?php
/**
 * Card block.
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
 * `kmd-docs-pro/card` — the block equivalent of `[kmd_card]`
 * (COMPONENT_LIBRARY.md #17). Usable standalone or nested inside a Card
 * Grid ({@see CardGridBlock}); `title`/`icon`/`url` are attributes, the
 * description is InnerBlocks content.
 */
final class CardBlock extends AbstractBlock {

	protected const SLUG = 'card';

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
			'card',
			array(
				'title'   => $this->sanitizer->text( $attributes['title'] ?? '' ),
				'icon'    => $this->sanitizer->text( $attributes['icon'] ?? '' ),
				'url'     => $this->sanitizer->url( $attributes['url'] ?? '' ),
				'content' => trim( $content ),
			)
		);
	}
}
