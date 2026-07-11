<?php
/**
 * Category service.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services;

use KMD\DocsPro\Models\DocCategory;
use KMD\DocsPro\Repositories\CategoryRepository;
use KMD\DocsPro\Support\Sanitizer;
use WP_Error;

/**
 * Orchestrates category reads and writes: sanitizes input, generates slugs,
 * and persists through {@see CategoryRepository}.
 *
 * Mirrors {@see DocumentService}'s division of labor — capability/nonce
 * checks are the caller's responsibility, this service handles sanitized
 * business logic only.
 */
final class CategoryService {

	private CategoryRepository $repository;

	private SlugManager $slugs;

	private Sanitizer $sanitizer;

	public function __construct( CategoryRepository $repository, SlugManager $slugs, Sanitizer $sanitizer ) {
		$this->repository = $repository;
		$this->slugs      = $slugs;
		$this->sanitizer  = $sanitizer;
	}

	public function find( int $id ): ?DocCategory {
		return $this->repository->find( $id );
	}

	/**
	 * List categories.
	 *
	 * @param array<string, mixed> $args Raw filter arguments.
	 * @return list<DocCategory>
	 */
	public function list( array $args = array() ): array {
		$query = array();

		if ( array_key_exists( 'parent', $args ) && '' !== (string) $args['parent'] ) {
			$query['parent'] = $this->sanitizer->int( $args['parent'] );
		}

		if ( ! empty( $args['search'] ) ) {
			$query['search'] = $this->sanitizer->text( $args['search'] );
		}

		$query['hide_empty'] = ! empty( $args['hide_empty'] ) && $this->sanitizer->bool( $args['hide_empty'] );

		return $this->repository->all( $query );
	}

	/**
	 * The full category tree.
	 *
	 * @return list<array{category: DocCategory, children: array<mixed>}>
	 */
	public function tree(): array {
		return $this->repository->tree();
	}

	/**
	 * Create a category from raw, un-sanitized input.
	 *
	 * @param array<string, mixed> $input Raw input.
	 */
	public function create( array $input ): DocCategory|WP_Error {
		$name = $this->sanitizer->text( $input['name'] ?? '' );

		if ( '' === $name ) {
			return new WP_Error( 'kmd_docs_pro_missing_name', __( 'A category name is required.', 'kmd-docs-pro' ), array( 'status' => 400 ) );
		}

		$parent_id = isset( $input['parent'] ) ? $this->sanitizer->int( $input['parent'] ) : 0;

		$result = $this->repository->create(
			array(
				'name'        => $name,
				'slug'        => $this->slugs->category_slug( $name, (string) ( $input['slug'] ?? '' ), 0, $parent_id ),
				'description' => $this->sanitizer->textarea( $input['description'] ?? '' ),
				'parent'      => $parent_id,
			)
		);

		if ( $result instanceof WP_Error ) {
			return $result;
		}

		return $this->repository->find( $result ) ?? new WP_Error(
			'kmd_docs_pro_save_failed',
			__( 'The category could not be loaded after saving.', 'kmd-docs-pro' ),
			array( 'status' => 500 )
		);
	}

	/**
	 * Find an existing category by a case-insensitive name match, or create
	 * it. Shared by any content generator that seeds categories by name
	 * rather than by id (M4's demo content, M12's starter documentation
	 * import) — re-running either one reuses the same category instead of
	 * creating a duplicate.
	 */
	public function find_or_create( string $name, string $description = '' ): ?DocCategory {
		foreach ( $this->list() as $existing ) {
			if ( 0 === strcasecmp( $existing->name(), $name ) ) {
				return $existing;
			}
		}

		$result = $this->create(
			array(
				'name'        => $name,
				'description' => $description,
			)
		);

		return $result instanceof WP_Error ? null : $result;
	}

	/**
	 * Update a category from raw, un-sanitized (partial) input.
	 *
	 * @param array<string, mixed> $input Raw input.
	 */
	public function update( int $id, array $input ): DocCategory|WP_Error {
		$existing = $this->repository->find( $id );

		if ( null === $existing ) {
			return new WP_Error( 'kmd_docs_pro_not_found', __( 'Category not found.', 'kmd-docs-pro' ), array( 'status' => 404 ) );
		}

		$data = array();

		if ( array_key_exists( 'name', $input ) ) {
			$name = $this->sanitizer->text( $input['name'] );

			if ( '' === $name ) {
				return new WP_Error( 'kmd_docs_pro_missing_name', __( 'A category name is required.', 'kmd-docs-pro' ), array( 'status' => 400 ) );
			}

			$data['name'] = $name;
		}

		if ( array_key_exists( 'parent', $input ) ) {
			$data['parent'] = $this->sanitizer->int( $input['parent'] );
		}

		if ( array_key_exists( 'description', $input ) ) {
			$data['description'] = $this->sanitizer->textarea( $input['description'] );
		}

		if ( array_key_exists( 'slug', $input ) ) {
			$data['slug'] = $this->slugs->category_slug(
				$data['name'] ?? $existing->name(),
				(string) $input['slug'],
				$id,
				(int) ( $data['parent'] ?? $existing->parent_id() )
			);
		}

		$result = $this->repository->update( $id, $data );

		if ( $result instanceof WP_Error ) {
			return $result;
		}

		return $this->repository->find( $id ) ?? new WP_Error(
			'kmd_docs_pro_save_failed',
			__( 'The category could not be reloaded after saving.', 'kmd-docs-pro' ),
			array( 'status' => 500 )
		);
	}

	/**
	 * Delete a category.
	 */
	public function delete( int $id ): bool {
		return $this->repository->delete( $id );
	}
}
