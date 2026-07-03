<?php
/**
 * Lightbox service.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services\Media;

use KMD\DocsPro\Services\SettingsService;

/**
 * Resolves whether the lightbox is enabled and builds the `data-kmd-*`
 * attributes an image/gallery-item partial needs to opt into it
 * (ROADMAP.md M7 "Lightbox"). The lightbox's actual interaction — keyboard
 * nav, swipe, fullscreen, zoom, captions, thumbnails, preload — lives
 * entirely in `assets/ts/frontend/lightbox.ts`; this service only decides
 * *whether* a given image should be wired to it and what data it carries,
 * keeping that decision in one place rather than duplicated across every
 * component partial that shows an image (Image Card, Gallery, Comparison).
 */
final class LightboxService {

	private SettingsService $settings;

	public function __construct( SettingsService $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Whether the lightbox is enabled site-wide (Media setting).
	 */
	public function is_enabled(): bool {
		return (bool) $this->settings->get( 'lightbox_enabled', true );
	}

	/**
	 * `data-kmd-lightbox-*` attributes for one image, as a ready-to-echo
	 * HTML attribute string (already escaped), or '' when the lightbox is
	 * disabled or the image has no full-size URL to link to.
	 */
	public function attributes( string $full_src, string $caption = '', string $alt = '' ): string {
		if ( ! $this->is_enabled() || '' === $full_src ) {
			return '';
		}

		return sprintf(
			' data-kmd-lightbox="true" data-kmd-lightbox-src="%1$s" data-kmd-lightbox-caption="%2$s" data-kmd-lightbox-alt="%3$s"',
			esc_url( $full_src ),
			esc_attr( $caption ),
			esc_attr( $alt )
		);
	}
}
