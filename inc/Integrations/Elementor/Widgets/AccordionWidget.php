<?php
/**
 * Elementor integration — Accordion widget.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Integrations\Elementor\Widgets;

use Elementor\Controls_Manager;
use Elementor\Repeater;

/**
 * The Elementor equivalent of `[kmd_accordion]`/`[kmd_accordion_item]`
 * (`inc/Blocks/AccordionBlock.php`/`AccordionItemBlock.php`). Uses a single
 * self-contained widget with a Repeater control for items rather than
 * mirroring the Gutenberg parent/child InnerBlocks split — Elementor's own
 * idiomatic pattern for list-shaped content (see its built-in Accordion
 * widget), and better authoring UX than nesting a second widget type.
 */
final class AccordionWidget extends AbstractKmdWidget {

	public function get_name(): string {
		return 'kmd-accordion';
	}

	public function get_title(): string {
		return __( 'Accordion', 'kmd-docs-pro' );
	}

	public function get_icon(): string {
		return 'eicon-accordion';
	}

	protected function register_controls(): void {
		$this->start_controls_section(
			'content_section',
			array( 'label' => __( 'Accordion', 'kmd-docs-pro' ) )
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'kmd-docs-pro' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'label_block' => true,
			)
		);
		$repeater->add_control(
			'open',
			array(
				'label'        => __( 'Open by default', 'kmd-docs-pro' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);
		$repeater->add_control(
			'content',
			array(
				'label'   => __( 'Content', 'kmd-docs-pro' ),
				'type'    => Controls_Manager::WYSIWYG,
				'default' => '',
			)
		);

		$this->add_control(
			'items',
			array(
				'label'       => __( 'Items', 'kmd-docs-pro' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'default'     => array(),
				'title_field' => '{{{ title }}}',
			)
		);

		$this->end_controls_section();
	}

	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$items    = is_array( $settings['items'] ?? null ) ? $settings['items'] : array();

		$content = '';

		foreach ( $items as $item ) {
			$item     = (array) $item;
			$content .= $this->renderer()->render_component(
				'accordion-item',
				array(
					'title'   => $this->sanitizer()->text( $item['title'] ?? '' ),
					'open'    => 'yes' === ( $item['open'] ?? '' ),
					'content' => $this->expand_shortcodes( (string) ( $item['content'] ?? '' ) ),
				)
			);
		}

		$this->render_via( 'accordion', array( 'content' => $content ) );
	}
}
