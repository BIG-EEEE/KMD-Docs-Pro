<?php
/**
 * Elementor integration — content resolution.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Integrations\Elementor;

use KMD\DocsPro\Models\Document;

/**
 * Resolves a document's Elementor-rendered content, when it has any.
 *
 * This is the **one** place either `Services\DocumentViewFactory` or
 * `Services\SearchIndexer` ever asks "does this document have Elementor
 * content, and if so what is it" — a single resolver shared by both callers
 * means there is exactly one content-rendering pipeline, never a parallel
 * one, satisfying the M11.8 brief's "Elementor must not introduce any
 * parallel rendering pipeline" requirement by construction rather than by
 * convention.
 *
 * Deliberately uses Elementor's own documented
 * `Frontend::get_builder_content_for_display()` API rather than relying on
 * Elementor's `the_content` filter hook: that hook's own callback checks
 * `is_main_query()`/`in_the_loop()` before doing anything, both of which are
 * false in this plugin's reader templates (they build a full HTML document
 * outside WordPress's normal loop — see `templates/single-kmd-doc.php`'s
 * docblock). `get_builder_content_for_display()` is Elementor's documented
 * answer for exactly this "custom template, no loop" scenario.
 *
 * No manual asset-enqueue step is needed alongside this call: verified
 * directly against Elementor's own source
 * (`elementor/includes/frontend.php::enqueue_styles()`), Elementor hooks
 * `wp_enqueue_scripts` (itself fired by WordPress core from inside
 * `wp_head()`, which both reader templates already call for unrelated
 * plugin-compatibility reasons) and independently detects a built-with-
 * Elementor post via `is_singular()`/`get_the_ID()` — entirely independent
 * of this resolver ever being called. `$with_css` is left at its `false`
 * default (do NOT pass `true`): Elementor's own `enqueue_styles()` already
 * separately enqueues the post's compiled CSS file
 * (`Post_CSS::create()->enqueue()`) whenever `false` is used outside edit
 * mode — passing `true` would duplicate that CSS inline in the returned
 * HTML on top of the separately-enqueued file.
 */
final class ElementorContentResolver {

	private ElementorSupport $support;

	public function __construct( ElementorSupport $support ) {
		$this->support = $support;
	}

	/**
	 * The document's Elementor-rendered HTML, or `null` when Elementor is
	 * inactive or this particular document wasn't built with it — `null`
	 * is the signal callers use to fall back to the existing
	 * shortcode/block content pipeline unchanged.
	 */
	public function content_html_for( Document $document ): ?string {
		if ( ! $this->support->document_is_built_with_elementor( $document->id() ) ) {
			return null;
		}

		// `document_is_built_with_elementor()` already confirmed Elementor is
		// active, so `\Elementor\Plugin` necessarily exists here.
		$content = \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $document->id() );

		return '' !== trim( $content ) ? $content : null;
	}
}
