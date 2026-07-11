<?php
/**
 * Documentation home / archive: top-level sections, popular docs, recently
 * updated docs — and a beautiful empty state when no documents exist yet.
 *
 * @var list<array{document: \KMD\DocsPro\Models\Document, children: array<mixed>}> $tree             Document tree.
 * @var list<\KMD\DocsPro\Models\Document>                                          $popular          Popular/featured documents.
 * @var list<\KMD\DocsPro\Models\Document>                                          $recently_updated Recently updated documents.
 * @var string                                                                       $site_name        Site/brand name.
 * @var string                                                                       $theme_bootstrap_script FOUC-prevention inline script.
 * @var string                                                                       $theme_inline_style     `:root` custom-property overrides.
 * @var string                                                                       $theme_density          `data-kmd-density` value (Appearance spacing preset).
 * @var string                                                                       $theme_font_scale       `data-kmd-font-scale` value (Reader text size).
 * @var string                                                                       $theme_typography       `data-kmd-typography` value (Branding typography).
 * @var string                                                                       $favicon_url      Configured favicon attachment URL, or ''.
 * @var string                                                                       $custom_css       Advanced settings' raw custom CSS, or ''.
 * @var string                                                                       $debug_comment    Render-timing HTML comment when debug mode is on, or ''.
 * @var string                                                                       $topbar_html      Rendered top bar.
 * @var string                                                                       $sidebar_html     Rendered sidebar.
 * @var string                                                                       $search_modal_html Rendered search modal, or '' when search is disabled.
 * @var bool                                                                        $show_back_to_top  Whether to render the "Back to top" button.
 * @var bool                                                                         $continue_reading_enabled Whether to render the "Continue reading" prompt slot.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

use KMD\DocsPro\Support\Icon;
use KMD\DocsPro\Support\IconHelper;
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?> data-kmd-theme="light" data-kmd-density="<?php echo esc_attr( $theme_density ); ?>" data-kmd-font-scale="<?php echo esc_attr( $theme_font_scale ); ?>" data-kmd-typography="<?php echo esc_attr( $theme_typography ); ?>">
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title><?php echo esc_html( $site_name ); ?></title>
<?php if ( '' !== $favicon_url ) : ?>
	<link rel="icon" href="<?php echo esc_url( $favicon_url ); ?>" />
<?php endif; ?>
<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ThemeService::bootstrap_script() builds a static, non-user-interpolated JS string. ?>
<script><?php echo $theme_bootstrap_script; ?></script>
<?php wp_head(); ?>
<?php
/*
 * Theme overrides and custom CSS are deliberately printed AFTER wp_head() —
 * see single-kmd-doc.php's docblock note for why (specificity-tied cascade
 * order; a `:root` override printed before the stylesheet it's meant to
 * override is silently defeated by it).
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

<div class="kmd-shell">
	<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered via RenderingService from partials/topbar.php; already fully escaped there. ?>
	<?php echo $topbar_html; ?>

	<div class="kmd-shell__body">
		<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered via RenderingService from partials/sidebar.php; already fully escaped there. ?>
		<?php echo $sidebar_html; ?>

		<div class="kmd-shell__content">
			<main class="kmd-main" id="kmd-main">
			<div class="kmd-main__inner kmd-main__inner--wide">
				<header class="kmd-home__hero">
					<h1 class="kmd-home__title"><?php echo esc_html( $site_name ); ?></h1>
					<p class="kmd-home__subtitle"><?php esc_html_e( 'Everything you need to get the most out of the product.', 'kmd-docs-pro' ); ?></p>
				</header>

				<?php if ( $continue_reading_enabled ) : ?>
					<div class="kmd-continue-reading" data-kmd-component="continue-reading" hidden>
						<?php echo Icon::render( 'clock', array( 'size' => 18 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static. ?>
						<span class="kmd-continue-reading__label"><?php esc_html_e( 'Continue reading', 'kmd-docs-pro' ); ?></span>
						<a class="kmd-continue-reading__link" href="" data-kmd-continue-reading-link>
							<span data-kmd-continue-reading-title></span>
							<?php echo Icon::render( 'arrow-right', array( 'size' => 14 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static. ?>
						</a>
					</div>
				<?php endif; ?>

				<?php if ( array() === $tree ) : ?>
					<div class="kmd-empty-state" data-kmd-component="empty-state">
						<?php echo Icon::render( 'book', array( 'size' => 48 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static. ?>
						<p class="kmd-empty-state__title"><?php esc_html_e( 'No documentation yet', 'kmd-docs-pro' ); ?></p>
						<p class="kmd-empty-state__body"><?php esc_html_e( 'Once documents are published, they will appear here as browsable sections.', 'kmd-docs-pro' ); ?></p>
					</div>
				<?php else : ?>
					<section class="kmd-home__section" aria-label="<?php esc_attr_e( 'Sections', 'kmd-docs-pro' ); ?>">
						<div class="kmd-cardgrid kmd-cardgrid--cols-3">
							<?php foreach ( $tree as $kmd_node ) : ?>
								<?php $kmd_doc = $kmd_node['document']; ?>
								<a class="kmd-card" href="<?php echo esc_url( (string) get_permalink( $kmd_doc->id() ) ); ?>">
									<?php if ( '' !== $kmd_doc->icon() ) : ?>
										<span class="kmd-card__icon">
											<?php echo IconHelper::render( $kmd_doc->icon() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- IconHelper::render() builds its own escaped SVG markup. ?>
										</span>
									<?php endif; ?>
									<p class="kmd-card__title"><?php echo esc_html( $kmd_doc->title() ); ?></p>
									<?php if ( '' !== $kmd_doc->excerpt() ) : ?>
										<div class="kmd-card__content"><?php echo esc_html( $kmd_doc->excerpt() ); ?></div>
									<?php endif; ?>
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
								</a>
							<?php endforeach; ?>
						</div>
					</section>

					<?php if ( array() !== $popular ) : ?>
						<section class="kmd-home__section" aria-label="<?php esc_attr_e( 'Popular', 'kmd-docs-pro' ); ?>">
							<h2 class="kmd-home__section-title"><?php esc_html_e( 'Popular', 'kmd-docs-pro' ); ?></h2>
							<ul class="kmd-home__list">
								<?php foreach ( $popular as $kmd_doc ) : ?>
									<li><a href="<?php echo esc_url( (string) get_permalink( $kmd_doc->id() ) ); ?>"><?php echo esc_html( $kmd_doc->title() ); ?></a></li>
								<?php endforeach; ?>
							</ul>
						</section>
					<?php endif; ?>

					<?php if ( array() !== $recently_updated ) : ?>
						<section class="kmd-home__section" aria-label="<?php esc_attr_e( 'Recently updated', 'kmd-docs-pro' ); ?>">
							<h2 class="kmd-home__section-title"><?php esc_html_e( 'Recently updated', 'kmd-docs-pro' ); ?></h2>
							<ul class="kmd-home__list">
								<?php foreach ( $recently_updated as $kmd_doc ) : ?>
									<li><a href="<?php echo esc_url( (string) get_permalink( $kmd_doc->id() ) ); ?>"><?php echo esc_html( $kmd_doc->title() ); ?></a></li>
								<?php endforeach; ?>
							</ul>
						</section>
					<?php endif; ?>
				<?php endif; ?>
			</div>
		</main>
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
