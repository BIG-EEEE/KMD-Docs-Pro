<?php
/**
 * Elementor integration — Image Comparison widget.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Integrations\Elementor\Widgets;

use Elementor\Controls_Manager;
use KMD\DocsPro\Services\Media\ImageService;
use KMD\DocsPro\Services\Media\MediaService;

/**
 * The Elementor equivalent of `[kmd_compare]` — a two-image drag-handle
 * comparison slider, reusing the same `Services\Media\MediaService`/
 * `ImageService` resolution `ShortcodeService::render_compare()` uses. No
 * matching block exists yet.
 */
final class ImageComparisonWidget extends AbstractKmdWidget {

	private function media(): MediaService {
		return kmd_docs_pro_container()->get( MediaService::class );
	}

	private function image(): ImageService {
		return kmd_docs_pro_container()->get( ImageService::class );
	}

	public function get_name(): string {
		return 'kmd-image-comparison';
	}

	public function get_title(): string {
		return __( 'Image Comparison', 'kmd-docs-pro' );
	}

	public function get_icon(): string {
		return 'eicon-image-before-after';
	}

	protected function register_controls(): void {
		$this->start_controls_section(
			'content_section',
			array( 'label' => __( 'Image Comparison', 'kmd-docs-pro' ) )
		);

		$this->add_control(
			'before',
			array(
				'label'   => __( 'Before image', 'kmd-docs-pro' ),
				'type'    => Controls_Manager::MEDIA,
				'default' => array( 'url' => '' ),
			)
		);

		$this->add_control(
			'before_label',
			array(
				'label'   => __( 'Before label', 'kmd-docs-pro' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Before', 'kmd-docs-pro' ),
			)
		);

		$this->add_control(
			'after',
			array(
				'label'   => __( 'After image', 'kmd-docs-pro' ),
				'type'    => Controls_Manager::MEDIA,
				'default' => array( 'url' => '' ),
			)
		);

		$this->add_control(
			'after_label',
			array(
				'label'   => __( 'After label', 'kmd-docs-pro' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'After', 'kmd-docs-pro' ),
			)
		);

		$this->end_controls_section();
	}

	protected function render(): void {
		$settings = $this->get_settings_for_display();

		$before_src = $this->resolve_src( (array) ( $settings['before'] ?? array() ) );
		$after_src  = $this->resolve_src( (array) ( $settings['after'] ?? array() ) );

		if ( '' === $before_src || '' === $after_src ) {
			return;
		}

		$this->render_via(
			'image-compare',
			array(
				'before_src'   => $before_src,
				'after_src'    => $after_src,
				'before_label' => $this->sanitizer()->text( $settings['before_label'] ?? '' ),
				'after_label'  => $this->sanitizer()->text( $settings['after_label'] ?? '' ),
			)
		);
	}

	/**
	 * @param array<string, mixed> $media_control_value
	 */
	private function resolve_src( array $media_control_value ): string {
		$attachment_id = (int) ( $media_control_value['id'] ?? 0 );

		if ( $attachment_id > 0 ) {
			$image_data = $this->media()->image_data( $attachment_id, $this->image()->default_size() );

			if ( null !== $image_data ) {
				return $image_data['src'];
			}
		}

		return $this->sanitizer()->url( $media_control_value['url'] ?? '' );
	}
}
