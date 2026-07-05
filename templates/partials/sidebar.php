<?php
/**
 * Left sidebar navigation (COMPONENT_LIBRARY.md #1): the collapsible,
 * unlimited-depth navigation tree, plus the "Powered by" footer credit at
 * the bottom of the column. Brand/logo, version selector, and search now
 * live in the full-width top bar (`partials/topbar.php`) instead of here —
 * this partial is nav-only (M11.2 layout change). One markup tree serves
 * both the static desktop column and the mobile drawer —
 * `assets/ts/frontend/sidebar.ts` only toggles a class and manages focus;
 * there is no separate mobile markup to keep in sync. M11.6: also renders
 * `$mobile_actions_html` — a `≤767px`-only overflow of whichever top-bar
 * items `_topbar.scss` hides at that width (version selector, integration
 * links, GitHub/profile buttons, Header Builder custom links), so they stay
 * reachable via the hamburger drawer instead of disappearing on a phone
 * (see `partials/header-actions.php`).
 *
 * M8: `$tree` nodes now come from `Services\NavigationService::tree_for()` —
 * either the fully automatic hierarchy tree or a manually configured
 * `Services\NavigationBuilder` override — normalized to one shape covering
 * documents, categories, external links, and section headings alike.
 *
 * @var list<array{type: string, document: ?\KMD\DocsPro\Models\Document, label: string, url: string, icon: string, children: array<mixed>}> $tree Navigation tree.
 * @var int                                                                          $current_id             Current document ID (0 on the archive).
 * @var bool                                                                         $sticky                 Whether the sidebar should render `position: sticky`.
 * @var bool                                                                         $collapsed_default      Whether non-active branches start collapsed (Navigation setting).
 * @var string                                                                       $mobile_actions_html    Rendered mobile-only overflow of the top bar's version/integration-links/GitHub/profile/custom items (see partials/header-actions.php) — empty string when there's nothing to show.
 * @var string                                                                       $footer_html            Rendered "Powered by" footer.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

use KMD\DocsPro\Support\Icon;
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
				'<button type="button" class="kmd-sidebar__toggle" aria-expanded="%s" aria-controls="kmd-sidebar-group-%d" aria-label="%s">%s</button>',
				$expanded ? 'true' : 'false',
				$node_id,
				esc_attr(
					sprintf(
						/* translators: %s: the navigation section's own label. */
						__( 'Toggle %s section', 'kmd-docs-pro' ),
						$node['label']
					)
				),
				Icon::render( 'chevron-right', array( 'size' => 14 ) )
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
				'<div class="kmd-sidebar__children%s" id="kmd-sidebar-group-%d"%s>',
				$expanded ? ' kmd-sidebar__children--open' : '',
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
	<button type="button" class="kmd-sidebar__close" data-kmd-sidebar-close aria-label="<?php esc_attr_e( 'Close navigation', 'kmd-docs-pro' ); ?>">
		<?php echo Icon::render( 'x', array( 'size' => 20 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static. ?>
	</button>
	<nav class="kmd-sidebar__nav" aria-label="<?php esc_attr_e( 'Documentation', 'kmd-docs-pro' ); ?>">
		<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built entirely from esc_html()/esc_attr()/esc_url()'d values above. ?>
		<?php echo $kmd_render_nav_level( $tree, 0, $kmd_ancestors ); ?>
	</nav>
	<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered via RenderingService from partials/header-actions.php; already fully escaped there. ?>
	<?php echo $mobile_actions_html; ?>
	<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered via RenderingService from partials/footer.php; already fully escaped there. ?>
	<?php echo $footer_html; ?>
</aside>
<div class="kmd-sidebar-overlay" data-kmd-sidebar-overlay hidden></div>
