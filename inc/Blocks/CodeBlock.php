<?php
/**
 * Code block.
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
 * `kmd-docs-pro/code` — the block equivalent of `[kmd_code]`
 * (COMPONENT_LIBRARY.md #13). A leaf block (no InnerBlocks — `code` is a
 * plain-text attribute, edited in the block editor with a code-oriented
 * plain-text control, never RichText, so authors can't accidentally leave
 * bold/italic formatting marks inside their code). Renders through the same
 * `code.php` partial as the shortcode, including the M5 line-highlighting
 * and wrap-toggle additions (see `Support\Sanitizer::line_range()`).
 * Usable standalone or nested inside a Code Group ({@see CodeGroupBlock}).
 */
final class CodeBlock extends AbstractBlock {

	protected const SLUG = 'code';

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
			'code',
			array(
				'code_id'           => 'kmd-code-' . wp_unique_id(),
				'lang'              => sanitize_key( (string) ( $attributes['lang'] ?? 'text' ) ),
				'label'             => $this->sanitizer->text( $attributes['label'] ?? '' ),
				// Deliberately NOT run through Sanitizer::text()/textarea(): both call WordPress core
				// sanitizers that strip anything resembling an HTML tag, which would silently mangle
				// real code samples containing `<`, `>`, or angle-bracket syntax (`<div>`, `<?php`,
				// `Array<string>`). Verbatim code text is safe here because `code.php` only ever
				// outputs it through `esc_html()` — exactly the same contract the `[kmd_code]`
				// shortcode's `unwrap_code()` already relies on (see ShortcodeService::render_code()).
				'code'              => (string) ( $attributes['code'] ?? '' ),
				'show_line_numbers' => (bool) ( $attributes['showLineNumbers'] ?? true ),
				'highlight_lines'   => $this->sanitizer->line_range( $attributes['highlightLines'] ?? '' ),
				'wrap'              => (bool) ( $attributes['wrap'] ?? false ),
			)
		);
	}
}
