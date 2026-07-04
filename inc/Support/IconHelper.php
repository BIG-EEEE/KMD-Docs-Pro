<?php
/**
 * Icon slug -> inline SVG markup helper.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Support;

/**
 * Resolves a per-document/per-nav-item icon slug (`Database\Schema::META_ICON`,
 * `Services\NavigationBuilder` node `icon` values) into inline SVG markup via
 * {@see Icon::render()}, replacing the legacy `<span class="dashicons {slug}">`
 * markup that only ever rendered on the frontend for logged-in users whose
 * admin bar happened to pull in the `dashicons` stylesheet (ROADMAP.md M11
 * "Icons" — no frontend Dashicons).
 *
 * Pre-M11 stored values were literal dashicon class names (e.g.
 * `dashicons-book-alt`); {@see self::normalize()} strips a leading
 * `dashicons-` prefix so existing data keeps resolving wherever its base
 * name also exists as an {@see Icon} name, without a data migration.
 */
final class IconHelper {

	/**
	 * Inline `<svg>` markup for an icon, or '' when `$slug` is empty or
	 * unrecognized — the same graceful degradation as an unrecognized
	 * Dashicon class had.
	 */
	public static function render( string $slug, int $size = 16 ): string {
		$slug = self::normalize( $slug );

		if ( '' === $slug ) {
			return '';
		}

		return Icon::render( $slug, array( 'size' => $size ) );
	}

	private static function normalize( string $slug ): string {
		$slug = sanitize_key( $slug );

		return preg_replace( '/^dashicons-/', '', $slug ) ?? $slug;
	}
}
