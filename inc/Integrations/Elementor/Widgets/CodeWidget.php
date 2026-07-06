<?php
/**
 * Elementor integration — Code widget.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Integrations\Elementor\Widgets;

use Elementor\Controls_Manager;
use KMD\DocsPro\Services\SettingsService;

/**
 * The Elementor equivalent of `[kmd_code]` / `inc/Blocks/CodeBlock.php`.
 * Reads the same Editor-settings defaults (`default_code_language`,
 * `code_line_numbers_default`, `code_wrap_default`) as the shortcode/block,
 * so a site's configured defaults apply on this authoring surface too.
 */
class CodeWidget extends AbstractKmdWidget {

	private function settings(): SettingsService {
		return kmd_docs_pro_container()->get( SettingsService::class );
	}

	public function get_name(): string {
		return 'kmd-code';
	}

	public function get_title(): string {
		return __( 'Code Block', 'kmd-docs-pro' );
	}

	public function get_icon(): string {
		return 'eicon-code';
	}

	protected function register_controls(): void {
		$this->start_controls_section(
			'content_section',
			array( 'label' => __( 'Code', 'kmd-docs-pro' ) )
		);

		$this->add_control(
			'lang',
			array(
				'label'       => __( 'Language', 'kmd-docs-pro' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => (string) $this->settings()->get( 'default_code_language', 'text' ),
				'description' => __( 'e.g. "js", "php", "bash".', 'kmd-docs-pro' ),
			)
		);

		$this->add_control(
			'label',
			array(
				'label'   => __( 'Tab label', 'kmd-docs-pro' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '',
			)
		);

		$this->add_control(
			'code',
			array(
				'label'   => __( 'Code', 'kmd-docs-pro' ),
				'type'    => Controls_Manager::CODE,
				'default' => '',
			)
		);

		$this->add_control(
			'numbers',
			array(
				'label'        => __( 'Show line numbers', 'kmd-docs-pro' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => (bool) $this->settings()->get( 'code_line_numbers_default', true ) ? 'yes' : '',
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'highlight',
			array(
				'label'       => __( 'Highlighted lines', 'kmd-docs-pro' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => '1,3-5',
			)
		);

		$this->add_control(
			'wrap',
			array(
				'label'        => __( 'Wrap long lines', 'kmd-docs-pro' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => (bool) $this->settings()->get( 'code_wrap_default', false ) ? 'yes' : '',
				'return_value' => 'yes',
			)
		);

		$this->end_controls_section();
	}

	protected function render(): void {
		$this->render_via( 'code', $this->code_view_model( $this->get_settings_for_display() ) );
	}

	/**
	 * Shared with {@see CodeGroupWidget}, whose repeater items carry the
	 * exact same field set.
	 *
	 * @param array<string, mixed> $settings Widget or repeater-item settings.
	 * @return array<string, mixed>
	 */
	protected function code_view_model( array $settings ): array {
		return array(
			'code_id'           => 'kmd-code-' . wp_unique_id(),
			'lang'              => sanitize_key( (string) ( $settings['lang'] ?? 'text' ) ),
			'label'             => $this->sanitizer()->text( $settings['label'] ?? '' ),
			'code'              => (string) ( $settings['code'] ?? '' ),
			'show_line_numbers' => 'yes' === ( $settings['numbers'] ?? '' ),
			'highlight_lines'   => $this->sanitizer()->line_range( $settings['highlight'] ?? '' ),
			'wrap'              => 'yes' === ( $settings['wrap'] ?? '' ),
		);
	}
}
