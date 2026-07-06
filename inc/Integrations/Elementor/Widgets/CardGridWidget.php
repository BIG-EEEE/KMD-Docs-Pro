<?php
/**
 * Elementor integration — Card Grid widget.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Integrations\Elementor\Widgets;

use Elementor\Controls_Manager;
use Elementor\Repeater;

/**
 * The Elementor equivalent of `[kmd_cards]`/`[kmd_card]`
 * (`inc/Blocks/CardGridBlock.php`/`CardBlock.php`) — one self-contained
 * widget with a Repeater control for cards (see `AccordionWidget`'s
 * docblock for why).
 */
final class CardGridWidget extends AbstractKmdWidget {

	/**
	 * @var list<int>
	 */
	private const COLUMN_CHOICES = array( 2, 3, 4 );

	public function get_name(): string {
		return 'kmd-card-grid';
	}

	public function get_title(): string {
		return __( 'Card Grid', 'kmd-docs-pro' );
	}

	public function get_icon(): string {
		return 'eicon-posts-grid';
	}

	protected function register_controls(): void {
		$this->start_controls_section(
			'content_section',
			array( 'label' => __( 'Card Grid', 'kmd-docs-pro' ) )
		);

		$this->add_control(
			'columns',
			array(
				'label'   => __( 'Columns', 'kmd-docs-pro' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '3',
				'options' => array(
					'2' => '2',
					'3' => '3',
					'4' => '4',
				),
			)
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
			'icon',
			array(
				'label'   => __( 'Icon slug', 'kmd-docs-pro' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '',
			)
		);
		$repeater->add_control(
			'url',
			array(
				'label'       => __( 'Link', 'kmd-docs-pro' ),
				'type'        => Controls_Manager::URL,
				'default'     => array( 'url' => '' ),
				'label_block' => true,
			)
		);
		$repeater->add_control(
			'content',
			array(
				'label'   => __( 'Description', 'kmd-docs-pro' ),
				'type'    => Controls_Manager::WYSIWYG,
				'default' => '',
			)
		);

		$this->add_control(
			'items',
			array(
				'label'       => __( 'Cards', 'kmd-docs-pro' ),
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
		$columns  = (int) ( $settings['columns'] ?? 3 );

		$content = '';

		foreach ( $items as $item ) {
			$item     = (array) $item;
			$content .= $this->renderer()->render_component(
				'card',
				array(
					'title'   => $this->sanitizer()->text( $item['title'] ?? '' ),
					'icon'    => $this->sanitizer()->text( $item['icon'] ?? '' ),
					'url'     => $this->sanitizer()->url( $item['url']['url'] ?? '' ),
					'content' => $this->expand_shortcodes( (string) ( $item['content'] ?? '' ) ),
				)
			);
		}

		$this->render_via(
			'cards',
			array(
				'columns' => in_array( $columns, self::COLUMN_CHOICES, true ) ? $columns : 3,
				'content' => $content,
			)
		);
	}
}
