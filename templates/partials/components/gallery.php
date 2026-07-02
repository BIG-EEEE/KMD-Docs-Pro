<?php
/**
 * Responsive image gallery grid.
 *
 * @var string $content     Pre-rendered `kmd_gallery_item` fragments.
 * @var int    $max_columns Maximum grid columns (Media setting).
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);
?>
<div class="kmd-gallery" data-kmd-component="gallery" style="--kmd-gallery-max-columns: <?php echo esc_attr( (string) $max_columns ); ?>;">
	<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Pre-rendered by ShortcodeService::render_gallery_item(), a trusted internal renderer. ?>
	<?php echo $content; ?>
</div>
