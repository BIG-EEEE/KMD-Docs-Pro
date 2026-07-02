<?php
/**
 * Video embed, e.g. `[kmd_video url="" title=""]`.
 *
 * Renders a click-to-load facade — no request to YouTube/Vimeo (or the
 * self-hosted file) happens until the visitor opts in by clicking, so a page
 * with an embedded video makes no extra network requests by default
 * (PRODUCT_REQUIREMENTS.md NFR-6). `assets/ts/frontend/video.ts` swaps the
 * facade for the real `<iframe>`/`<video>` on click.
 *
 * @var string $url            Video URL.
 * @var string $title          Optional title.
 * @var string $provider       youtube|vimeo|file.
 * @var bool   $autoplay_muted Whether to autoplay muted after clicking play (Media setting).
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);
?>
<div class="kmd-video" data-kmd-component="video" data-kmd-video-url="<?php echo esc_url( $url ); ?>" data-kmd-video-provider="<?php echo esc_attr( $provider ); ?>" data-kmd-video-autoplay-muted="<?php echo esc_attr( $autoplay_muted ? 'true' : 'false' ); ?>">
	<button type="button" class="kmd-video__facade" aria-label="<?php echo esc_attr( '' !== $title ? sprintf( 'Play video: %s', $title ) : __( 'Play video', 'kmd-docs-pro' ) ); ?>">
		<span class="kmd-video__play" aria-hidden="true">
			<svg width="28" height="28"><use href="#kmd-icon-play"></use></svg>
		</span>
		<?php if ( '' !== $title ) : ?>
			<span class="kmd-video__title"><?php echo esc_html( $title ); ?></span>
		<?php endif; ?>
	</button>
</div>
