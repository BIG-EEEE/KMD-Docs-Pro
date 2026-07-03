<?php
/**
 * Media settings section.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Admin\Settings\Sections;

use KMD\DocsPro\Admin\Settings\AbstractSettingsSection;

/**
 * Governs the Media Framework's behavior (ROADMAP.md M7): the original
 * three M3 fields (gallery lazy-loading/columns, video autoplay) plus six
 * fields consumed by the new `Services\Media\*` layer — image quality,
 * gallery layout, lightbox, SVG-upload permission (secure-by-default:
 * off), placeholder style, and download-card layout.
 */
final class MediaSection extends AbstractSettingsSection {

	public function slug(): string {
		return 'media';
	}

	public function label(): string {
		return __( 'Media', 'kmd-docs-pro' );
	}

	public function icon(): string {
		return 'image';
	}

	public function description(): string {
		return __( 'Behavior of image galleries and video embeds.', 'kmd-docs-pro' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function fields(): array {
		return array(
			'lazy_load_images'     => array(
				'type'    => 'bool',
				'label'   => __( 'Lazy-load gallery images', 'kmd-docs-pro' ),
				'default' => true,
			),
			'max_gallery_columns'  => array(
				'type'        => 'int',
				'label'       => __( 'Maximum gallery columns', 'kmd-docs-pro' ),
				'description' => __( 'The grid narrows further on smaller screens regardless of this value.', 'kmd-docs-pro' ),
				'default'     => 4,
				'min'         => 2,
				'max'         => 6,
			),
			'video_autoplay_muted' => array(
				'type'        => 'bool',
				'label'       => __( 'Autoplay videos muted after clicking play', 'kmd-docs-pro' ),
				'description' => __( 'Videos never autoplay before a visitor clicks — this only affects the moment right after they do.', 'kmd-docs-pro' ),
				'default'     => false,
			),
			'image_quality'        => array(
				'type'        => 'select',
				'label'       => __( 'Image quality', 'kmd-docs-pro' ),
				'description' => __( 'The WordPress attachment size served by Image Card, Gallery, and Comparison components.', 'kmd-docs-pro' ),
				'default'     => 'large',
				'choices'     => array(
					'thumbnail' => __( 'Thumbnail', 'kmd-docs-pro' ),
					'medium'    => __( 'Medium', 'kmd-docs-pro' ),
					'large'     => __( 'Large', 'kmd-docs-pro' ),
					'full'      => __( 'Full size', 'kmd-docs-pro' ),
				),
			),
			'gallery_style'        => array(
				'type'        => 'select',
				'label'       => __( 'Default gallery layout', 'kmd-docs-pro' ),
				'description' => __( 'Individual galleries can still request a different layout explicitly.', 'kmd-docs-pro' ),
				'default'     => 'grid',
				'choices'     => array(
					'grid'      => __( 'Grid', 'kmd-docs-pro' ),
					'masonry'   => __( 'Masonry', 'kmd-docs-pro' ),
					'carousel'  => __( 'Carousel', 'kmd-docs-pro' ),
					'justified' => __( 'Justified', 'kmd-docs-pro' ),
				),
			),
			'lightbox_enabled'     => array(
				'type'        => 'bool',
				'label'       => __( 'Enable image lightbox', 'kmd-docs-pro' ),
				'description' => __( 'Click-to-zoom viewing for images in galleries and Image Card components.', 'kmd-docs-pro' ),
				'default'     => true,
			),
			'svg_upload_enabled'   => array(
				'type'        => 'bool',
				'label'       => __( 'Allow SVG uploads', 'kmd-docs-pro' ),
				'description' => __( 'Off by default. Uploaded SVGs are still validated and rejected if they contain scripts or external references, even when enabled.', 'kmd-docs-pro' ),
				'default'     => false,
			),
			'placeholder_style'    => array(
				'type'        => 'select',
				'label'       => __( 'Image loading placeholder', 'kmd-docs-pro' ),
				'description' => __( 'Shown while an image loads, before it fades in.', 'kmd-docs-pro' ),
				'default'     => 'skeleton',
				'choices'     => array(
					'blur'     => __( 'Blurred preview', 'kmd-docs-pro' ),
					'skeleton' => __( 'Skeleton shimmer', 'kmd-docs-pro' ),
					'none'     => __( 'None', 'kmd-docs-pro' ),
				),
			),
			'download_layout'      => array(
				'type'    => 'select',
				'label'   => __( 'Download card layout', 'kmd-docs-pro' ),
				'default' => 'card',
				'choices' => array(
					'card'    => __( 'Card', 'kmd-docs-pro' ),
					'list'    => __( 'List row', 'kmd-docs-pro' ),
					'compact' => __( 'Compact', 'kmd-docs-pro' ),
				),
			),
		);
	}
}
