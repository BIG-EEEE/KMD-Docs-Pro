<?php
/**
 * Badge block.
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
 * `kmd-docs-pro/badge` — the block equivalent of `[kmd_badge]`
 * (COMPONENT_LIBRARY.md #21). A leaf block: no InnerBlocks, `label` is a
 * plain-text attribute (the shortcode strips tags from its enclosed content
 * into the same shape via `wp_strip_all_tags()`, so both surfaces end up
 * with an identical plain-string label).
 */
final class BadgeBlock extends AbstractBlock {

	protected const SLUG = 'badge';

	/**
	 * @var list<string>
	 */
	private const TYPES = array( 'default', 'new', 'beta', 'deprecated', 'success', 'warning', 'danger' );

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
		$type = (string) ( $attributes['type'] ?? 'default' );

		return $this->renderer->render_component(
			'badge',
			array(
				'type'  => in_array( $type, self::TYPES, true ) ? $type : 'default',
				'label' => $this->sanitizer->text( wp_strip_all_tags( (string) ( $attributes['label'] ?? '' ) ) ),
			)
		);
	}
}
