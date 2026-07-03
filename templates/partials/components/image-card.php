<?php
/**
 * Image Card, e.g. `[kmd_image id="123" align="center" radius="md" shadow="true"]`.
 *
 * @var string $src               Image URL.
 * @var string $srcset            Optional responsive srcset (attachment items only).
 * @var string $sizes             Optional sizes attribute (attachment items only).
 * @var string $alt               Alt text.
 * @var string $caption           Optional caption.
 * @var string $alignment_class   BEM alignment modifier class, or ''.
 * @var string $radius_class      BEM radius modifier class, or ''.
 * @var string $shadow_class      BEM shadow modifier class, or ''.
 * @var bool   $lazy              Whether to lazy-load the image (Media setting).
 * @var string $lightbox_attrs    Pre-built `data-kmd-lightbox-*` attribute string, or ''.
 * @var string $placeholder_style blur|skeleton|none (Media setting).
 * @var string $blur_placeholder  Base64 blur-up data URI, only set when placeholder_style is "blur".
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

$classes = array_filter( array( 'kmd-image', $alignment_class, $radius_class, $shadow_class ) );

if ( 'skeleton' === $placeholder_style ) {
	$classes[] = 'kmd-image--skeleton';
}
?>
<figure class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" data-kmd-component="image-card">
	<img
		class="kmd-image__img"
		src="<?php echo esc_url( $src ); ?>"
		<?php if ( '' !== $srcset ) : ?>
			srcset="<?php echo esc_attr( $srcset ); ?>"
		<?php endif; ?>
		<?php if ( '' !== $sizes ) : ?>
			sizes="<?php echo esc_attr( $sizes ); ?>"
		<?php endif; ?>
		alt="<?php echo esc_attr( $alt ); ?>"
		loading="<?php echo esc_attr( $lazy ? 'lazy' : 'eager' ); ?>"
		decoding="async"
		<?php if ( '' !== $blur_placeholder ) : ?>
			style="background-image: url('<?php echo esc_attr( $blur_placeholder ); ?>');"
		<?php endif; ?>
		<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built by Services\Media\LightboxService::attributes(), already escaped there. ?>
		<?php echo $lightbox_attrs; ?>
	/>
	<?php if ( '' !== $caption ) : ?>
		<figcaption class="kmd-image__caption"><?php echo esc_html( $caption ); ?></figcaption>
	<?php endif; ?>
</figure>
