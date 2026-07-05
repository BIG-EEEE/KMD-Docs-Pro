<?php
/**
 * Table Row block.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Blocks;

use KMD\DocsPro\Services\RenderingService;
use KMD\DocsPro\Support\Paths;
use WP_Block;

/**
 * `kmd-docs-pro/table-row` — the block equivalent of `[kmd_table_row]`. Only
 * ever meaningful inside a {@see TableBlock} (enforced by `block.json`'s
 * `parent`); an InnerBlocks parent restricted to {@see TableCellBlock}
 * children.
 */
final class TableRowBlock extends AbstractBlock {

	protected const SLUG = 'table-row';

	private RenderingService $renderer;

	public function __construct( Paths $paths, RenderingService $renderer ) {
		parent::__construct( $paths );

		$this->renderer = $renderer;
	}

	/**
	 * {@inheritDoc}
	 */
	public function render( array $attributes, string $content, WP_Block $block ): string {
		return $this->renderer->render_component( 'table-row', array( 'content' => $content ) );
	}
}
