<?php
/**
 * Document service.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services;

use KMD\DocsPro\Database\Schema;
use KMD\DocsPro\Models\Document;
use KMD\DocsPro\Repositories\DocumentRepository;
use KMD\DocsPro\Support\Sanitizer;
use WP_Error;

/**
 * Orchestrates document reads and writes: sanitizes input, generates slugs,
 * persists through {@see DocumentRepository}, keeps the hierarchy cache
 * fresh, and fires the public `kmd_docs_pro/document/saved` hook.
 *
 * Capability and nonce checks are the caller's responsibility (REST
 * controllers, admin save handlers) — this service assumes the caller has
 * already authorized the request and focuses purely on sanitized business
 * logic (ARCHITECTURE.md §1: thin controllers, rich services).
 */
final class DocumentService {

	/**
	 * Allowed `post_status` values a caller may set through this service.
	 *
	 * @var list<string>
	 */
	private const ALLOWED_STATUSES = array( 'publish', 'draft', 'pending', 'private' );

	private DocumentRepository $repository;

	private SlugManager $slugs;

	private HierarchyManager $hierarchy;

	private Sanitizer $sanitizer;

	private Options $options;

	private RedirectService $redirects;

	public function __construct(
		DocumentRepository $repository,
		SlugManager $slugs,
		HierarchyManager $hierarchy,
		Sanitizer $sanitizer,
		Options $options,
		RedirectService $redirects
	) {
		$this->repository = $repository;
		$this->slugs      = $slugs;
		$this->hierarchy  = $hierarchy;
		$this->sanitizer  = $sanitizer;
		$this->options    = $options;
		$this->redirects  = $redirects;
	}

	/**
	 * One setting read directly via {@see Options} rather than
	 * `Services\SettingsService` — this class sits on
	 * `Admin\ImportExportTool`'s dependency chain, which itself depends on
	 * `SettingsService`; going through the full engine here would risk a
	 * circular constructor dependency (see `HierarchyManager::tree()`'s
	 * docblock for the same reasoning applied to the document tree cache).
	 */
	private function setting( string $key, mixed $default ): mixed {
		$stored = $this->options->get( 'settings', array() );

		return is_array( $stored ) && array_key_exists( $key, $stored ) ? $stored[ $key ] : $default;
	}

	public function find( int $id ): ?Document {
		return $this->repository->find( $id );
	}

	/**
	 * List documents.
	 *
	 * @param array<string, mixed> $args Raw, un-sanitized filter/pagination arguments.
	 * @return array{items: list<Document>, total: int}
	 */
	public function list( array $args ): array {
		$default_per_page = $this->sanitizer->int( $this->setting( 'documents_per_page', 20 ) );

		$query = array(
			'per_page' => $this->sanitizer->int( $args['per_page'] ?? $default_per_page ),
			'page'     => max( 1, $this->sanitizer->int( $args['page'] ?? 1 ) ),
			'orderby'  => in_array( $args['orderby'] ?? '', array( 'menu_order', 'title', 'date', 'modified' ), true )
				? (string) $args['orderby']
				: 'menu_order',
			'order'    => 'DESC' === strtoupper( (string) ( $args['order'] ?? 'ASC' ) ) ? 'DESC' : 'ASC',
		);

		if ( array_key_exists( 'parent', $args ) && '' !== (string) $args['parent'] ) {
			$query['parent'] = $this->sanitizer->int( $args['parent'] );
		}

		if ( ! empty( $args['category'] ) ) {
			$query['category'] = $this->sanitizer->int( $args['category'] );
		}

		if ( ! empty( $args['tag'] ) ) {
			$query['tag'] = $this->sanitizer->int( $args['tag'] );
		}

		if ( ! empty( $args['search'] ) ) {
			$query['search'] = $this->sanitizer->text( $args['search'] );
		}

		if ( ! empty( $args['version'] ) ) {
			$query['version_group'] = $this->sanitizer->text( $args['version'] );
		}

		if ( ! empty( $args['status'] ) && in_array( $args['status'], self::ALLOWED_STATUSES, true ) ) {
			$query['status'] = (string) $args['status'];
		}

		return $this->repository->query( $query );
	}

	/**
	 * The full document tree.
	 *
	 * @return list<array{document: Document, children: array<mixed>}>
	 */
	public function tree(): array {
		return $this->hierarchy->tree();
	}

	/**
	 * Create a document from raw, un-sanitized input.
	 *
	 * @param array<string, mixed> $input Raw input (e.g. a REST request body).
	 */
	public function create( array $input ): Document|WP_Error {
		$title = $this->sanitizer->text( $input['title'] ?? '' );

		if ( '' === $title ) {
			return new WP_Error( 'kmd_docs_pro_missing_title', __( 'A document title is required.', 'kmd-docs-pro' ), array( 'status' => 400 ) );
		}

		$parent_id = isset( $input['parent'] ) ? $this->sanitizer->int( $input['parent'] ) : 0;
		$status    = $this->status( $input['status'] ?? 'draft' );

		$data           = $this->sanitize_common( $input );
		$data['title']  = $title;
		$data['parent'] = $parent_id;
		$data['status'] = $status;
		$data['slug']   = $this->slugs->document_slug( $title, (string) ( $input['slug'] ?? '' ), 0, $parent_id, $status );

		$result = $this->repository->create( $data );

		if ( $result instanceof WP_Error ) {
			return $result;
		}

		$this->hierarchy->invalidate();

		$document = $this->repository->find( $result );

		/**
		 * Fires after a document has been created or updated.
		 *
		 * @param int          $doc_id   Document post ID.
		 * @param Document|null $document The saved document.
		 */
		do_action( 'kmd_docs_pro/document/saved', $result, $document );

		return $document ?? new WP_Error( 'kmd_docs_pro_save_failed', __( 'The document could not be loaded after saving.', 'kmd-docs-pro' ), array( 'status' => 500 ) );
	}

	/**
	 * Update a document from raw, un-sanitized (partial) input.
	 *
	 * @param array<string, mixed> $input Raw input (e.g. a REST request body).
	 */
	public function update( int $id, array $input ): Document|WP_Error {
		$existing = $this->repository->find( $id );

		if ( null === $existing ) {
			return new WP_Error( 'kmd_docs_pro_not_found', __( 'Document not found.', 'kmd-docs-pro' ), array( 'status' => 404 ) );
		}

		$old_permalink = get_permalink( $id );
		$data          = $this->sanitize_common( $input );

		if ( array_key_exists( 'title', $input ) ) {
			$title = $this->sanitizer->text( $input['title'] );

			if ( '' === $title ) {
				return new WP_Error( 'kmd_docs_pro_missing_title', __( 'A document title is required.', 'kmd-docs-pro' ), array( 'status' => 400 ) );
			}

			$data['title'] = $title;
		}

		if ( array_key_exists( 'parent', $input ) ) {
			$data['parent'] = $this->sanitizer->int( $input['parent'] );
		}

		if ( array_key_exists( 'status', $input ) ) {
			$data['status'] = $this->status( $input['status'] );
		}

		if ( array_key_exists( 'slug', $input ) ) {
			$parent_id      = $data['parent'] ?? $existing->parent_id();
			$status         = $data['status'] ?? $existing->status();
			$title_for_slug = $data['title'] ?? $existing->title();
			$data['slug']   = $this->slugs->document_slug( $title_for_slug, (string) $input['slug'], $id, (int) $parent_id, (string) $status );
		}

		$result = $this->repository->update( $id, $data );

		if ( $result instanceof WP_Error ) {
			return $result;
		}

		$this->hierarchy->invalidate();

		$document = $this->repository->find( $id );

		if ( is_string( $old_permalink ) && null !== $document && (bool) $this->setting( 'redirects_enabled', true ) ) {
			$new_permalink = get_permalink( $id );

			if ( is_string( $new_permalink ) ) {
				$this->redirects->record_slug_change( $id, $old_permalink, $new_permalink );
			}
		}

		/** This action is documented in inc/Services/DocumentService.php. */
		do_action( 'kmd_docs_pro/document/saved', $id, $document );

		return $document ?? new WP_Error( 'kmd_docs_pro_save_failed', __( 'The document could not be reloaded after saving.', 'kmd-docs-pro' ), array( 'status' => 500 ) );
	}

	/**
	 * Sanitize and persist metadata fields only, from an admin meta-box or
	 * Quick Edit submission — never touches the post row itself, so it is
	 * safe to call from inside a `save_post` handler (see
	 * {@see \KMD\DocsPro\Repositories\DocumentRepository::save_meta()}).
	 *
	 * @param array<string, mixed> $raw Raw `$_POST` fields; non-meta keys are ignored.
	 */
	public function save_meta_from_admin( int $id, array $raw ): void {
		$data = $this->sanitize_common( $raw );

		$this->repository->save_meta( $id, $data );
		$this->hierarchy->invalidate();
	}

	/**
	 * Delete (or trash) a document.
	 */
	public function delete( int $id, bool $force = false ): bool {
		$deleted = $this->repository->delete( $id, $force );

		if ( $deleted ) {
			$this->hierarchy->invalidate();
		}

		return $deleted;
	}

	/**
	 * Sanitize the fields shared by create and update, including all
	 * documentation metadata (Support: Icon, Featured, Reading Time,
	 * Estimated Difficulty, Last Reviewed, Related Documents, Version,
	 * Visibility). Only keys present in `$input` are included, so callers get
	 * PATCH-style partial-update semantics for free.
	 *
	 * @param array<string, mixed> $input Raw input.
	 * @return array<string, mixed>
	 */
	private function sanitize_common( array $input ): array {
		$data = array();

		if ( array_key_exists( 'content', $input ) ) {
			$data['content'] = $this->sanitizer->html( $input['content'] );
		}

		if ( array_key_exists( 'excerpt', $input ) ) {
			$data['excerpt'] = $this->sanitizer->textarea( $input['excerpt'] );
		}

		if ( array_key_exists( 'order', $input ) ) {
			$data['order'] = $this->sanitizer->int( $input['order'] );
		}

		if ( array_key_exists( 'author', $input ) ) {
			$data['author'] = $this->sanitizer->int( $input['author'] );
		}

		if ( array_key_exists( 'category_ids', $input ) || array_key_exists( 'category', $input ) ) {
			$data['category_ids'] = $this->int_list( $input['category_ids'] ?? $input['category'] ?? array() );
		}

		if ( array_key_exists( 'tag_ids', $input ) || array_key_exists( 'tags', $input ) ) {
			$data['tag_ids'] = $this->int_list( $input['tag_ids'] ?? $input['tags'] ?? array() );
		}

		if ( array_key_exists( 'icon', $input ) ) {
			$data['icon'] = $this->sanitizer->text( $input['icon'] );
		}

		if ( array_key_exists( 'hidden', $input ) ) {
			$data['hidden'] = $this->sanitizer->bool( $input['hidden'] );
		}

		if ( array_key_exists( 'featured', $input ) ) {
			$data['featured'] = $this->sanitizer->bool( $input['featured'] );
		}

		if ( array_key_exists( 'difficulty', $input ) ) {
			$data['difficulty'] = Schema::sanitize_difficulty( $input['difficulty'] );
		}

		if ( array_key_exists( 'last_reviewed', $input ) ) {
			$data['last_reviewed'] = $this->date( $input['last_reviewed'] );
		}

		if ( array_key_exists( 'related_documents', $input ) ) {
			$data['related_documents'] = array_values(
				array_filter(
					Schema::sanitize_related( $input['related_documents'] ),
					fn ( int $id ): bool => $this->repository->exists( $id )
				)
			);
		}

		if ( array_key_exists( 'version_group', $input ) || array_key_exists( 'version', $input ) ) {
			$data['version_group'] = $this->sanitizer->text( $input['version_group'] ?? $input['version'] ?? '' );
		}

		if ( array_key_exists( 'keywords', $input ) ) {
			$data['keywords'] = $this->sanitizer->text( $input['keywords'] );
		}

		if ( array_key_exists( 'aliases', $input ) ) {
			$data['aliases'] = $this->sanitizer->text( $input['aliases'] );
		}

		if ( array_key_exists( 'reading_time', $input ) ) {
			$data['reading_time'] = max( 0, $this->sanitizer->int( $input['reading_time'] ) );
		} elseif ( array_key_exists( 'content', $data ) ) {
			$data['reading_time'] = $this->estimate_reading_time( (string) $data['content'] );
		}

		return $data;
	}

	/**
	 * Constrain a status value to the allowed set, defaulting to 'draft'.
	 */
	private function status( mixed $value ): string {
		$value = is_string( $value ) ? $value : '';

		return in_array( $value, self::ALLOWED_STATUSES, true ) ? $value : 'draft';
	}

	/**
	 * Sanitize a `Y-m-d` date string, returning '' when invalid.
	 */
	private function date( mixed $value ): string {
		$value = $this->sanitizer->text( $value );

		if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $value, $matches ) ) {
			return '';
		}

		return checkdate( (int) $matches[2], (int) $matches[3], (int) $matches[1] ) ? $value : '';
	}

	/**
	 * Sanitize a value into a list of positive integers.
	 *
	 * @param mixed $value Raw value.
	 * @return list<int>
	 */
	private function int_list( mixed $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$ids = array_map( fn ( mixed $id ): int => $this->sanitizer->int( $id ), $value );

		return array_values( array_unique( array_filter( $ids, static fn ( int $id ): bool => $id > 0 ) ) );
	}

	/**
	 * Estimate reading time in whole minutes from HTML content, at the
	 * Reader settings' configured words-per-minute speed (default 200).
	 */
	private function estimate_reading_time( string $html_content ): int {
		$words = str_word_count( wp_strip_all_tags( $html_content ) );
		$wpm   = max( 100, min( 400, $this->sanitizer->int( $this->setting( 'reading_speed_wpm', 200 ) ) ) );

		return $words > 0 ? max( 1, (int) ceil( $words / $wpm ) ) : 0;
	}
}
