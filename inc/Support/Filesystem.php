<?php
/**
 * Filesystem helper.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Support;

/**
 * Safe filesystem access, routed through the WordPress filesystem abstraction
 * where available.
 *
 * The plugin only ever reads its own bundled files (config, the asset manifest)
 * and writes to its own git-ignored runtime directories. This helper reads via
 * {@see WP_Filesystem} when initialised and otherwise falls back to guarded
 * native reads, so it works both inside a full WP request and in early-boot or
 * CLI contexts.
 */
final class Filesystem {

	/**
	 * Read a file's contents, or null when unreadable.
	 *
	 * @param string $path Absolute path.
	 */
	public function read( string $path ): ?string {
		if ( ! $this->exists( $path ) ) {
			return null;
		}

		$wp = $this->wp_filesystem();
		if ( null !== $wp ) {
			$contents = $wp->get_contents( $path );

			return is_string( $contents ) ? $contents : null;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading a plugin-owned file; WP_FS unavailable this early.
		$contents = @file_get_contents( $path );

		return is_string( $contents ) ? $contents : null;
	}

	/**
	 * Decode a JSON file to an associative array, or null on failure.
	 *
	 * @param string $path Absolute path.
	 * @return array<string, mixed>|null
	 */
	public function read_json( string $path ): ?array {
		$raw = $this->read( $path );
		if ( null === $raw ) {
			return null;
		}

		$decoded = json_decode( $raw, true );

		return is_array( $decoded ) ? $decoded : null;
	}

	/**
	 * Whether a path exists.
	 *
	 * @param string $path Absolute path.
	 */
	public function exists( string $path ): bool {
		return '' !== $path && file_exists( $path );
	}

	/**
	 * Ensure a directory exists (created 0755 if missing). Returns success.
	 *
	 * @param string $path Absolute directory path.
	 */
	public function ensure_directory( string $path ): bool {
		if ( is_dir( $path ) ) {
			return true;
		}

		return wp_mkdir_p( $path );
	}

	/**
	 * Lazily initialise and return the WP filesystem, or null if unavailable.
	 */
	private function wp_filesystem(): ?\WP_Filesystem_Base {
		global $wp_filesystem;

		if ( $wp_filesystem instanceof \WP_Filesystem_Base ) {
			return $wp_filesystem;
		}

		if ( ! function_exists( 'WP_Filesystem' ) ) {
			return null;
		}

		if ( ! function_exists( 'request_filesystem_credentials' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		WP_Filesystem();

		// @phpstan-ignore-next-line instanceof.alwaysFalse (WP_Filesystem() mutates the $wp_filesystem global as a side effect that static analysis can't see, so it is not "the same" narrowed value as above).
		return $wp_filesystem instanceof \WP_Filesystem_Base ? $wp_filesystem : null;
	}
}
