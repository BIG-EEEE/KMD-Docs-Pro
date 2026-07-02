<?php
/**
 * Asset manager.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services;

use KMD\DocsPro\Support\Filesystem;
use KMD\DocsPro\Support\Paths;
use KMD\DocsPro\Support\Urls;

/**
 * Registers and enqueues compiled, hash-named assets from the Vite manifest.
 *
 * Vite writes `dist/manifest.json` mapping each source entry (e.g.
 * `assets/ts/frontend/main.ts`) to its hashed output plus any CSS it pulls in
 * (see BUILD_PIPELINE.md, vite.config.js). This service reads that manifest
 * once, resolves logical entries to hashed URLs, enqueues scripts as ES modules
 * and their sibling stylesheets, and tracks which handles are modules so the
 * `type="module"` attribute is added at output time.
 *
 * Conditional loading is the caller's concern: providers decide *when* to call
 * these methods (reader bundle on doc views, admin bundle on plugin screens),
 * this service decides *what* the correct hashed files are.
 */
final class AssetService {

	private Paths $paths;

	private Urls $urls;

	private Filesystem $filesystem;

	private string $version;

	/**
	 * Decoded manifest, or null until loaded (false when absent/invalid).
	 *
	 * @var array<string, array<string, mixed>>|null|false
	 */
	private array|null|false $manifest = null;

	/**
	 * Script handles registered as ES modules.
	 *
	 * @var array<string, true>
	 */
	private array $module_handles = array();

	/**
	 * @param Paths      $paths      Path helper.
	 * @param Urls       $urls       URL helper.
	 * @param Filesystem $filesystem Filesystem helper.
	 * @param string     $version    Plugin version (cache-buster fallback).
	 */
	public function __construct( Paths $paths, Urls $urls, Filesystem $filesystem, string $version ) {
		$this->paths      = $paths;
		$this->urls       = $urls;
		$this->filesystem = $filesystem;
		$this->version    = $version;
	}

	/**
	 * Attach the module-type output filter. Called once by the asset provider.
	 */
	public function register_hooks(): void {
		add_filter( 'script_loader_tag', array( $this, 'filter_module_tag' ), 10, 2 );
	}

	/**
	 * Register (see {@see self::register_entry()}) and immediately enqueue a
	 * manifest entry: its script (as a module) and any sibling CSS.
	 *
	 * @param string       $handle       Base handle; the style handle is `{handle}-style`.
	 * @param string       $entry        Manifest source key, e.g. `assets/ts/frontend/main.ts`.
	 * @param list<string> $script_deps  Script dependencies.
	 * @param list<string> $style_deps   Style dependencies.
	 * @return bool Whether the entry resolved and was enqueued.
	 */
	public function enqueue_entry( string $handle, string $entry, array $script_deps = array(), array $style_deps = array() ): bool {
		return $this->resolve_entry( $handle, $entry, $script_deps, $style_deps, true );
	}

	/**
	 * Register a manifest entry's script (as a module) and any sibling CSS
	 * WITHOUT enqueuing it — for handles a block's `block.json` references
	 * by name (`editorScript`/`style`/`editorStyle`), which WordPress core
	 * enqueues itself, only on requests that actually render that block
	 * (`WP_Block_Type_Registry`'s own asset-attachment mechanism), never
	 * unconditionally on every page.
	 *
	 * @param string       $handle       Base handle; the style handle is `{handle}-style`.
	 * @param string       $entry        Manifest source key, e.g. `assets/ts/editor/main.ts`.
	 * @param list<string> $script_deps  Script dependencies.
	 * @param list<string> $style_deps   Style dependencies.
	 * @return bool Whether the entry resolved and was registered.
	 */
	public function register_entry( string $handle, string $entry, array $script_deps = array(), array $style_deps = array() ): bool {
		return $this->resolve_entry( $handle, $entry, $script_deps, $style_deps, false );
	}

	/**
	 * Enqueue a stylesheet-only manifest entry.
	 *
	 * @param string       $handle Style handle.
	 * @param string       $entry  Manifest source key (an SCSS input).
	 * @param list<string> $deps   Style dependencies.
	 */
	public function enqueue_style( string $handle, string $entry, array $deps = array() ): bool {
		return $this->resolve_style( $handle, $entry, $deps, true );
	}

	/**
	 * Register a stylesheet-only manifest entry without enqueuing it — see
	 * {@see self::register_entry()} for why block styles use this.
	 *
	 * @param string       $handle Style handle.
	 * @param string       $entry  Manifest source key (an SCSS input).
	 * @param list<string> $deps   Style dependencies.
	 */
	public function register_style( string $handle, string $entry, array $deps = array() ): bool {
		return $this->resolve_style( $handle, $entry, $deps, false );
	}

	/**
	 * Resolve the public URL of a manifest entry's primary file, or null.
	 *
	 * @param string $entry Manifest source key.
	 */
	public function url( string $entry ): ?string {
		$chunk = $this->chunk( $entry );

		if ( null === $chunk || ! isset( $chunk['file'] ) || ! is_string( $chunk['file'] ) ) {
			return null;
		}

		return $this->urls->dist( $chunk['file'] );
	}

	/**
	 * Whether the build manifest is present and valid.
	 */
	public function has_manifest(): bool {
		return is_array( $this->load() );
	}

	/**
	 * Add `type="module"` to script tags for handles enqueued as modules.
	 *
	 * @param string $tag    Full `<script>` tag HTML.
	 * @param string $handle Script handle.
	 *
	 * @internal WordPress `script_loader_tag` filter callback.
	 */
	public function filter_module_tag( string $tag, string $handle ): string {
		if ( ! isset( $this->module_handles[ $handle ] ) ) {
			return $tag;
		}

		if ( str_contains( $tag, ' type="module"' ) ) {
			return $tag;
		}

		return str_replace( '<script ', '<script type="module" ', $tag );
	}

	/**
	 * Shared resolution path for {@see self::enqueue_entry()} and
	 * {@see self::register_entry()} — both look up the same manifest chunk
	 * and only differ in whether the final `wp_*_script()`/`wp_*_style()`
	 * call enqueues or merely registers.
	 *
	 * @param string       $handle      Base handle; the style handle is `{handle}-style`.
	 * @param string       $entry       Manifest source key.
	 * @param list<string> $script_deps Script dependencies.
	 * @param list<string> $style_deps  Style dependencies.
	 * @param bool         $enqueue     Whether to enqueue (true) or only register (false).
	 */
	private function resolve_entry( string $handle, string $entry, array $script_deps, array $style_deps, bool $enqueue ): bool {
		$chunk = $this->chunk( $entry );

		if ( null === $chunk ) {
			return false;
		}

		$file = isset( $chunk['file'] ) && is_string( $chunk['file'] ) ? $chunk['file'] : '';
		if ( '' === $file ) {
			return false;
		}

		// A pure-style entry (SCSS input) resolves directly to a .css file.
		if ( str_ends_with( $file, '.css' ) ) {
			$this->resolve_style_file( $handle . '-style', $file, $style_deps, $enqueue );

			return true;
		}

		if ( $enqueue ) {
			wp_enqueue_script( $handle, $this->urls->dist( $file ), $script_deps, $this->version, true );
		} else {
			wp_register_script( $handle, $this->urls->dist( $file ), $script_deps, $this->version, true );
		}

		$this->module_handles[ $handle ] = true;

		$css = isset( $chunk['css'] ) && is_array( $chunk['css'] ) ? $chunk['css'] : array();
		foreach ( $css as $index => $css_file ) {
			if ( is_string( $css_file ) ) {
				$this->resolve_style_file( $handle . '-style-' . $index, $css_file, $style_deps, $enqueue );
			}
		}

		return true;
	}

	/**
	 * Shared resolution path for {@see self::enqueue_style()} and
	 * {@see self::register_style()}.
	 *
	 * @param string       $handle  Style handle.
	 * @param string       $entry   Manifest source key (an SCSS input).
	 * @param list<string> $deps    Style dependencies.
	 * @param bool         $enqueue Whether to enqueue (true) or only register (false).
	 */
	private function resolve_style( string $handle, string $entry, array $deps, bool $enqueue ): bool {
		$chunk = $this->chunk( $entry );

		if ( null === $chunk || ! isset( $chunk['file'] ) || ! is_string( $chunk['file'] ) ) {
			return false;
		}

		$this->resolve_style_file( $handle, $chunk['file'], $deps, $enqueue );

		return true;
	}

	/**
	 * Register, and optionally enqueue, a resolved CSS file by relative dist path.
	 *
	 * @param string       $handle  Style handle.
	 * @param string       $file    Relative path inside `dist/`.
	 * @param list<string> $deps    Style dependencies.
	 * @param bool         $enqueue Whether to enqueue (true) or only register (false).
	 */
	private function resolve_style_file( string $handle, string $file, array $deps, bool $enqueue ): void {
		if ( $enqueue ) {
			wp_enqueue_style( $handle, $this->urls->dist( $file ), $deps, $this->version );
		} else {
			wp_register_style( $handle, $this->urls->dist( $file ), $deps, $this->version );
		}
	}

	/**
	 * Look up a manifest chunk by source key.
	 *
	 * @param string $entry Manifest source key.
	 * @return array<string, mixed>|null
	 */
	private function chunk( string $entry ): ?array {
		$manifest = $this->load();

		if ( ! is_array( $manifest ) || ! isset( $manifest[ $entry ] ) || ! is_array( $manifest[ $entry ] ) ) {
			return null;
		}

		return $manifest[ $entry ];
	}

	/**
	 * Lazily load and cache the decoded manifest.
	 *
	 * @return array<string, array<string, mixed>>|false
	 */
	private function load(): array|false {
		if ( null !== $this->manifest ) {
			return $this->manifest;
		}

		$decoded        = $this->filesystem->read_json( $this->paths->dist( 'manifest.json' ) );
		$this->manifest = is_array( $decoded ) ? $decoded : false;

		return $this->manifest;
	}
}
