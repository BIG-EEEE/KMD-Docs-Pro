<?php
/**
 * Reader settings section.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Admin\Settings\Sections;

use KMD\DocsPro\Admin\Settings\AbstractSettingsSection;

/**
 * The reading experience itself — distinct from {@see NavigationSection}'s
 * chrome (sidebar/TOC/breadcrumbs/pager), which controls how a reader gets
 * *to* content, not how it reads once there.
 */
final class ReaderSection extends AbstractSettingsSection {

	public function slug(): string {
		return 'reader';
	}

	public function label(): string {
		return __( 'Reader', 'kmd-docs-pro' );
	}

	public function icon(): string {
		return 'layout';
	}

	public function description(): string {
		return __( 'The reading experience: table of contents, text size, and the feedback widget.', 'kmd-docs-pro' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function fields(): array {
		return array(
			'show_toc'             => array(
				'type'        => 'bool',
				'label'       => __( 'Show table of contents', 'kmd-docs-pro' ),
				'description' => __( 'Whether the on-page outline renders in the right rail at all.', 'kmd-docs-pro' ),
				'default'     => true,
			),
			'content_font_scale'   => array(
				'type'    => 'select',
				'label'   => __( 'Article text size', 'kmd-docs-pro' ),
				'default' => 'default',
				'choices' => array(
					'small'   => __( 'Small', 'kmd-docs-pro' ),
					'default' => __( 'Default', 'kmd-docs-pro' ),
					'large'   => __( 'Large', 'kmd-docs-pro' ),
				),
			),
			'reading_speed_wpm'    => array(
				'type'        => 'int',
				'label'       => __( 'Reading speed (words per minute)', 'kmd-docs-pro' ),
				'description' => __( 'Used to estimate each document\'s reading time.', 'kmd-docs-pro' ),
				'default'     => 200,
				'min'         => 100,
				'max'         => 400,
			),
			'show_feedback_widget' => array(
				'type'    => 'bool',
				'label'   => __( 'Show the "Was this helpful?" widget', 'kmd-docs-pro' ),
				'default' => true,
			),
			'show_reading_time'    => array(
				'type'        => 'bool',
				'label'       => __( 'Show estimated reading time', 'kmd-docs-pro' ),
				'description' => __( 'Whether the "N min read" estimate renders in the table of contents rail.', 'kmd-docs-pro' ),
				'default'     => true,
			),
			'show_back_to_top'     => array(
				'type'    => 'bool',
				'label'   => __( 'Show the "Back to top" button', 'kmd-docs-pro' ),
				'default' => true,
			),
		);
	}
}
