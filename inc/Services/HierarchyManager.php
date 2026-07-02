<?php
/**
 * Hierarchy manager.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services;

use KMD\DocsPro\Models\Document;
use KMD\DocsPro\Repositories\DocumentRepository;

/**
 * Parent/child tree, breadcrumbs, and prev/next navigation for documents.
 *
 * The nested tree is the one document read that is expensive to repeat per
 * request (PERFORMANCE_GUIDE.md), so it is cached through {@see Cache} under
 * the shared `kmd_docs_pro` group and invalidated by whichever hook touches a
 * document (wired in DocumentationProvider on `save_post_kmd_doc` /
 * `deleted_post`), matching ARCHITECTURE.md §12.
 */
final class HierarchyManager {

	private const CACHE_KEY = 'document_tree';

	private DocumentRepository $repository;

	private Cache $cache;

	private Options $options;

	public function __construct( DocumentRepository $repository, Cache $cache, Options $options ) {
		$this->repository = $repository;
		$this->cache      = $cache;
		$this->options    = $options;
	}

	/**
	 * The full document tree, cached unless the Performance "Cache the
	 * document tree" setting has been turned off (a debugging escape hatch).
	 *
	 * Reads the raw stored option directly via {@see Options} rather than
	 * through {@see SettingsService} — that engine's registry transitively
	 * depends on {@see \KMD\DocsPro\Admin\ImportExportTool}, which depends
	 * on {@see DocumentService}, which depends back on this class; going
	 * through `SettingsService` here would be a circular constructor
	 * dependency the container's cycle guard would reject at resolution
	 * time. `Options` has no dependencies of its own, so it is always a
	 * safe leaf to read a single flag from (same pattern
	 * {@see ThemeService::brand_color()} already used since M3).
	 *
	 * @return list<array{document: Document, children: array<mixed>}>
	 */
	public function tree(): array {
		$stored  = $this->options->get( 'settings', array() );
		$enabled = ! is_array( $stored ) || ! array_key_exists( 'hierarchy_cache_enabled', $stored )
			|| (bool) $stored['hierarchy_cache_enabled'];

		$tree = $enabled
			? $this->cache->remember( self::CACHE_KEY, fn (): array => $this->repository->tree() )
			: $this->repository->tree();

		/**
		 * Filters the resolved document tree.
		 *
		 * @param list<array{document: Document, children: array<mixed>}> $tree The cached tree.
		 */
		return apply_filters( 'kmd_docs_pro/document/tree', $tree );
	}

	/**
	 * Direct children of a document (or top-level documents when `$parent_id` is 0).
	 *
	 * @return list<Document>
	 */
	public function children( int $parent_id = 0 ): array {
		return $this->repository->children( $parent_id );
	}

	/**
	 * Sibling documents sharing the same parent, excluding the document itself.
	 *
	 * @return list<Document>
	 */
	public function siblings( int $doc_id ): array {
		$document = $this->repository->find( $doc_id );

		if ( null === $document ) {
			return array();
		}

		return array_values(
			array_filter(
				$this->repository->children( $document->parent_id() ),
				static fn ( Document $sibling ): bool => $sibling->id() !== $doc_id
			)
		);
	}

	/**
	 * Ancestor chain from the top-level section down to (excluding) the document itself.
	 *
	 * @return list<Document>
	 */
	public function breadcrumb( int $doc_id ): array {
		$chain  = array();
		$cursor = $this->repository->find( $doc_id );
		$seen   = array();

		while ( null !== $cursor && $cursor->parent_id() > 0 && ! isset( $seen[ $cursor->parent_id() ] ) ) {
			$seen[ $cursor->parent_id() ] = true;
			$parent                       = $this->repository->find( $cursor->parent_id() );

			if ( null === $parent ) {
				break;
			}

			array_unshift( $chain, $parent );
			$cursor = $parent;
		}

		/**
		 * Filters the resolved breadcrumb chain for a document.
		 *
		 * @param list<Document> $chain  Ancestor chain, root first.
		 * @param int            $doc_id Document ID the breadcrumb was built for.
		 */
		return apply_filters( 'kmd_docs_pro/document/breadcrumb', $chain, $doc_id );
	}

	/**
	 * The previous and next sibling in sort order, for prev/next navigation.
	 *
	 * @return array{prev: ?Document, next: ?Document}
	 */
	public function prev_next( int $doc_id ): array {
		$document = $this->repository->find( $doc_id );

		if ( null === $document ) {
			return array(
				'prev' => null,
				'next' => null,
			);
		}

		$siblings = $this->repository->children( $document->parent_id() );
		$index    = null;

		foreach ( $siblings as $position => $sibling ) {
			if ( $sibling->id() === $doc_id ) {
				$index = $position;
				break;
			}
		}

		if ( null === $index ) {
			return array(
				'prev' => null,
				'next' => null,
			);
		}

		return array(
			'prev' => $siblings[ $index - 1 ] ?? null,
			'next' => $siblings[ $index + 1 ] ?? null,
		);
	}

	/**
	 * Invalidate the cached tree. Called whenever a document is saved/deleted.
	 */
	public function invalidate(): void {
		$this->cache->delete( self::CACHE_KEY );
	}
}
