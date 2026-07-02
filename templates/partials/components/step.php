<?php
/**
 * A single step in a `kmd_steps` list.
 *
 * @var string $title   Step title.
 * @var string $content Sanitized-at-write-time HTML body.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);
?>
<li class="kmd-steps__item">
	<div class="kmd-steps__marker" aria-hidden="true"></div>
	<div class="kmd-steps__body">
		<?php if ( '' !== $title ) : ?>
			<p class="kmd-steps__title"><?php echo esc_html( $title ); ?></p>
		<?php endif; ?>
		<div class="kmd-steps__content">
			<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses_post-sanitized at write time; display-time shortcode expansion of already-safe HTML. ?>
			<?php echo $content; ?>
		</div>
	</div>
</li>
