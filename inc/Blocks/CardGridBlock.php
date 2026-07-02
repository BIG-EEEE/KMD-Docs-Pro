<?php
/**
 * Card Grid block.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Blocks;

use KMD\DocsPro\Services\RenderingService;
use KMD\DocsPro\Support\Paths;
use WP_Block;

/**
 * `kmd-docs-pro/card-grid` — the block equivalent of `[kmd_cards]`
 * (COMPONENT_LIBRARY.md #17). An InnerBlocks parent restricted to
 * {@see CardBlock} children (enforced by `block.json`'s `allowedBlocks`
 * equivalent — see `blocks/card-grid/block.json`'s template lock/allowed
 * children — so the editor only ever lets an author drop Card blocks in,
 * matching the shortcode's implicit `[kmd_card]`-only contract).
 */
final class CardGridBlock extends AbstractBlock {

	protected const SLUG = 'card-grid';

	/**
	 * @var list<int>
	 */
	private const COLUMNS = array( 2, 3, 4 );

	private RenderingService $renderer;

	public function __construct( Paths $paths, RenderingService $renderer ) {
		parent::__construct( $paths );

		$this->renderer = $renderer;
	}

	/**
	 * {@inheritDoc}
	 */
	public function render( array $attributes, string $content, WP_Block $block ): string {
		$columns = (int) ( $attributes['columns'] ?? 3 );

		return $this->renderer->render_component(
			'cards',
			array(
				'columns' => in_array( $columns, self::COLUMNS, true ) ? $columns : 3,
				'content' => $content,
			)
		);
	}
}
