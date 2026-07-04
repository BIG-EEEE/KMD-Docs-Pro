<?php
/**
 * File Attachment, e.g. `[kmd_file id="123" description=""]` — like Download
 * Card, but built for inline reference within a document's body copy, with a
 * PDF Preview affordance when the file is a PDF.
 *
 * @var string   $url            File URL.
 * @var string   $label          Display label.
 * @var string   $size           Optional size label, e.g. "2.1 MB".
 * @var string   $type           Optional file-type label, e.g. "PDF".
 * @var string   $version        Optional version label.
 * @var string   $description    Optional description.
 * @var string   $updated        Optional last-updated date (Y-m-d), '' if unknown.
 * @var int|null $download_count Optional download count, null until a tracker is hooked.
 * @var bool     $is_pdf         Whether the file is a PDF.
 * @var string   $layout         card|list|compact (Media setting `download_layout`).
 * @var int|null $page_count     Optional PDF page count, null until an integration supplies it.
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

if ( null !== $page_count ) {
	$meta_parts[] = sprintf(
		/* translators: %s: PDF page count. */
		_n( '%s page', '%s pages', $page_count, 'kmd-docs-pro' ),
		number_format_i18n( $page_count )
	);
}

if ( '' !== $updated ) {
	$meta_parts[] = sprintf(
		/* translators: %s: last-updated date. */
		__( 'Updated %s', 'kmd-docs-pro' ),
		$updated
	);
}
?>
<div class="kmd-file kmd-file--<?php echo esc_attr( $layout ); ?>" data-kmd-component="file-attachment">
	<div class="kmd-file__row">
		<?php
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the name is one of two fixed literals.
		echo Icon::render(
			$is_pdf ? 'pdf' : 'file-text',
			array(
				'class' => 'kmd-file__icon',
				'size'  => 24,
			)
		);
		?>
		<span class="kmd-file__body">
			<span class="kmd-file__label"><?php echo esc_html( '' !== $label ? $label : $url ); ?></span>
			<?php if ( '' !== $description ) : ?>
				<span class="kmd-file__description"><?php echo esc_html( $description ); ?></span>
			<?php endif; ?>
			<?php if ( array() !== $meta_parts ) : ?>
				<span class="kmd-file__meta"><?php echo esc_html( implode( ' · ', $meta_parts ) ); ?></span>
			<?php endif; ?>
		</span>
		<span class="kmd-file__actions">
			<?php if ( $is_pdf ) : ?>
				<a class="kmd-file__action" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php esc_attr_e( 'Open PDF in a new tab', 'kmd-docs-pro' ); ?>">
					<?php echo Icon::render( 'expand', array( 'size' => 18 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static. ?>
				</a>
			<?php endif; ?>
			<a class="kmd-file__action" href="<?php echo esc_url( $url ); ?>" download aria-label="<?php esc_attr_e( 'Download file', 'kmd-docs-pro' ); ?>">
				<?php echo Icon::render( 'download', array( 'size' => 18 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static. ?>
			</a>
		</span>
	</div>
	<?php if ( $is_pdf ) : ?>
		<div class="kmd-file__preview">
			<iframe class="kmd-file__preview-frame" src="<?php echo esc_url( $url ); ?>" title="<?php echo esc_attr( '' !== $label ? $label : __( 'PDF preview', 'kmd-docs-pro' ) ); ?>" loading="lazy"></iframe>
		</div>
	<?php endif; ?>
</div>
