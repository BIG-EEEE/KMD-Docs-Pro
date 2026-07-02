<?php
/**
 * Responsive image gallery grid.
 *
 * @var string $content Pre-rendered `kmd_gallery_item` fragments.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);
?>
<div class="kmd-gallery" data-kmd-component="gallery">
	<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Pre-rendered by ShortcodeService::render_gallery_item(), a trusted internal renderer. ?>
	<?php echo $content; ?>
</div>
