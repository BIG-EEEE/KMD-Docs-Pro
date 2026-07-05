<?php
/**
 * A single table row (Phase 5) — a container for `kmd_table_cell` fragments.
 *
 * @var string $content Pre-rendered `kmd_table_cell` fragments.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);
?>
<tr>
	<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Pre-rendered by ShortcodeService::render_table_cell() or WordPress core's own InnerBlocks rendering (block path) — both trusted internal renderers. ?>
	<?php echo $content; ?>
</tr>
