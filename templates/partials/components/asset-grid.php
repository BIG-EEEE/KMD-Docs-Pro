<?php
/**
 * Asset Grid/File List container, e.g. `[kmd_assets layout="grid"]...[/kmd_assets]`.
 *
 * @var string $content Pre-rendered `kmd_asset` fragments.
 * @var string $layout  grid|list.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);
?>
<div class="kmd-asset-grid kmd-asset-grid--<?php echo esc_attr( $layout ); ?>" data-kmd-component="asset-grid">
	<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Pre-rendered by ShortcodeService::render_asset(), a trusted internal renderer. ?>
	<?php echo $content; ?>
</div>
