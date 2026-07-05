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

	/**
	 * Radius-preset name => the two token values it overrides.
	 *
	 * @var array<string, array{sm: string, md: string, lg: string}>
	 */
	private const RADIUS_PRESETS = array(
		'none' => array(
			'sm' => '0',
			'md' => '0',
			'lg' => '0',
		),
		'sm'   => array(
			'sm' => '2px',
			'md' => '4px',
			'lg' => '6px',
		),
		'lg'   => array(
			'sm' => '6px',
			'md' => '12px',
			'lg' => '18px',
		),
	);

	private Sanitizer $sanitizer;

	private SettingsService $settings;

	public function __construct( Sanitizer $sanitizer, SettingsService $settings ) {
		$this->sanitizer = $sanitizer;
		$this->settings  = $settings;
	}

	/**
	 * Branding color-field key => the `--kmd-*` token it overrides, for the
	 * per-mode "core palette" (M11.7): background, card/surface, border,
	 * text, muted text, and accent. Every key here gets a `_dark` sibling
	 * for the dark-mode override — e.g. `bg_color`/`bg_color_dark` — except
	 * `brand_color`, whose existing (M3) name predates this convention and
	 * is kept unchanged for backward compatibility; its dark counterpart is
	 * `brand_color_dark`.
	 *
	 * @var array<string, string>
	 */
	private const CORE_PALETTE = array(
		'brand_color'      => 'kmd-color-accent',
		'bg_color'         => 'kmd-color-bg',
		'card_color'       => 'kmd-color-card',
		'border_color'     => 'kmd-color-border',
		'text_color'       => 'kmd-color-text',
		'text_muted_color' => 'kmd-color-text-muted',
	);

	/**
	 * The configured brand accent color (empty string when unset/invalid).
	 */
	public function brand_color(): string {
		return $this->color_setting( 'brand_color' );
	}

	/**
	 * A single Branding color setting, sanitized to a hex color (or '' when
	 * unset/invalid) — the shared read path every {@see self::CORE_PALETTE}
	 * field and its `_dark` sibling uses.
	 */
	private function color_setting( string $key ): string {
		return $this->sanitizer->hex_color( (string) $this->settings->get( $key, '' ) );
	}

	/**
	 * CSS custom-property overrides for a given mode, filterable per HOOKS_REFERENCE.md.
	 *
	 * Every Appearance/Branding setting (M6) that maps onto an existing
	 * `--kmd-*` token — see UI_DESIGN_SYSTEM.md — is applied here, the same
	 * mechanism `brand_color` used since M3: this is the one place a site's
	 * configured overrides become real CSS, so every consumer (the reader
	 * templates, the Settings page's live-preview panel) reads the exact
	 * same values.
	 *
	 * @param string $mode `light` or `dark`.
	 * @return array<string, string> Custom-property name (without `--`) => value.
	 */
	public function tokens( string $mode = 'light' ): array {
		$tokens = array();
		$suffix = 'dark' === $mode ? '_dark' : '';

		foreach ( self::CORE_PALETTE as $setting_key => $token_name ) {
			$value = $this->color_setting( $setting_key . $suffix );

			if ( '' !== $value ) {
				$tokens[ $token_name ] = $value;
			}
		}

		$accent = $this->sanitizer->hex_color( (string) $this->settings->get( 'accent_color', '' ) );

		if ( '' !== $accent ) {
			$tokens['kmd-color-accent-secondary'] = $accent;
		}

		$layout_width = (string) $this->settings->get( 'layout_width', 'comfortable' );

		$tokens['kmd-container-max-width'] = match ( $layout_width ) {
			'wide' => '1440px',
			'full' => '100%',
			default => '1280px',
		};

		$tokens['kmd-sidebar-width']     = ( (int) $this->settings->get( 'sidebar_width', 280 ) ) . 'px';
		$tokens['kmd-content-max-width'] = ( (int) $this->settings->get( 'reader_width', 800 ) ) . 'px';

		$radius = self::RADIUS_PRESETS[ (string) $this->settings->get( 'border_radius', 'md' ) ] ?? null;

		if ( null !== $radius ) {
			$tokens['kmd-radius-sm'] = $radius['sm'];
			$tokens['kmd-radius-md'] = $radius['md'];
			$tokens['kmd-radius-lg'] = $radius['lg'];
		}

		if ( ! (bool) $this->settings->get( 'enable_shadows', true ) ) {
			$tokens['kmd-shadow-sm'] = 'none';
			$tokens['kmd-shadow-md'] = 'none';
			$tokens['kmd-shadow-lg'] = 'none';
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
	 * `data-kmd-density` value for the spacing-preset Appearance setting.
	 */
	public function density(): string {
		return $this->sanitizer->select(
			$this->settings->get( 'spacing_preset', 'comfortable' ),
			array( 'compact', 'comfortable', 'spacious' ),
			'comfortable'
		);
	}

	/**
	 * `data-kmd-font-scale` value for the Reader "article text size" setting.
	 */
	public function font_scale(): string {
		return $this->sanitizer->select(
			$this->settings->get( 'content_font_scale', 'default' ),
			array( 'small', 'default', 'large' ),
			'default'
		);
	}

	/**
	 * `data-kmd-typography` value for the Branding "typography" setting.
	 */
	public function typography(): string {
		return $this->sanitizer->select(
			$this->settings->get( 'typography', 'default' ),
			array( 'default', 'system' ),
			'default'
		);
	}

	/**
	 * Whether the sidebar should render `position: sticky` (Navigation setting).
	 */
	public function sticky_sidebar(): bool {
		return (bool) $this->settings->get( 'sticky_sidebar', true );
	}

	/**
	 * The configured logo attachment's URL, or '' when unset/invalid.
	 */
	public function logo_url(): string {
		return $this->attachment_url( (int) $this->settings->get( 'logo', 0 ) );
	}

	/**
	 * The configured dark-mode logo attachment's URL, or '' to fall back to
	 * {@see self::logo_url()}.
	 */
	public function logo_dark_url(): string {
		return $this->attachment_url( (int) $this->settings->get( 'logo_dark', 0 ) );
	}

	/**
	 * The configured favicon attachment's URL, or '' when unset/invalid.
	 */
	public function favicon_url(): string {
		return $this->attachment_url( (int) $this->settings->get( 'favicon', 0 ) );
	}

	private function attachment_url( int $attachment_id ): string {
		if ( $attachment_id <= 0 ) {
			return '';
		}

		$url = wp_get_attachment_image_url( $attachment_id, 'full' );

		return is_string( $url ) ? $url : '';
	}

	/**
	 * A `:root { --kmd-*: ...; }` plus (when any dark-mode override is
	 * configured) `[data-kmd-theme="dark"] { --kmd-*: ...; }` declaration
	 * block for the current site's overrides, or '' when there is nothing
	 * to override in either mode.
	 *
	 * `[data-kmd-theme="dark"]` — not a second `:root` — is what actually
	 * lets a dark-mode override win: both selectors target the same `<html>`
	 * element and have equal specificity, but distinct selector text means
	 * this rule doesn't get silently overwritten by the light block above it
	 * within this same style block. It still depends on being printed after
	 * the compiled stylesheet's own `[data-kmd-theme="dark"]` rules — see
	 * this method's caller (`single-kmd-doc.php`/`archive-kmd-doc.php`) for
	 * why that placement matters.
	 */
	public function inline_style(): string {
		$css = self::declaration_block( ':root', $this->tokens( 'light' ) );

		$css .= self::declaration_block( '[data-kmd-theme="dark"]', $this->tokens( 'dark' ) );

		return $css;
	}

	/**
	 * @param array<string, string> $tokens Custom-property name (without `--`) => value.
	 */
	private static function declaration_block( string $selector, array $tokens ): string {
		if ( array() === $tokens ) {
			return '';
		}

		$declarations = array();

		foreach ( $tokens as $name => $value ) {
			$declarations[] = sprintf( '--%s: %s;', sanitize_key( $name ), esc_html( $value ) );
		}

		return $selector . '{' . implode( '', $declarations ) . '}';
	}

	/**
	 * The tiny, synchronous, FOUC-preventing bootstrap script.
	 *
	 * Must run before CSS paints, so it cannot be a deferred ES module like
	 * the rest of the frontend bundle (a deliberate, documented exception —
	 * see AI_MEMORY.md). It contains no interpolated user data — the three
	 * string constants are either fixed or drawn from the `default_theme_mode`
	 * setting's closed enum (`system`/`light`/`dark`), shared with
	 * `assets/ts/frontend/theme.ts`.
	 */
	public function bootstrap_script(): string {
		$storage_key = wp_json_encode( self::STORAGE_KEY );
		$attribute   = wp_json_encode( self::HTML_ATTRIBUTE );
		$default     = wp_json_encode(
			$this->sanitizer->select(
				$this->settings->get( 'default_theme_mode', 'system' ),
				array( 'system', 'light', 'dark' ),
				'system'
			)
		);

		return <<<JS
(function(){try{var k={$storage_key},a={$attribute},d={$default},s=localStorage.getItem(k),m;if('dark'===s){m=true;}else if('light'===s){m=false;}else if('dark'===d){m=true;}else if('light'===d){m=false;}else{m=window.matchMedia('(prefers-color-scheme: dark)').matches;}document.documentElement.setAttribute(a,m?'dark':'light');}catch(e){}})();
JS;
	}
}
