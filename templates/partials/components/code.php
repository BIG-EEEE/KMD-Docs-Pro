<?php
/**
 * Standalone code block (COMPONENT_LIBRARY.md #7): syntax container + copy
 * button + optional filename/lang label + line numbers.
 *
 * Line numbers are a separate sibling `<span>` list (one empty span per
 * line), not spans wrapped around each line of code — `assets/ts/frontend/highlight.ts`
 * (Prism) replaces the `<code>` element's inner markup with its own token
 * spans, which would otherwise destroy any per-line wrapper we rendered
 * server-side. This mirrors Prism's own line-numbers plugin technique.
 *
 * @var string $code_id Unique id for this block.
 * @var string $lang    Language slug (Prism grammar name), e.g. `js`, `php`, `bash`.
 * @var string $label   Optional filename/label shown above the code.
 * @var string $code    Verbatim code text (not HTML).
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

$kmd_lines = '' === $code ? array( '' ) : explode( "\n", $code );
?>
<div class="kmd-code" id="<?php echo esc_attr( $code_id ); ?>" data-kmd-component="code" data-kmd-tab-title="<?php echo esc_attr( '' !== $label ? $label : strtoupper( $lang ) ); ?>">
	<div class="kmd-code__toolbar">
		<?php if ( '' !== $label ) : ?>
			<span class="kmd-code__label"><?php echo esc_html( $label ); ?></span>
		<?php endif; ?>
		<span class="kmd-code__lang"><?php echo esc_html( $lang ); ?></span>
		<button type="button" class="kmd-code__copy" data-kmd-copy-target="<?php echo esc_attr( $code_id ); ?>" aria-label="<?php esc_attr_e( 'Copy code', 'kmd-docs-pro' ); ?>">
			<svg width="16" height="16" aria-hidden="true"><use href="#kmd-icon-copy"></use></svg>
			<span class="kmd-code__copy-label"><?php esc_html_e( 'Copy', 'kmd-docs-pro' ); ?></span>
		</button>
	</div>
	<div class="kmd-code__scroll">
		<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- str_repeat() of a static string literal; no dynamic data. ?>
		<span class="kmd-code__line-numbers" aria-hidden="true"><?php echo str_repeat( '<span></span>', count( $kmd_lines ) ); ?></span>
		<pre class="kmd-code__pre"><code class="language-<?php echo esc_attr( $lang ); ?>" data-kmd-copy-source><?php echo esc_html( $code ); ?></code></pre>
	</div>
</div>
