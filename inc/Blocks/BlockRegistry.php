<?php
/**
 * Block registry.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Blocks;

use KMD\DocsPro\Blocks\Contracts\Block;

/**
 * Holds every registered {@see Block} and registers them with WordPress
 * core's own block-type registry (`register_block_type()`).
 *
 * A plain domain object, not a WordPress-hook-aware class — kept separate
 * from {@see \KMD\DocsPro\Core\Providers\BlocksProvider} the same way every
 * other "registry"-shaped concept in this codebase is (e.g.
 * {@see \KMD\DocsPro\Database\Migrator} owns "what migrations exist and how
 * to run them", a provider only decides *when*). This is also the seam the
 * `kmd_docs_pro/blocks/register` filter (HOOKS_REFERENCE.md) hangs off of,
 * so an integration can add its own {@see Block} instances without touching
 * this file.
 */
final class BlockRegistry {

	/**
	 * @var array<string, Block>
	 */
	private array $blocks = array();

	/**
	 * Add a block to the registry, keyed by its name so re-adding the same
	 * block (e.g. a filter callback that runs twice) never double-registers.
	 */
	public function add( Block $block ): void {
		$this->blocks[ $block->name() ] = $block;
	}

	/**
	 * Every registered block, insertion order.
	 *
	 * @return list<Block>
	 */
	public function all(): array {
		return array_values( $this->blocks );
	}

	/**
	 * Register every block with WordPress core (`init` hook — the standard
	 * timing `register_block_type()` documents).
	 */
	public function register_all(): void {
		foreach ( $this->blocks as $block ) {
			register_block_type(
				$block->metadata_path(),
				array(
					'render_callback' => array( $block, 'render' ),
				)
			);
		}
	}
}
