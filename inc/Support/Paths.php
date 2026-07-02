<?php
/**
 * Path helper.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Support;

/**
 * Resolves absolute filesystem paths inside the plugin directory.
 *
 * All path building funnels through here so no class hard-codes directory
 * separators or the plugin root, and so traversal is contained: joined
 * segments are normalised and cannot escape the plugin base.
 */
final class Paths {

	private string $base;

	/**
	 * @param string $base Absolute plugin base directory.
	 */
	public function __construct( string $base ) {
		$this->base = rtrim( wp_normalize_path( $base ), '/' );
	}

	/**
	 * Plugin base directory (no trailing slash).
	 */
	public function base(): string {
		return $this->base;
	}

	/**
	 * Build an absolute path from one or more segments under the plugin root.
	 *
	 * @param string ...$segments Path segments.
	 */
	public function join( string ...$segments ): string {
		$relative = implode( '/', array_filter( array_map( 'trim', $segments ), static fn ( $s ) => '' !== $s ) );
		$relative = wp_normalize_path( $relative );
		$relative = ltrim( str_replace( '..', '', $relative ), '/' );

		return '' === $relative ? $this->base : $this->base . '/' . $relative;
	}

	/**
	 * Absolute path to the compiled assets directory.
	 */
	public function dist( string ...$segments ): string {
		return $this->join( 'dist', ...$segments );
	}

	/**
	 * Absolute path to the configuration directory.
	 */
	public function config( string ...$segments ): string {
		return $this->join( 'config', ...$segments );
	}

	/**
	 * Absolute path to the log directory.
	 */
	public function logs( string ...$segments ): string {
		return $this->join( 'logs', ...$segments );
	}

	/**
	 * Absolute path to the templates directory.
	 */
	public function templates( string ...$segments ): string {
		return $this->join( 'templates', ...$segments );
	}

	/**
	 * Absolute path to the Gutenberg block-metadata directory (M5).
	 */
	public function blocks( string ...$segments ): string {
		return $this->join( 'blocks', ...$segments );
	}

	/**
	 * Absolute path to the languages directory.
	 */
	public function languages( string ...$segments ): string {
		return $this->join( 'languages', ...$segments );
	}
}
