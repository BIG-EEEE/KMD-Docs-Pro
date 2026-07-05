<?php
/**
 * Reader page footer branding.
 *
 * Every KMD Docs Pro installation credits the plugin here — small, elegant,
 * and permanent. There is intentionally no setting to hide this in this
 * version (see M11 brief, "Footer Branding"). The support link above it
 * (General setting `support_url`/`support_label`) is fully optional and
 * admin-configurable, unlike the credit line below it.
 *
 * @var string $support_label Support link text (General setting, defaults to "Contact Support").
 * @var string $support_url   Support link URL, or '' to hide the link entirely.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

use KMD\DocsPro\Support\Icon;

?>
<footer class="kmd-footer">
	<?php if ( '' !== $support_url ) : ?>
		<a class="kmd-footer__support" href="<?php echo esc_url( $support_url ); ?>">
			<?php echo Icon::render( 'help-circle', array( 'size' => 14 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static. ?>
			<?php echo esc_html( $support_label ); ?>
		</a>
	<?php endif; ?>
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
