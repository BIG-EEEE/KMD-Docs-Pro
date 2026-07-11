<?php
/**
 * Full reader page for a single document.
 *
 * A complete, self-contained HTML document (not `get_header()`/`get_footer()`)
 * so the reader feels like dedicated software rather than a page inside the
 * active theme (see AI_MEMORY.md M3 notes) — `wp_head()`/`wp_body_open()`/
 * `wp_footer()` still fire for plugin compatibility (SEO meta, analytics),
 * but no theme template part is included.
 *
 * @var \KMD\DocsPro\Models\Document $document             Current document.
 * @var string                       $content_html         Processed article HTML.
 * @var string                       $site_name            Site/brand name.
 * @var string                       $theme_bootstrap_script FOUC-prevention inline script.
 * @var string                       $theme_inline_style    `:root` custom-property overrides.
 * @var string                       $theme_density         `data-kmd-density` value (Appearance spacing preset).
 * @var string                       $theme_font_scale      `data-kmd-font-scale` value (Reader text size).
 * @var string                       $theme_typography      `data-kmd-typography` value (Branding typography).
 * @var string                       $favicon_url           Configured favicon attachment URL, or ''.
 * @var string                       $custom_css            Advanced settings' raw custom CSS, or ''.
 * @var string                       $debug_comment         Render-timing HTML comment when debug mode is on, or ''.
 * @var bool                         $show_reading_progress Whether to render the reading-progress bar.
 * @var bool                         $reading_history_enabled  Whether to track this view for "recently viewed"/completion (client-side).
 * @var string                       $topbar_html           Rendered top bar.
 * @var string                       $sidebar_html          Rendered sidebar.
 * @var string                       $breadcrumb_html       Rendered breadcrumb.
 * @var string                       $toc_rail_html         Rendered right rail.
 * @var string                       $related_html          Rendered related-articles section, or ''.
 * @var string                       $prev_next_html        Rendered prev/next pager.
 * @var string                       $search_modal_html     Rendered search modal, or '' when search is disabled.
 * @var bool                         $show_back_to_top      Whether to render the "Back to top" button.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

use KMD\DocsPro\Support\Icon;

// $content_html is already fully rendered (DocumentViewFactory::for_document()
// ran it through apply_filters('the_content', ...)) — reused here instead of
// re-expanding raw post_content a second time on every single page view.
$kmd_description = '' !== $document->excerpt() ? $document->excerpt() : wp_trim_words( wp_strip_all_tags( $content_html ), 30 );
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?> data-kmd-theme="light" data-kmd-density="<?php echo esc_attr( $theme_density ); ?>" data-kmd-font-scale="<?php echo esc_attr( $theme_font_scale ); ?>" data-kmd-typography="<?php echo esc_attr( $theme_typography ); ?>">
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title><?php echo esc_html( $document->title() . ' — ' . $site_name ); ?></title>
<meta name="description" content="<?php echo esc_attr( $kmd_description ); ?>" />
<link rel="canonical" href="<?php echo esc_url( (string) get_permalink( $document->id() ) ); ?>" />
<?php if ( '' !== $favicon_url ) : ?>
	<link rel="icon" href="<?php echo esc_url( $favicon_url ); ?>" />
<?php endif; ?>
<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ThemeService::bootstrap_script() builds a static, non-user-interpolated JS string. ?>
<script><?php echo $theme_bootstrap_script; ?></script>
<?php wp_head(); ?>
<?php
/*
 * Theme overrides and custom CSS are deliberately printed AFTER wp_head() —
 * the compiled frontend stylesheet is enqueued during wp_head(), and its own
 * `:root { --kmd-color-accent: ...; }` etc. declarations have the exact same
 * specificity as these override blocks' selectors. When specificity ties,
 * the LAST rule in document order wins, so an override printed before the
 * stylesheet it's meant to override is silently defeated by it. This is not
 * a hypothetical: it's why `brand_color`/`accent_color`/`layout_width`/
 * `enable_shadows` (M3–M6) never visibly took effect before this fix.
 */
?>
<?php if ( '' !== $theme_inline_style ) : ?>
	<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ThemeService::inline_style() escapes each value with esc_html() while building the string. ?>
	<style id="kmd-docs-pro-theme-overrides"><?php echo $theme_inline_style; ?></style>
<?php endif; ?>
<?php if ( '' !== $custom_css ) : ?>
	<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Support\Sanitizer::css() strips HTML tags at write time (Advanced settings' custom_css field); this is raw CSS, not HTML. ?>
	<style id="kmd-docs-pro-custom-css"><?php echo $custom_css; ?></style>
<?php endif; ?>
</head>
<body <?php body_class( 'kmd-reader' ); ?>>
<?php wp_body_open(); ?>
<a class="kmd-skip-link" href="#kmd-main"><?php esc_html_e( 'Skip to content', 'kmd-docs-pro' ); ?></a>
<?php if ( $show_reading_progress ) : ?>
	<div class="kmd-reading-progress" data-kmd-component="reading-progress" aria-hidden="true">
		<div class="kmd-reading-progress__bar"></div>
		<?php if ( $reading_history_enabled ) : ?>
			<span class="kmd-reading-progress__complete" data-kmd-reading-complete hidden title="<?php esc_attr_e( 'You\'ve read this article', 'kmd-docs-pro' ); ?>">
				<?php echo Icon::render( 'check-circle', array( 'size' => 14 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static. ?>
			</span>
		<?php endif; ?>
	</div>
<?php endif; ?>

<div class="kmd-shell">
	<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered via RenderingService from partials/topbar.php; already fully escaped there. ?>
	<?php echo $topbar_html; ?>

	<div class="kmd-shell__body">
		<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered via RenderingService from partials/sidebar.php; already fully escaped there. ?>
		<?php echo $sidebar_html; ?>

		<div class="kmd-shell__content">
			<main class="kmd-main" id="kmd-main">
				<div class="kmd-main__inner">
					<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered via RenderingService from partials/breadcrumb.php; already fully escaped there. ?>
					<?php echo $breadcrumb_html; ?>

					<article class="kmd-doc" data-kmd-component="doc" data-kmd-doc-id="<?php echo esc_attr( (string) $document->id() ); ?>">
						<header class="kmd-doc__header">
							<div class="kmd-doc__title-row">
								<h1 class="kmd-doc__title"><?php echo esc_html( $document->title() ); ?></h1>
								<a class="kmd-doc__anchor" href="<?php echo esc_url( (string) get_permalink( $document->id() ) ); ?>" aria-label="<?php esc_attr_e( 'Link to this page', 'kmd-docs-pro' ); ?>">
									<?php echo Icon::render( 'link', array( 'size' => 16 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static. ?>
								</a>
							</div>
							<?php if ( '' !== $document->excerpt() ) : ?>
								<p class="kmd-doc__excerpt"><?php echo esc_html( $document->excerpt() ); ?></p>
							<?php endif; ?>
						</header>

						<div class="kmd-doc__body kmd-prose">
							<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses_post-sanitized at write time (DocumentService); heading anchors injected by HeadingProcessor operate on that already-safe DOM. ?>
							<?php echo $content_html; ?>
						</div>

						<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered via RenderingService from partials/related-articles.php; already fully escaped there. ?>
						<?php echo $related_html; ?>

						<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered via RenderingService from partials/prev-next.php; already fully escaped there. ?>
						<?php echo $prev_next_html; ?>
					</article>
				</div>
			</main>

			<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered via RenderingService from partials/toc-rail.php; already fully escaped there. ?>
			<?php echo $toc_rail_html; ?>
		</div>
	</div>
</div>

<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered via RenderingService from partials/search-modal.php; already fully escaped there. ?>
<?php echo $search_modal_html; ?>

<?php if ( $show_back_to_top ) : ?>
	<button type="button" class="kmd-back-to-top" data-kmd-component="back-to-top" aria-label="<?php esc_attr_e( 'Back to top', 'kmd-docs-pro' ); ?>" hidden>
		<?php echo Icon::render( 'arrow-up', array( 'size' => 18 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static. ?>
	</button>
<?php endif; ?>

<?php wp_footer(); ?>
<?php if ( '' !== $debug_comment ) : ?>
	<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- RenderingProvider::debug_comment() builds a fixed-format string from internal timer values, not user input. ?>
	<?php echo $debug_comment; ?>
<?php endif; ?>
</body>
</html>
