<?php
/**
 * A single card (COMPONENT_LIBRARY.md #10).
 *
 * @var string $title   Card title.
 * @var string $icon    Optional sprite icon slug.
 * @var string $url     Optional link target.
 * @var string $content Sanitized-at-write-time HTML body.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

use KMD\DocsPro\Support\Icon;
use KMD\DocsPro\Support\IconHelper;

$kmd_tag       = '' !== $url ? 'a' : 'div';
$kmd_link_attr = '' !== $url ? ' href="' . esc_url( $url ) . '"' : '';
?>
<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Tag name is one of two hardcoded literals; href is esc_url()'d above. ?>
<<?php echo $kmd_tag . $kmd_link_attr; ?> class="kmd-card" data-kmd-component="card">
	<?php if ( '' !== $icon ) : ?>
		<span class="kmd-card__icon">
			<?php echo IconHelper::render( $icon ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- IconHelper::render() builds its own escaped SVG markup. ?>
		</span>
	<?php endif; ?>
	<?php if ( '' !== $title ) : ?>
		<p class="kmd-card__title"><?php echo esc_html( $title ); ?></p>
	<?php endif; ?>
	<?php if ( '' !== $content ) : ?>
		<div class="kmd-card__content">
			<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Shortcode path: wp_kses_post-sanitized at write time; display-time expansion of already-safe HTML. Block path: already-rendered inner-block HTML from WordPress core's own block-rendering pipeline. ?>
			<?php echo $content; ?>
		</div>
	<?php endif; ?>
	<?php if ( '' !== $url ) : ?>
		<?php
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static.
		echo Icon::render(
			'arrow-right',
			array(
				'class' => 'kmd-card__arrow',
				'size'  => 16,
			)
		);
		?>
	<?php endif; ?>
</<?php echo esc_html( $kmd_tag ); ?>>
