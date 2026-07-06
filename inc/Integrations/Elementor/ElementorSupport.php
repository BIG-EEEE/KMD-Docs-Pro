<?php
/**
 * Elementor integration — activation/build detection.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Integrations\Elementor;

/**
 * The single detection surface every other Elementor-aware class in this
 * codebase reads through — never call `did_action('elementor/loaded')` or
 * check `_elementor_edit_mode` postmeta directly anywhere else, so there is
 * exactly one place that knows how to answer "is Elementor here, and did it
 * build this document" (ARCHITECTURE.md M11.8 "content-only authoring
 * layer": KMD Docs Pro owns detection, Elementor owns nothing outside the
 * article body).
 *
 * `did_action('elementor/loaded')` (not `class_exists()` pre-`plugins_loaded`,
 * not a `is_plugin_active()` filesystem check) is the timing-safe way to ask
 * "is Elementor active". Verified directly against Elementor's own source
 * (`elementor.php`/`includes/plugin.php`): Elementor fires `elementor/loaded`
 * synchronously, from a bare `Plugin::instance();` call at the bottom of
 * `includes/plugin.php`, which its main plugin file `require`s at the top
 * level — i.e. during WordPress's "include every active plugin's main file"
 * phase, not from any hook callback. Since `plugins_loaded` only fires once
 * that entire phase finishes, `elementor/loaded` is guaranteed to have
 * already fired by the time this plugin's own `plugins_loaded` priority 5
 * boot (`Core\Plugin::boot()`) runs — independent of which plugin's file
 * happens to load first alphabetically.
 */
final class ElementorSupport {

	/**
	 * Postmeta key Elementor itself writes; `'builder'` means the post was
	 * authored with Elementor (vs. `'WordPress'`/absent for a plain post).
	 */
	private const EDIT_MODE_META_KEY = '_elementor_edit_mode';

	/**
	 * Whether the Elementor plugin is installed, active, and finished
	 * loading in this request.
	 */
	public function is_active(): bool {
		return did_action( 'elementor/loaded' ) > 0;
	}

	/**
	 * Whether a specific post was authored with Elementor. Always false when
	 * Elementor itself isn't active, regardless of stale postmeta left over
	 * from a previous activation — a document must never appear
	 * Elementor-built to the rest of this plugin while Elementor is switched
	 * off, since nothing could render that content in that state.
	 */
	public function document_is_built_with_elementor( int $post_id ): bool {
		if ( ! $this->is_active() ) {
			return false;
		}

		return 'builder' === get_post_meta( $post_id, self::EDIT_MODE_META_KEY, true );
	}
}
