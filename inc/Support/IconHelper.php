<?php
/**
 * Icon slug -> sprite markup helper.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Support;

/**
 * Resolves a per-document/per-nav-item icon slug (`Database\Schema::META_ICON`,
 * `Services\NavigationBuilder` node `icon` values) into a reference against
 * the plugin's own SVG sprite ({@see IconSprite}), replacing the legacy
 * `<span class="dashicons {slug}">` markup that only ever rendered on the
 * frontend for logged-in users whose admin bar happened to pull in the
 * `dashicons` stylesheet (ROADMAP.md M11 "Icons" — no frontend Dashicons).
 *
 * Pre-M11 stored values were literal dashicon class names (e.g.
 * `dashicons-book-alt`); {@see self::normalize()} strips a leading
 * `dashicons-` prefix so existing data keeps resolving wherever its base
 * name also exists as a sprite symbol, without a data migration.
 */
final class IconHelper {

	/**
	 * `<svg><use></use></svg>` markup for a sprite icon, or '' when `$slug`
	 * is empty. Referencing a symbol id that doesn't exist in the sprite is
	 * a silent no-op in the browser (same graceful degradation as an
	 * unrecognized Dashicon class today).
	 */
	public static function render( string $slug, int $size = 16 ): string {
		$slug = self::normalize( $slug );

		if ( '' === $slug ) {
			return '';
		}

		return sprintf(
			'<svg class="kmd-icon" width="%1$d" height="%1$d" aria-hidden="true"><use href="#kmd-icon-%2$s"></use></svg>',
			$size,
			esc_attr( $slug )
		);
	}

	private static function normalize( string $slug ): string {
		$slug = sanitize_key( $slug );

		return preg_replace( '/^dashicons-/', '', $slug ) ?? $slug;
	}
}
