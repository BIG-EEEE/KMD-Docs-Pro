<?php
/**
 * Numbered vertical process list (COMPONENT_LIBRARY.md #11).
 *
 * @var string $content Pre-rendered `kmd_step` fragments.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);
?>
<ol class="kmd-steps" data-kmd-component="steps">
	<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Pre-rendered by ShortcodeService::render_step(), a trusted internal renderer. ?>
	<?php echo $content; ?>
</ol>
