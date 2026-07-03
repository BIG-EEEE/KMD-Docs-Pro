<?php
/**
 * Left sidebar navigation (COMPONENT_LIBRARY.md #1): logo area, search
 * entry, a real version selector, and the collapsible, unlimited-depth
 * navigation tree. One markup tree serves both the static desktop column and
 * the mobile drawer — `assets/ts/frontend/sidebar.ts` only toggles a class
 * and manages focus; there is no separate mobile markup to keep in sync.
 *
 * M8: `$tree` nodes now come from `Services\NavigationService::tree_for()` —
 * either the fully automatic hierarchy tree or a manually configured
 * `Services\NavigationBuilder` override — normalized to one shape covering
 * documents, categories, external links, and section headings alike.
 *
 * @var list<array{type: string, document: ?\KMD\DocsPro\Models\Document, label: string, url: string, icon: string, children: array<mixed>}> $tree Navigation tree.
 * @var int                                                                          $current_id             Current document ID (0 on the archive).
 * @var string                                                                       $site_name              Site/brand name.
 * @var string                                                                       $home_url               Documentation home URL.
 * @var string                                                                       $version                Current version label, if any.
 * @var list<array{slug: string, label: string}>                                     $version_options        Selectable versions (non-archived).
 * @var string                                                                       $current_version_slug   The active version's slug, or ''.
 * @var bool                                                                         $version_selector_enabled Whether to render the version `<select>`.
 * @var string                                                                       $logo_url               Configured logo attachment URL, or ''.
 * @var string                                                                       $logo_dark_url          Configured dark-mode logo attachment URL, or ''.
 * @var bool                                                                         $sticky                 Whether the sidebar should render `position: sticky`.
 * @var bool                                                                         $collapsed_default      Whether non-active branches start collapsed (Navigation setting).
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

use KMD\DocsPro\Support\IconHelper;

$kmd_home_host = (string) wp_parse_url( home_url(), PHP_URL_HOST );

// Recursively render one level of the nav tree. $nodes: tree nodes at this
// level; $depth: nesting depth (0 = top level, unused but documents intent
// for overrides); $ancestors: ancestor IDs of the current document (the
// branch to auto-expand, unless $collapsed_default forces everything shut).
$kmd_render_nav_level = function ( array $nodes, int $depth, array $ancestors ) use ( &$kmd_render_nav_level, $current_id, $collapsed_default, $kmd_home_host ): string {
	if ( array() === $nodes ) {
		return '';
	}

	$html = '<ul class="kmd-sidebar__group" role="group">';

	foreach ( $nodes as $node ) {
		$type = $node['type'];

		if ( 'heading' === $type ) {
			$html .= '<li class="kmd-sidebar__item kmd-sidebar__item--heading" role="presentation">' . esc_html( $node['label'] ) . '</li>';
			continue;
		}

		$doc          = $node['document'];
		$children     = $node['children'];
		$has_children = array() !== $children;
		$node_id      = 'document' === $type && null !== $doc ? $doc->id() : abs( crc32( $node['url'] . $node['label'] ) );
		$is_current   = null !== $doc && $doc->id() === $current_id;
		$is_ancestor  = null !== $doc && in_array( $doc->id(), $ancestors, true );
		$expanded     = ! $collapsed_default && ( $is_current || $is_ancestor );
		$is_external  = 'link' === $type && '' !== (string) wp_parse_url( $node['url'], PHP_URL_HOST ) && wp_parse_url( $node['url'], PHP_URL_HOST ) !== $kmd_home_host;

		$html .= '<li class="kmd-sidebar__item' . ( $has_children ? ' kmd-sidebar__item--parent' : '' ) . '">';
		$html .= '<div class="kmd-sidebar__row">';

		if ( $has_children ) {
			$html .= sprintf(
				'<button type="button" class="kmd-sidebar__toggle" aria-expanded="%s" aria-controls="kmd-sidebar-group-%d" aria-label="%s"><svg width="14" height="14" aria-hidden="true"><use href="#kmd-icon-chevron-right"></use></svg></button>',
				$expanded ? 'true' : 'false',
				$node_id,
				esc_attr(
					sprintf(
						/* translators: %s: the navigation section's own label. */
						__( 'Toggle %s section', 'kmd-docs-pro' ),
						$node['label']
					)
				)
			);
		}

		$html .= sprintf(
			'<a class="kmd-sidebar__link%s" href="%s"%s%s>%s<span>%s</span></a>',
			$is_current ? ' kmd-sidebar__link--current' : '',
			esc_url( '' !== $node['url'] ? $node['url'] : '#' ),
			$is_current ? ' aria-current="page"' : '',
			$is_external ? ' target="_blank" rel="noopener noreferrer"' : '',
			'' !== $node['icon'] ? '<span class="kmd-sidebar__link-icon">' . IconHelper::render( $node['icon'], 14 ) . '</span>' : '',
			esc_html( $node['label'] )
		);

		$html .= '</div>';

		if ( $has_children ) {
			$html .= sprintf(
				'<div class="kmd-sidebar__children" id="kmd-sidebar-group-%d"%s>',
				$node_id,
				$expanded ? '' : ' hidden'
			);
			$html .= $kmd_render_nav_level( $children, $depth + 1, $ancestors );
			$html .= '</div>';
		}

		$html .= '</li>';
	}

	$html .= '</ul>';

	return $html;
};

$kmd_ancestors = array();
$kmd_cursor    = $current_id;

while ( $kmd_cursor > 0 ) {
	$kmd_parent = wp_get_post_parent_id( $kmd_cursor );

	if ( ! $kmd_parent ) {
		break;
	}

	$kmd_ancestors[] = $kmd_parent;
	$kmd_cursor      = $kmd_parent;
}
?>
<aside class="kmd-sidebar<?php echo $sticky ? '' : ' kmd-sidebar--static'; ?>" id="kmd-sidebar" data-kmd-component="sidebar">
	<div class="kmd-sidebar__header">
		<a class="kmd-sidebar__logo" href="<?php echo esc_url( $home_url ); ?>">
			<?php if ( '' !== $logo_url || '' !== $logo_dark_url ) : ?>
				<?php if ( '' !== $logo_url ) : ?>
					<img class="kmd-sidebar__logo-image kmd-sidebar__logo-image--light" src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( $site_name ); ?>" />
				<?php endif; ?>
				<?php if ( '' !== $logo_dark_url ) : ?>
					<img class="kmd-sidebar__logo-image kmd-sidebar__logo-image--dark" src="<?php echo esc_url( $logo_dark_url ); ?>" alt="<?php echo esc_attr( $site_name ); ?>" />
				<?php elseif ( '' !== $logo_url ) : ?>
					<img class="kmd-sidebar__logo-image kmd-sidebar__logo-image--dark" src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( $site_name ); ?>" />
				<?php endif; ?>
			<?php else : ?>
				<svg width="22" height="22" aria-hidden="true"><use href="#kmd-icon-book"></use></svg>
				<span><?php echo esc_html( $site_name ); ?></span>
			<?php endif; ?>
		</a>
		<?php if ( $version_selector_enabled && count( $version_options ) > 1 ) : ?>
			<div class="kmd-sidebar__version-select-wrap" data-kmd-component="version-selector" data-kmd-version-home="<?php echo esc_url( $home_url ); ?>">
				<svg class="kmd-sidebar__version-icon" width="14" height="14" aria-hidden="true"><use href="#kmd-icon-exchange"></use></svg>
				<select class="kmd-sidebar__version-select" data-kmd-version-select aria-label="<?php esc_attr_e( 'Documentation version', 'kmd-docs-pro' ); ?>">
					<?php foreach ( $version_options as $kmd_version_option ) : ?>
						<option value="<?php echo esc_attr( $kmd_version_option['slug'] ); ?>" <?php selected( $kmd_version_option['slug'], $current_version_slug ); ?>><?php echo esc_html( $kmd_version_option['label'] ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
		<?php elseif ( '' !== $version ) : ?>
			<span class="kmd-sidebar__version" data-kmd-component="version-label">
				<?php echo esc_html( $version ); ?>
			</span>
		<?php endif; ?>
		<button type="button" class="kmd-sidebar__close" data-kmd-sidebar-close aria-label="<?php esc_attr_e( 'Close navigation', 'kmd-docs-pro' ); ?>">
			<svg width="20" height="20" aria-hidden="true"><use href="#kmd-icon-x"></use></svg>
		</button>
	</div>
	<button type="button" class="kmd-sidebar__search" data-kmd-search-open>
		<svg width="16" height="16" aria-hidden="true"><use href="#kmd-icon-search"></use></svg>
		<span><?php esc_html_e( 'Search documentation…', 'kmd-docs-pro' ); ?></span>
		<span class="kmd-sidebar__search-kbd"><kbd>Ctrl</kbd><kbd>K</kbd></span>
	</button>
	<nav class="kmd-sidebar__nav" aria-label="<?php esc_attr_e( 'Documentation', 'kmd-docs-pro' ); ?>">
		<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built entirely from esc_html()/esc_attr()/esc_url()'d values above. ?>
		<?php echo $kmd_render_nav_level( $tree, 0, $kmd_ancestors ); ?>
	</nav>
</aside>
<div class="kmd-sidebar-overlay" data-kmd-sidebar-overlay hidden></div>
