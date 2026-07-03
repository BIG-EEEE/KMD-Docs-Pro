<?php
/**
 * Responsive image gallery, e.g. `[kmd_gallery layout="masonry"]...[/kmd_gallery]`.
 *
 * `grid`/`masonry`/`carousel`/`justified` are pure CSS layout strategies keyed
 * off `data-kmd-gallery-layout` — see {@see \KMD\DocsPro\Services\Media\GalleryService}.
 *
 * @var string $content     Pre-rendered `kmd_gallery_item` fragments.
 * @var int    $max_columns Maximum grid columns (Media setting).
 * @var string $layout      grid|masonry|carousel|justified.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);
?>
<div class="kmd-gallery" data-kmd-component="gallery" data-kmd-gallery-layout="<?php echo esc_attr( $layout ); ?>" style="--kmd-gallery-max-columns: <?php echo esc_attr( (string) $max_columns ); ?>;">
	<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Pre-rendered by ShortcodeService::render_gallery_item(), a trusted internal renderer. ?>
	<?php echo $content; ?>
</div>
