<?php
/**
 * Elementor integration — Table widget.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Integrations\Elementor\Widgets;

use Elementor\Controls_Manager;
use Elementor\Repeater;

/**
 * The Elementor equivalent of `[kmd_table]`/`[kmd_table_row]`/`[kmd_table_cell]`
 * (`inc/Blocks/TableBlock.php` and siblings).
 *
 * Elementor's Repeater control cannot itself contain another Repeater, so a
 * literal row-of-cells structure isn't representable as nested widgets the
 * way Gutenberg's InnerBlocks allows. Each repeater item is instead one row,
 * with its cells authored as a single pipe-separated field — the same
 * convention `[kmd_table headers="Name|Type|Default"]` already uses for
 * headers — rather than inventing a second table-authoring UI. Per-cell
 * alignment (a cosmetic-only knob on the shortcode/block surface) is not
 * exposed here; every cell renders with the `table-cell` partial's default
 * `left` alignment.
 */
final class TableWidget extends AbstractKmdWidget {

	public function get_name(): string {
		return 'kmd-table';
	}

	public function get_title(): string {
		return __( 'Table', 'kmd-docs-pro' );
	}

	public function get_icon(): string {
		return 'eicon-table';
	}

	protected function register_controls(): void {
		$this->start_controls_section(
			'content_section',
			array( 'label' => __( 'Table', 'kmd-docs-pro' ) )
		);

		$this->add_control(
			'headers',
			array(
				'label'       => __( 'Headers', 'kmd-docs-pro' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => 'Name|Type|Default',
				'description' => __( 'Pipe-separated column headers.', 'kmd-docs-pro' ),
				'label_block' => true,
			)
		);

		$this->add_control(
			'caption',
			array(
				'label'   => __( 'Caption', 'kmd-docs-pro' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '',
			)
		);

		$this->add_control(
			'striped',
			array(
				'label'        => __( 'Striped rows', 'kmd-docs-pro' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'sticky_header',
			array(
				'label'        => __( 'Sticky header', 'kmd-docs-pro' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'cells',
			array(
				'label'       => __( 'Row cells', 'kmd-docs-pro' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => 'id|string|—',
				'description' => __( 'Pipe-separated cell values for this row.', 'kmd-docs-pro' ),
				'label_block' => true,
			)
		);

		$this->add_control(
			'rows',
			array(
				'label'       => __( 'Rows', 'kmd-docs-pro' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'default'     => array(),
				'title_field' => '{{{ cells }}}',
			)
		);

		$this->end_controls_section();
	}

	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$rows     = is_array( $settings['rows'] ?? null ) ? $settings['rows'] : array();

		$content = '';

		foreach ( $rows as $row ) {
			$row_content = '';

			foreach ( $this->split_pipe_list( (string) ( ( (array) $row )['cells'] ?? '' ) ) as $cell ) {
				$row_content .= $this->renderer()->render_component(
					'table-cell',
					array(
						'align'   => 'left',
						'content' => $this->expand_shortcodes( $cell ),
					)
				);
			}

			$content .= $this->renderer()->render_component( 'table-row', array( 'content' => $row_content ) );
		}

		$this->render_via(
			'table',
			array(
				'headers'       => $this->split_pipe_list( (string) ( $settings['headers'] ?? '' ), true ),
				'caption'       => $this->sanitizer()->text( $settings['caption'] ?? '' ),
				'striped'       => 'yes' === ( $settings['striped'] ?? '' ),
				'sticky_header' => 'yes' === ( $settings['sticky_header'] ?? '' ),
				'content'       => $content,
			)
		);
	}

	/**
	 * Splits a `"a|b|c"` field into trimmed, non-empty segments — shared by
	 * `headers` and each row's `cells` field. `array_filter()` with no
	 * callback would also drop the literal string `"0"`, a legitimate cell
	 * value (e.g. an exit code), so emptiness is checked explicitly.
	 *
	 * @return list<string>
	 */
	private function split_pipe_list( string $raw, bool $as_text = false ): array {
		$segments = array_filter(
			array_map( 'trim', explode( '|', $raw ) ),
			static fn ( string $segment ): bool => '' !== $segment
		);

		if ( $as_text ) {
			$sanitizer = $this->sanitizer();
			$segments  = array_map( static fn ( string $segment ): string => $sanitizer->text( $segment ), $segments );
		}

		return array_values( $segments );
	}
}
