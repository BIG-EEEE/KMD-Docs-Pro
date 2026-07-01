<?php
/**
 * Request helper.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Support;

/**
 * Read-side access to the current HTTP request.
 *
 * Superglobals are never read directly elsewhere in the plugin; they flow
 * through here so every value is unslashed and sanitized on the way in
 * (SECURITY_GUIDE.md). Only the read surface exists in the M1 foundation —
 * response construction lives in {@see Response} and the REST layer (M8).
 */
final class Request {

	private Sanitizer $sanitizer;

	/**
	 * @param Sanitizer $sanitizer Shared sanitizer.
	 */
	public function __construct( Sanitizer $sanitizer ) {
		$this->sanitizer = $sanitizer;
	}

	/**
	 * A sanitized text value from `$_GET`.
	 *
	 * @param string $key     Query key.
	 * @param string $default Fallback.
	 */
	public function query( string $key, string $default = '' ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read helper; callers enforce nonces on writes.
		return isset( $_GET[ $key ] ) ? $this->sanitizer->text( $_GET[ $key ] ) : $default;
	}

	/**
	 * A sanitized text value from `$_POST`.
	 *
	 * @param string $key     Field key.
	 * @param string $default Fallback.
	 */
	public function post( string $key, string $default = '' ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Read helper; callers enforce nonces on writes.
		return isset( $_POST[ $key ] ) ? $this->sanitizer->text( $_POST[ $key ] ) : $default;
	}

	/**
	 * A sanitized integer from `$_GET` then `$_POST`.
	 *
	 * @param string $key     Key.
	 * @param int    $default Fallback.
	 */
	public function int( string $key, int $default = 0 ): int {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read helper.
		if ( isset( $_GET[ $key ] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read helper.
			return $this->sanitizer->int( $_GET[ $key ] );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Read helper.
		return isset( $_POST[ $key ] ) ? $this->sanitizer->int( $_POST[ $key ] ) : $default;
	}

	/**
	 * Whether a key is present in `$_GET` or `$_POST`.
	 *
	 * @param string $key Key.
	 */
	public function has( string $key ): bool {
		// phpcs:ignore WordPress.Security.NonceVerification -- Presence check only.
		return isset( $_GET[ $key ] ) || isset( $_POST[ $key ] );
	}

	/**
	 * Sanitized request path (no query string).
	 */
	public function path(): string {
		$uri = isset( $_SERVER['REQUEST_URI'] )
			? $this->sanitizer->text( wp_unslash( $_SERVER['REQUEST_URI'] ) )
			: '';

		$path = (string) wp_parse_url( $uri, PHP_URL_PATH );

		return '' !== $path ? $path : '/';
	}

	/**
	 * Whether the current request targets the admin area.
	 */
	public function is_admin(): bool {
		return is_admin();
	}

	/**
	 * Whether the current request is a REST API request.
	 */
	public function is_rest(): bool {
		return defined( 'REST_REQUEST' ) && REST_REQUEST;
	}

	/**
	 * Whether the current request is an AJAX request.
	 */
	public function is_ajax(): bool {
		return function_exists( 'wp_doing_ajax' ) ? wp_doing_ajax() : false;
	}
}
