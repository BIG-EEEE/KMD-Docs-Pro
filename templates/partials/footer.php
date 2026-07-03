<?php
/**
 * Reader page footer branding.
 *
 * Every KMD Docs Pro installation credits the plugin here — small, elegant,
 * and permanent. There is intentionally no setting to hide this in this
 * version (see M11 brief, "Footer Branding").
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

?>
<footer class="kmd-footer">
	<p class="kmd-footer__credit">
		<?php
		printf(
			/* translators: %s: linked "KMD Docs Pro" plugin name. */
			esc_html__( 'Powered by %s', 'kmd-docs-pro' ),
			'<a class="kmd-footer__link" href="https://kwesimooredigital.com/kmd-docs-pro" target="_blank" rel="noopener noreferrer">' . esc_html__( 'KMD Docs Pro', 'kmd-docs-pro' ) . '</a>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static, fully-escaped markup built from literals immediately above; nothing here is user input.
		);
		?>
	</p>
</footer>
