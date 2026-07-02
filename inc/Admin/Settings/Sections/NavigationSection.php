<?php
/**
 * Navigation settings section.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Admin\Settings\Sections;

use KMD\DocsPro\Admin\Settings\AbstractSettingsSection;

/**
 * How a reader moves around the documentation: the sidebar, TOC scroll-spy,
 * breadcrumbs, prev/next pager, and reading-progress bar — the six fields
 * the M6 brief's "Navigation Settings" bullet list names explicitly.
 */
final class NavigationSection extends AbstractSettingsSection {

	public function slug(): string {
		return 'navigation';
	}

	public function label(): string {
		return __( 'Navigation', 'kmd-docs-pro' );
	}

	public function icon(): string {
		return 'compass';
	}

	public function description(): string {
		return __( 'Sidebar, breadcrumbs, pager, and reading progress.', 'kmd-docs-pro' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function fields(): array {
		return array(
			'sidebar_collapsed_default' => array(
				'type'        => 'bool',
				'label'       => __( 'Collapse the sidebar by default', 'kmd-docs-pro' ),
				'description' => __( 'A visitor\'s own toggle choice, once made, is still remembered afterward.', 'kmd-docs-pro' ),
				'default'     => false,
			),
			'sticky_sidebar'            => array(
				'type'        => 'bool',
				'label'       => __( 'Sticky sidebar', 'kmd-docs-pro' ),
				'description' => __( 'Keeps the sidebar in view while scrolling, instead of scrolling away with the page.', 'kmd-docs-pro' ),
				'default'     => true,
			),
			'toc_behavior'              => array(
				'type'    => 'select',
				'label'   => __( 'Table of contents behavior', 'kmd-docs-pro' ),
				'default' => 'scrollspy',
				'choices' => array(
					'scrollspy' => __( 'Highlight the current section while scrolling', 'kmd-docs-pro' ),
					'static'    => __( 'Static (no scroll tracking)', 'kmd-docs-pro' ),
				),
			),
			'show_breadcrumbs'          => array(
				'type'    => 'bool',
				'label'   => __( 'Show breadcrumbs', 'kmd-docs-pro' ),
				'default' => true,
			),
			'show_prev_next'            => array(
				'type'    => 'bool',
				'label'   => __( 'Show previous/next pager', 'kmd-docs-pro' ),
				'default' => true,
			),
			'show_reading_progress'     => array(
				'type'    => 'bool',
				'label'   => __( 'Show reading progress bar', 'kmd-docs-pro' ),
				'default' => true,
			),
		);
	}
}
