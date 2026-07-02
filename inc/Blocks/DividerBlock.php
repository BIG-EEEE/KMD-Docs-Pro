<?php
/**
 * Divider block.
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
 * `kmd-docs-pro/divider` — a styled `<hr>`. Block-first (no shortcode
 * predates it), but `[kmd_divider]` was added alongside it for authoring-
 * surface parity, sharing this exact partial (see
 * `Services\ShortcodeService::render_divider()`).
 */
final class DividerBlock extends AbstractBlock {

	protected const SLUG = 'divider';

	/**
	 * @var list<string>
	 */
	private const STYLES = array( 'solid', 'dashed', 'dotted' );

	/**
	 * @var list<string>
	 */
	private const SPACINGS = array( 'sm', 'md', 'lg' );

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
		$style   = $this->sanitizer->key( $attributes['style'] ?? 'solid' );
		$spacing = $this->sanitizer->key( $attributes['spacing'] ?? 'md' );

		return $this->renderer->render_component(
			'divider',
			array(
				'style'   => in_array( $style, self::STYLES, true ) ? $style : 'solid',
				'spacing' => in_array( $spacing, self::SPACINGS, true ) ? $spacing : 'md',
			)
		);
	}
}
