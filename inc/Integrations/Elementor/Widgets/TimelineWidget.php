<?php
/**
 * Elementor integration — Timeline widget.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Integrations\Elementor\Widgets;

use Elementor\Controls_Manager;
use Elementor\Repeater;

/**
 * The Elementor equivalent of `[kmd_timeline]`/`[kmd_timeline_item]` — one
 * self-contained widget with a Repeater control (see `AccordionWidget`'s
 * docblock for why). No matching block exists yet.
 */
final class TimelineWidget extends AbstractKmdWidget {

	public function get_name(): string {
		return 'kmd-timeline';
	}

	public function get_title(): string {
		return __( 'Timeline', 'kmd-docs-pro' );
	}

	public function get_icon(): string {
		return 'eicon-time-line';
	}

	protected function register_controls(): void {
		$this->start_controls_section(
			'content_section',
			array( 'label' => __( 'Timeline', 'kmd-docs-pro' ) )
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'date',
			array(
				'label'   => __( 'Date', 'kmd-docs-pro' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '',
			)
		);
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
				'label'       => __( 'Entries', 'kmd-docs-pro' ),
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
				'timeline-item',
				array(
					'date'    => $this->sanitizer()->text( $item['date'] ?? '' ),
					'title'   => $this->sanitizer()->text( $item['title'] ?? '' ),
					'content' => $this->expand_shortcodes( (string) ( $item['content'] ?? '' ) ),
				)
			);
		}

		$this->render_via( 'timeline', array( 'content' => $content ) );
	}
}
