<?php
/**
 * File download card, e.g. `[kmd_download url="" label="" size="" type="PDF"]`.
 *
 * @var string $url   File URL.
 * @var string $label Display label.
 * @var string $size  Optional size label, e.g. "2.1 MB".
 * @var string $type  Optional file-type label, e.g. "PDF".
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);
?>
<a class="kmd-download" href="<?php echo esc_url( $url ); ?>" data-kmd-component="download-card" download>
	<svg class="kmd-download__icon" width="24" height="24" aria-hidden="true"><use href="#kmd-icon-download"></use></svg>
	<span class="kmd-download__body">
		<span class="kmd-download__label"><?php echo esc_html( '' !== $label ? $label : $url ); ?></span>
		<?php if ( '' !== $type || '' !== $size ) : ?>
			<span class="kmd-download__meta">
				<?php echo esc_html( trim( $type . ( '' !== $type && '' !== $size ? ' · ' : '' ) . $size ) ); ?>
			</span>
		<?php endif; ?>
	</span>
</a>
