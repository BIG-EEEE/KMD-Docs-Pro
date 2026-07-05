<?php
/**
 * Table block.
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
 * `kmd-docs-pro/table` — the block equivalent of `[kmd_table]`. An
 * InnerBlocks parent restricted to {@see TableRowBlock} children; the header
 * labels, caption, and striped/sticky-header toggles are attributes.
 */
final class TableBlock extends AbstractBlock {

	protected const SLUG = 'table';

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
		$headers = is_array( $attributes['headers'] ?? null ) ? $attributes['headers'] : array();
		$headers = array_filter(
			array_map( array( $this->sanitizer, 'text' ), $headers ),
			static fn ( string $label ): bool => '' !== $label
		);

		return $this->renderer->render_component(
			'table',
			array(
				'headers'       => array_values( $headers ),
				'caption'       => $this->sanitizer->text( $attributes['caption'] ?? '' ),
				'striped'       => $this->sanitizer->bool( $attributes['striped'] ?? true ),
				'sticky_header' => $this->sanitizer->bool( $attributes['stickyHeader'] ?? true ),
				'content'       => $content,
			)
		);
	}
}
