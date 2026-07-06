<?php
/**
 * Elementor integration — Badge widget.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Integrations\Elementor\Widgets;

use Elementor\Controls_Manager;

/**
 * The Elementor equivalent of `[kmd_badge]` / `inc/Blocks/BadgeBlock.php`.
 */
final class BadgeWidget extends AbstractKmdWidget {

	/**
	 * @var list<string>
	 */
	private const TYPES = array( 'default', 'new', 'beta', 'deprecated', 'success', 'warning', 'danger' );

	public function get_name(): string {
		return 'kmd-badge';
	}

	public function get_title(): string {
		return __( 'Badge', 'kmd-docs-pro' );
	}

	public function get_icon(): string {
		return 'eicon-label';
	}

	protected function register_controls(): void {
		$this->start_controls_section(
			'content_section',
			array( 'label' => __( 'Badge', 'kmd-docs-pro' ) )
		);

		$this->add_control(
			'type',
			array(
				'label'   => __( 'Type', 'kmd-docs-pro' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'default',
				'options' => array(
					'default'    => __( 'Default', 'kmd-docs-pro' ),
					'new'        => __( 'New', 'kmd-docs-pro' ),
					'beta'       => __( 'Beta', 'kmd-docs-pro' ),
					'deprecated' => __( 'Deprecated', 'kmd-docs-pro' ),
					'success'    => __( 'Success', 'kmd-docs-pro' ),
					'warning'    => __( 'Warning', 'kmd-docs-pro' ),
					'danger'     => __( 'Danger', 'kmd-docs-pro' ),
				),
			)
		);

		$this->add_control(
			'label',
			array(
				'label'       => __( 'Label', 'kmd-docs-pro' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'New', 'kmd-docs-pro' ),
				'label_block' => true,
			)
		);

		$this->end_controls_section();
	}

	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$type     = (string) $settings['type'];

		$this->render_via(
			'badge',
			array(
				'type'  => in_array( $type, self::TYPES, true ) ? $type : 'default',
				'label' => $this->sanitizer()->text( wp_strip_all_tags( (string) ( $settings['label'] ?? '' ) ) ),
			)
		);
	}
}
