<?php
/**
 * Document repository.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Repositories;

use KMD\DocsPro\Database\Schema;
use KMD\DocsPro\Models\Document;
use WP_Error;
use WP_Post;
use WP_Query;

/**
 * All persistence for `kmd_doc` documents.
 *
 * The document itself is a WordPress post — hierarchy, revisions, and
 * permissions all come from core (DATABASE.md: "Storage strategy") — so this
 * repository wraps `WP_Query`/`wp_insert_post()`/`wp_set_object_terms()`
 * rather than issuing SQL. No caller outside this class reads or writes a
 * `kmd_doc` post directly.
 */
final class DocumentRepository {

	/**
	 * Find a single document by ID.
	 */
	public function find( int $id ): ?Document {
		$post = get_post( $id );

		if ( ! $post instanceof WP_Post || Schema::POST_TYPE !== $post->post_type ) {
			return null;
		}

		return $this->to_document( $post );
	}

	/**
	 * Whether a document with this ID exists.
	 */
	public function exists( int $id ): bool {
		$post = get_post( $id );

		return $post instanceof WP_Post && Schema::POST_TYPE === $post->post_type;
	}

	/**
	 * Query documents.
	 *
	 * @param array{
	 *     parent?: int,
	 *     category?: int,
	 *     tag?: int,
	 *     status?: string|list<string>,
	 *     search?: string,
	 *     version_group?: string,
	 *     per_page?: int,
	 *     page?: int,
	 *     orderby?: string,
	 *     order?: string,
	 * } $args Query arguments.
	 * @return array{items: list<Document>, total: int}
	 */
	public function query( array $args = array() ): array {
		$query_args = array(
			'post_type'           => Schema::POST_TYPE,
			'post_status'         => $args['status'] ?? 'publish',
			'posts_per_page'      => max( 1, min( 100, (int) ( $args['per_page'] ?? 20 ) ) ),
			'paged'               => max( 1, (int) ( $args['page'] ?? 1 ) ),
			'orderby'             => (string) ( $args['orderby'] ?? 'menu_order' ),
			'order'               => (string) ( $args['order'] ?? 'ASC' ),
			'ignore_sticky_posts' => true,
			'no_found_rows'       => false,
		);

		if ( array_key_exists( 'parent', $args ) ) {
			$query_args['post_parent'] = $args['parent'];
		}

		$search = (string) ( $args['search'] ?? '' );

		if ( '' !== $search ) {
			$query_args['s'] = $search;
		}

		$tax_query = array();

		if ( ! empty( $args['category'] ) ) {
			$tax_query[] = array(
				'taxonomy' => Schema::CATEGORY_TAXONOMY,
				'field'    => 'term_id',
				'terms'    => (int) $args['category'],
			);
		}

		if ( ! empty( $args['tag'] ) ) {
			$tax_query[] = array(
				'taxonomy' => Schema::TAG_TAXONOMY,
				'field'    => 'term_id',
				'terms'    => (int) $args['tag'],
			);
		}

		if ( array() !== $tax_query ) {
			$query_args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Bounded, indexed taxonomy filter.
		}

		$version_group = (string) ( $args['version_group'] ?? '' );

		if ( '' !== $version_group ) {
			$query_args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Single exact-match meta filter.
				array(
					'key'   => Schema::META_VERSION_GROUP,
					'value' => $version_group,
				),
			);
		}

		$query = new WP_Query( $query_args );

		return array(
			'items' => array_map( array( $this, 'to_document' ), $query->posts ),
			'total' => (int) $query->found_posts,
		);
	}

	/**
	 * Direct children of a parent, ordered by sort order.
	 *
	 * @return list<Document>
	 */
	public function children( int $parent_id ): array {
		return $this->query(
			array(
				'parent'   => $parent_id,
				'status'   => array( 'publish', 'draft', 'pending', 'private' ),
				'per_page' => 100,
				'orderby'  => 'menu_order',
				'order'    => 'ASC',
			)
		)['items'];
	}

	/**
	 * The full document tree as nested arrays, ordered by sort order.
	 *
	 * @return list<array{document: Document, children: array<mixed>}>
	 */
	public function tree( int $parent_id = 0 ): array {
		$nodes = array();

		foreach ( $this->children( $parent_id ) as $document ) {
			$nodes[] = array(
				'document' => $document,
				'children' => $this->tree( $document->id() ),
			);
		}

		return $nodes;
	}

	/**
	 * Create a document.
	 *
	 * @param array<string, mixed> $data Prepared, sanitized document data.
	 * @return int|WP_Error New post ID, or an error.
	 */
	public function create( array $data ): int|WP_Error {
		$postarr = $this->to_postarr( $data );

		$postarr['post_type'] = Schema::POST_TYPE;

		$id = wp_insert_post( $postarr, true );

		if ( $id instanceof WP_Error ) {
			return $id;
		}

		$this->sync_taxonomies( $id, $data );
		$this->sync_meta( $id, $data );

		return $id;
	}

	/**
	 * Update a document.
	 *
	 * @param array<string, mixed> $data Prepared, sanitized document data (partial).
	 */
	public function update( int $id, array $data ): bool|WP_Error {
		if ( ! $this->exists( $id ) ) {
			return new WP_Error( 'kmd_docs_pro_not_found', __( 'Document not found.', 'kmd-docs-pro' ), array( 'status' => 404 ) );
		}

		$postarr = $this->to_postarr( $data );

		if ( array() !== $postarr ) {
			$postarr['ID'] = $id;

			$result = wp_update_post( $postarr, true );

			if ( $result instanceof WP_Error ) {
				return $result;
			}
		}

		$this->sync_taxonomies( $id, $data );
		$this->sync_meta( $id, $data );

		return true;
	}

	/**
	 * Persist metadata fields only, without touching the post row.
	 *
	 * Used by the admin meta-box/quick-edit save handlers, which run inside a
	 * `save_post` callback where calling {@see self::update()} (and therefore
	 * `wp_update_post()`) again would recurse.
	 *
	 * @param array<string, mixed> $data Prepared document data; non-meta keys are ignored.
	 */
	public function save_meta( int $id, array $data ): void {
		$this->sync_meta( $id, $data );
	}

	/**
	 * Delete (or trash) a document.
	 */
	public function delete( int $id, bool $force = false ): bool {
		return false !== wp_delete_post( $id, $force );
	}

	/**
	 * Map prepared document data onto a `wp_insert_post()`/`wp_update_post()` array.
	 *
	 * @param array<string, mixed> $data Prepared document data.
	 * @return array<string, mixed>
	 */
	private function to_postarr( array $data ): array {
		$postarr = array();

		if ( array_key_exists( 'title', $data ) ) {
			$postarr['post_title'] = (string) $data['title'];
		}

		if ( array_key_exists( 'content', $data ) ) {
			$postarr['post_content'] = (string) $data['content'];
		}

		if ( array_key_exists( 'excerpt', $data ) ) {
			$postarr['post_excerpt'] = (string) $data['excerpt'];
		}

		if ( array_key_exists( 'slug', $data ) ) {
			$postarr['post_name'] = (string) $data['slug'];
		}

		if ( array_key_exists( 'status', $data ) ) {
			$postarr['post_status'] = (string) $data['status'];
		}

		if ( array_key_exists( 'parent', $data ) ) {
			$postarr['post_parent'] = (int) $data['parent'];
		}

		if ( array_key_exists( 'order', $data ) ) {
			$postarr['menu_order'] = (int) $data['order'];
		}

		if ( array_key_exists( 'author', $data ) ) {
			$postarr['post_author'] = (int) $data['author'];
		}

		return $postarr;
	}

	/**
	 * Sync category/tag term assignments when present in the payload.
	 *
	 * @param array<string, mixed> $data Prepared document data.
	 */
	private function sync_taxonomies( int $id, array $data ): void {
		if ( array_key_exists( 'category_ids', $data ) ) {
			wp_set_object_terms( $id, array_map( 'intval', (array) $data['category_ids'] ), Schema::CATEGORY_TAXONOMY, false );
		}

		if ( array_key_exists( 'tag_ids', $data ) ) {
			wp_set_object_terms( $id, array_map( 'intval', (array) $data['tag_ids'] ), Schema::TAG_TAXONOMY, false );
		}
	}

	/**
	 * Persist metadata fields present in the payload.
	 *
	 * @param array<string, mixed> $data Prepared document data.
	 */
	private function sync_meta( int $id, array $data ): void {
		$map = array(
			'icon'              => Schema::META_ICON,
			'hidden'            => Schema::META_HIDDEN,
			'version_group'     => Schema::META_VERSION_GROUP,
			'featured'          => Schema::META_FEATURED,
			'reading_time'      => Schema::META_READING_TIME,
			'difficulty'        => Schema::META_DIFFICULTY,
			'last_reviewed'     => Schema::META_LAST_REVIEWED,
			'related_documents' => Schema::META_RELATED,
			'keywords'          => Schema::META_KEYWORDS,
			'aliases'           => Schema::META_ALIASES,
		);

		foreach ( $map as $field => $meta_key ) {
			if ( array_key_exists( $field, $data ) ) {
				update_post_meta( $id, $meta_key, $data[ $field ] );
			}
		}
	}

	/**
	 * Build a Document from a WP_Post, reading its terms and meta.
	 */
	private function to_document( WP_Post $post ): Document {
		$category_ids  = wp_get_object_terms( $post->ID, Schema::CATEGORY_TAXONOMY, array( 'fields' => 'ids' ) );
		$tag_ids       = wp_get_object_terms( $post->ID, Schema::TAG_TAXONOMY, array( 'fields' => 'ids' ) );
		$date_created  = get_post_time( 'c', true, $post );
		$date_modified = get_post_modified_time( 'c', true, $post );

		return new Document(
			$post->ID,
			$post->post_title,
			$post->post_name,
			$post->post_excerpt,
			$post->post_content,
			$post->post_status,
			(int) $post->post_parent,
			(int) $post->menu_order,
			(int) $post->post_author,
			is_string( $date_created ) ? $date_created : '',
			is_string( $date_modified ) ? $date_modified : '',
			is_array( $category_ids ) ? array_map( 'intval', $category_ids ) : array(),
			is_array( $tag_ids ) ? array_map( 'intval', $tag_ids ) : array(),
			(string) get_post_meta( $post->ID, Schema::META_ICON, true ),
			(bool) get_post_meta( $post->ID, Schema::META_FEATURED, true ),
			(int) get_post_meta( $post->ID, Schema::META_READING_TIME, true ),
			(string) get_post_meta( $post->ID, Schema::META_DIFFICULTY, true ),
			(string) get_post_meta( $post->ID, Schema::META_LAST_REVIEWED, true ),
			array_map( 'intval', (array) get_post_meta( $post->ID, Schema::META_RELATED, true ) ),
			(string) get_post_meta( $post->ID, Schema::META_VERSION_GROUP, true ),
			(bool) get_post_meta( $post->ID, Schema::META_HIDDEN, true ),
			(string) get_post_meta( $post->ID, Schema::META_KEYWORDS, true ),
			(string) get_post_meta( $post->ID, Schema::META_ALIASES, true )
		);
	}
}
