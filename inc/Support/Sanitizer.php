<?php
/**
 * Sanitization helper.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Support;

/**
 * Thin, typed wrappers over WordPress sanitizer functions.
 *
 * Centralising sanitization keeps call sites explicit about the shape of data
 * they accept and gives a single place to audit input handling (see
 * SECURITY_GUIDE.md). These are pure transforms — they never trust or escape
 * for output; escaping happens at the point of output.
 */
final class Sanitizer {

	/**
	 * Sanitize a single-line text field.
	 *
	 * @param mixed $value Raw value.
	 */
	public function text( mixed $value ): string {
		return sanitize_text_field( wp_unslash( $this->stringify( $value ) ) );
	}

	/**
	 * Sanitize a multi-line textarea value.
	 *
	 * @param mixed $value Raw value.
	 */
	public function textarea( mixed $value ): string {
		return sanitize_textarea_field( wp_unslash( $this->stringify( $value ) ) );
	}

	/**
	 * Sanitize a value to an integer.
	 *
	 * @param mixed $value Raw value.
	 */
	public function int( mixed $value ): int {
		return (int) ( is_scalar( $value ) ? $value : 0 );
	}

	/**
	 * Sanitize a value to a boolean using WordPress semantics.
	 *
	 * @param mixed $value Raw value.
	 */
	public function bool( mixed $value ): bool {
		// @phpstan-ignore-next-line argument.templateType (rest_sanitize_boolean()'s stub can't resolve its template type from a `mixed` argument; the function itself accepts any scalar-ish value at runtime).
		return (bool) rest_sanitize_boolean( $value );
	}

	/**
	 * Sanitize a slug/key.
	 *
	 * @param mixed $value Raw value.
	 */
	public function key( mixed $value ): string {
		return sanitize_key( $this->stringify( $value ) );
	}

	/**
	 * Sanitize a URL for storage.
	 *
	 * @param mixed $value Raw value.
	 */
	public function url( mixed $value ): string {
		return esc_url_raw( wp_unslash( $this->stringify( $value ) ) );
	}

	/**
	 * Sanitize an email address ('' when invalid).
	 *
	 * @param mixed $value Raw value.
	 */
	public function email( mixed $value ): string {
		return sanitize_email( wp_unslash( $this->stringify( $value ) ) );
	}

	/**
	 * Sanitize post/HTML content against the default allowed tag set.
	 *
	 * @param mixed $value Raw value.
	 */
	public function html( mixed $value ): string {
		return wp_kses_post( wp_unslash( $this->stringify( $value ) ) );
	}

	/**
	 * Sanitize a hex colour ('' when invalid).
	 *
	 * @param mixed $value Raw value.
	 */
	public function hex_color( mixed $value ): string {
		$color = sanitize_hex_color( $this->stringify( $value ) );

		return is_string( $color ) ? $color : '';
	}

	/**
	 * Coerce any value to a string safely.
	 *
	 * @param mixed $value Raw value.
	 */
	private function stringify( mixed $value ): string {
		if ( is_scalar( $value ) || $value instanceof \Stringable ) {
			return (string) $value;
		}

		return '';
	}
}
