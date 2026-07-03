<?php
/**
 * Search service.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services;

use KMD\DocsPro\Database\Schema;
use KMD\DocsPro\Models\Document;
use KMD\DocsPro\Models\SearchHit;
use KMD\DocsPro\Repositories\DocumentRepository;
use KMD\DocsPro\Repositories\SearchIndexRepository;
use KMD\DocsPro\Security\Capabilities;
use KMD\DocsPro\Services\Caching\CacheKeys;
use KMD\DocsPro\Services\Caching\CacheManager;
use KMD\DocsPro\Support\Sanitizer;

/**
 * Query-side half of the Search Engine (ROADMAP.md M4): resolves a raw query
 * into ranked, visibility-filtered {@see SearchHit}s.
 *
 * Read/write are deliberately split — {@see SearchIndexer} owns writing the
 * inverted index, this class only ever reads it — mirroring
 * {@see DocumentService}/{@see DocumentRepository}'s division of labor.
 * Capability/nonce checks are the caller's responsibility (the REST
 * controller); this service focuses on sanitized business logic.
 */
final class SearchService {

	private const OVER_FETCH_MULTIPLIER = 3;

	private const RECENT_META_KEY = '_kmd_recent_searches';

	private const RECENT_MAX = 10;

	private SearchIndexRepository $index;

	private SearchIndexer $indexer;

	private DocumentRepository $documents;

	private HierarchyManager $hierarchy;

	private UrlManager $urls;

	private CacheManager $cache;

	private Options $options;

	private Sanitizer $sanitizer;

	private SettingsService $settings;

	public function __construct(
		SearchIndexRepository $index,
		SearchIndexer $indexer,
		DocumentRepository $documents,
		HierarchyManager $hierarchy,
		UrlManager $urls,
		CacheManager $cache,
		Options $options,
		Sanitizer $sanitizer,
		SettingsService $settings
	) {
		$this->index     = $index;
		$this->indexer   = $indexer;
		$this->documents = $documents;
		$this->hierarchy = $hierarchy;
		$this->urls      = $urls;
		$this->cache     = $cache;
		$this->options   = $options;
		$this->sanitizer = $sanitizer;
		$this->settings  = $settings;
	}

	/**
	 * Ranked search.
	 *
	 * @param array<string, mixed> $args Raw, un-sanitized arguments (`q`, `limit`).
	 * @return array{items: list<SearchHit>, total: int, query: string}
	 */
	public function search( array $args ): array {
		$query         = $this->sanitizer->text( $args['q'] ?? '' );
		$default_limit = $this->sanitizer->int( $this->settings->get( 'search_result_count', 10 ) );
		$limit         = max( 1, min( 50, $this->sanitizer->int( $args['limit'] ?? $default_limit ) ) );

		if ( '' === $query ) {
			return array(
				'items' => array(),
				'total' => 0,
				'query' => '',
			);
		}

		$can_see_drafts = current_user_can( Capabilities::EDIT_DOCS );

		$result = $this->cache->remember(
			CacheKeys::POOL_SEARCH_RESULTS,
			CacheKeys::search_results( $query, $limit, $can_see_drafts ),
			fn (): array => $this->execute( $query, $limit, $can_see_drafts ),
			max( 1, $this->sanitizer->int( $this->settings->get( 'search_cache_ttl', 60 ) ) )
		);

		if ( (bool) $this->settings->get( 'search_history_enabled', true ) ) {
			$this->record_recent( $query );
		}

		return $result;
	}

	/**
	 * Lightweight title/alias/heading-only suggestions for autocomplete.
	 *
	 * @return list<array{id: int, title: string, url: string}>
	 */
	public function suggestions( string $raw_query, int $limit = 8 ): array {
		$query = $this->sanitizer->text( $raw_query );

		if ( '' === $query ) {
			return array();
		}

		$terms = $this->indexer->extract_terms( $query );

		if ( array() === $terms ) {
			return array();
		}

		$can_see_drafts = current_user_can( Capabilities::EDIT_DOCS );
		$scores         = $this->index->score_documents( $terms, $limit * self::OVER_FETCH_MULTIPLIER, array( 'title', 'alias', 'heading' ) );

		$results = array();

		foreach ( $scores as $doc_id => $score ) {
			$document = $this->documents->find( $doc_id );

			if ( null === $document || ! $this->is_visible( $document, $can_see_drafts ) ) {
				continue;
			}

			$results[] = array(
				'id'    => $document->id(),
				'title' => $document->title(),
				'url'   => $this->urls->document_link( $document->id() ),
			);

			if ( count( $results ) >= $limit ) {
				break;
			}
		}

		return $results;
	}

	/**
	 * Index health/coverage snapshot for the admin tool and `/search/status`.
	 *
	 * @return array<string, mixed>
	 */
	public function status(): array {
		$meta   = (array) $this->options->get( 'search_index_meta', array() );
		$counts = (array) wp_count_posts( Schema::POST_TYPE );

		$total_documents = 0;

		foreach ( Schema::ELIGIBLE_DOCUMENT_STATUSES as $status ) {
			$total_documents += (int) ( $counts[ $status ] ?? 0 );
		}

		$indexed_documents = $this->index->indexed_document_count();

		return array(
			'indexed_documents'             => $indexed_documents,
			'indexed_rows'                  => $this->index->row_count(),
			'total_documents'               => $total_documents,
			'last_reindexed_at'             => $meta['last_reindexed_at'] ?? null,
			'last_reindex_duration_seconds' => $meta['duration_seconds'] ?? null,
			'up_to_date'                    => $indexed_documents >= $total_documents,
		);
	}

	/**
	 * The current logged-in user's server-recorded recent search queries
	 * (companion to the client-side `localStorage` list `assets/ts/frontend/search.ts`
	 * already keeps for anonymous visitors — this is the signed-in,
	 * cross-device counterpart).
	 *
	 * @return list<string>
	 */
	public function recent_searches(): array {
		if ( ! is_user_logged_in() || ! (bool) $this->settings->get( 'search_history_enabled', true ) ) {
			return array();
		}

		$stored = (array) get_user_meta( get_current_user_id(), self::RECENT_META_KEY, true );

		return array_values( array_filter( $stored, 'is_string' ) );
	}

	/**
	 * Clear the current user's server-recorded recent searches.
	 */
	public function clear_recent_searches(): void {
		if ( ! is_user_logged_in() ) {
			return;
		}

		delete_user_meta( get_current_user_id(), self::RECENT_META_KEY );
	}

	/**
	 * Record a query in the current user's recent-search history.
	 */
	private function record_recent( string $query ): void {
		if ( ! is_user_logged_in() || '' === trim( $query ) ) {
			return;
		}

		$user_id  = get_current_user_id();
		$existing = array_values( array_filter( (array) get_user_meta( $user_id, self::RECENT_META_KEY, true ), 'is_string' ) );
		$existing = array_values(
			array_filter(
				$existing,
				static fn ( string $stored ): bool => strtolower( $stored ) !== strtolower( $query )
			)
		);

		array_unshift( $existing, $query );

		update_user_meta( $user_id, self::RECENT_META_KEY, array_slice( $existing, 0, self::RECENT_MAX ) );
	}

	/**
	 * Score, hydrate, filter, and rank documents for a normalized query.
	 *
	 * @return array{items: list<SearchHit>, total: int, query: string}
	 */
	private function execute( string $query, int $limit, bool $can_see_drafts ): array {
		$terms = $this->indexer->extract_terms( $query );

		if ( array() === $terms ) {
			return array(
				'items' => array(),
				'total' => 0,
				'query' => $query,
			);
		}

		$fetch_limit = $limit * self::OVER_FETCH_MULTIPLIER;
		$scores      = $this->index->score_documents( $terms, $fetch_limit );

		// Partial-matching / typo-tolerance foundation: too few exact-term hits
		// broadens the search to terms sharing a prefix with a query term
		// (ROADMAP.md M4 "foundation for fuzzy matching, typo tolerance,
		// partial matching" — a full edit-distance fuzzy matcher is future
		// work, see KNOWN_LIMITATIONS.md).
		if ( count( $scores ) < $limit ) {
			$expanded = $terms;

			foreach ( $terms as $term ) {
				$expanded = array_merge( $expanded, $this->index->terms_starting_with( $term, 5 ) );
			}

			$expanded = array_values( array_unique( $expanded ) );

			if ( $expanded !== $terms ) {
				// Union (not array_merge): keeps already-scored, higher-confidence exact-match docs from being overwritten by the broader prefix pass.
				$scores = $scores + $this->index->score_documents( $expanded, $fetch_limit );
				arsort( $scores );
			}
		}

		$hits = array();

		foreach ( $scores as $doc_id => $score ) {
			$document = $this->documents->find( $doc_id );

			if ( null === $document || ! $this->is_visible( $document, $can_see_drafts ) ) {
				continue;
			}

			$hit = $this->build_hit( $document, $terms, (float) $score );

			/**
			 * Filters an individual search hit's score before final sorting —
			 * the extension seam for a future custom ranking model.
			 *
			 * @param float     $score The hit's computed score.
			 * @param SearchHit $hit   The hit being scored.
			 */
			$hit = $hit->with_score( (float) apply_filters( 'kmd_docs_pro/search/rank', $hit->score(), $hit ) );

			$hits[] = $hit;

			if ( count( $hits ) >= $fetch_limit ) {
				break;
			}
		}

		usort( $hits, static fn ( SearchHit $a, SearchHit $b ): int => $b->score() <=> $a->score() );

		/**
		 * Filters the final ranked hit list before it is returned to the caller.
		 *
		 * @param list<SearchHit> $hits  Ranked hits.
		 * @param string          $query The normalized query string.
		 */
		$hits = (array) apply_filters( 'kmd_docs_pro/search/results', $hits, $query );

		$total = count( $hits );

		return array(
			'items' => array_slice( $hits, 0, $limit ),
			'total' => $total,
			'query' => $query,
		);
	}

	/**
	 * Whether a document should ever surface in results for the current caller.
	 */
	private function is_visible( Document $document, bool $can_see_drafts ): bool {
		return ( 'publish' === $document->status() && ! $document->is_hidden() ) || $can_see_drafts;
	}

	/**
	 * Assemble a SearchHit from a matched document.
	 *
	 * @param list<string> $terms Normalized query terms (for snippet highlighting).
	 */
	private function build_hit( Document $document, array $terms, float $score ): SearchHit {
		$categories    = get_the_terms( $document->id(), Schema::CATEGORY_TAXONOMY );
		$category_name = is_array( $categories ) && array() !== $categories ? (string) $categories[0]->name : '';
		$breadcrumb    = array_map(
			static fn ( Document $ancestor ): string => $ancestor->title(),
			$this->hierarchy->breadcrumb( $document->id() )
		);

		return new SearchHit(
			$document->id(),
			$document->title(),
			$this->urls->document_link( $document->id() ),
			$this->snippet( $document, $terms ),
			$score,
			$breadcrumb,
			$category_name,
			$document->reading_time(),
			$document->date_modified(),
			$document->version_group(),
			$document->difficulty()
		);
	}

	/**
	 * Build a safe, highlighted result snippet: the whole excerpt is escaped
	 * with `esc_html()` first, then literal `<mark>` tags (never user data)
	 * are inserted around matched terms — this never trusts unescaped text
	 * into the final HTML string.
	 *
	 * @param list<string> $terms Normalized query terms to highlight.
	 */
	private function snippet( Document $document, array $terms ): string {
		$source = '' !== $document->excerpt() ? $document->excerpt() : do_shortcode( $document->content() );
		$plain  = (string) preg_replace( '/\s+/', ' ', trim( wp_strip_all_tags( $source ) ) );

		if ( '' === $plain ) {
			return '';
		}

		$lower         = strtolower( $plain );
		$best_position = null;

		foreach ( $terms as $term ) {
			$position = strpos( $lower, $term );

			if ( false !== $position && ( null === $best_position || $position < $best_position ) ) {
				$best_position = $position;
			}
		}

		$window = 160;
		$start  = null !== $best_position ? max( 0, $best_position - 40 ) : 0;
		$text   = mb_substr( $plain, $start, $window );

		if ( $start > 0 ) {
			$text = '…' . $text;
		}

		if ( ( $start + $window ) < mb_strlen( $plain ) ) {
			$text .= '…';
		}

		$escaped = esc_html( $text );

		if ( (bool) $this->settings->get( 'search_highlighting', true ) ) {
			foreach ( $terms as $term ) {
				if ( '' === $term ) {
					continue;
				}

				$pattern = '/(' . preg_quote( esc_html( $term ), '/' ) . ')/iu';
				$escaped = (string) preg_replace( $pattern, '<mark>$1</mark>', $escaped );
			}
		}

		return $escaped;
	}
}
