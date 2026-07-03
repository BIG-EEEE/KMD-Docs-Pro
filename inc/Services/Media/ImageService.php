<?php
/**
 * Image service.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services\Media;

use KMD\DocsPro\Services\SettingsService;

/**
 * Image presentation concerns layered on top of {@see MediaService}'s raw
 * attachment data: size presets, alignment/radius/shadow modifier classes,
 * and blur-up placeholders (ROADMAP.md M7 "Image System").
 *
 * Blur placeholders are generated once per attachment via WordPress core's
 * own `wp_get_image_editor()` abstraction (so it works with whichever of
 * GD/Imagick the host actually has, never a bundled image library) and
 * cached in post meta — never regenerated on every page view.
 */
final class ImageService {

	private const BLUR_META_KEY = '_kmd_blur_placeholder';

	/**
	 * Size-preset name => registered WordPress image size.
	 *
	 * @var array<string, string>
	 */
	private const SIZE_PRESETS = array(
		'small'  => 'medium',
		'medium' => 'large',
		'large'  => 'full',
		'full'   => 'full',
	);

	private SettingsService $settings;

	public function __construct( SettingsService $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Resolve a size preset name to a registered WordPress image size,
	 * falling back to `large` for an unrecognized preset.
	 */
	public function resolve_size( string $preset ): string {
		return self::SIZE_PRESETS[ $preset ] ?? self::SIZE_PRESETS['medium'];
	}

	/**
	 * The site-wide default WordPress attachment size (Media setting
	 * `image_quality`) used when a component doesn't request an explicit
	 * size preset.
	 */
	public function default_size(): string {
		$configured = (string) $this->settings->get( 'image_quality', 'large' );

		return in_array( $configured, array( 'thumbnail', 'medium', 'large', 'full' ), true ) ? $configured : 'large';
	}

	/**
	 * The configured loading-placeholder style (Media setting
	 * `placeholder_style`): `blur` (see {@see self::blur_placeholder()}),
	 * `skeleton` (a CSS-only shimmer, no per-image data needed), or `none`.
	 */
	public function placeholder_style(): string {
		$configured = (string) $this->settings->get( 'placeholder_style', 'skeleton' );

		return in_array( $configured, array( 'blur', 'skeleton', 'none' ), true ) ? $configured : 'skeleton';
	}

	/**
	 * BEM alignment modifier class for a `left`/`center`/`right`/`full` value.
	 */
	public function alignment_class( string $align ): string {
		$allowed = array( 'left', 'center', 'right', 'full' );

		return in_array( $align, $allowed, true ) ? 'kmd-image--align-' . $align : '';
	}

	/**
	 * BEM radius modifier class for a `none`/`sm`/`md`/`lg`/`full` value.
	 */
	public function radius_class( string $radius ): string {
		$allowed = array( 'none', 'sm', 'md', 'lg', 'full' );

		return in_array( $radius, $allowed, true ) && 'none' !== $radius ? 'kmd-image--radius-' . $radius : '';
	}

	/**
	 * BEM shadow modifier class, or '' when disabled.
	 */
	public function shadow_class( bool $shadow ): string {
		return $shadow ? 'kmd-image--shadow' : '';
	}

	/**
	 * A tiny base64 blur-up placeholder data URI for an image attachment,
	 * generated once (via `wp_get_image_editor()`) and cached in post meta,
	 * or '' if the attachment isn't an image or an editor isn't available.
	 */
	public function blur_placeholder( int $attachment_id ): string {
		if ( $attachment_id <= 0 || ! wp_attachment_is_image( $attachment_id ) ) {
			return '';
		}

		$cached = get_post_meta( $attachment_id, self::BLUR_META_KEY, true );

		if ( is_string( $cached ) && '' !== $cached ) {
			return $cached;
		}

		$placeholder = $this->generate_blur_placeholder( $attachment_id );

		update_post_meta( $attachment_id, self::BLUR_META_KEY, $placeholder );

		return $placeholder;
	}

	/**
	 * Build the blur placeholder: a heavily downscaled JPEG re-encoded as a
	 * base64 data URI. Returns '' on any editor/encoding failure rather than
	 * throwing — a missing placeholder degrades gracefully to no blur-up,
	 * never a broken image.
	 */
	private function generate_blur_placeholder( int $attachment_id ): string {
		$path = get_attached_file( $attachment_id );

		if ( ! is_string( $path ) || ! file_exists( $path ) ) {
			return '';
		}

		$editor = wp_get_image_editor( $path );

		if ( is_wp_error( $editor ) ) {
			return '';
		}

		$resized = $editor->resize( 24, 24, false );

		if ( is_wp_error( $resized ) ) {
			return '';
		}

		$saved = $editor->save( null, 'image/jpeg' );

		if ( is_wp_error( $saved ) || ! isset( $saved['path'] ) || ! is_string( $saved['path'] ) ) {
			return '';
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading the just-created temporary resize this method produced, not user input.
		$contents = file_get_contents( $saved['path'] );

		if ( file_exists( $saved['path'] ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Cleaning up the temporary resize file this method created.
			unlink( $saved['path'] );
		}

		if ( false === $contents ) {
			return '';
		}

		return 'data:image/jpeg;base64,' . base64_encode( $contents ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Building a data: URI, the standard/only encoding for inline image bytes; not obfuscating anything.
	}
}
