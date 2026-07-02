<?php
/**
 * Block comment builder.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Blocks;

/**
 * Builds WordPress block-comment-delimited markup strings (`<!-- wp:name
 * {...} -->...<!-- /wp:name -->`) — the exact serialization format
 * `post_content` stores for the block editor.
 *
 * Shared by {@see \KMD\DocsPro\Services\ShortcodeMigrator} (converts
 * existing shortcode text into this format) and
 * {@see DocumentationPatterns} (builds block patterns from scratch), so the
 * comment-delimiter format is defined in exactly one place rather than
 * duplicated across both (CODING_STANDARDS.md: "no duplicated logic").
 */
final class BlockCommentBuilder {

	/**
	 * A self-closing block comment for a leaf block with no InnerBlocks content.
	 *
	 * @param array<string, mixed> $attrs Block attributes.
	 */
	public function self_closing( string $block_name, array $attrs = array() ): string {
		return sprintf( '<!-- wp:%s%s /-->', $block_name, $this->encoded_attrs( $attrs ) );
	}

	/**
	 * A paired open/content/close block comment for a block with InnerBlocks content.
	 *
	 * @param array<string, mixed> $attrs Block attributes.
	 */
	public function paired( string $block_name, array $attrs, string $inner_html ): string {
		return sprintf(
			"<!-- wp:%1\$s%2\$s -->\n%3\$s\n<!-- /wp:%1\$s -->",
			$block_name,
			$this->encoded_attrs( $attrs ),
			$inner_html
		);
	}

	/**
	 * JSON-encode a block's attributes for its comment delimiter, or '' when empty.
	 *
	 * @param array<string, mixed> $attrs Block attributes.
	 */
	private function encoded_attrs( array $attrs ): string {
		if ( array() === $attrs ) {
			return '';
		}

		$json = wp_json_encode( $attrs );

		return false !== $json ? ' ' . $json : '';
	}
}
