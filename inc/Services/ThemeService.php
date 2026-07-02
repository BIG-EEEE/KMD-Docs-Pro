<?php
/**
 * Theme service.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services;

use KMD\DocsPro\Support\Sanitizer;

/**
 * Resolves reader theme tokens (ARCHITECTURE.md §7 "Theme Engine").
 *
 * The full light/dark token set lives once, in `assets/scss/frontend/_tokens.scss`
 * (UI_DESIGN_SYSTEM.md) — duplicating it here in PHP would violate DRY. This
 * service's job is narrower and genuinely dynamic: emit the *site-specific*
 * `--kmd-color-accent` override (the Settings Engine's `brand_color`,
 * foundation-registered in `Core\Providers\RenderingProvider` via the
 * existing `kmd_docs_pro/settings/*` filters) and the tiny inline
 * "which theme mode" bootstrap script that must run before first paint.
 */
final class ThemeService {

	/**
	 * `localStorage` key for the persisted theme mode. Must match
	 * `assets/ts/frontend/theme.ts`'s `STORAGE_KEY`.
	 */
	public const STORAGE_KEY = 'kmd-docs-pro-theme';

	/**
	 * `<html>` attribute the bootstrap script and stylesheet both key off.
	 */
	public const HTML_ATTRIBUTE = 'data-kmd-theme';

	private Options $options;

	private Sanitizer $sanitizer;

	public function __construct( Options $options, Sanitizer $sanitizer ) {
		$this->options   = $options;
		$this->sanitizer = $sanitizer;
	}

	/**
	 * The configured brand accent color (empty string when unset/invalid).
	 */
	public function brand_color(): string {
		$settings = $this->options->get( 'settings', array() );
		$raw      = is_array( $settings ) ? ( $settings['brand_color'] ?? '' ) : '';

		return $this->sanitizer->hex_color( $raw );
	}

	/**
	 * CSS custom-property overrides for a given mode, filterable per HOOKS_REFERENCE.md.
	 *
	 * @param string $mode `light` or `dark`.
	 * @return array<string, string> Custom-property name (without `--`) => value.
	 */
	public function tokens( string $mode = 'light' ): array {
		$tokens = array();
		$brand  = $this->brand_color();

		if ( '' !== $brand ) {
			$tokens['kmd-color-accent'] = $brand;
		}

		/**
		 * Filters the CSS custom-property overrides for a theme mode.
		 *
		 * @param array<string, string> $tokens Custom-property name (without `--`) => value.
		 * @param string                $mode   `light` or `dark`.
		 */
		return (array) apply_filters( 'kmd_docs_pro/theme/tokens', $tokens, $mode );
	}

	/**
	 * A `:root { --kmd-*: ...; }` declaration block for the current site's
	 * overrides, or '' when there is nothing to override.
	 */
	public function inline_style(): string {
		$light = $this->tokens( 'light' );

		if ( array() === $light ) {
			return '';
		}

		$declarations = array();

		foreach ( $light as $name => $value ) {
			$declarations[] = sprintf( '--%s: %s;', sanitize_key( $name ), esc_html( $value ) );
		}

		return ':root{' . implode( '', $declarations ) . '}';
	}

	/**
	 * The tiny, synchronous, FOUC-preventing bootstrap script.
	 *
	 * Must run before CSS paints, so it cannot be a deferred ES module like
	 * the rest of the frontend bundle (a deliberate, documented exception —
	 * see AI_MEMORY.md). It contains no interpolated user data, only two
	 * static string constants shared with `assets/ts/frontend/theme.ts`.
	 */
	public function bootstrap_script(): string {
		$storage_key = wp_json_encode( self::STORAGE_KEY );
		$attribute   = wp_json_encode( self::HTML_ATTRIBUTE );

		return <<<JS
(function(){try{var k={$storage_key},a={$attribute},s=localStorage.getItem(k),m=s==='dark'||(s!=='light'&&window.matchMedia('(prefers-color-scheme: dark)').matches);document.documentElement.setAttribute(a,m?'dark':'light');}catch(e){}})();
JS;
	}
}
