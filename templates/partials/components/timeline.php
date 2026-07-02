<?php
/**
 * Timeline foundation: a vertical, date-oriented list (spec: "Timeline foundation").
 *
 * @var string $content Pre-rendered `kmd_timeline_item` fragments.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);
?>
<ol class="kmd-timeline" data-kmd-component="timeline">
	<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Pre-rendered by ShortcodeService::render_timeline_item(), a trusted internal renderer. ?>
	<?php echo $content; ?>
</ol>
