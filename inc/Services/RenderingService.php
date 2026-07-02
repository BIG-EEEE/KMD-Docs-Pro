<?php
/**
 * Rendering service.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services;

use KMD\DocsPro\Core\TemplateLoader;

/**
 * The rendering pipeline described in ARCHITECTURE.md §8: resolve a
 * template, filter the view-model, render it in an isolated scope, filter
 * the resulting HTML, return a string. Nothing in this service ever echoes —
 * the caller (a `template_include` callback, a shortcode handler) is the one
 * edge that writes to the response.
 */
final class RenderingService {

	private TemplateLoader $templates;

	public function __construct( TemplateLoader $templates ) {
		$this->templates = $templates;
	}

	/**
	 * Render a full template (`templates/{name}.php`).
	 *
	 * @param array<string, mixed> $view_model Values exposed as local variables inside the template.
	 */
	public function render( string $name, array $view_model = array() ): string {
		return $this->render_template( $name, $view_model );
	}

	/**
	 * Render a partial (`templates/partials/{name}.php`).
	 *
	 * @param array<string, mixed> $view_model Values exposed as local variables inside the partial.
	 */
	public function render_partial( string $name, array $view_model = array() ): string {
		return $this->render_template( 'partials/' . $name, $view_model );
	}

	/**
	 * Render a content component partial (`templates/partials/components/{name}.php`).
	 *
	 * @param array<string, mixed> $view_model Values exposed as local variables inside the partial.
	 */
	public function render_component( string $name, array $view_model = array() ): string {
		return $this->render_template( 'partials/components/' . $name, $view_model );
	}

	/**
	 * Shared render path for {@see self::render()}/{@see self::render_partial()}/{@see self::render_component()}.
	 *
	 * @param array<string, mixed> $view_model Values exposed as local variables inside the template.
	 */
	private function render_template( string $name, array $view_model ): string {
		/**
		 * Filters a template's view-model before it is rendered.
		 *
		 * @param array<string, mixed> $view_model Values that will become local variables inside the template.
		 */
		$view_model = (array) apply_filters( "kmd_docs_pro/view_model/{$name}", $view_model );

		$html = $this->templates->render( $name, $view_model );

		/**
		 * Filters a template's rendered HTML.
		 *
		 * @param string               $html       Rendered HTML.
		 * @param array<string, mixed> $view_model The view-model used to render it.
		 */
		return (string) apply_filters( "kmd_docs_pro/render/{$name}", $html, $view_model );
	}
}
