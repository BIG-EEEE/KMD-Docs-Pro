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
	 * Sanitize a comma-separated line-range string (e.g. `"1,3-5,9"`) into a
	 * deduplicated, sorted list of positive 1-indexed line numbers — the
	 * "highlighted lines" input shared by `[kmd_code]` and the Code block
	 * (M5). Malformed segments (non-numeric, a reversed range, zero/negative)
	 * are silently dropped rather than erroring, since this only ever
	 * controls a cosmetic highlight, never a security-sensitive value.
	 *
	 * @param mixed $value Raw value.
	 * @return list<int>
	 */
	public function line_range( mixed $value ): array {
		$raw = $this->stringify( $value );

		if ( '' === trim( $raw ) ) {
			return array();
		}

		$lines = array();

		foreach ( explode( ',', $raw ) as $segment ) {
			$segment = trim( $segment );

			if ( preg_match( '/^(\d+)-(\d+)$/', $segment, $range_match ) ) {
				$start = (int) $range_match[1];
				$end   = (int) $range_match[2];

				if ( $start > 0 && $end >= $start && ( $end - $start ) < 1000 ) {
					$lines = array_merge( $lines, range( $start, $end ) );
				}

				continue;
			}

			if ( preg_match( '/^\d+$/', $segment ) && (int) $segment > 0 ) {
				$lines[] = (int) $segment;
			}
		}

		sort( $lines );

		return array_values( array_unique( $lines ) );
	}

	/**
	 * Constrain a value to one of an allowed set of string choices, falling
	 * back to `$default` when it isn't a member — the shared validator for
	 * every `select`-type settings field (M6 Settings Engine).
	 *
	 * @param mixed        $value   Raw value.
	 * @param list<string> $choices Allowed values.
	 */
	public function select( mixed $value, array $choices, string $default = '' ): string {
		$candidate = $this->text( $value );

		return in_array( $candidate, $choices, true ) ? $candidate : $default;
	}

	/**
	 * Sanitize a WordPress attachment ID ('0' when invalid/absent) — used by
	 * `attachment`-type settings fields (logo/dark logo/favicon, M6).
	 *
	 * @param mixed $value Raw value.
	 */
	public function attachment_id( mixed $value ): int {
		$id = $this->int( $value );

		return $id > 0 ? $id : 0;
	}

	/**
	 * Sanitize raw CSS for safe storage: strips any HTML tags (the same
	 * technique WordPress core's own "Additional CSS" Customizer control
	 * uses via `wp_update_custom_css_post()`) while preserving newlines and
	 * valid CSS syntax untouched.
	 *
	 * @param mixed $value Raw value.
	 */
	public function css( mixed $value ): string {
		return wp_strip_all_tags( wp_unslash( $this->stringify( $value ) ) );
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
