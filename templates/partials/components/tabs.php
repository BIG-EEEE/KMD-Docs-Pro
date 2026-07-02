<?php
/**
 * Tabs container (COMPONENT_LIBRARY.md #8 pattern, generic content variant).
 *
 * Server-rendered as plain stacked sections (fully readable without JS);
 * `assets/ts/frontend/tabs.ts` progressively enhances this into a proper
 * WAI-ARIA tablist at runtime (see AI_MEMORY.md M3 notes for why: it lets
 * every child `[kmd_tab]` fragment stay self-contained and render correctly
 * regardless of nesting, while still reaching full ARIA tabs semantics).
 *
 * @var string $group_id Unique id for this tab group.
 * @var string $content  Pre-rendered `kmd_tab` fragments.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);
?>
<div class="kmd-tabs" id="<?php echo esc_attr( $group_id ); ?>" data-kmd-component="tabs">
	<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Pre-rendered by ShortcodeService::render_tab() or WordPress core's own InnerBlocks rendering (block path) — both trusted internal renderers. ?>
	<?php echo $content; ?>
</div>
