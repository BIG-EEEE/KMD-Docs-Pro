<?php
/**
 * URL helper.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Support;

/**
 * Builds public URLs to plugin assets.
 *
 * Mirrors {@see Paths} on the URL side so asset enqueuing never concatenates
 * `plugins_url()` calls by hand.
 */
final class Urls {

	private string $base;

	/**
	 * @param string $base Plugin base URL (from `plugin_dir_url()`), no trailing slash required.
	 */
	public function __construct( string $base ) {
		$this->base = rtrim( $base, '/' );
	}

	/**
	 * Plugin base URL (no trailing slash).
	 */
	public function base(): string {
		return $this->base;
	}

	/**
	 * URL to an arbitrary path under the plugin.
	 *
	 * @param string ...$segments Path segments.
	 */
	public function to( string ...$segments ): string {
		$relative = implode( '/', array_filter( array_map( 'trim', $segments ), static fn ( $s ) => '' !== $s ) );
		$relative = ltrim( str_replace( array( '..', '\\' ), array( '', '/' ), $relative ), '/' );

		return '' === $relative ? $this->base : $this->base . '/' . $relative;
	}

	/**
	 * URL to a compiled asset under `dist/`.
	 *
	 * @param string $path Relative path inside `dist/`.
	 */
	public function dist( string $path ): string {
		return $this->to( 'dist', $path );
	}
}
