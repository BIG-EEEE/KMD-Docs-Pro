<?php
/**
 * A single gallery image, e.g. `[kmd_gallery_item src="" alt="" caption=""]`
 * or, with a real Media Library attachment, `[kmd_gallery_item id="123"]`.
 *
 * @var string $src               Image URL.
 * @var string $srcset            Optional responsive srcset (attachment items only).
 * @var string $sizes             Optional sizes attribute (attachment items only).
 * @var string $alt               Alt text.
 * @var string $caption           Optional caption.
 * @var bool   $lazy              Whether to lazy-load the image (Media setting).
 * @var string $lightbox_attrs    Pre-built `data-kmd-lightbox-*` attribute string, or ''.
 * @var string $placeholder_style blur|skeleton|none (Media setting).
 * @var string $blur_placeholder  Base64 blur-up data URI, only set when placeholder_style is "blur".
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);
?>
<figure class="kmd-gallery__item<?php echo 'skeleton' === $placeholder_style ? ' kmd-gallery__item--skeleton' : ''; ?>">
	<img
		class="kmd-gallery__image"
		src="<?php echo esc_url( $src ); ?>"
		<?php
		if ( '' !== $srcset ) :
			?>
			srcset="<?php echo esc_attr( $srcset ); ?>"<?php endif; ?>
		<?php
		if ( '' !== $sizes ) :
			?>
			sizes="<?php echo esc_attr( $sizes ); ?>"<?php endif; ?>
		alt="<?php echo esc_attr( $alt ); ?>"
		loading="<?php echo esc_attr( $lazy ? 'lazy' : 'eager' ); ?>"
		decoding="async"
		<?php
		if ( '' !== $blur_placeholder ) :
			?>
			style="background-image: url('<?php echo esc_attr( $blur_placeholder ); ?>');"<?php endif; ?>
		<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built by Services\Media\LightboxService::attributes(), already escaped there. ?>
		<?php echo $lightbox_attrs; ?>
	/>
	<?php if ( '' !== $caption ) : ?>
		<figcaption class="kmd-gallery__caption"><?php echo esc_html( $caption ); ?></figcaption>
	<?php endif; ?>
</figure>
