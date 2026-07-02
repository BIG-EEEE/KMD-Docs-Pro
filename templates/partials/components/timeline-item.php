<?php
/**
 * A single timeline entry.
 *
 * @var string $date    Date/version label.
 * @var string $title   Entry title.
 * @var string $content Sanitized-at-write-time HTML body.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);
?>
<li class="kmd-timeline__item">
	<div class="kmd-timeline__marker" aria-hidden="true"></div>
	<div class="kmd-timeline__body">
		<?php if ( '' !== $date ) : ?>
			<time class="kmd-timeline__date"><?php echo esc_html( $date ); ?></time>
		<?php endif; ?>
		<?php if ( '' !== $title ) : ?>
			<p class="kmd-timeline__title"><?php echo esc_html( $title ); ?></p>
		<?php endif; ?>
		<div class="kmd-timeline__content">
			<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses_post-sanitized at write time; display-time shortcode expansion of already-safe HTML. ?>
			<?php echo $content; ?>
		</div>
	</div>
</li>
