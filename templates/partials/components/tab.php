<?php
/**
 * A single tab panel (see `tabs.php` for the progressive-enhancement note).
 *
 * @var string $tab_id  Unique id for this panel.
 * @var string $title   Tab label.
 * @var string $content Sanitized-at-write-time HTML body.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);
?>
<div class="kmd-tab" id="<?php echo esc_attr( $tab_id ); ?>" data-kmd-tab-title="<?php echo esc_attr( $title ); ?>">
	<div class="kmd-tab__content">
		<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Shortcode path: wp_kses_post-sanitized at write time; display-time expansion of already-safe HTML. Block path: already-rendered inner-block HTML from WordPress core's own block-rendering pipeline. ?>
		<?php echo $content; ?>
	</div>
</div>
