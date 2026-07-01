<?php
/**
 * URL manager.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services;

use KMD\DocsPro\Core\Providers\RestProvider;
use KMD\DocsPro\Database\Schema;

/**
 * Resolves canonical, edit, and REST URLs for documents and categories.
 *
 * Centralising URL building here means the reader (M3), admin screens, and
 * REST responses never construct a documentation URL by hand — they all read
 * it from one place, sharing the REST namespace constant already defined by
 * {@see RestProvider} instead of duplicating the string.
 */
final class UrlManager {

	/**
	 * Public permalink for a document, or '' if it does not resolve.
	 */
	public function document_link( int $doc_id ): string {
		$link = get_permalink( $doc_id );

		return false !== $link ? $link : '';
	}

	/**
	 * Admin edit-screen link for a document, or '' if the user cannot resolve one.
	 */
	public function document_edit_link( int $doc_id ): string {
		$link = get_edit_post_link( $doc_id, 'raw' );

		return null !== $link ? $link : '';
	}

	/**
	 * This plugin's REST URL for a single document.
	 */
	public function document_rest_link( int $doc_id ): string {
		return rest_url( sprintf( '%s/documents/%d', RestProvider::NAMESPACE, $doc_id ) );
	}

	/**
	 * The documentation archive ("docs root") URL.
	 */
	public function archive_link(): string {
		$link = get_post_type_archive_link( Schema::POST_TYPE );

		return false !== $link ? $link : home_url( '/' );
	}

	/**
	 * Public term link for a category, or '' if it does not resolve.
	 */
	public function category_link( int $term_id ): string {
		$link = get_term_link( $term_id, Schema::CATEGORY_TAXONOMY );

		return is_string( $link ) ? $link : '';
	}

	/**
	 * This plugin's REST URL for a single category.
	 */
	public function category_rest_link( int $term_id ): string {
		return rest_url( sprintf( '%s/categories/%d', RestProvider::NAMESPACE, $term_id ) );
	}
}
