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
 * M11.5 "Header Builder": item order/visibility comes from
 * `Services\HeaderService::items()` — the manual `Services\HeaderBuilder`
 * override when an admin has configured one (`KMD Docs Pro → Header`), or
 * this file's own fixed default order otherwise. Each built-in item's
 * *content* (URLs, version list, logo, etc.) is still resolved from its
 * real source below regardless of override state — the builder only
 * controls whether/where that content appears, never what it is. Only a
 * `type: 'custom'` item carries its own label/url/icon/target, since it has
 * no other source of truth. The mobile hamburger toggle is structural
 * navigation chrome, not a content item, so it isn't part of this list and
 * always renders first, unconditionally.
 *
 * @var list<array{type: string, enabled: bool, label: string, url: string, icon: string, target: bool}> $header_items Resolved top-bar items.
 * @var string                                     $site_name                Site/brand name.
 * @var string                                     $home_url                 Documentation home URL.
 * @var string                                     $version                  Current version label, if any.
 * @var list<array{slug: string, label: string}>   $version_options          Selectable versions (non-archived).
 * @var string                                     $current_version_slug     The active version's slug, or ''.
 * @var bool                                       $version_selector_enabled Whether to render the version `<select>`.
 * @var string                                     $logo_url                 Configured logo attachment URL, or ''.
 * @var string                                     $logo_dark_url            Configured dark-mode logo attachment URL, or ''.
 * @var string                                     $github_url               Configured GitHub link (General setting), or '' to hide the button.
 * @var string                                     $profile_url              Configured profile link (General setting), or '' to hide the button.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

use KMD\DocsPro\Support\Icon;

// Filters the extra links shown in the reader top bar's "integration_links" slot.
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

// One render closure per built-in item type — reorganized from this
// partial's original fixed source order into a lookup table so the loop at
// the bottom can render items in whatever order Services\HeaderService
// resolves (the fixed default order, or a Header Builder override), not
// just the order they happen to be declared in this file. Each closure's
// markup/escaping is otherwise unchanged from before the Header Builder.
$kmd_item_renderers = array();

$kmd_item_renderers['brand'] = function () use ( $site_name, $home_url, $logo_url, $logo_dark_url ): string {
	ob_start();
	?>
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
			<?php echo Icon::render( 'book', array( 'size' => 24 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static. ?>
		<?php endif; ?>
		<span class="kmd-topbar__brand-text">
			<span class="kmd-topbar__brand-name"><?php echo esc_html( $site_name ); ?></span>
		</span>
	</a>
	<?php
	return (string) ob_get_clean();
};

$kmd_item_renderers['version'] = function () use ( $version_selector_enabled, $version_options, $home_url, $current_version_slug, $version ): string {
	ob_start();
	if ( $version_selector_enabled && count( $version_options ) > 1 ) :
		?>
		<div class="kmd-topbar__version-wrap" data-kmd-component="version-selector" data-kmd-version-home="<?php echo esc_url( $home_url ); ?>">
			<select class="kmd-topbar__version-select" data-kmd-version-select aria-label="<?php esc_attr_e( 'Documentation version', 'kmd-docs-pro' ); ?>">
				<?php foreach ( $version_options as $kmd_version_option ) : ?>
					<option value="<?php echo esc_attr( $kmd_version_option['slug'] ); ?>" <?php selected( $kmd_version_option['slug'], $current_version_slug ); ?>><?php echo esc_html( $kmd_version_option['label'] ); ?></option>
				<?php endforeach; ?>
			</select>
			<?php
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static.
			echo Icon::render(
				'chevron-down',
				array(
					'class' => 'kmd-topbar__version-chevron',
					'size'  => 12,
				)
			);
			?>
		</div>
		<?php
	elseif ( '' !== $version ) :
		?>
		<span class="kmd-topbar__version" data-kmd-component="version-label">
			<?php echo esc_html( $version ); ?>
		</span>
		<?php
	endif;
	return (string) ob_get_clean();
};

$kmd_item_renderers['search'] = function (): string {
	ob_start();
	?>
	<button type="button" class="kmd-topbar__search" data-kmd-search-open>
		<?php echo Icon::render( 'search', array( 'size' => 16 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static. ?>
		<span><?php esc_html_e( 'Search documentation…', 'kmd-docs-pro' ); ?></span>
		<span class="kmd-topbar__search-kbd"><kbd>Ctrl</kbd><kbd>K</kbd></span>
	</button>
	<?php
	return (string) ob_get_clean();
};

$kmd_item_renderers['integration_links'] = function () use ( $kmd_links ): string {
	ob_start();
	foreach ( $kmd_links as $kmd_link ) :
		?>
		<a class="kmd-topbar__link" href="<?php echo esc_url( (string) $kmd_link['url'] ); ?>">
			<?php echo esc_html( (string) $kmd_link['label'] ); ?>
		</a>
		<?php
	endforeach;
	return (string) ob_get_clean();
};

$kmd_item_renderers['theme_toggle'] = function (): string {
	ob_start();
	?>
	<div class="kmd-theme-toggle" data-kmd-component="theme-toggle" role="group" aria-label="<?php esc_attr_e( 'Color theme', 'kmd-docs-pro' ); ?>">
		<button type="button" class="kmd-theme-toggle__option" data-kmd-theme-option="light" aria-pressed="false" aria-label="<?php esc_attr_e( 'Light theme', 'kmd-docs-pro' ); ?>">
			<?php echo Icon::render( 'sun', array( 'size' => 16 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static. ?>
		</button>
		<button type="button" class="kmd-theme-toggle__option" data-kmd-theme-option="dark" aria-pressed="false" aria-label="<?php esc_attr_e( 'Dark theme', 'kmd-docs-pro' ); ?>">
			<?php echo Icon::render( 'moon', array( 'size' => 16 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static. ?>
		</button>
		<button type="button" class="kmd-theme-toggle__option" data-kmd-theme-option="system" aria-pressed="false" aria-label="<?php esc_attr_e( 'Match system theme', 'kmd-docs-pro' ); ?>">
			<?php echo Icon::render( 'monitor', array( 'size' => 16 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static. ?>
		</button>
	</div>
	<?php
	return (string) ob_get_clean();
};

$kmd_item_renderers['github'] = function () use ( $github_url ): string {
	if ( '' === $github_url ) {
		return '';
	}
	ob_start();
	?>
	<a class="kmd-topbar__icon-btn kmd-topbar__icon-btn--github" href="<?php echo esc_url( $github_url ); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php esc_attr_e( 'View on GitHub', 'kmd-docs-pro' ); ?>" title="<?php esc_attr_e( 'View on GitHub', 'kmd-docs-pro' ); ?>">
		<?php echo Icon::render( 'github', array( 'size' => 18 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static. ?>
	</a>
	<?php
	return (string) ob_get_clean();
};

$kmd_item_renderers['profile'] = function () use ( $profile_url ): string {
	if ( '' === $profile_url ) {
		return '';
	}
	ob_start();
	?>
	<a class="kmd-topbar__icon-btn kmd-topbar__icon-btn--profile" href="<?php echo esc_url( $profile_url ); ?>" aria-label="<?php esc_attr_e( 'Profile', 'kmd-docs-pro' ); ?>" title="<?php esc_attr_e( 'Profile', 'kmd-docs-pro' ); ?>">
		<?php
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static.
		echo Icon::render(
			'user',
			array( 'size' => 18 )
		);
		?>
	</a>
	<?php
	return (string) ob_get_clean();
};

/**
 * A fully admin-defined item (Header Builder "Add Custom Link") — the only
 * item type with its own label/url/icon/target, since it has no other
 * settings source to read from.
 *
 * @param array{type: string, enabled: bool, label: string, url: string, icon: string, target: bool} $kmd_item Custom item.
 */
$kmd_render_custom_item = static function ( array $kmd_item ): string {
	if ( '' === $kmd_item['url'] || '' === $kmd_item['label'] ) {
		return '';
	}
	ob_start();
	?>
	<a class="kmd-topbar__link kmd-topbar__link--custom" href="<?php echo esc_url( $kmd_item['url'] ); ?>"<?php echo $kmd_item['target'] ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>
		<?php if ( '' !== $kmd_item['icon'] && Icon::has( $kmd_item['icon'] ) ) : ?>
			<?php echo Icon::render( $kmd_item['icon'], array( 'size' => 16 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static. ?>
		<?php endif; ?>
		<?php echo esc_html( $kmd_item['label'] ); ?>
	</a>
	<?php
	return (string) ob_get_clean();
};
?>
<div class="kmd-topbar" data-kmd-component="topbar">
	<button type="button" class="kmd-topbar__menu" data-kmd-sidebar-toggle aria-expanded="false" aria-controls="kmd-sidebar" aria-label="<?php esc_attr_e( 'Toggle navigation', 'kmd-docs-pro' ); ?>">
		<?php echo Icon::render( 'menu', array( 'size' => 20 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static. ?>
	</button>

	<?php foreach ( $header_items as $kmd_item ) : ?>
		<?php if ( $kmd_item['enabled'] && 'custom' === $kmd_item['type'] ) : ?>
			<?php echo $kmd_render_custom_item( $kmd_item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built entirely from esc_html()/esc_attr()/esc_url()'d values inside the closure above. ?>
		<?php elseif ( $kmd_item['enabled'] && isset( $kmd_item_renderers[ $kmd_item['type'] ] ) ) : ?>
			<?php echo $kmd_item_renderers[ $kmd_item['type'] ](); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each closure above is built entirely from esc_html()/esc_attr()/esc_url()'d values and Icon::render(), which escapes its own attributes. ?>
		<?php endif; ?>
	<?php endforeach; ?>
</div>
