<?php
/**
 * Elementor integration — Code Group widget.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Integrations\Elementor\Widgets;

use Elementor\Controls_Manager;
use Elementor\Repeater;

/**
 * The Elementor equivalent of `[kmd_codegroup]` — a tabbed set of Code
 * blocks. Extends {@see CodeWidget} to reuse its `code_view_model()` for
 * each repeater item (identical field set to the standalone Code widget's
 * top-level settings), rather than duplicating that mapping.
 */
final class CodeGroupWidget extends CodeWidget {

	public function get_name(): string {
		return 'kmd-code-group';
	}

	public function get_title(): string {
		return __( 'Code Group', 'kmd-docs-pro' );
	}

	public function get_icon(): string {
		return 'eicon-code-highlight';
	}

	protected function register_controls(): void {
		$this->start_controls_section(
			'content_section',
			array( 'label' => __( 'Code Group', 'kmd-docs-pro' ) )
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'lang',
			array(
				'label'   => __( 'Language', 'kmd-docs-pro' ),
				'type'    => Controls_Manager::TEXT,
				'default' => 'text',
			)
		);
		$repeater->add_control(
			'label',
			array(
				'label'   => __( 'Tab label', 'kmd-docs-pro' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '',
			)
		);
		$repeater->add_control(
			'code',
			array(
				'label'   => __( 'Code', 'kmd-docs-pro' ),
				'type'    => Controls_Manager::CODE,
				'default' => '',
			)
		);
		$repeater->add_control(
			'numbers',
			array(
				'label'        => __( 'Show line numbers', 'kmd-docs-pro' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$repeater->add_control(
			'highlight',
			array(
				'label'   => __( 'Highlighted lines', 'kmd-docs-pro' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '',
			)
		);
		$repeater->add_control(
			'wrap',
			array(
				'label'        => __( 'Wrap long lines', 'kmd-docs-pro' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'tabs',
			array(
				'label'       => __( 'Tabs', 'kmd-docs-pro' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'default'     => array(),
				'title_field' => '{{{ label || lang }}}',
			)
		);

		$this->end_controls_section();
	}

	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$tabs     = is_array( $settings['tabs'] ?? null ) ? $settings['tabs'] : array();

		$content = '';

		foreach ( $tabs as $tab ) {
			$content .= $this->renderer()->render_component( 'code', $this->code_view_model( (array) $tab ) );
		}

		$this->render_via(
			'codegroup',
			array(
				'group_id' => 'kmd-codegroup-' . wp_unique_id(),
				'content'  => $content,
			)
		);
	}
}
