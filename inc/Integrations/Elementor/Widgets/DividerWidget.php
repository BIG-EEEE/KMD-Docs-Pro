<?php
/**
 * Elementor integration — Divider widget.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Integrations\Elementor\Widgets;

use Elementor\Controls_Manager;

/**
 * The Elementor equivalent of `[kmd_divider]` / `inc/Blocks/DividerBlock.php`.
 */
final class DividerWidget extends AbstractKmdWidget {

	/**
	 * @var list<string>
	 */
	private const STYLES = array( 'solid', 'dashed', 'dotted' );

	/**
	 * @var list<string>
	 */
	private const SPACINGS = array( 'sm', 'md', 'lg' );

	public function get_name(): string {
		return 'kmd-divider';
	}

	public function get_title(): string {
		return __( 'Divider', 'kmd-docs-pro' );
	}

	public function get_icon(): string {
		return 'eicon-divider';
	}

	protected function register_controls(): void {
		$this->start_controls_section(
			'content_section',
			array( 'label' => __( 'Divider', 'kmd-docs-pro' ) )
		);

		$this->add_control(
			'style',
			array(
				'label'   => __( 'Style', 'kmd-docs-pro' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'solid',
				'options' => array(
					'solid'  => __( 'Solid', 'kmd-docs-pro' ),
					'dashed' => __( 'Dashed', 'kmd-docs-pro' ),
					'dotted' => __( 'Dotted', 'kmd-docs-pro' ),
				),
			)
		);

		$this->add_control(
			'spacing',
			array(
				'label'   => __( 'Spacing', 'kmd-docs-pro' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'md',
				'options' => array(
					'sm' => __( 'Small', 'kmd-docs-pro' ),
					'md' => __( 'Medium', 'kmd-docs-pro' ),
					'lg' => __( 'Large', 'kmd-docs-pro' ),
				),
			)
		);

		$this->end_controls_section();
	}

	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$style    = $this->sanitizer()->key( $settings['style'] ?? 'solid' );
		$spacing  = $this->sanitizer()->key( $settings['spacing'] ?? 'md' );

		$this->render_via(
			'divider',
			array(
				'style'   => in_array( $style, self::STYLES, true ) ? $style : 'solid',
				'spacing' => in_array( $spacing, self::SPACINGS, true ) ? $spacing : 'md',
			)
		);
	}
}
