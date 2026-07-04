<?php
/**
 * Video embed, e.g. `[kmd_video url="" title="" poster="" captions="" chapters="0:00 Intro|1:30 Setup"]`.
 *
 * Renders a click-to-load facade — no request to YouTube/Vimeo (or the
 * self-hosted file) happens until the visitor opts in by clicking, so a page
 * with an embedded video makes no extra network requests by default
 * (PRODUCT_REQUIREMENTS.md NFR-6). `assets/ts/frontend/video.ts` swaps the
 * facade for the real `<iframe>`/`<video>` on click; chapters/captions are
 * only meaningful once that real `<video>` element exists (self-hosted only).
 *
 * @var string                                   $url            Video URL.
 * @var string                                    $title          Optional title.
 * @var string                                    $provider       youtube|vimeo|file.
 * @var bool                                      $autoplay_muted Whether to autoplay muted after clicking play (Media setting).
 * @var string                                    $poster         Optional poster image URL.
 * @var string                                    $captions       Optional WebVTT captions track URL.
 * @var list<array{seconds: int, label: string}>  $chapters       Self-hosted-only chapter markers.
 * @var string                                    $transcript     Optional pre-rendered transcript HTML.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

use KMD\DocsPro\Support\Icon;
?>
<div class="kmd-video" data-kmd-component="video">
	<div
		class="kmd-video__player"
		data-kmd-video-url="<?php echo esc_url( $url ); ?>"
		data-kmd-video-provider="<?php echo esc_attr( $provider ); ?>"
		data-kmd-video-autoplay-muted="<?php echo esc_attr( $autoplay_muted ? 'true' : 'false' ); ?>"
		<?php
		if ( '' !== $captions ) :
			?>
			data-kmd-video-captions="<?php echo esc_url( $captions ); ?>"<?php endif; ?>
	>
		<button
			type="button"
			class="kmd-video__facade"
			aria-label="<?php echo esc_attr( '' !== $title ? sprintf( /* translators: %s: video title. */ __( 'Play video: %s', 'kmd-docs-pro' ), $title ) : __( 'Play video', 'kmd-docs-pro' ) ); ?>"
			<?php
			if ( '' !== $poster ) :
				?>
				style="background-image: url('<?php echo esc_url( $poster ); ?>');"<?php endif; ?>
		>
			<span class="kmd-video__play" aria-hidden="true">
				<?php echo Icon::render( 'play', array( 'size' => 28 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static. ?>
			</span>
			<?php if ( '' !== $title ) : ?>
				<span class="kmd-video__title"><?php echo esc_html( $title ); ?></span>
			<?php endif; ?>
		</button>
		<?php if ( array() !== $chapters ) : ?>
			<ol class="kmd-video__chapters" aria-label="<?php esc_attr_e( 'Chapters', 'kmd-docs-pro' ); ?>">
				<?php foreach ( $chapters as $chapter ) : ?>
					<li>
						<button type="button" class="kmd-video__chapter" data-kmd-video-seek="<?php echo esc_attr( (string) $chapter['seconds'] ); ?>">
							<?php echo esc_html( $chapter['label'] ); ?>
						</button>
					</li>
				<?php endforeach; ?>
			</ol>
		<?php endif; ?>
	</div>
	<?php if ( '' !== $transcript ) : ?>
		<details class="kmd-video__transcript">
			<summary><?php esc_html_e( 'Transcript', 'kmd-docs-pro' ); ?></summary>
			<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Pre-rendered by ShortcodeService::render_video() via do_shortcode(), a trusted internal renderer. ?>
			<?php echo $transcript; ?>
		</details>
	<?php endif; ?>
</div>
