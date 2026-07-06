<?php
/**
 * Elementor integration — API Endpoint widget.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Integrations\Elementor\Widgets;

use Elementor\Controls_Manager;

/**
 * The Elementor equivalent of `[kmd_api]` / `inc/Blocks/ApiEndpointBlock.php`.
 */
final class ApiEndpointWidget extends AbstractKmdWidget {

	/**
	 * @var list<string>
	 */
	private const METHODS = array( 'GET', 'POST', 'PUT', 'PATCH', 'DELETE' );

	public function get_name(): string {
		return 'kmd-api-endpoint';
	}

	public function get_title(): string {
		return __( 'API Endpoint', 'kmd-docs-pro' );
	}

	public function get_icon(): string {
		return 'eicon-code';
	}

	protected function register_controls(): void {
		$this->start_controls_section(
			'content_section',
			array( 'label' => __( 'API Endpoint', 'kmd-docs-pro' ) )
		);

		$this->add_control(
			'method',
			array(
				'label'   => __( 'Method', 'kmd-docs-pro' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'GET',
				'options' => array_combine( self::METHODS, self::METHODS ),
			)
		);

		$this->add_control(
			'path',
			array(
				'label'       => __( 'Path', 'kmd-docs-pro' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => '/api/v1/events',
				'label_block' => true,
			)
		);

		$this->add_control(
			'auth',
			array(
				'label'       => __( 'Auth note', 'kmd-docs-pro' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => __( 'Public API', 'kmd-docs-pro' ),
				'label_block' => true,
			)
		);

		$this->add_control(
			'content',
			array(
				'label'   => __( 'Content', 'kmd-docs-pro' ),
				'type'    => Controls_Manager::WYSIWYG,
				'default' => '',
			)
		);

		$this->end_controls_section();
	}

	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$method   = strtoupper( (string) ( $settings['method'] ?? 'GET' ) );

		$this->render_via(
			'api-endpoint',
			array(
				'method'  => in_array( $method, self::METHODS, true ) ? $method : 'GET',
				'path'    => $this->sanitizer()->text( $settings['path'] ?? '' ),
				'auth'    => $this->sanitizer()->text( $settings['auth'] ?? '' ),
				'content' => $this->expand_shortcodes( (string) ( $settings['content'] ?? '' ) ),
			)
		);
	}
}
