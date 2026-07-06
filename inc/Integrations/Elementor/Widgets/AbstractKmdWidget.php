<?php
/**
 * Elementor integration — shared widget base.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Integrations\Elementor\Widgets;

use Elementor\Widget_Base;
use KMD\DocsPro\Services\RenderingService;
use KMD\DocsPro\Support\Sanitizer;

/**
 * Shared base for every KMD Docs widget (COMPONENT_LIBRARY.md).
 *
 * Every concrete widget renders through the exact same
 * {@see RenderingService::render_component()} partials the shortcodes
 * (`Services\ShortcodeService`) and Gutenberg blocks (`inc/Blocks/*Block.php`)
 * already use — this is what makes Elementor output visually and
 * structurally identical to the other two authoring surfaces, per
 * AI_MEMORY.md's M11.8 decision. A widget class only ever gathers Elementor
 * control settings into the same view-model shape the matching
 * `*Block::render()` method already builds, then hands it to
 * {@see self::render_via()} — no widget re-implements component markup.
 *
 * Services are resolved lazily via `kmd_docs_pro_container()`
 * (`inc/Helpers/functions.php`) rather than constructor-injected, unlike
 * every other class in this codebase — deliberately, not an oversight:
 * Elementor renders an actual placed widget by calling
 * `new get_class($registered_instance)( $element_data, $element_args )`
 * itself (`Elements_Manager::create_element_instance()`), positionally,
 * with no knowledge of this plugin's container. Only `Widget_Base`'s own
 * `$data`/`$args` constructor parameters survive that call, so this is
 * exactly the "templates and other edge contexts where constructor
 * injection is not possible" case `kmd_docs_pro_container()`'s own
 * docblock names as its intended use.
 */
abstract class AbstractKmdWidget extends Widget_Base {

	protected function renderer(): RenderingService {
		return kmd_docs_pro_container()->get( RenderingService::class );
	}

	protected function sanitizer(): Sanitizer {
		return kmd_docs_pro_container()->get( Sanitizer::class );
	}

	/**
	 * Every KMD widget lives in the one dedicated "KMD Docs" panel category
	 * (M11.8 brief) rather than Elementor's generic categories.
	 *
	 * @return list<string>
	 */
	public function get_categories(): array {
		return array( 'kmd-docs' );
	}

	/**
	 * Render a KMD component partial for this widget — Elementor widgets are
	 * expected to `echo` their markup directly from `render()` (unlike the
	 * shortcode/block convention of returning a string), so this is the one
	 * place that difference is isolated.
	 *
	 * @param array<string, mixed> $view_model Same shape the matching `*Block::render()` builds.
	 */
	protected function render_via( string $component, array $view_model ): void {
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- RenderingService::render_component() renders the same escaped partials the shortcode/block authoring surfaces already use.
		echo $this->renderer()->render_component( $component, $view_model );
	}

	/**
	 * A WYSIWYG control's raw value, run through Elementor's own
	 * `Widget_Base::parse_text_editor()` (shortcode + embed expansion,
	 * inherited from Elementor core) — the mechanism that makes existing
	 * `[kmd_*]` shortcodes usable when typed directly into a KMD widget's
	 * rich-text field, matching the M11.8 brief's "all existing KMD
	 * shortcodes must remain fully usable inside Elementor content"
	 * requirement without KMD Docs Pro reimplementing shortcode expansion
	 * itself.
	 *
	 * Takes a plain string rather than reading `get_settings_for_display()`
	 * itself so repeater-control item values (which aren't top-level widget
	 * settings) can use it too — see `AccordionWidget`/`TabsWidget`/etc.
	 */
	protected function expand_shortcodes( string $html ): string {
		return $this->parse_text_editor( $html );
	}
}
