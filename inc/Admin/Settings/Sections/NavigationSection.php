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
 * the M6 brief's "Navigation Settings" bullet list names explicitly. M8
 * added six more: related articles on/off + count, the version selector,
 * automatic slug-change redirects, and reading history/continue-reading.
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
			'show_related_articles'     => array(
				'type'        => 'bool',
				'label'       => __( 'Show related articles', 'kmd-docs-pro' ),
				'description' => __( 'Ranked by shared categories, tags, and indexed headings/keywords.', 'kmd-docs-pro' ),
				'default'     => true,
			),
			'related_articles_count'    => array(
				'type'    => 'int',
				'label'   => __( 'Maximum related articles shown', 'kmd-docs-pro' ),
				'default' => 5,
				'min'     => 1,
				'max'     => 20,
			),
			'version_selector_enabled'  => array(
				'type'        => 'bool',
				'label'       => __( 'Show the version selector', 'kmd-docs-pro' ),
				'description' => __( 'Only appears once more than one version is configured under Versions.', 'kmd-docs-pro' ),
				'default'     => true,
			),
			'redirects_enabled'         => array(
				'type'        => 'bool',
				'label'       => __( 'Automatically create redirects on slug change', 'kmd-docs-pro' ),
				'description' => __( 'When a document\'s URL changes, the old address 301-redirects to the new one instead of 404ing.', 'kmd-docs-pro' ),
				'default'     => true,
			),
			'reading_history_enabled'   => array(
				'type'        => 'bool',
				'label'       => __( 'Track recently viewed documents', 'kmd-docs-pro' ),
				'description' => __( 'Stored in the visitor\'s own browser (localStorage) — no server-side tracking.', 'kmd-docs-pro' ),
				'default'     => true,
			),
			'continue_reading_enabled'  => array(
				'type'    => 'bool',
				'label'   => __( 'Show "Continue reading" prompt', 'kmd-docs-pro' ),
				'default' => true,
			),
		);
	}
}
