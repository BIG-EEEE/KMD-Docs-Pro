<?php
/**
 * Table Cell block.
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
 * `kmd-docs-pro/table-cell` — the block equivalent of `[kmd_table_cell]`.
 * `align` is an attribute, the cell body is InnerBlocks content. Only ever
 * meaningful inside a {@see TableRowBlock} (enforced by `block.json`'s
 * `parent`).
 */
final class TableCellBlock extends AbstractBlock {

	protected const SLUG = 'table-cell';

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
			'table-cell',
			array(
				'align'   => $this->sanitizer->select( $attributes['align'] ?? 'left', array( 'left', 'center', 'right' ), 'left' ),
				'content' => $content,
			)
		);
	}
}
