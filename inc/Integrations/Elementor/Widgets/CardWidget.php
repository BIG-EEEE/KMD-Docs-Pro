<?php
/**
 * Elementor integration — Card widget.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Integrations\Elementor\Widgets;

use Elementor\Controls_Manager;

/**
 * The Elementor equivalent of `[kmd_card]` / `inc/Blocks/CardBlock.php`.
 */
final class CardWidget extends AbstractKmdWidget {

	public function get_name(): string {
		return 'kmd-card';
	}

	public function get_title(): string {
		return __( 'Card', 'kmd-docs-pro' );
	}

	public function get_icon(): string {
		return 'eicon-post';
	}

	protected function register_controls(): void {
		$this->start_controls_section(
			'content_section',
			array( 'label' => __( 'Card', 'kmd-docs-pro' ) )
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
			'icon',
			array(
				'label'       => __( 'Icon slug', 'kmd-docs-pro' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'description' => __( 'A KMD Docs Pro icon slug, e.g. "book", "rocket".', 'kmd-docs-pro' ),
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
			'content',
			array(
				'label'   => __( 'Description', 'kmd-docs-pro' ),
				'type'    => Controls_Manager::WYSIWYG,
				'default' => '',
			)
		);

		$this->end_controls_section();
	}

	protected function render(): void {
		$settings = $this->get_settings_for_display();

		$this->render_via(
			'card',
			array(
				'title'   => $this->sanitizer()->text( $settings['title'] ?? '' ),
				'icon'    => $this->sanitizer()->text( $settings['icon'] ?? '' ),
				'url'     => $this->sanitizer()->url( $settings['url']['url'] ?? '' ),
				'content' => $this->expand_shortcodes( (string) ( $settings['content'] ?? '' ) ),
			)
		);
	}
}
