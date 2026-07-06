<?php
/**
 * Elementor integration — Gallery widget.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Integrations\Elementor\Widgets;

use Elementor\Controls_Manager;
use Elementor\Repeater;
use KMD\DocsPro\Services\Media\GalleryService;
use KMD\DocsPro\Services\Media\ImageService;
use KMD\DocsPro\Services\Media\LightboxService;
use KMD\DocsPro\Services\Media\MediaService;
use KMD\DocsPro\Services\SettingsService;

/**
 * The Elementor equivalent of `[kmd_gallery]`/`[kmd_gallery_item]` — reuses
 * the exact same `Services\Media\*` collaborators
 * `ShortcodeService::render_gallery_item()` does, so a Media Library
 * attachment's real metadata (srcset, alt text, blur placeholder) resolves
 * identically regardless of authoring surface. No matching block exists yet.
 */
final class GalleryWidget extends AbstractKmdWidget {

	private function media(): MediaService {
		return kmd_docs_pro_container()->get( MediaService::class );
	}

	private function image(): ImageService {
		return kmd_docs_pro_container()->get( ImageService::class );
	}

	private function gallery(): GalleryService {
		return kmd_docs_pro_container()->get( GalleryService::class );
	}

	private function lightbox(): LightboxService {
		return kmd_docs_pro_container()->get( LightboxService::class );
	}

	private function settings(): SettingsService {
		return kmd_docs_pro_container()->get( SettingsService::class );
	}

	public function get_name(): string {
		return 'kmd-gallery';
	}

	public function get_title(): string {
		return __( 'Gallery', 'kmd-docs-pro' );
	}

	public function get_icon(): string {
		return 'eicon-gallery-grid';
	}

	protected function register_controls(): void {
		$this->start_controls_section(
			'content_section',
			array( 'label' => __( 'Gallery', 'kmd-docs-pro' ) )
		);

		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'kmd-docs-pro' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '',
				'options' => array(
					''          => __( 'Site default', 'kmd-docs-pro' ),
					'grid'      => __( 'Grid', 'kmd-docs-pro' ),
					'masonry'   => __( 'Masonry', 'kmd-docs-pro' ),
					'carousel'  => __( 'Carousel', 'kmd-docs-pro' ),
					'justified' => __( 'Justified', 'kmd-docs-pro' ),
				),
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'image',
			array(
				'label'   => __( 'Image', 'kmd-docs-pro' ),
				'type'    => Controls_Manager::MEDIA,
				'default' => array( 'url' => '' ),
			)
		);
		$repeater->add_control(
			'alt',
			array(
				'label'   => __( 'Alt text override', 'kmd-docs-pro' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '',
			)
		);
		$repeater->add_control(
			'caption',
			array(
				'label'   => __( 'Caption override', 'kmd-docs-pro' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '',
			)
		);

		$this->add_control(
			'items',
			array(
				'label'   => __( 'Images', 'kmd-docs-pro' ),
				'type'    => Controls_Manager::REPEATER,
				'fields'  => $repeater->get_controls(),
				'default' => array(),
			)
		);

		$this->end_controls_section();
	}

	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$items    = is_array( $settings['items'] ?? null ) ? $settings['items'] : array();

		$content = '';

		foreach ( $items as $item ) {
			$rendered = $this->render_item( (array) $item );

			if ( null !== $rendered ) {
				$content .= $rendered;
			}
		}

		$this->render_via(
			'gallery',
			array(
				'content'     => $content,
				'max_columns' => $this->gallery()->max_columns(),
				'layout'      => $this->gallery()->resolve_layout( sanitize_key( (string) ( $settings['layout'] ?? '' ) ) ),
			)
		);
	}

	/**
	 * @param array<string, mixed> $item
	 */
	private function render_item( array $item ): ?string {
		$attachment_id = (int) ( $item['image']['id'] ?? 0 );
		$image_data    = $attachment_id > 0 ? $this->media()->image_data( $attachment_id, $this->image()->default_size() ) : null;

		$src     = null !== $image_data ? $image_data['src'] : $this->sanitizer()->url( $item['image']['url'] ?? '' );
		$srcset  = null !== $image_data ? $image_data['srcset'] : '';
		$sizes   = null !== $image_data ? $image_data['sizes'] : '';
		$alt     = null !== $image_data && '' === ( $item['alt'] ?? '' ) ? $image_data['alt'] : $this->sanitizer()->text( $item['alt'] ?? '' );
		$caption = null !== $image_data && '' === ( $item['caption'] ?? '' ) ? $image_data['caption'] : $this->sanitizer()->text( $item['caption'] ?? '' );

		if ( '' === $src ) {
			return null;
		}

		return $this->renderer()->render_component(
			'gallery-item',
			array(
				'src'               => $src,
				'srcset'            => $srcset,
				'sizes'             => $sizes,
				'alt'               => $alt,
				'caption'           => $caption,
				'lazy'              => (bool) $this->settings()->get( 'lazy_load_images', true ),
				'lightbox_attrs'    => $this->lightbox()->attributes( $src, $caption, $alt ),
				'placeholder_style' => $this->image()->placeholder_style(),
				'blur_placeholder'  => 'blur' === $this->image()->placeholder_style() && $attachment_id > 0 ? $this->image()->blur_placeholder( $attachment_id ) : '',
			)
		);
	}
}
