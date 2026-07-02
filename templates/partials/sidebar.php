<?php
/**
 * Left sidebar navigation (COMPONENT_LIBRARY.md #1): logo area, search
 * entry, version-selector foundation, and the collapsible, unlimited-depth
 * document tree. One markup tree serves both the static desktop column and
 * the mobile drawer — `assets/ts/frontend/sidebar.ts` only toggles a class
 * and manages focus; there is no separate mobile markup to keep in sync.
 *
 * @var list<array{document: \KMD\DocsPro\Models\Document, children: array<mixed>}> $tree              Document tree.
 * @var int                                                                          $current_id        Current document ID (0 on the archive).
 * @var string                                                                       $site_name         Site/brand name.
 * @var string                                                                       $home_url          Documentation home URL.
 * @var string                                                                       $version           Current version label, if any.
 * @var string                                                                       $logo_url          Configured logo attachment URL, or ''.
 * @var string                                                                       $logo_dark_url     Configured dark-mode logo attachment URL, or ''.
 * @var bool                                                                         $sticky            Whether the sidebar should render `position: sticky`.
 * @var bool                                                                         $collapsed_default Whether non-active branches start collapsed (Navigation setting).
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

// Recursively render one level of the nav tree. $nodes: tree nodes at this
// level; $depth: nesting depth (0 = top level, unused but documents intent
// for overrides); $ancestors: ancestor IDs of the current document (the
// branch to auto-expand, unless $collapsed_default forces everything shut).
$kmd_render_nav_level = function ( array $nodes, int $depth, array $ancestors ) use ( &$kmd_render_nav_level, $current_id, $collapsed_default ): string {
	if ( array() === $nodes ) {
		return '';
	}

	$html = '<ul class="kmd-sidebar__group" role="group">';

	foreach ( $nodes as $node ) {
		$doc          = $node['document'];
		$children     = $node['children'];
		$has_children = array() !== $children;
		$is_current   = $doc->id() === $current_id;
		$is_ancestor  = in_array( $doc->id(), $ancestors, true );
		$expanded     = ! $collapsed_default && ( $is_current || $is_ancestor );

		if ( $doc->is_hidden() ) {
			continue;
		}

		$html .= '<li class="kmd-sidebar__item' . ( $has_children ? ' kmd-sidebar__item--parent' : '' ) . '">';
		$html .= '<div class="kmd-sidebar__row">';

		if ( $has_children ) {
			$html .= sprintf(
				'<button type="button" class="kmd-sidebar__toggle" aria-expanded="%s" aria-controls="kmd-sidebar-group-%d" aria-label="%s"><svg width="14" height="14" aria-hidden="true"><use href="#kmd-icon-chevron-right"></use></svg></button>',
				$expanded ? 'true' : 'false',
				$doc->id(),
				esc_attr__( 'Toggle section', 'kmd-docs-pro' )
			);
		}

		$doc_link = get_permalink( $doc->id() );
		$doc_link = is_string( $doc_link ) && '' !== $doc_link ? $doc_link : '#';

		$html .= sprintf(
			'<a class="kmd-sidebar__link%s" href="%s"%s>%s<span>%s</span></a>',
			$is_current ? ' kmd-sidebar__link--current' : '',
			esc_url( $doc_link ),
			$is_current ? ' aria-current="page"' : '',
			'' !== $doc->icon() ? '<span class="dashicons ' . esc_attr( $doc->icon() ) . '" aria-hidden="true"></span>' : '',
			esc_html( $doc->title() )
		);

		$html .= '</div>';

		if ( $has_children ) {
			$html .= sprintf(
				'<div class="kmd-sidebar__children" id="kmd-sidebar-group-%d"%s>',
				$doc->id(),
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
		<?php if ( '' !== $version ) : ?>
			<button type="button" class="kmd-sidebar__version" data-kmd-component="version-selector" aria-haspopup="true">
				<?php echo esc_html( $version ); ?>
				<svg width="12" height="12" aria-hidden="true"><use href="#kmd-icon-chevron-down"></use></svg>
			</button>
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
