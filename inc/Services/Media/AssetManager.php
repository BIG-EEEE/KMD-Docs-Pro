<?php
/**
 * Asset manager.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services\Media;

use WP_Error;

/**
 * The File Manager (ROADMAP.md M7): attaching/detaching/categorizing/
 * versioning WordPress attachments in relation to `kmd_doc` documents, plus
 * real upload-time MIME/SVG validation. This is deliberately a thin layer
 * over WordPress's own attachment post type and upload pipeline — an
 * attachment is still a normal WordPress attachment post, uploaded through
 * the normal Media Library; this class only adds the plugin-specific
 * relationships (which documents reference it, what category it belongs
 * to, its version history) as post meta on that same attachment post,
 * exactly the way `Models\Document`'s `related_documents` field already
 * relates one `kmd_doc` to others.
 */
final class AssetManager {

	private const META_ATTACHED_DOCUMENTS = '_kmd_attached_documents';

	private const META_CATEGORY = '_kmd_asset_category';

	private const META_VERSIONS = '_kmd_asset_versions';

	/**
	 * Allowed SVG-safe tag names — anything else inside an uploaded SVG
	 * fails validation. No `<script>`, no `<foreignObject>` (a common SVG
	 * XSS vector for embedding arbitrary HTML/JS).
	 *
	 * @var list<string>
	 */
	private const SVG_ALLOWED_TAGS = array(
		'svg',
		'g',
		'path',
		'rect',
		'circle',
		'ellipse',
		'line',
		'polyline',
		'polygon',
		'text',
		'tspan',
		'defs',
		'symbol',
		'use',
		'title',
		'desc',
		'linearGradient',
		'radialGradient',
		'stop',
		'clipPath',
		'mask',
		'style',
	);

	/**
	 * Documents an attachment is referenced from.
	 *
	 * @return list<int>
	 */
	public function documents_for( int $attachment_id ): array {
		$stored = get_post_meta( $attachment_id, self::META_ATTACHED_DOCUMENTS, true );

		return array_values( array_unique( array_map( 'intval', is_array( $stored ) ? $stored : array() ) ) );
	}

	/**
	 * Attachments referenced from a document — the inverse of
	 * {@see self::documents_for()}, resolved with a `meta_query` since the
	 * relationship is stored on the attachment side only (one place to
	 * update on attach/detach, not two).
	 *
	 * @return list<int>
	 */
	public function attachments_for( int $document_id ): array {
		$query = new \WP_Query(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Bounded, admin-context asset lookup, not a hot frontend path.
					array(
						'key'     => self::META_ATTACHED_DOCUMENTS,
						'value'   => sprintf( ':%d;', $document_id ),
						'compare' => 'LIKE',
					),
				),
			)
		);

		return array_values(
			array_map(
				static fn ( int|\WP_Post $post ): int => is_int( $post ) ? $post : $post->ID,
				$query->posts
			)
		);
	}

	/**
	 * Attach an attachment to a document (idempotent).
	 */
	public function attach( int $attachment_id, int $document_id ): void {
		$documents = $this->documents_for( $attachment_id );

		if ( in_array( $document_id, $documents, true ) ) {
			return;
		}

		$documents[] = $document_id;

		update_post_meta( $attachment_id, self::META_ATTACHED_DOCUMENTS, $documents );
	}

	/**
	 * Detach an attachment from a document.
	 */
	public function detach( int $attachment_id, int $document_id ): void {
		$documents = array_values(
			array_filter(
				$this->documents_for( $attachment_id ),
				static fn ( int $id ): bool => $id !== $document_id
			)
		);

		update_post_meta( $attachment_id, self::META_ATTACHED_DOCUMENTS, $documents );
	}

	/**
	 * An attachment's asset category (free-text, admin-assigned), or ''.
	 */
	public function category( int $attachment_id ): string {
		return (string) get_post_meta( $attachment_id, self::META_CATEGORY, true );
	}

	/**
	 * Set an attachment's asset category.
	 */
	public function set_category( int $attachment_id, string $category ): void {
		update_post_meta( $attachment_id, self::META_CATEGORY, sanitize_text_field( $category ) );
	}

	/**
	 * An attachment's version history: every attachment ID that previously
	 * occupied "this" logical file slot, oldest first.
	 *
	 * @return list<array{attachment_id: int, replaced_at: string}>
	 */
	public function versions( int $attachment_id ): array {
		$stored = get_post_meta( $attachment_id, self::META_VERSIONS, true );

		return is_array( $stored ) ? $stored : array();
	}

	/**
	 * Replace an attachment with a newer version: carries over the document
	 * attachments and category to the new attachment, and records the old
	 * one in the new attachment's version history.
	 */
	public function replace( int $old_attachment_id, int $new_attachment_id ): void {
		$documents = $this->documents_for( $old_attachment_id );

		foreach ( $documents as $document_id ) {
			$this->attach( $new_attachment_id, $document_id );
		}

		$category = $this->category( $old_attachment_id );

		if ( '' !== $category ) {
			$this->set_category( $new_attachment_id, $category );
		}

		$history   = $this->versions( $old_attachment_id );
		$history[] = array(
			'attachment_id' => $old_attachment_id,
			'replaced_at'   => gmdate( 'c' ),
		);

		update_post_meta( $new_attachment_id, self::META_VERSIONS, $history );
	}

	/**
	 * Validate an uploaded file's extension against its real (sniffed) MIME
	 * type, rejecting a mismatch — WordPress core's own
	 * `wp_check_filetype_and_ext()`, just returned as a `WP_Error` instead
	 * of a silent `false`/empty-type array.
	 */
	public function validate_mime( string $tmp_path, string $filename ): true|WP_Error {
		$checked = wp_check_filetype_and_ext( $tmp_path, $filename );

		if ( empty( $checked['ext'] ) || empty( $checked['type'] ) ) {
			return new WP_Error(
				'kmd_docs_pro_invalid_file_type',
				__( 'This file type is not allowed, or its contents do not match its file extension.', 'kmd-docs-pro' )
			);
		}

		return true;
	}

	/**
	 * Validate that an uploaded SVG file is free of script-execution
	 * vectors: no `<script>`/`<foreignObject>` elements, no `on*` event
	 * handler attributes, no external `xlink:href`/`href` references, and
	 * only a known-safe element vocabulary. Rejects on any parse failure —
	 * a malformed SVG is refused, never passed through "just in case."
	 */
	public function validate_svg( string $tmp_path ): true|WP_Error {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Validating a just-uploaded file at a known temp path, not a remote/user-supplied path.
		$contents = file_get_contents( $tmp_path );

		if ( false === $contents || '' === trim( $contents ) ) {
			return new WP_Error( 'kmd_docs_pro_svg_unreadable', __( 'The SVG file could not be read.', 'kmd-docs-pro' ) );
		}

		if ( false !== stripos( $contents, '<script' ) || false !== stripos( $contents, '<foreignobject' ) ) {
			return new WP_Error( 'kmd_docs_pro_svg_unsafe', __( 'This SVG contains a <script> or <foreignObject> element and cannot be uploaded.', 'kmd-docs-pro' ) );
		}

		if ( preg_match( '/\son[a-z]+\s*=/i', $contents ) ) {
			return new WP_Error( 'kmd_docs_pro_svg_unsafe', __( 'This SVG contains an inline event-handler attribute and cannot be uploaded.', 'kmd-docs-pro' ) );
		}

		$previous = libxml_use_internal_errors( true );
		$dom      = new \DOMDocument();
		$loaded   = $dom->loadXML( $contents, LIBXML_NONET );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );

		if ( ! $loaded ) {
			return new WP_Error( 'kmd_docs_pro_svg_invalid', __( 'This file is not valid XML/SVG.', 'kmd-docs-pro' ) );
		}

		foreach ( $dom->getElementsByTagName( '*' ) as $element ) {
			if ( ! $element instanceof \DOMElement ) {
				continue;
			}

			if ( ! in_array( $element->localName, self::SVG_ALLOWED_TAGS, true ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOMElement's own native property, not ours to rename.
				return new WP_Error(
					'kmd_docs_pro_svg_unsafe',
					sprintf(
						/* translators: %s: disallowed SVG element name. */
						__( 'This SVG contains a disallowed element (<%s>) and cannot be uploaded.', 'kmd-docs-pro' ),
						$element->localName // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOMElement's own native property, not ours to rename.
					)
				);
			}

			foreach ( iterator_to_array( $element->attributes ?? array() ) as $attribute ) {
				if ( ! $attribute instanceof \DOMAttr ) {
					continue;
				}

				if ( 'href' === $attribute->localName && ! str_starts_with( $attribute->value, '#' ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOMAttr's own native property, not ours to rename.
					return new WP_Error( 'kmd_docs_pro_svg_unsafe', __( 'This SVG references an external resource and cannot be uploaded.', 'kmd-docs-pro' ) );
				}
			}
		}

		return true;
	}
}
