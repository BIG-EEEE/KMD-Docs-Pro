<?php
/**
 * File download card, e.g. `[kmd_download url="" label="" size="" type="PDF"]`
 * or `[kmd_download id="123" version="2.1" description=""]`.
 *
 * @var string   $url            File URL.
 * @var string   $label          Display label.
 * @var string   $size           Optional size label, e.g. "2.1 MB".
 * @var string   $type           Optional file-type label, e.g. "PDF".
 * @var string   $version        Optional version label.
 * @var string   $description    Optional description.
 * @var string   $updated        Optional last-updated date (Y-m-d), '' if unknown.
 * @var int|null $download_count Optional download count, null until a tracker is hooked.
 * @var bool     $is_pdf         Whether the file is a PDF (offers an inline "open" link).
 * @var string   $layout         card|list|compact (Media setting `download_layout`).
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

use KMD\DocsPro\Support\Icon;

$meta_parts = array_filter( array( $type, $size ) );

if ( '' !== $version ) {
	$meta_parts[] = sprintf(
		/* translators: %s: version label. */
		__( 'v%s', 'kmd-docs-pro' ),
		$version
	);
}

if ( '' !== $updated ) {
	$meta_parts[] = sprintf(
		/* translators: %s: last-updated date. */
		__( 'Updated %s', 'kmd-docs-pro' ),
		$updated
	);
}

if ( null !== $download_count ) {
	$meta_parts[] = sprintf(
		/* translators: %s: download count. */
		_n( '%s download', '%s downloads', $download_count, 'kmd-docs-pro' ),
		number_format_i18n( $download_count )
	);
}
?>
<div class="kmd-download kmd-download--<?php echo esc_attr( $layout ); ?>" data-kmd-component="download-card">
	<a class="kmd-download__link" href="<?php echo esc_url( $url ); ?>" download>
		<?php
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static.
		echo Icon::render(
			'download',
			array(
				'class' => 'kmd-download__icon',
				'size'  => 24,
			)
		);
		?>
		<span class="kmd-download__body">
			<span class="kmd-download__label"><?php echo esc_html( '' !== $label ? $label : $url ); ?></span>
			<?php if ( '' !== $description ) : ?>
				<span class="kmd-download__description"><?php echo esc_html( $description ); ?></span>
			<?php endif; ?>
			<?php if ( array() !== $meta_parts ) : ?>
				<span class="kmd-download__meta"><?php echo esc_html( implode( ' · ', $meta_parts ) ); ?></span>
			<?php endif; ?>
		</span>
	</a>
	<?php if ( $is_pdf ) : ?>
		<a class="kmd-download__preview" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php esc_attr_e( 'Open PDF in a new tab', 'kmd-docs-pro' ); ?>">
			<?php echo Icon::render( 'expand', array( 'size' => 18 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static. ?>
		</a>
	<?php endif; ?>
</div>
