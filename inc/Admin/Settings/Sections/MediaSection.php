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
 * Governs the media-adjacent behavior of the M3 content components that
 * already exist (Image Gallery, Video Embed) — a dedicated Media Engine
 * (attachment management, responsive sizes) remains M7 scope per
 * ROADMAP.md; these three settings are genuinely consumed today by
 * `Services\ShortcodeService` and the gallery/video partials, not
 * foundation-only placeholders for that future engine.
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
		);
	}
}
