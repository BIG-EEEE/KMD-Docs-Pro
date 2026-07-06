<?php
/**
 * Elementor integration — Button widget.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Integrations\Elementor\Widgets;

use Elementor\Controls_Manager;

/**
 * The Elementor equivalent of `[kmd_button]` / `inc/Blocks/ButtonBlock.php`.
 */
final class ButtonWidget extends AbstractKmdWidget {

	public function get_name(): string {
		return 'kmd-button';
	}

	public function get_title(): string {
		return __( 'Button', 'kmd-docs-pro' );
	}

	public function get_icon(): string {
		return 'eicon-button';
	}

	protected function register_controls(): void {
		$this->start_controls_section(
			'content_section',
			array( 'label' => __( 'Button', 'kmd-docs-pro' ) )
		);

		$this->add_control(
			'label',
			array(
				'label'       => __( 'Label', 'kmd-docs-pro' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Click here', 'kmd-docs-pro' ),
				'label_block' => true,
			)
		);

		$this->add_control(
			'url',
			array(
				'label'       => __( 'Link', 'kmd-docs-pro' ),
				'type'        => Controls_Manager::URL,
				'default'     => array( 'url' => '' ),
				'label_block' => true,
			)
		);

		$this->add_control(
			'variant',
			array(
				'label'   => __( 'Variant', 'kmd-docs-pro' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'primary',
				'options' => array(
					'primary'   => __( 'Primary', 'kmd-docs-pro' ),
					'secondary' => __( 'Secondary', 'kmd-docs-pro' ),
					'ghost'     => __( 'Ghost', 'kmd-docs-pro' ),
				),
			)
		);

		$this->add_control(
			'size',
			array(
				'label'   => __( 'Size', 'kmd-docs-pro' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'md',
				'options' => array(
					'sm' => __( 'Small', 'kmd-docs-pro' ),
					'md' => __( 'Medium', 'kmd-docs-pro' ),
				),
			)
		);

		$this->add_control(
			'icon',
			array(
				'label'       => __( 'Icon slug', 'kmd-docs-pro' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'description' => __( 'A KMD Docs Pro icon slug, e.g. "arrow-right".', 'kmd-docs-pro' ),
			)
		);

		$this->add_control(
			'target',
			array(
				'label'        => __( 'Open in new tab', 'kmd-docs-pro' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);

		$this->end_controls_section();
	}

	protected function render(): void {
		$settings = $this->get_settings_for_display();

		$this->render_via(
			'button',
			array(
				'url'     => $this->sanitizer()->url( $settings['url']['url'] ?? '' ),
				'label'   => $this->sanitizer()->text( $settings['label'] ?? '' ),
				'variant' => $this->sanitizer()->select( $settings['variant'] ?? 'primary', array( 'primary', 'secondary', 'ghost' ), 'primary' ),
				'size'    => $this->sanitizer()->select( $settings['size'] ?? 'md', array( 'sm', 'md' ), 'md' ),
				'icon'    => $this->sanitizer()->text( $settings['icon'] ?? '' ),
				'target'  => 'yes' === ( $settings['target'] ?? '' ),
			)
		);
	}
}
