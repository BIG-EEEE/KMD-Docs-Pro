<?php
/**
 * Mobile overflow for the top bar's non-essential items (COMPONENT_LIBRARY.md
 * #14). `_topbar.scss` hides the version selector, integration links, and
 * GitHub/profile buttons below 768px to keep the top bar from overflowing on
 * a phone-width screen — brand, search, and the theme toggle stay visible
 * there and need no mobile equivalent. Without this partial, everything
 * `_topbar.scss` hides would simply be unreachable on a small screen; this
 * renders the same items again, as a vertical list, into the mobile sidebar
 * drawer (`partials/sidebar.php`), and `.kmd-sidebar__actions` is itself
 * only shown at that same `≤767px` breakpoint — so exactly one copy of each
 * item is ever visible at a time, whichever viewport width is active.
 *
 * Item order/visibility comes from the same `Services\HeaderService::items()`
 * list `partials/topbar.php` renders from, so a Header Builder override
 * (or its absence) affects both consistently.
 *
 * @var list<array{type: string, enabled: bool, label: string, url: string, icon: string, target: bool}> $header_items Resolved top-bar items.
 * @var list<array{slug: string, label: string}>   $version_options          Selectable versions (non-archived).
 * @var string                                     $current_version_slug     The active version's slug, or ''.
 * @var bool                                       $version_selector_enabled Whether to render the version `<select>`.
 * @var string                                     $home_url                 Documentation home URL.
 * @var string                                     $github_url               Configured GitHub link (General setting), or '' to hide the button.
 * @var string                                     $profile_url              Configured profile link (General setting), or '' to hide the button.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

use KMD\DocsPro\Support\Icon;

$kmd_raw_links = (array) apply_filters( 'kmd_docs_pro/header/links', array() );
$kmd_links     = array_values(
	array_filter(
		$kmd_raw_links,
		// @phpstan-ignore-next-line isset.offset
		static fn ( $link ): bool => is_array( $link ) && isset( $link['url'], $link['label'] )
	)
);

$kmd_action_renderers = array();

$kmd_action_renderers['version'] = function () use ( $version_selector_enabled, $version_options, $home_url, $current_version_slug ): string {
	ob_start();
	if ( $version_selector_enabled && count( $version_options ) > 1 ) :
		?>
		<div class="kmd-sidebar__actions-item" data-kmd-component="version-selector" data-kmd-version-home="<?php echo esc_url( $home_url ); ?>">
			<select class="kmd-sidebar__version-select" data-kmd-version-select aria-label="<?php esc_attr_e( 'Documentation version', 'kmd-docs-pro' ); ?>">
				<?php foreach ( $version_options as $kmd_version_option ) : ?>
					<option value="<?php echo esc_attr( $kmd_version_option['slug'] ); ?>" <?php selected( $kmd_version_option['slug'], $current_version_slug ); ?>><?php echo esc_html( $kmd_version_option['label'] ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<?php
	endif;
	return (string) ob_get_clean();
};

$kmd_action_renderers['integration_links'] = function () use ( $kmd_links ): string {
	ob_start();
	foreach ( $kmd_links as $kmd_link ) :
		?>
		<a class="kmd-sidebar__actions-item kmd-sidebar__action-link" href="<?php echo esc_url( (string) $kmd_link['url'] ); ?>">
			<?php echo esc_html( (string) $kmd_link['label'] ); ?>
		</a>
		<?php
	endforeach;
	return (string) ob_get_clean();
};

$kmd_action_renderers['github'] = function () use ( $github_url ): string {
	if ( '' === $github_url ) {
		return '';
	}
	ob_start();
	?>
	<a class="kmd-sidebar__actions-item kmd-sidebar__action-link" href="<?php echo esc_url( $github_url ); ?>" target="_blank" rel="noopener noreferrer">
		<?php echo Icon::render( 'github', array( 'size' => 16 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static. ?>
		<?php esc_html_e( 'View on GitHub', 'kmd-docs-pro' ); ?>
	</a>
	<?php
	return (string) ob_get_clean();
};

$kmd_action_renderers['profile'] = function () use ( $profile_url ): string {
	if ( '' === $profile_url ) {
		return '';
	}
	ob_start();
	?>
	<a class="kmd-sidebar__actions-item kmd-sidebar__action-link" href="<?php echo esc_url( $profile_url ); ?>">
		<?php echo Icon::render( 'user', array( 'size' => 16 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static. ?>
		<?php esc_html_e( 'Profile', 'kmd-docs-pro' ); ?>
	</a>
	<?php
	return (string) ob_get_clean();
};

/**
 * @param array{type: string, enabled: bool, label: string, url: string, icon: string, target: bool} $kmd_item Custom item.
 */
$kmd_render_custom_action = static function ( array $kmd_item ): string {
	if ( '' === $kmd_item['url'] || '' === $kmd_item['label'] ) {
		return '';
	}
	ob_start();
	?>
	<a class="kmd-sidebar__actions-item kmd-sidebar__action-link" href="<?php echo esc_url( $kmd_item['url'] ); ?>"<?php echo $kmd_item['target'] ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>
		<?php if ( '' !== $kmd_item['icon'] && Icon::has( $kmd_item['icon'] ) ) : ?>
			<?php echo Icon::render( $kmd_item['icon'], array( 'size' => 16 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static. ?>
		<?php endif; ?>
		<?php echo esc_html( $kmd_item['label'] ); ?>
	</a>
	<?php
	return (string) ob_get_clean();
};

$kmd_action_html = '';

foreach ( $header_items as $kmd_item ) {
	if ( ! $kmd_item['enabled'] ) {
		continue;
	}

	if ( 'custom' === $kmd_item['type'] ) {
		$kmd_action_html .= $kmd_render_custom_action( $kmd_item );
	} elseif ( isset( $kmd_action_renderers[ $kmd_item['type'] ] ) ) {
		$kmd_action_html .= $kmd_action_renderers[ $kmd_item['type'] ]();
	}
}
?>
<?php if ( '' !== trim( $kmd_action_html ) ) : ?>
	<div class="kmd-sidebar__actions">
		<?php echo $kmd_action_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built entirely from esc_html()/esc_attr()/esc_url()'d values and Icon::render(), which escapes its own attributes. ?>
	</div>
<?php endif; ?>
