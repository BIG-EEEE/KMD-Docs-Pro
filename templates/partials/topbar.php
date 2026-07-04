<?php
/**
 * Full-width top bar (COMPONENT_LIBRARY.md #14): brand/logo, version
 * selector, search trigger, optional integrator-supplied links
 * (`kmd_docs_pro/header/links` filter — empty by default; this plugin does
 * not invent placeholder GitHub/changelog links for a site that hasn't
 * configured any), and the theme toggle. Sits above the sidebar/content/TOC
 * body rather than only above the content column, so the brand and search
 * are always the first thing a reader sees regardless of viewport width.
 *
 * @var string                                     $site_name                Site/brand name.
 * @var string                                     $home_url                 Documentation home URL.
 * @var string                                     $version                  Current version label, if any.
 * @var list<array{slug: string, label: string}>   $version_options          Selectable versions (non-archived).
 * @var string                                     $current_version_slug     The active version's slug, or ''.
 * @var bool                                       $version_selector_enabled Whether to render the version `<select>`.
 * @var string                                     $logo_url                 Configured logo attachment URL, or ''.
 * @var string                                     $logo_dark_url            Configured dark-mode logo attachment URL, or ''.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

// Filters the extra links shown in the reader top bar.
// @param list<array{label: string, url: string}> $links Empty by default.
$kmd_raw_links = (array) apply_filters( 'kmd_docs_pro/header/links', array() );
$kmd_links     = array_values(
	array_filter(
		$kmd_raw_links,
		// Defensive: the @param above documents the filter's contract, not a runtime guarantee — a misbehaving integration could still return a malformed shape.
		// @phpstan-ignore-next-line isset.offset
		static fn ( $link ): bool => is_array( $link ) && isset( $link['url'], $link['label'] )
	)
);
?>
<div class="kmd-topbar" data-kmd-component="topbar">
	<button type="button" class="kmd-topbar__menu" data-kmd-sidebar-toggle aria-expanded="false" aria-controls="kmd-sidebar" aria-label="<?php esc_attr_e( 'Toggle navigation', 'kmd-docs-pro' ); ?>">
		<svg width="20" height="20" aria-hidden="true"><use href="#kmd-icon-menu"></use></svg>
	</button>

	<a class="kmd-topbar__brand" href="<?php echo esc_url( $home_url ); ?>">
		<?php if ( '' !== $logo_url || '' !== $logo_dark_url ) : ?>
			<?php if ( '' !== $logo_url ) : ?>
				<img class="kmd-topbar__logo-image kmd-topbar__logo-image--light" src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( $site_name ); ?>" />
			<?php endif; ?>
			<?php if ( '' !== $logo_dark_url ) : ?>
				<img class="kmd-topbar__logo-image kmd-topbar__logo-image--dark" src="<?php echo esc_url( $logo_dark_url ); ?>" alt="<?php echo esc_attr( $site_name ); ?>" />
			<?php elseif ( '' !== $logo_url ) : ?>
				<img class="kmd-topbar__logo-image kmd-topbar__logo-image--dark" src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( $site_name ); ?>" />
			<?php endif; ?>
		<?php else : ?>
			<svg width="24" height="24" aria-hidden="true"><use href="#kmd-icon-book"></use></svg>
		<?php endif; ?>
		<span><?php echo esc_html( $site_name ); ?></span>
	</a>

	<?php if ( $version_selector_enabled && count( $version_options ) > 1 ) : ?>
		<div class="kmd-topbar__version-wrap" data-kmd-component="version-selector" data-kmd-version-home="<?php echo esc_url( $home_url ); ?>">
			<select class="kmd-topbar__version-select" data-kmd-version-select aria-label="<?php esc_attr_e( 'Documentation version', 'kmd-docs-pro' ); ?>">
				<?php foreach ( $version_options as $kmd_version_option ) : ?>
					<option value="<?php echo esc_attr( $kmd_version_option['slug'] ); ?>" <?php selected( $kmd_version_option['slug'], $current_version_slug ); ?>><?php echo esc_html( $kmd_version_option['label'] ); ?></option>
				<?php endforeach; ?>
			</select>
			<svg class="kmd-topbar__version-chevron" width="12" height="12" aria-hidden="true"><use href="#kmd-icon-chevron-down"></use></svg>
		</div>
	<?php elseif ( '' !== $version ) : ?>
		<span class="kmd-topbar__version" data-kmd-component="version-label">
			<?php echo esc_html( $version ); ?>
		</span>
	<?php endif; ?>

	<button type="button" class="kmd-topbar__search" data-kmd-search-open>
		<svg width="16" height="16" aria-hidden="true"><use href="#kmd-icon-search"></use></svg>
		<span><?php esc_html_e( 'Search documentation…', 'kmd-docs-pro' ); ?></span>
		<span class="kmd-topbar__search-kbd"><kbd>Ctrl</kbd><kbd>K</kbd></span>
	</button>

	<?php foreach ( $kmd_links as $kmd_link ) : ?>
		<a class="kmd-topbar__link" href="<?php echo esc_url( (string) $kmd_link['url'] ); ?>">
			<?php echo esc_html( (string) $kmd_link['label'] ); ?>
		</a>
	<?php endforeach; ?>

	<div class="kmd-theme-toggle" data-kmd-component="theme-toggle" role="group" aria-label="<?php esc_attr_e( 'Color theme', 'kmd-docs-pro' ); ?>">
		<button type="button" class="kmd-theme-toggle__option" data-kmd-theme-option="light" aria-pressed="false" aria-label="<?php esc_attr_e( 'Light theme', 'kmd-docs-pro' ); ?>">
			<svg width="16" height="16" aria-hidden="true"><use href="#kmd-icon-sun"></use></svg>
		</button>
		<button type="button" class="kmd-theme-toggle__option" data-kmd-theme-option="dark" aria-pressed="false" aria-label="<?php esc_attr_e( 'Dark theme', 'kmd-docs-pro' ); ?>">
			<svg width="16" height="16" aria-hidden="true"><use href="#kmd-icon-moon"></use></svg>
		</button>
		<button type="button" class="kmd-theme-toggle__option" data-kmd-theme-option="system" aria-pressed="false" aria-label="<?php esc_attr_e( 'Match system theme', 'kmd-docs-pro' ); ?>">
			<svg width="16" height="16" aria-hidden="true"><use href="#kmd-icon-monitor"></use></svg>
		</button>
	</div>
</div>
