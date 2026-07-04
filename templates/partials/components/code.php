<?php
/**
 * Standalone code block (COMPONENT_LIBRARY.md #7): syntax container + copy
 * button + optional filename/lang label + line numbers + highlighted lines
 * + a wrap toggle.
 *
 * Line numbers are a separate sibling `<span>` list (one empty span per
 * line), not spans wrapped around each line of code — `assets/ts/frontend/highlight.ts`
 * (Prism) replaces the `<code>` element's inner markup with its own token
 * spans, which would otherwise destroy any per-line wrapper we rendered
 * server-side. Highlighted lines (M5) use the exact same technique: a third
 * sibling list of one empty span per line, positioned as a full-width
 * background layer behind the code text via CSS Grid — this needs no
 * JavaScript and survives Prism's markup replacement for the same reason
 * the line-number gutter does.
 *
 * @var string      $code_id        Unique id for this block.
 * @var string      $lang           Language slug (Prism grammar name), e.g. `js`, `php`, `bash`.
 * @var string      $label          Optional filename/label shown above the code.
 * @var string      $code           Verbatim code text (not HTML).
 * @var bool        $show_line_numbers Whether to render the line-number gutter (default true).
 * @var list<int>   $highlight_lines   1-indexed line numbers to highlight (default empty).
 * @var bool        $wrap              Whether long lines wrap instead of horizontally scrolling (default false).
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

use KMD\DocsPro\Support\Icon;

$kmd_lines           = '' === $code ? array( '' ) : explode( "\n", $code );
$kmd_highlight_lines = array_flip( $highlight_lines );
?>
<div class="kmd-code" id="<?php echo esc_attr( $code_id ); ?>" data-kmd-component="code" data-kmd-tab-title="<?php echo esc_attr( '' !== $label ? $label : strtoupper( $lang ) ); ?>"<?php echo $wrap ? ' data-kmd-code-wrap="true"' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static string literal gated by a bool. ?>>
	<div class="kmd-code__toolbar">
		<?php if ( '' !== $label ) : ?>
			<span class="kmd-code__label"><?php echo esc_html( $label ); ?></span>
		<?php endif; ?>
		<span class="kmd-code__lang"><?php echo esc_html( $lang ); ?></span>
		<button type="button" class="kmd-code__copy" data-kmd-copy-target="<?php echo esc_attr( $code_id ); ?>" aria-label="<?php esc_attr_e( 'Copy code', 'kmd-docs-pro' ); ?>">
			<?php echo Icon::render( 'copy', array( 'size' => 16 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static. ?>
			<span class="kmd-code__copy-label"><?php esc_html_e( 'Copy', 'kmd-docs-pro' ); ?></span>
		</button>
	</div>
	<div class="kmd-code__scroll">
		<?php if ( array() !== $highlight_lines ) : ?>
			<div class="kmd-code__highlight" aria-hidden="true">
				<?php foreach ( array_keys( $kmd_lines ) as $kmd_line_index ) : ?>
					<span class="kmd-code__highlight-line<?php echo isset( $kmd_highlight_lines[ $kmd_line_index + 1 ] ) ? ' is-highlighted' : ''; ?>"></span>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
		<?php if ( $show_line_numbers ) : ?>
			<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- str_repeat() of a static string literal; no dynamic data. ?>
			<span class="kmd-code__line-numbers" aria-hidden="true"><?php echo str_repeat( '<span></span>', count( $kmd_lines ) ); ?></span>
		<?php endif; ?>
		<pre class="kmd-code__pre"><code class="language-<?php echo esc_attr( $lang ); ?>" data-kmd-copy-source><?php echo esc_html( $code ); ?></code></pre>
	</div>
</div>
