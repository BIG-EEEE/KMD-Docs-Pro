<?php
/**
 * Code Group block.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Blocks;

use KMD\DocsPro\Services\RenderingService;
use KMD\DocsPro\Support\Paths;
use WP_Block;

/**
 * `kmd-docs-pro/code-group` — the block equivalent of `[kmd_codegroup]`
 * (COMPONENT_LIBRARY.md #14). An InnerBlocks parent restricted to
 * {@see CodeBlock} children — {@see CodeBlock} is reused directly as the
 * child block rather than a separate "code group item" block, since a Code
 * Group is structurally nothing but multiple Code blocks with their
 * individual toolbars hidden by CSS (`.kmd-codegroup .kmd-code__toolbar`)
 * in favor of one shared tab strip.
 */
final class CodeGroupBlock extends AbstractBlock {

	protected const SLUG = 'code-group';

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
			'codegroup',
			array(
				'group_id' => 'kmd-codegroup-' . wp_unique_id(),
				'content'  => $content,
			)
		);
	}
}
