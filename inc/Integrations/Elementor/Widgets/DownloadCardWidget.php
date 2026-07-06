<?php
/**
 * Elementor integration — Download Card widget.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Integrations\Elementor\Widgets;

use Elementor\Controls_Manager;
use KMD\DocsPro\Services\Media\DownloadService;

/**
 * The Elementor equivalent of `[kmd_download]` — reuses
 * {@see DownloadService::resolve()}, the same unified attachment-or-free-text
 * resolver the shortcode (`ShortcodeService::render_download()`) uses, so
 * both authoring surfaces share one resolution path. No matching block
 * exists yet.
 */
class DownloadCardWidget extends AbstractKmdWidget {

	protected function download(): DownloadService {
		return kmd_docs_pro_container()->get( DownloadService::class );
	}

	public function get_name(): string {
		return 'kmd-download-card';
	}

	public function get_title(): string {
		return __( 'Download Card', 'kmd-docs-pro' );
	}

	public function get_icon(): string {
		return 'eicon-download-button';
	}

	protected function register_controls(): void {
		$this->start_controls_section(
			'content_section',
			array( 'label' => __( 'Download', 'kmd-docs-pro' ) )
		);

		$this->add_control(
			'file',
			array(
				'label' => __( 'File (Media Library)', 'kmd-docs-pro' ),
				'type'  => Controls_Manager::MEDIA,
			)
		);

		$this->add_control(
			'url',
			array(
				'label'       => __( 'URL (when not using the Media Library)', 'kmd-docs-pro' ),
				'type'        => Controls_Manager::URL,
				'default'     => array( 'url' => '' ),
				'label_block' => true,
			)
		);

		$this->add_control(
			'label',
			array(
				'label'   => __( 'Label', 'kmd-docs-pro' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '',
			)
		);

		$this->add_control(
			'size',
			array(
				'label'   => __( 'Size', 'kmd-docs-pro' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '',
			)
		);

		$this->add_control(
			'type',
			array(
				'label'   => __( 'Type', 'kmd-docs-pro' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '',
			)
		);

		$this->add_control(
			'version',
			array(
				'label'   => __( 'Version', 'kmd-docs-pro' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '',
			)
		);

		$this->add_control(
			'description',
			array(
				'label'   => __( 'Description', 'kmd-docs-pro' ),
				'type'    => Controls_Manager::TEXTAREA,
				'default' => '',
			)
		);

		$this->end_controls_section();
	}

	protected function render(): void {
		$view_model = $this->resolve_view_model( $this->get_settings_for_display() );

		if ( '' === $view_model['url'] ) {
			return;
		}

		$this->render_via( 'download-card', $view_model );
	}

	/**
	 * @param array<string, mixed> $settings
	 * @return array<string, mixed>
	 */
	protected function resolve_view_model( array $settings ): array {
		return $this->download()->resolve(
			array(
				'id'          => (int) ( $settings['file']['id'] ?? 0 ),
				'url'         => $this->sanitizer()->url( $settings['url']['url'] ?? '' ),
				'label'       => $this->sanitizer()->text( $settings['label'] ?? '' ),
				'size'        => $this->sanitizer()->text( $settings['size'] ?? '' ),
				'type'        => $this->sanitizer()->text( $settings['type'] ?? '' ),
				'version'     => $this->sanitizer()->text( $settings['version'] ?? '' ),
				'description' => $this->sanitizer()->text( $settings['description'] ?? '' ),
			)
		);
	}
}
