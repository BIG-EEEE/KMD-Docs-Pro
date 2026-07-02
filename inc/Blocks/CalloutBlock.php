<?php
/**
 * Callout block.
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
 * `kmd-docs-pro/callout` — the block equivalent of `[kmd_callout]`
 * (COMPONENT_LIBRARY.md #6). Renders through the exact same
 * `templates/partials/components/callout.php` partial the shortcode uses;
 * `type`/`title` are plain attributes, the body is InnerBlocks content so
 * authors can nest any block (paragraphs, lists, even other KMD blocks)
 * inside a callout, matching the shortcode's `do_shortcode($content)`
 * flexibility.
 */
final class CalloutBlock extends AbstractBlock {

	protected const SLUG = 'callout';

	/**
	 * @var list<string>
	 */
	private const TYPES = array( 'info', 'success', 'warning', 'danger', 'note', 'tip' );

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
		$type = (string) ( $attributes['type'] ?? 'info' );

		return $this->renderer->render_component(
			'callout',
			array(
				'type'    => in_array( $type, self::TYPES, true ) ? $type : 'info',
				'title'   => $this->sanitizer->text( $attributes['title'] ?? '' ),
				'content' => $content,
			)
		);
	}
}
