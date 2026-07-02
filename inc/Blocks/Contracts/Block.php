<?php
/**
 * Block contract.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Blocks\Contracts;

use WP_Block;

/**
 * A single Gutenberg block registered under the `kmd-docs-pro/*` namespace.
 *
 * Every block is a **dynamic block**: its `block.json` declares attributes
 * and editor/frontend asset handles only, `save()` (in the editor bundle)
 * persists either nothing (leaf blocks) or `<InnerBlocks.Content />` (parent
 * blocks), and {@see self::render()} is the single source of truth for the
 * block's HTML on both the frontend AND the block-editor's server-side
 * preview. Blocks never duplicate the markup already defined in
 * `templates/partials/components/*.php` — they render through the exact
 * same {@see \KMD\DocsPro\Services\RenderingService::render_component()}
 * partials the M3 shortcodes use (AI_MEMORY.md D-024/D-026), so a document
 * looks and behaves identically regardless of which authoring surface wrote
 * it.
 */
interface Block {

	/**
	 * The block's registered name, e.g. `kmd-docs-pro/callout`.
	 */
	public function name(): string;

	/**
	 * Absolute path to the directory containing this block's `block.json`.
	 */
	public function metadata_path(): string;

	/**
	 * Render the block for both the frontend and the editor's server-side
	 * preview — WordPress's standard `render_callback` signature.
	 *
	 * @param array<string, mixed> $attributes Block attributes (already validated/sanitized
	 *                                          against `block.json`'s schema by WordPress core).
	 * @param string                $content    Rendered inner-block HTML (empty for leaf blocks).
	 * @param WP_Block               $block      The full block instance (parsed attributes, inner blocks, context).
	 */
	public function render( array $attributes, string $content, WP_Block $block ): string;
}
