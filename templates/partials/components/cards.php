<?php
/**
 * Card grid wrapper (COMPONENT_LIBRARY.md #10).
 *
 * @var int    $columns 2|3|4.
 * @var string $content Pre-rendered `kmd_card` fragments.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);
?>
<div class="kmd-cardgrid kmd-cardgrid--cols-<?php echo esc_attr( (string) $columns ); ?>" data-kmd-component="cardgrid">
	<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Pre-rendered by ShortcodeService::render_card() or WordPress core's own InnerBlocks rendering (block path) — both trusted internal renderers. ?>
	<?php echo $content; ?>
</div>
