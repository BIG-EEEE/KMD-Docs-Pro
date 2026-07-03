<?php
/**
 * Gallery service.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services\Media;

use KMD\DocsPro\Services\SettingsService;
use KMD\DocsPro\Support\Sanitizer;

/**
 * Resolves gallery layout (ROADMAP.md M7 "Gallery System"): grid, masonry,
 * carousel, and justified are all implemented as pure CSS layout
 * strategies keyed off one `data-kmd-gallery-layout` attribute — no
 * JS packing/layout engine, so a gallery is fully readable and correctly
 * laid out even before `assets/ts/frontend/gallery.ts` runs (progressive
 * enhancement, same philosophy as the M3 tabs component).
 *
 * "Slider" from the brief is intentionally the same implementation as
 * "carousel" (a horizontal scroll-snap track with prev/next controls) —
 * two names for one real, well-tested layout rather than two near-duplicate
 * ones (hard rule: no duplicated logic). "Comparison"/"Before-After" is a
 * distinct two-image component ({@see \KMD\DocsPro\Services\ShortcodeService::render_compare()}),
 * not a gallery layout, since it operates on exactly two images with
 * different interaction semantics.
 */
final class GalleryService {

	/**
	 * Valid layout names. `slider` is accepted as an alias of `carousel`.
	 *
	 * @var list<string>
	 */
	private const LAYOUTS = array( 'grid', 'masonry', 'carousel', 'justified' );

	private SettingsService $settings;

	private Sanitizer $sanitizer;

	public function __construct( SettingsService $settings, Sanitizer $sanitizer ) {
		$this->settings  = $settings;
		$this->sanitizer = $sanitizer;
	}

	/**
	 * Resolve a requested layout name to a valid one, falling back to the
	 * Media settings' configured default when empty/invalid. `slider` is
	 * normalized to `carousel`.
	 */
	public function resolve_layout( string $requested ): string {
		if ( 'slider' === $requested ) {
			$requested = 'carousel';
		}

		if ( in_array( $requested, self::LAYOUTS, true ) ) {
			return $requested;
		}

		$default = (string) $this->settings->get( 'gallery_style', 'grid' );

		return in_array( $default, self::LAYOUTS, true ) ? $default : 'grid';
	}

	/**
	 * The maximum column count for the `grid`/`masonry` layouts (Media setting).
	 */
	public function max_columns(): int {
		return max( 2, min( 6, $this->sanitizer->int( $this->settings->get( 'max_gallery_columns', 4 ) ) ) );
	}
}
