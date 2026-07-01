<?php
/**
 * Slug manager.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services;

use KMD\DocsPro\Database\Schema;

/**
 * Generates unique, sanitized slugs for documents and categories.
 *
 * Deliberately thin: it delegates the actual uniqueness algorithm to the
 * WordPress core functions that already solve it correctly for hierarchical
 * posts and terms ({@see wp_unique_post_slug()}, {@see wp_unique_term_slug()})
 * rather than re-implementing collision detection (CODING_STANDARDS.md: no
 * duplicated logic).
 */
final class SlugManager {

	/**
	 * A unique slug for a document.
	 *
	 * @param string $title     Document title (used when no explicit slug is given).
	 * @param string $slug      Explicit desired slug, or '' to derive one from the title.
	 * @param int    $post_id   Existing post ID when updating, 0 when creating.
	 * @param int    $parent_id Parent document ID (hierarchical uniqueness is scoped per-parent).
	 * @param string $status    Post status, affects core's uniqueness rules for hierarchical types.
	 */
	public function document_slug(
		string $title,
		string $slug = '',
		int $post_id = 0,
		int $parent_id = 0,
		string $status = 'publish'
	): string {
		$candidate = sanitize_title( '' !== $slug ? $slug : $title );

		if ( '' === $candidate ) {
			$candidate = 'document';
		}

		return wp_unique_post_slug( $candidate, $post_id, $status, Schema::POST_TYPE, $parent_id );
	}

	/**
	 * A unique slug for a category term.
	 *
	 * @param string $name       Category name (used when no explicit slug is given).
	 * @param string $slug       Explicit desired slug, or '' to derive one from the name.
	 * @param int    $exclude_id Existing term ID to exclude from the uniqueness check (0 when creating).
	 * @param int    $parent_id  Parent category ID.
	 */
	public function category_slug( string $name, string $slug = '', int $exclude_id = 0, int $parent_id = 0 ): string {
		$candidate = sanitize_title( '' !== $slug ? $slug : $name );

		if ( '' === $candidate ) {
			$candidate = 'category';
		}

		$term = (object) array(
			'term_id'  => $exclude_id,
			'parent'   => $parent_id,
			'taxonomy' => Schema::CATEGORY_TAXONOMY,
		);

		return wp_unique_term_slug( $candidate, $term );
	}
}
