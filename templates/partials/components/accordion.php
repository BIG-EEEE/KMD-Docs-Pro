<?php
/**
 * Expandable-sections container (COMPONENT_LIBRARY.md #9).
 *
 * Built entirely on native `<details>/<summary>` (see `accordion-item.php`) —
 * keyboard support, screen-reader semantics, and `aria-expanded` state come
 * from the browser for free, so this component ships with zero JavaScript.
 *
 * @var string $content Pre-rendered `kmd_accordion_item` fragments.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);
?>
<div class="kmd-accordion" data-kmd-component="accordion">
	<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Pre-rendered by ShortcodeService::render_accordion_item() or WordPress core's own InnerBlocks rendering (block path) — both trusted internal renderers. ?>
	<?php echo $content; ?>
</div>
