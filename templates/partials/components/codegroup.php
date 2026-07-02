<?php
/**
 * Code group — multiple labeled code samples in one tab set (COMPONENT_LIBRARY.md #8).
 *
 * Same progressive-enhancement pattern as `tabs.php`; `assets/ts/frontend/tabs.ts`
 * treats `[data-kmd-component="tabs"]` and `[data-kmd-component="codegroup"]`
 * identically when building the ARIA tablist.
 *
 * @var string $group_id Unique id for this code group.
 * @var string $content  Pre-rendered `kmd_code` fragments.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);
?>
<div class="kmd-codegroup" id="<?php echo esc_attr( $group_id ); ?>" data-kmd-component="codegroup">
	<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Pre-rendered by ShortcodeService::render_code() or WordPress core's own InnerBlocks rendering (block path) — both trusted internal renderers. ?>
	<?php echo $content; ?>
</div>
