<?php
/**
 * Document view factory.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services;

use KMD\DocsPro\Integrations\Elementor\ElementorContentResolver;
use KMD\DocsPro\Models\Document;
use KMD\DocsPro\Repositories\DocumentRepository;
use KMD\DocsPro\Services\Caching\CacheKeys;
use KMD\DocsPro\Services\Caching\CacheManager;

/**
 * Assembles the immutable view-model consumed by `templates/single-kmd-doc.php`
 * (ARCHITECTURE.md §8 step 1: "Build immutable view-model — no DB calls
 * inside templates").
 *
 * The expensive part — heading-anchor injection + on-page TOC extraction —
 * is cached per document, keyed to its modified time, so an edit invalidates
 * itself automatically without needing an explicit `save_post` listener; the
 * document tree used for the sidebar is already cached by
 * {@see HierarchyManager} and is not cached again here.
 */
final class DocumentViewFactory {

	private DocumentService $documents;

	private DocumentRepository $repository;

	private HierarchyManager $hierarchy;

	private UrlManager $urls;

	private HeadingProcessor $headings;

	private CacheManager $cache;

	private ElementorContentResolver $elementor;

	public function __construct(
		DocumentService $documents,
		DocumentRepository $repository,
		HierarchyManager $hierarchy,
		UrlManager $urls,
		HeadingProcessor $headings,
		CacheManager $cache,
		ElementorContentResolver $elementor
	) {
		$this->documents  = $documents;
		$this->repository = $repository;
		$this->hierarchy  = $hierarchy;
		$this->urls       = $urls;
		$this->headings   = $headings;
		$this->cache      = $cache;
		$this->elementor  = $elementor;
	}

	/**
	 * Build the full reader view-model for a document. The heading/TOC
	 * extraction pass is cached per document + modified time
	 * ({@see CacheManager} pool `toc`, ROADMAP.md M9 "TOC caching") — an edit
	 * invalidates itself automatically via the key, with no explicit
	 * `save_post` listener needed for this one pool.
	 *
	 * @return array<string, mixed>
	 */
	public function for_document( Document $document ): array {
		$processed = $this->cache->remember(
			CacheKeys::POOL_TOC,
			CacheKeys::toc( $document->id(), $document->date_modified() ),
			// A document built with Elementor (M11.8) stores its real content
			// as `_elementor_data` postmeta, not `post_content` — `$elementor`
			// resolves that HTML first, falling back to `Document::content()`
			// unchanged for every other document. `Document::content()` is raw
			// `post_content` — every content shortcode (M3) and every dynamic
			// Gutenberg block (M5, no `save()` markup persisted) only produces
			// real markup through WordPress's own `the_content` filter chain
			// (`do_blocks`, `wpautop`, `do_shortcode`, et al.), the same
			// pipeline any theme's `the_content()` call runs. Never discovered
			// until a real WordPress instance rendered a document, since every
			// prior milestone's verification was static analysis only.
			function () use ( $document ): array {
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- `the_content` is WordPress core's own filter, invoked (not defined) here; it cannot carry this plugin's `kmd_docs_pro/` prefix.
				$html = $this->elementor->content_html_for( $document ) ?? (string) apply_filters( 'the_content', $document->content() );

				return $this->headings->process( $html );
			}
		);

		$navigation = $this->hierarchy->prev_next( $document->id() );
		$categories = get_the_terms( $document->id(), 'kmd_doc_category' );

		return array(
			'document'     => $document,
			'content_html' => $processed['html'],
			'toc'          => $processed['toc'],
			'tree'         => $this->hierarchy->tree(),
			'breadcrumb'   => $this->hierarchy->breadcrumb( $document->id() ),
			'prev'         => $navigation['prev'],
			'next'         => $navigation['next'],
			'related'      => $this->related_documents( $document ),
			'categories'   => is_array( $categories ) ? $categories : array(),
			'permalink'    => $this->urls->document_link( $document->id() ),
			'edit_link'    => current_user_can( 'edit_post', $document->id() ) ? $this->urls->document_edit_link( $document->id() ) : '',
		);
	}

	/**
	 * Resolve the document's `related_documents` meta into full Document objects.
	 *
	 * @return list<Document>
	 */
	private function related_documents( Document $document ): array {
		$related = array();

		foreach ( $document->related_documents() as $id ) {
			$found = $this->repository->find( $id );

			if ( null !== $found && 'publish' === $found->status() ) {
				$related[] = $found;
			}
		}

		return $related;
	}

	/**
	 * Documents to highlight as "popular" — currently the `featured` flag
	 * (KMD_META_FEATURED, set in the admin meta box) — with a filter seam so
	 * a future analytics module (ROADMAP.md M9+) can supply real view-count
	 * data without changing any caller.
	 *
	 * @return list<Document>
	 */
	public function popular( int $limit = 5 ): array {
		$result   = $this->documents->list(
			array(
				'per_page' => $limit,
				'orderby'  => 'title',
				'order'    => 'ASC',
			)
		);
		$featured = array_values( array_filter( $result['items'], static fn ( Document $doc ): bool => $doc->is_featured() ) );

		/**
		 * Filters the documents shown as "popular" in the reader sidebar.
		 *
		 * @param list<Document> $featured Documents currently flagged as featured.
		 * @param int            $limit    Requested maximum count.
		 */
		return array_slice( (array) apply_filters( 'kmd_docs_pro/document/popular', $featured, $limit ), 0, $limit );
	}

	/**
	 * Recently updated documents.
	 *
	 * @return list<Document>
	 */
	public function recently_updated( int $limit = 5 ): array {
		return $this->documents->list(
			array(
				'per_page' => $limit,
				'orderby'  => 'modified',
				'order'    => 'DESC',
			)
		)['items'];
	}
}
