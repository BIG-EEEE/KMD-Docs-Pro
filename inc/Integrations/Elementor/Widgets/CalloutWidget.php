<?php
/**
 * Elementor integration — Callout widget.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Integrations\Elementor\Widgets;

use Elementor\Controls_Manager;

/**
 * The Elementor equivalent of `[kmd_callout]` / `inc/Blocks/CalloutBlock.php`
 * — renders through the exact same `callout` partial.
 */
class CalloutWidget extends AbstractKmdWidget {

	/**
	 * @var list<string>
	 */
	protected const TYPES = array( 'info', 'success', 'warning', 'danger', 'note', 'tip' );

	public function get_name(): string {
		return 'kmd-callout';
	}

	public function get_title(): string {
		return __( 'Callout', 'kmd-docs-pro' );
	}

	public function get_icon(): string {
		return 'eicon-alert';
	}

	protected function register_controls(): void {
		$this->start_controls_section(
			'content_section',
			array( 'label' => __( 'Callout', 'kmd-docs-pro' ) )
		);

		$this->add_control(
			'type',
			array(
				'label'   => __( 'Type', 'kmd-docs-pro' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'info',
				'options' => array(
					'info'    => __( 'Info', 'kmd-docs-pro' ),
					'success' => __( 'Success', 'kmd-docs-pro' ),
					'warning' => __( 'Warning', 'kmd-docs-pro' ),
					'danger'  => __( 'Danger', 'kmd-docs-pro' ),
					'note'    => __( 'Note', 'kmd-docs-pro' ),
					'tip'     => __( 'Tip', 'kmd-docs-pro' ),
				),
			)
		);

		$this->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'kmd-docs-pro' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'label_block' => true,
			)
		);

		$this->add_control(
			'content',
			array(
				'label'   => __( 'Content', 'kmd-docs-pro' ),
				'type'    => Controls_Manager::WYSIWYG,
				'default' => '',
			)
		);

		$this->end_controls_section();
	}

	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$type     = (string) $settings['type'];

		$this->render_via(
			'callout',
			array(
				'type'    => in_array( $type, static::TYPES, true ) ? $type : 'info',
				'title'   => $this->sanitizer()->text( $settings['title'] ?? '' ),
				'content' => $this->expand_shortcodes( (string) ( $settings['content'] ?? '' ) ),
			)
		);
	}
}
