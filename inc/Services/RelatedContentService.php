<?php
/**
 * Related-content service.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services;

use KMD\DocsPro\Models\Document;
use KMD\DocsPro\Repositories\DocumentRepository;
use KMD\DocsPro\Repositories\SearchIndexRepository;
use KMD\DocsPro\Services\Caching\CacheKeys;
use KMD\DocsPro\Services\Caching\CacheManager;

/**
 * Ranks documents by real, computable overlap signals (ROADMAP.md M8
 * "Related Content Engine") — shared categories, shared tags, and shared
 * indexed heading/keyword terms (reusing the M4 search index rather than
 * re-tokenizing content a second time). Bounded to a handful of taxonomy
 * queries per call (not one query per document in the library) so this
 * stays cheap on a 10,000+ document install.
 *
 * "Frequently Read Together" is a real, hookable seam with no bundled
 * co-view tracking (the brief's own "search behavior foundation" wording) —
 * the same "honest empty state over a bundled tracker" pattern
 * {@see Analytics} established in M6. "Popular Guides" and "Recently
 * Updated" already exist ({@see DocumentViewFactory::popular()}/
 * {@see DocumentViewFactory::recently_updated()}) and are reused as-is, not
 * duplicated here.
 */
final class RelatedContentService {

	/**
	 * Bounds how many of a document's own categories/tags are used to seed
	 * the overlap search — a document tagged with dozens of terms still
	 * only costs a handful of queries.
	 */
	private const MAX_SEED_TERMS = 4;

	/**
	 * Per-taxonomy-query result cap, so one popular category can't pull back
	 * an unbounded candidate set to score in PHP.
	 */
	private const CANDIDATE_BATCH = 30;

	private const WEIGHT_CATEGORY = 3;

	private const WEIGHT_TAG = 2;

	private const WEIGHT_TERM = 1;

	private DocumentRepository $documents;

	private SearchIndexRepository $search_index;

	private CacheManager $cache;

	public function __construct( DocumentRepository $documents, SearchIndexRepository $search_index, CacheManager $cache ) {
		$this->documents    = $documents;
		$this->search_index = $search_index;
		$this->cache        = $cache;
	}

	/**
	 * Documents related to `$document`, ranked by shared categories, shared
	 * tags, and shared indexed heading/keyword terms — highest score first.
	 * Cached per document + modified time + limit ({@see CacheManager} pool
	 * `related`, ROADMAP.md M9 "related article caching").
	 *
	 * @return list<Document>
	 */
	public function related( Document $document, int $limit = 5 ): array {
		return $this->cache->remember(
			CacheKeys::POOL_RELATED,
			CacheKeys::related( $document->id(), $document->date_modified(), $limit ),
			function () use ( $document, $limit ): array {
				return $this->compute_related( $document, $limit );
			}
		);
	}

	/**
	 * @return list<Document>
	 */
	private function compute_related( Document $document, int $limit ): array {
		$scores = array();

		foreach ( array_slice( $document->category_ids(), 0, self::MAX_SEED_TERMS ) as $category_id ) {
			$this->accumulate(
				$scores,
				$this->documents->query(
					array(
						'category' => $category_id,
						'per_page' => self::CANDIDATE_BATCH,
						'status'   => 'publish',
					)
				)['items'],
				self::WEIGHT_CATEGORY,
				$document->id()
			);
		}

		foreach ( array_slice( $document->tag_ids(), 0, self::MAX_SEED_TERMS ) as $tag_id ) {
			$this->accumulate(
				$scores,
				$this->documents->query(
					array(
						'tag'      => $tag_id,
						'per_page' => self::CANDIDATE_BATCH,
						'status'   => 'publish',
					)
				)['items'],
				self::WEIGHT_TAG,
				$document->id()
			);
		}

		$terms = $this->search_index->terms_for_document( $document->id(), array( 'heading', 'keyword' ) );

		if ( array() !== $terms ) {
			foreach ( $this->search_index->score_documents( $terms, self::CANDIDATE_BATCH ) as $doc_id => $term_score ) {
				if ( $doc_id === $document->id() ) {
					continue;
				}

				$scores[ $doc_id ] = ( $scores[ $doc_id ] ?? 0.0 ) + ( $term_score * self::WEIGHT_TERM );
			}
		}

		if ( array() === $scores ) {
			return array();
		}

		arsort( $scores );

		$related = array();

		foreach ( array_slice( array_keys( $scores ), 0, $limit ) as $doc_id ) {
			$related_document = $this->documents->find( $doc_id );

			if ( null !== $related_document && 'publish' === $related_document->status() ) {
				$related[] = $related_document;
			}
		}

		return $related;
	}

	/**
	 * Documents frequently read alongside `$document`, according to a
	 * co-view-tracking integration — empty until one is wired.
	 *
	 * @return list<Document>
	 */
	public function frequently_read_together( Document $document, int $limit = 5 ): array {
		/**
		 * Filters the "frequently read together" list for a document.
		 *
		 * No co-view tracking ships with the plugin itself (see
		 * KNOWN_LIMITATIONS.md) — an integration supplies this list.
		 *
		 * @param list<Document> $documents Empty until a tracker is hooked.
		 * @param Document       $document  The document being viewed.
		 * @param int            $limit     Requested maximum.
		 */
		$documents = apply_filters( 'kmd_docs_pro/related/frequently_read_together', array(), $document, $limit );

		return is_array( $documents ) ? array_slice( array_values( $documents ), 0, $limit ) : array();
	}

	/**
	 * Add weighted scores for a batch of candidate documents, skipping the
	 * source document itself.
	 *
	 * @param array<int, float> $scores    Score accumulator, passed by reference.
	 * @param list<Document>    $candidates Documents to score.
	 */
	private function accumulate( array &$scores, array $candidates, int $weight, int $exclude_id ): void {
		foreach ( $candidates as $candidate ) {
			if ( $candidate->id() === $exclude_id ) {
				continue;
			}

			$scores[ $candidate->id() ] = ( $scores[ $candidate->id() ] ?? 0.0 ) + $weight;
		}
	}
}
