<?php
/**
 * Callout / admonition component (COMPONENT_LIBRARY.md #6).
 *
 * @var string $type    info|success|warning|danger|note|tip.
 * @var string $title   Optional title.
 * @var string $content Sanitized-at-write-time HTML body (shortcode path) or
 *                       already-rendered inner-block HTML (block path) — both
 *                       are safe to echo unescaped, see the inline ignore below.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

use KMD\DocsPro\Support\Icon;

$kmd_icon_map = array(
	'info'    => 'info',
	'success' => 'check-circle',
	'warning' => 'alert-triangle',
	'danger'  => 'alert-octagon',
	'note'    => 'note',
	'tip'     => 'lightbulb',
);
$kmd_icon     = $kmd_icon_map[ $type ] ?? 'info';
?>
<div class="kmd-callout kmd-callout--<?php echo esc_attr( $type ); ?>" role="note" data-kmd-component="callout">
	<?php
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; $kmd_icon comes from the fixed self::$kmd_icon_map above, not user input.
	echo Icon::render(
		$kmd_icon,
		array(
			'class' => 'kmd-callout__icon',
			'size'  => 20,
		)
	);
	?>
	<div class="kmd-callout__body">
		<?php if ( '' !== $title ) : ?>
			<p class="kmd-callout__title"><?php echo esc_html( $title ); ?></p>
		<?php endif; ?>
		<div class="kmd-callout__content">
			<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Shortcode path: wp_kses_post-sanitized at write time (DocumentService::sanitize_common()); display-time shortcode expansion of that already-safe HTML, matching core's the_content() output policy. Block path: already-rendered inner-block HTML from WordPress core's own block-rendering pipeline. ?>
			<?php echo $content; ?>
		</div>
	</div>
</div>
