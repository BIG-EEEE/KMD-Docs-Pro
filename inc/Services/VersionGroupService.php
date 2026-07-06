<?php
/**
 * Version-group service.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services;

use KMD\DocsPro\Database\Schema;
use KMD\DocsPro\Integrations\Elementor\ElementorSupport;
use KMD\DocsPro\Models\Document;
use KMD\DocsPro\Models\VersionGroup;
use KMD\DocsPro\Repositories\VersionGroupRepository;
use KMD\DocsPro\Support\Sanitizer;
use WP_Error;

/**
 * Documentation version-stream management (ROADMAP.md M8): create, clone
 * (real document duplication), archive/restore, set-default, and a
 * structural compare between two version groups' document sets.
 *
 * A "version group" is a named collection of documents sharing the same
 * {@see Document::version_group()} value — a whole edition of the docs
 * (e.g. "v1.0"), not a single document's content history (that remains
 * {@see VersionManager}/{@see \KMD\DocsPro\Models\DocVersion}'s concern).
 */
final class VersionGroupService {

	/**
	 * Documents are fetched in batches of this size for clone/compare, which
	 * need the complete set rather than one page — bounded so a single
	 * operation never builds one unbounded `WP_Query`.
	 */
	private const BATCH_SIZE = 200;

	/**
	 * Internal-only post meta recording which document a cloned document was
	 * duplicated from — not part of the public `Document` schema (same
	 * "plugin-internal bookkeeping meta, not registered via
	 * `Schema::meta_fields()`" pattern `Services\Media\AssetManager` uses for
	 * its own attachment relationships, AI_MEMORY.md D-028).
	 *
	 * Slugs are NOT a usable cross-version match key here: `kmd_doc` is a
	 * single flat slug namespace (one rewrite pattern, `docs/%kmd_doc%`), so
	 * `wp_unique_post_slug()` renames every cloned document's slug to avoid
	 * colliding with its source — cloned documents never keep the same slug
	 * as their origin. This meta field is what actually lets
	 * {@see self::compare()} recognize "the same page, a different version."
	 */
	private const META_CLONED_FROM = '_kmd_cloned_from';

	private VersionGroupRepository $repository;

	private DocumentService $documents;

	private Sanitizer $sanitizer;

	private ElementorSupport $elementor;

	public function __construct(
		VersionGroupRepository $repository,
		DocumentService $documents,
		Sanitizer $sanitizer,
		ElementorSupport $elementor
	) {
		$this->repository = $repository;
		$this->documents  = $documents;
		$this->sanitizer  = $sanitizer;
		$this->elementor  = $elementor;
	}

	/**
	 * @return list<VersionGroup>
	 */
	public function list(): array {
		return $this->repository->all();
	}

	public function find( int $id ): ?VersionGroup {
		return $this->repository->find( $id );
	}

	public function find_by_slug( string $slug ): ?VersionGroup {
		return $this->repository->find_by_slug( $slug );
	}

	public function default_version(): ?VersionGroup {
		return $this->repository->default_group();
	}

	/**
	 * Create a new version group from raw input.
	 *
	 * @param array<string, mixed> $input Raw input: slug, label, status, is_default.
	 */
	public function create( array $input ): VersionGroup|WP_Error {
		$slug = sanitize_key( $this->sanitizer->text( $input['slug'] ?? '' ) );

		if ( '' === $slug ) {
			return new WP_Error( 'kmd_docs_pro_missing_slug', __( 'A version slug is required.', 'kmd-docs-pro' ) );
		}

		if ( null !== $this->repository->find_by_slug( $slug ) ) {
			return new WP_Error( 'kmd_docs_pro_duplicate_slug', __( 'A version with this slug already exists.', 'kmd-docs-pro' ) );
		}

		$label      = $this->sanitizer->text( $input['label'] ?? $slug );
		$status     = $this->sanitize_status( $input['status'] ?? 'draft' );
		$is_default = $this->sanitizer->bool( $input['is_default'] ?? false );
		$sort_order = $this->sanitizer->int( $input['sort_order'] ?? ( count( $this->repository->all() ) * 10 ) );

		if ( $is_default ) {
			$this->repository->clear_default();
		}

		$id = $this->repository->create( $slug, $label, $status, $is_default, $sort_order );

		if ( 0 === $id ) {
			return new WP_Error( 'kmd_docs_pro_create_failed', __( 'The version could not be created.', 'kmd-docs-pro' ) );
		}

		$version = $this->repository->find( $id );

		/**
		 * Fires after a version group has been created.
		 *
		 * @param VersionGroup|null $version The created version group.
		 */
		do_action( 'kmd_docs_pro/version_group/created', $version );
		$this->fire_changed();

		return $version ?? new WP_Error( 'kmd_docs_pro_create_failed', __( 'The version could not be reloaded after creation.', 'kmd-docs-pro' ) );
	}

	/**
	 * Update a version group's label/status/sort order from raw input.
	 *
	 * @param array<string, mixed> $input Raw input.
	 */
	public function update( int $id, array $input ): VersionGroup|WP_Error {
		$existing = $this->repository->find( $id );

		if ( null === $existing ) {
			return new WP_Error( 'kmd_docs_pro_not_found', __( 'Version not found.', 'kmd-docs-pro' ) );
		}

		$fields = array();

		if ( array_key_exists( 'label', $input ) ) {
			$fields['label'] = $this->sanitizer->text( $input['label'] );
		}

		if ( array_key_exists( 'status', $input ) ) {
			$fields['status'] = $this->sanitize_status( $input['status'] );
		}

		if ( array_key_exists( 'sort_order', $input ) ) {
			$fields['sort_order'] = $this->sanitizer->int( $input['sort_order'] );
		}

		if ( array() === $fields ) {
			return $existing;
		}

		$this->repository->update( $id, $fields );
		$this->fire_changed();

		return $this->repository->find( $id ) ?? $existing;
	}

	/**
	 * Archive a version group (status → `archived`).
	 */
	public function archive( int $id ): bool {
		$result = $this->repository->update( $id, array( 'status' => 'archived' ) );
		$this->fire_changed();

		return $result;
	}

	/**
	 * Restore an archived version group back to `stable`.
	 */
	public function restore( int $id ): bool {
		$version = $this->repository->find( $id );

		if ( null === $version || ! $version->is_archived() ) {
			return false;
		}

		$result = $this->repository->update( $id, array( 'status' => 'stable' ) );
		$this->fire_changed();

		return $result;
	}

	/**
	 * Make a version group the site's default (clearing the flag from every
	 * other group first, so exactly one is ever default).
	 */
	public function set_default( int $id ): bool {
		if ( null === $this->repository->find( $id ) ) {
			return false;
		}

		$this->repository->clear_default();
		$result = $this->repository->update( $id, array( 'is_default' => true ) );
		$this->fire_changed();

		return $result;
	}

	/**
	 * Delete a version group. Refuses when documents still reference it
	 * (via {@see Document::version_group()}) unless `$force` is true — a
	 * safety rail against silently orphaning content.
	 */
	public function delete( int $id, bool $force = false ): bool {
		$version = $this->repository->find( $id );

		if ( null === $version ) {
			return false;
		}

		if ( ! $force && array() !== $this->documents_in( $version->slug(), 1 )['items'] ) {
			return false;
		}

		$result = $this->repository->delete( $id );
		$this->fire_changed();

		return $result;
	}

	/**
	 * Fires whenever a version group's own data (not its member documents)
	 * changes, so {@see \KMD\DocsPro\Services\Caching\CacheInvalidator} can
	 * invalidate the version-metadata, navigation, and render caches without
	 * this service needing to depend on the caching layer directly.
	 */
	private function fire_changed(): void {
		/**
		 * Fires after a version group is created, updated, archived,
		 * restored, made default, or deleted.
		 */
		do_action( 'kmd_docs_pro/version_group/changed' );
	}

	/**
	 * Duplicate every document in `$source_id`'s version group into a brand
	 * new version group, preserving hierarchy (parent/child structure) via
	 * an old-ID → new-ID map built in parent-before-child order — the same
	 * technique `Admin\ImportExportTool`/`Services\DemoContentGenerator`
	 * already use for portable tree import (AI_MEMORY.md M6 notes).
	 * `related_documents` references are remapped when the related target
	 * was also cloned, dropped otherwise (no dangling cross-version links).
	 *
	 * @param array<string, mixed> $input Raw input: slug, label, status.
	 */
	public function clone_version( int $source_id, array $input ): VersionGroup|WP_Error {
		$source = $this->repository->find( $source_id );

		if ( null === $source ) {
			return new WP_Error( 'kmd_docs_pro_not_found', __( 'Source version not found.', 'kmd-docs-pro' ) );
		}

		$created = $this->create(
			array(
				'slug'   => $input['slug'] ?? ( $source->slug() . '-copy' ),
				'label'  => $input['label'] ?? ( $source->label() . ' (Copy)' ),
				'status' => $input['status'] ?? 'draft',
			)
		);

		if ( $created instanceof WP_Error ) {
			return $created;
		}

		$source_documents = $this->all_documents_in( $source->slug() );
		$id_map           = array();
		$remaining        = $source_documents;

		while ( array() !== $remaining ) {
			$progressed = false;

			foreach ( $remaining as $key => $document ) {
				$parent_id = $document->parent_id();

				if ( 0 !== $parent_id && ! isset( $id_map[ $parent_id ] ) && $this->in_document_list( $parent_id, $source_documents ) ) {
					continue;
				}

				$new_parent = 0 === $parent_id ? 0 : ( $id_map[ $parent_id ] ?? 0 );

				$new_related = array_values(
					array_filter(
						array_map(
							static fn ( int $related_id ): int => $id_map[ $related_id ] ?? 0,
							$document->related_documents()
						),
						static fn ( int $mapped_id ): bool => $mapped_id > 0
					)
				);

				$result = $this->documents->create(
					array(
						'title'             => $document->title(),
						'excerpt'           => $document->excerpt(),
						'content'           => $document->content(),
						'status'            => $document->status(),
						'parent'            => $new_parent,
						'order'             => $document->sort_order(),
						'author'            => $document->author_id(),
						'category_ids'      => $document->category_ids(),
						'tag_ids'           => $document->tag_ids(),
						'icon'              => $document->icon(),
						'featured'          => $document->is_featured(),
						'reading_time'      => $document->reading_time(),
						'difficulty'        => $document->difficulty(),
						'last_reviewed'     => $document->last_reviewed(),
						'related_documents' => $new_related,
						'version_group'     => $created->slug(),
						'hidden'            => $document->is_hidden(),
						'keywords'          => $document->keywords(),
						'aliases'           => $document->aliases(),
					)
				);

				if ( ! ( $result instanceof WP_Error ) ) {
					$id_map[ $document->id() ] = $result->id();
					update_post_meta( $result->id(), self::META_CLONED_FROM, $document->id() );
					$this->copy_elementor_data( $document->id(), $result->id() );
				}

				unset( $remaining[ $key ] );
				$progressed = true;
			}

			if ( ! $progressed ) {
				// Orphaned parent references (shouldn't happen in practice) — stop rather than loop forever.
				break;
			}
		}

		return $created;
	}

	/**
	 * Postmeta keys copied by {@see self::copy_elementor_data()}.
	 * `_elementor_css` (a per-post compiled-CSS cache file reference) is
	 * deliberately excluded — Elementor regenerates it itself the first
	 * time the clone is rendered or edited.
	 *
	 * @var list<string>
	 */
	private const ELEMENTOR_META_KEYS = array(
		'_elementor_edit_mode',
		'_elementor_data',
		'_elementor_page_settings',
		'_elementor_version',
	);

	/**
	 * Copies an Elementor-built document's real content onto its clone
	 * (M11.8). `$this->documents->create()` above only ever writes
	 * `Document::content()` (raw `post_content`) — for a document built with
	 * Elementor that field is typically empty or a placeholder, since
	 * Elementor's actual content lives in `_elementor_data` postmeta.
	 * Without this, cloning an Elementor-built document silently produced a
	 * blank clone.
	 */
	private function copy_elementor_data( int $source_id, int $clone_id ): void {
		if ( ! $this->elementor->document_is_built_with_elementor( $source_id ) ) {
			return;
		}

		foreach ( self::ELEMENTOR_META_KEYS as $meta_key ) {
			// `get_post_meta( ..., true )` returns the clean, unslashed value —
			// `update_post_meta()` always unslashes whatever it's given (the
			// same convention as `$_POST`), so writing that clean value back
			// unslashed a second time corrupts any embedded quotes (e.g. every
			// `"` inside `_elementor_data`'s JSON). `wp_slash()` restores the
			// one level of escaping `update_post_meta()` expects.
			update_post_meta( $clone_id, $meta_key, wp_slash( get_post_meta( $source_id, $meta_key, true ) ) );
		}
	}

	/**
	 * Structural comparison between two version groups' document sets.
	 *
	 * Matched via {@see self::META_CLONED_FROM} lineage (a `$to` document
	 * whose clone-source is a `$from` document is recognized as "the same
	 * page, a different version") — the reliable match key for the primary
	 * supported workflow of cloning a version and then comparing it against
	 * its source. Two version groups with no clone relationship between
	 * them (independently authored) compare as fully disjoint sets, since
	 * nothing establishes they represent the same pages — an honest result,
	 * not a false-positive match (see KNOWN_LIMITATIONS.md).
	 *
	 * @return array{added: list<Document>, removed: list<Document>, changed: list<array{from: Document, to: Document}>, unchanged: list<array{from: Document, to: Document}>}
	 */
	public function compare( int $from_id, int $to_id ): array {
		$from = $this->repository->find( $from_id );
		$to   = $this->repository->find( $to_id );

		$result = array(
			'added'     => array(),
			'removed'   => array(),
			'changed'   => array(),
			'unchanged' => array(),
		);

		if ( null === $from || null === $to ) {
			return $result;
		}

		$from_docs = $this->all_documents_in( $from->slug() );
		$to_docs   = $this->all_documents_in( $to->slug() );

		$from_by_id = array();
		foreach ( $from_docs as $document ) {
			$from_by_id[ $document->id() ] = $document;
		}

		$matched_from_ids = array();

		foreach ( $to_docs as $to_document ) {
			$source_id = (int) get_post_meta( $to_document->id(), self::META_CLONED_FROM, true );

			if ( $source_id > 0 && isset( $from_by_id[ $source_id ] ) ) {
				$matched_from_ids[ $source_id ] = true;
				$from_document                  = $from_by_id[ $source_id ];

				$pair = array(
					'from' => $from_document,
					'to'   => $to_document,
				);

				if ( $from_document->content() !== $to_document->content() || $from_document->title() !== $to_document->title() ) {
					$result['changed'][] = $pair;
				} else {
					$result['unchanged'][] = $pair;
				}

				continue;
			}

			$result['added'][] = $to_document;
		}

		foreach ( $from_docs as $from_document ) {
			if ( ! isset( $matched_from_ids[ $from_document->id() ] ) ) {
				$result['removed'][] = $from_document;
			}
		}

		return $result;
	}

	/**
	 * Constrain a status value to the known enum, defaulting to 'draft'.
	 */
	private function sanitize_status( mixed $value ): string {
		$value = is_string( $value ) ? $value : '';

		return in_array( $value, Schema::VERSION_STATUSES, true ) ? $value : 'draft';
	}

	/**
	 * One page of documents belonging to a version group.
	 *
	 * @return array{items: list<Document>, total: int}
	 */
	private function documents_in( string $version_slug, int $per_page ): array {
		return $this->documents->list(
			array(
				'version'  => $version_slug,
				'per_page' => $per_page,
				'status'   => '',
			)
		);
	}

	/**
	 * Every document belonging to a version group, fetched in bounded
	 * batches rather than one unbounded query.
	 *
	 * @return list<Document>
	 */
	private function all_documents_in( string $version_slug ): array {
		$all         = array();
		$page        = 1;
		$batch_count = self::BATCH_SIZE;

		while ( self::BATCH_SIZE === $batch_count ) {
			$batch = $this->documents->list(
				array(
					'version'  => $version_slug,
					'per_page' => self::BATCH_SIZE,
					'page'     => $page,
				)
			);

			$all         = array_merge( $all, $batch['items'] );
			$batch_count = count( $batch['items'] );
			++$page;
		}

		return $all;
	}

	/**
	 * Whether a document ID is present in a given list (used to distinguish
	 * "parent not yet processed" from "parent lives outside this version").
	 *
	 * @param list<Document> $documents Document list to search.
	 */
	private function in_document_list( int $id, array $documents ): bool {
		foreach ( $documents as $document ) {
			if ( $document->id() === $id ) {
				return true;
			}
		}

		return false;
	}
}
