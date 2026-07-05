<?php
/**
 * Button block.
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
 * `kmd-docs-pro/button` — the block equivalent of `[kmd_button]`. A simple
 * leaf block (no InnerBlocks, matching {@see DividerBlock}'s shape) — the
 * label is edited via `RichText` in the editor, everything else is a plain
 * attribute.
 */
final class ButtonBlock extends AbstractBlock {

	protected const SLUG = 'button';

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
			'button',
			array(
				'url'     => $this->sanitizer->url( $attributes['url'] ?? '' ),
				'label'   => $this->sanitizer->text( wp_strip_all_tags( (string) ( $attributes['label'] ?? '' ) ) ),
				'variant' => $this->sanitizer->select( $attributes['variant'] ?? 'primary', array( 'primary', 'secondary', 'ghost' ), 'primary' ),
				'size'    => $this->sanitizer->select( $attributes['size'] ?? 'md', array( 'sm', 'md' ), 'md' ),
				'icon'    => $this->sanitizer->text( $attributes['icon'] ?? '' ),
				'target'  => $this->sanitizer->bool( $attributes['target'] ?? false ),
			)
		);
	}
}
