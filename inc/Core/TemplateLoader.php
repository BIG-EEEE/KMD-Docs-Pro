<?php
/**
 * Template loader.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core;

/**
 * Resolves and renders overridable templates (ARCHITECTURE.md §8-9).
 *
 * Resolution order for a logical name (e.g. `single-kmd-doc` or
 * `partials/sidebar`):
 *  1. `get_stylesheet_directory() . '/kmd-docs-pro/' . $name . '.php'` — active
 *     theme (or child theme) override.
 *  2. `KMD_DOCS_PRO_DIR . 'templates/' . $name . '.php'` — plugin default.
 *
 * `templates/` is the single canonical root for both full views and
 * partials — partials simply live under `templates/partials/...` — which
 * supersedes the separate `frontend/views` / `frontend/partials` split in an
 * early PLUGIN_STRUCTURE.md draft (see AI_MEMORY.md D-024): one lookup rule,
 * one root, easy to reason about for theme authors overriding a single file.
 */
final class TemplateLoader {

	private string $plugin_templates_dir;

	/**
	 * @param string $plugin_templates_dir Absolute path to the plugin's `templates/` directory (trailing slash).
	 */
	public function __construct( string $plugin_templates_dir ) {
		$this->plugin_templates_dir = rtrim( $plugin_templates_dir, '/\\' ) . '/';
	}

	/**
	 * Resolve a logical template name to an absolute file path, or null if
	 * neither the theme nor the plugin has it.
	 *
	 * @param string $name Logical name, e.g. `single-kmd-doc`, `partials/sidebar`.
	 */
	public function locate( string $name ): ?string {
		$relative    = ltrim( str_replace( '..', '', $name ), '/' ) . '.php';
		$theme_path  = get_stylesheet_directory() . '/kmd-docs-pro/' . $relative;
		$plugin_path = $this->plugin_templates_dir . $relative;
		$resolved    = is_readable( $theme_path ) ? $theme_path : ( is_readable( $plugin_path ) ? $plugin_path : null );

		/**
		 * Filters the resolved template path.
		 *
		 * @param string|null $resolved Resolved absolute path, or null if not found.
		 * @param string      $name     Logical template name that was requested.
		 */
		$filtered = apply_filters( 'kmd_docs_pro/template/locate', $resolved, $name );

		return is_string( $filtered ) && '' !== $filtered ? $filtered : null;
	}

	/**
	 * Whether a logical template name resolves to a real file.
	 */
	public function exists( string $name ): bool {
		return null !== $this->locate( $name );
	}

	/**
	 * Render a template in an isolated variable scope and return the output.
	 *
	 * The template file only ever sees the keys of `$view_model` as local
	 * variables — never `$this`, and never any variable from the calling
	 * scope — so a theme override cannot accidentally depend on loader
	 * internals.
	 *
	 * @param string               $name       Logical template name.
	 * @param array<string, mixed> $view_model Values exposed as local variables inside the template.
	 * @return string Rendered HTML, or '' if the template does not exist.
	 */
	public function render( string $name, array $view_model = array() ): string {
		$path = $this->locate( $name );

		if ( null === $path ) {
			return '';
		}

		return self::evaluate( $path, $view_model );
	}

	/**
	 * Include a template file with only `$view_model`'s keys in scope, buffering its output.
	 *
	 * @param array<string, mixed> $view_model Values exposed as local variables inside the template.
	 */
	private static function evaluate( string $__kmd_template_path, array $view_model ): string {
		// phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- Deliberate, isolated template-scope hydration; the sole purpose of this method.
		extract( $view_model, EXTR_SKIP );
		unset( $view_model );

		ob_start();
		include $__kmd_template_path;

		return (string) ob_get_clean();
	}
}
