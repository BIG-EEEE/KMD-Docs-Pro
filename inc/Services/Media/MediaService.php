<?php
/**
 * Media service.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services\Media;

/**
 * The Media Framework's foundation (ROADMAP.md M7): resolves a WordPress
 * attachment ID into the data every other media service/component needs —
 * responsive image data, human-readable metadata, and file-type
 * classification. Every method here is a thin, typed wrapper over a
 * WordPress core function (`wp_get_attachment_image_src()`,
 * `wp_get_attachment_image_srcset()`, `wp_get_attachment_metadata()`,
 * `size_format()`, ...) — this class never re-implements responsive-image
 * math or file-size formatting itself, per the brief's explicit "integrate
 * with the Media Library... avoid duplicating WordPress functionality, extend
 * it" instruction.
 */
final class MediaService {

	/**
	 * Friendly file-type label, keyed by MIME type prefix/exact match.
	 *
	 * @var array<string, string>
	 */
	private const FILE_TYPE_LABELS = array(
		'application/pdf'               => 'PDF',
		'application/zip'               => 'ZIP',
		'application/x-zip-compressed'  => 'ZIP',
		'application/msword'            => 'DOC',
		'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'DOCX',
		'application/vnd.ms-excel'      => 'XLS',
		'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'XLSX',
		'application/vnd.ms-powerpoint' => 'PPT',
		'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'PPTX',
		'text/csv'                      => 'CSV',
		'text/plain'                    => 'TXT',
		'application/json'              => 'JSON',
		'image/svg+xml'                 => 'SVG',
	);

	/**
	 * Responsive image data for an attachment, or null if it isn't a real
	 * image attachment.
	 *
	 * @return array{src: string, srcset: string, sizes: string, width: int, height: int, alt: string, caption: string}|null
	 */
	public function image_data( int $attachment_id, string $size = 'large' ): ?array {
		if ( $attachment_id <= 0 || ! wp_attachment_is_image( $attachment_id ) ) {
			return null;
		}

		$image = wp_get_attachment_image_src( $attachment_id, $size );

		if ( ! is_array( $image ) ) {
			return null;
		}

		[$src, $width, $height] = $image;

		$srcset = wp_get_attachment_image_srcset( $attachment_id, $size );
		$sizes  = wp_get_attachment_image_sizes( $attachment_id, $size );

		return array(
			'src'     => $src,
			'srcset'  => is_string( $srcset ) ? $srcset : '',
			'sizes'   => is_string( $sizes ) ? $sizes : '',
			'width'   => (int) $width,
			'height'  => (int) $height,
			'alt'     => $this->alt_text( $attachment_id ),
			'caption' => (string) wp_get_attachment_caption( $attachment_id ),
		);
	}

	/**
	 * The attachment's alt text (post meta `_wp_attachment_image_alt`, the
	 * same field the Media Library's own "Alternative Text" field writes).
	 */
	public function alt_text( int $attachment_id ): string {
		return (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );
	}

	/**
	 * Whether an attachment's alt text is meaningful rather than empty or a
	 * bare filename echo (a common accidental-default in image libraries).
	 */
	public function has_valid_alt_text( int $attachment_id ): bool {
		$alt = trim( $this->alt_text( $attachment_id ) );

		if ( '' === $alt ) {
			return false;
		}

		$filename = pathinfo( (string) get_attached_file( $attachment_id ), PATHINFO_FILENAME );

		return strtolower( $alt ) !== strtolower( str_replace( array( '-', '_' ), ' ', $filename ) );
	}

	/**
	 * Core file/version metadata for any attachment (not image-specific).
	 *
	 * @return array{filename: string, mime: string, size_bytes: int, size_human: string, type_label: string, url: string, modified: string}
	 */
	public function file_meta( int $attachment_id ): array {
		$post = get_post( $attachment_id );
		$path = get_attached_file( $attachment_id );
		$mime = $post instanceof \WP_Post ? (string) $post->post_mime_type : '';
		$size = is_string( $path ) && file_exists( $path ) ? (int) filesize( $path ) : 0;

		return array(
			'filename'   => is_string( $path ) ? wp_basename( $path ) : '',
			'mime'       => $mime,
			'size_bytes' => $size,
			'size_human' => $size > 0 ? (string) size_format( $size ) : '',
			'type_label' => $this->friendly_type_label( $mime ),
			'url'        => (string) wp_get_attachment_url( $attachment_id ),
			'modified'   => $post instanceof \WP_Post ? (string) get_the_modified_date( 'Y-m-d', $post ) : '',
		);
	}

	/**
	 * A friendly file-type label ("PDF", "ZIP", ...) for a MIME type,
	 * falling back to the extension-like suffix of the MIME subtype, or
	 * "File" when nothing better is available.
	 */
	public function friendly_type_label( string $mime ): string {
		if ( isset( self::FILE_TYPE_LABELS[ $mime ] ) ) {
			return self::FILE_TYPE_LABELS[ $mime ];
		}

		if ( str_starts_with( $mime, 'image/' ) ) {
			return strtoupper( substr( $mime, 6 ) );
		}

		if ( str_starts_with( $mime, 'video/' ) ) {
			return strtoupper( substr( $mime, 6 ) );
		}

		if ( str_starts_with( $mime, 'audio/' ) ) {
			return strtoupper( substr( $mime, 6 ) );
		}

		return '' !== $mime ? __( 'File', 'kmd-docs-pro' ) : '';
	}
}
