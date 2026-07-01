<?php
/**
 * Category repository.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Repositories;

use KMD\DocsPro\Database\Schema;
use KMD\DocsPro\Models\DocCategory;
use WP_Error;
use WP_Term;

/**
 * All persistence for `kmd_doc_category` terms.
 *
 * Wraps the WordPress taxonomy term API (`get_terms()`,
 * `wp_insert_term()`, ...) — no direct term-table SQL, matching
 * {@see \KMD\DocsPro\Repositories\DocumentRepository}.
 */
final class CategoryRepository {

	/**
	 * Find a single category by term ID.
	 */
	public function find( int $id ): ?DocCategory {
		$term = get_term( $id, Schema::CATEGORY_TAXONOMY );

		if ( ! $term instanceof WP_Term ) {
			return null;
		}

		return $this->to_category( $term );
	}

	/**
	 * Find a single category by slug.
	 */
	public function find_by_slug( string $slug ): ?DocCategory {
		$term = get_term_by( 'slug', $slug, Schema::CATEGORY_TAXONOMY );

		if ( ! $term instanceof WP_Term ) {
			return null;
		}

		return $this->to_category( $term );
	}

	/**
	 * Whether a category with this ID exists.
	 */
	public function exists( int $id ): bool {
		return get_term( $id, Schema::CATEGORY_TAXONOMY ) instanceof WP_Term;
	}

	/**
	 * List categories.
	 *
	 * @param array{parent?: int, search?: string, hide_empty?: bool} $args Query arguments.
	 * @return list<DocCategory>
	 */
	public function all( array $args = array() ): array {
		$query_args = array(
			'taxonomy'   => Schema::CATEGORY_TAXONOMY,
			'hide_empty' => $args['hide_empty'] ?? false,
			'orderby'    => 'name',
			'order'      => 'ASC',
		);

		if ( array_key_exists( 'parent', $args ) ) {
			$query_args['parent'] = $args['parent'];
		}

		$search = (string) ( $args['search'] ?? '' );

		if ( '' !== $search ) {
			$query_args['search'] = $search;
		}

		$terms = get_terms( $query_args );

		if ( ! is_array( $terms ) ) {
			return array();
		}

		return array_values( array_map( array( $this, 'to_category' ), $terms ) );
	}

	/**
	 * The full category tree as nested arrays.
	 *
	 * @return list<array{category: DocCategory, children: array<mixed>}>
	 */
	public function tree( int $parent_id = 0 ): array {
		$nodes = array();

		foreach ( $this->all( array( 'parent' => $parent_id ) ) as $category ) {
			$nodes[] = array(
				'category' => $category,
				'children' => $this->tree( $category->id() ),
			);
		}

		return $nodes;
	}

	/**
	 * Create a category.
	 *
	 * @param array{name: string, slug?: string, description?: string, parent?: int} $data Prepared category data.
	 * @return int|WP_Error New term ID, or an error.
	 */
	public function create( array $data ): int|WP_Error {
		$args = array(
			'slug'        => $data['slug'] ?? '',
			'description' => $data['description'] ?? '',
			'parent'      => $data['parent'] ?? 0,
		);

		$result = wp_insert_term( $data['name'], Schema::CATEGORY_TAXONOMY, $args );

		if ( $result instanceof WP_Error ) {
			return $result;
		}

		return (int) $result['term_id'];
	}

	/**
	 * Update a category.
	 *
	 * @param array<string, mixed> $data Prepared category data (partial).
	 */
	public function update( int $id, array $data ): bool|WP_Error {
		if ( ! $this->exists( $id ) ) {
			return new WP_Error( 'kmd_docs_pro_not_found', __( 'Category not found.', 'kmd-docs-pro' ), array( 'status' => 404 ) );
		}

		$args = array();

		foreach ( array( 'name', 'slug', 'description', 'parent' ) as $field ) {
			if ( array_key_exists( $field, $data ) ) {
				$args[ $field ] = $data[ $field ];
			}
		}

		if ( array() === $args ) {
			return true;
		}

		$result = wp_update_term( $id, Schema::CATEGORY_TAXONOMY, $args );

		return $result instanceof WP_Error ? $result : true;
	}

	/**
	 * Delete a category.
	 */
	public function delete( int $id ): bool {
		return true === wp_delete_term( $id, Schema::CATEGORY_TAXONOMY );
	}

	/**
	 * Build a DocCategory from a WP_Term.
	 */
	private function to_category( WP_Term $term ): DocCategory {
		return new DocCategory(
			$term->term_id,
			$term->name,
			$term->slug,
			$term->description,
			(int) $term->parent,
			(int) $term->count
		);
	}
}
