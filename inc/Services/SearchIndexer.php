<?php
/**
 * Search indexer.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services;

use KMD\DocsPro\Database\Schema;
use KMD\DocsPro\Integrations\Elementor\ElementorContentResolver;
use KMD\DocsPro\Models\Document;
use KMD\DocsPro\Repositories\DocumentRepository;
use KMD\DocsPro\Repositories\SearchIndexRepository;
use WP_Post;
use WP_Query;

/**
 * Builds and maintains the inverted index in `{prefix}kmd_docs_search_index`
 * (DATABASE.md, ROADMAP.md M4): tokenizes every indexed field of a document
 * into normalized terms, each written as its own weighted row so a query
 * resolves via an indexed `term IN (...)` scan rather than a `LIKE` table
 * scan.
 *
 * Field weights implement the ranking requirement directly at index time
 * (title highest, then heading, then keyword, then excerpt, then body) —
 * {@see SearchService} only has to `SUM(weight)` per matched document, no
 * per-query weighting logic duplicated on the read side.
 */
final class SearchIndexer {

	/**
	 * Field weight table (write-time ranking input; read-time scoring is a
	 * plain `SUM(weight)` over matched rows — see {@see SearchIndexRepository::score_documents()}).
	 * Order mirrors ROADMAP.md M4: title > heading > keyword > excerpt > body,
	 * with alias/category/tag/slug weighted in around that spine.
	 */
	private const FIELD_WEIGHTS = array(
		'title'    => 10,
		'alias'    => 9,
		'heading'  => 7,
		'keyword'  => 6,
		'excerpt'  => 4,
		'category' => 3,
		'tag'      => 3,
		'slug'     => 2,
		'body'     => 1,
	);

	/**
	 * Common English stopwords excluded from indexing to keep the index lean
	 * — a fixed list is a deliberate MVP scope choice (full multilingual
	 * stopword sets are future work, see KNOWN_LIMITATIONS.md).
	 *
	 * @var array<string, true>
	 */
	private const STOPWORDS = array(
		'a'    => true,
		'an'   => true,
		'and'  => true,
		'are'  => true,
		'as'   => true,
		'at'   => true,
		'be'   => true,
		'by'   => true,
		'for'  => true,
		'from' => true,
		'in'   => true,
		'is'   => true,
		'it'   => true,
		'of'   => true,
		'on'   => true,
		'or'   => true,
		'that' => true,
		'the'  => true,
		'this' => true,
		'to'   => true,
		'was'  => true,
		'were' => true,
		'with' => true,
	);

	private const DEFAULT_REINDEX_BATCH_SIZE = 100;

	private SearchIndexRepository $index;

	private DocumentRepository $documents;

	private HeadingProcessor $headings;

	private Options $options;

	private SettingsService $settings;

	private ElementorContentResolver $elementor;

	public function __construct(
		SearchIndexRepository $index,
		DocumentRepository $documents,
		HeadingProcessor $headings,
		Options $options,
		SettingsService $settings,
		ElementorContentResolver $elementor
	) {
		$this->index     = $index;
		$this->documents = $documents;
		$this->headings  = $headings;
		$this->options   = $options;
		$this->settings  = $settings;
		$this->elementor = $elementor;
	}

	/**
	 * Documents processed per page during a full reindex (Performance setting).
	 */
	private function batch_size(): int {
		return max( 50, min( 500, (int) $this->settings->get( 'reindex_batch_size', self::DEFAULT_REINDEX_BATCH_SIZE ) ) );
	}

	/**
	 * Incrementally (re)index a single document — the `save_post_kmd_doc` path.
	 */
	public function index_document( Document $document ): int {
		$rows = $this->build_rows( $document );

		/**
		 * Filters the term rows about to be written for a document, so an
		 * integration can add or remove indexed terms.
		 *
		 * @param list<array{term: string, field: string, weight: int, positions: list<int>}> $rows  Prepared rows.
		 * @param int                                                                          $doc_id Document ID.
		 */
		$rows = (array) apply_filters( 'kmd_docs_pro/search/index_document', $rows, $document->id() );

		$written = $this->index->replace_document( $document->id(), $rows );

		update_post_meta( $document->id(), SearchIndexRepository::META_INDEXED_AT, current_time( 'mysql', true ) );

		return $written;
	}

	/**
	 * Remove a document from the index (trash/delete path).
	 */
	public function delete_document( int $doc_id ): void {
		$this->index->delete_for_document( $doc_id );
	}

	/**
	 * Normalize free text into a deduplicated term list using the exact same
	 * tokenizer the index is built with — shared by {@see SearchService} so a
	 * query is normalized identically to how the terms it needs to match were
	 * indexed (no second, potentially-drifting normalization implementation).
	 *
	 * @return list<string>
	 */
	public function extract_terms( string $text ): array {
		return array_values( array_unique( array_column( $this->tokenize( $text ), 'term' ) ) );
	}

	/**
	 * Full reindex: every non-trashed `kmd_doc`, batched to bound memory.
	 * Synchronous — this is the immediate "Rebuild Search Index" Tools-page
	 * action, appropriate for the hundreds-of-documents scale where a single
	 * request finishes in a few seconds. Internally just drives
	 * {@see self::reindex_batch()} to completion in one request rather than
	 * across cron ticks; {@see \KMD\DocsPro\Services\Queue\QueueService}'s
	 * `search_reindex_batch` job type drives the exact same method across
	 * many short requests instead, for a 10k+ document corpus where one
	 * request rebuilding the whole index would risk a PHP timeout
	 * (KNOWN_LIMITATIONS.md).
	 *
	 * @return array{indexed: int, rows: int, duration: float}
	 */
	public function reindex_all(): array {
		$started    = microtime( true );
		$batch_size = $this->batch_size();
		$offset     = 0;
		$indexed    = 0;
		$rows       = 0;

		do {
			$result   = $this->reindex_batch( $offset, $batch_size );
			$offset   = $result['offset'];
			$indexed += $result['indexed'];
			$rows    += $result['rows'];
		} while ( ! $result['done'] );

		$duration = round( microtime( true ) - $started, 3 );

		// reindex_batch() already recorded stats with an unknown duration once `done` — overwrite with the real one.
		$this->record_reindex_meta( $duration );

		return array(
			'indexed'  => $indexed,
			'rows'     => $rows,
			'duration' => $duration,
		);
	}

	/**
	 * Reindex exactly one page of documents starting at `$offset`, truncating
	 * the index first when `$offset` is 0 (the start of a fresh run). This is
	 * the "partial rebuild"/"batch processing" primitive ROADMAP.md M9 asks
	 * for: {@see self::reindex_all()} drives it to completion in one request;
	 * the `search_reindex_batch` queue job type drives it one page per cron
	 * tick, self-chaining via the returned `offset` until `done` is true —
	 * never rebuilding the entire index in a single long-running request.
	 *
	 * @return array{indexed: int, rows: int, offset: int, total: int, done: bool}
	 */
	public function reindex_batch( int $offset, ?int $batch_size = null ): array {
		$batch_size = $batch_size ?? $this->batch_size();

		if ( 0 === $offset ) {
			$this->index->truncate();
		}

		$total = $this->count_eligible_documents();

		$query = new WP_Query(
			array(
				'post_type'              => Schema::POST_TYPE,
				'post_status'            => Schema::ELIGIBLE_DOCUMENT_STATUSES,
				'posts_per_page'         => $batch_size,
				'offset'                 => $offset,
				'orderby'                => 'ID',
				'order'                  => 'ASC',
				'no_found_rows'          => true,
				'update_post_meta_cache' => true,
				'update_post_term_cache' => true,
				'ignore_sticky_posts'    => true,
			)
		);

		$indexed = 0;
		$rows    = 0;

		foreach ( $query->posts as $post ) {
			if ( ! $post instanceof WP_Post ) {
				continue;
			}

			$document = $this->documents->find( $post->ID );

			if ( null === $document ) {
				continue;
			}

			$rows += $this->index_document( $document );
			++$indexed;
		}

		$returned   = count( $query->posts );
		$new_offset = $offset + $returned;
		$done       = $returned < $batch_size || $new_offset >= $total;

		if ( $done ) {
			$this->record_reindex_meta();
		}

		return array(
			'indexed' => $indexed,
			'rows'    => $rows,
			'offset'  => $new_offset,
			'total'   => $total,
			'done'    => $done,
		);
	}

	/**
	 * Total documents a reindex would cover, across every status a reindex
	 * processes — used to report progress and to know when a batched run is
	 * finished.
	 */
	private function count_eligible_documents(): int {
		$counts = wp_count_posts( Schema::POST_TYPE );
		$total  = 0;

		foreach ( Schema::ELIGIBLE_DOCUMENT_STATUSES as $status ) {
			$total += (int) ( $counts->{$status} ?? 0 );
		}

		return $total;
	}

	/**
	 * Persist reindex statistics and fire the completion hook — called once,
	 * whether the run just finished in one synchronous request
	 * ({@see self::reindex_all()}) or across many queued batches.
	 *
	 * @param float|null $duration Wall-clock seconds, when known (a
	 *                             synchronous run); null keeps whatever
	 *                             duration was last recorded, since a queued,
	 *                             cron-driven run has no single meaningful
	 *                             wall-clock time to report.
	 */
	private function record_reindex_meta( ?float $duration = null ): void {
		$indexed  = $this->index->indexed_document_count();
		$rows     = $this->index->row_count();
		$previous = $this->options->get( 'search_index_meta', array() );

		if ( null === $duration ) {
			$duration = is_array( $previous ) ? (float) ( $previous['duration_seconds'] ?? 0.0 ) : 0.0;
		}

		$this->options->set(
			'search_index_meta',
			array(
				'last_reindexed_at' => gmdate( 'c' ),
				'indexed_documents' => $indexed,
				'indexed_rows'      => $rows,
				'duration_seconds'  => $duration,
			)
		);

		/**
		 * Fires after a full reindex completes (whether run synchronously or
		 * as the final batch of a queued, cron-driven reindex).
		 *
		 * @param int   $indexed  Total documents in the index after this run.
		 * @param int   $rows     Total term rows in the index after this run.
		 * @param float $duration Wall-clock seconds — only meaningful for a
		 *                        synchronous run; a queued run leaves this at
		 *                        its last synchronous value, since wall-clock
		 *                        time spread across cron ticks isn't a
		 *                        meaningful single duration.
		 */
		do_action( 'kmd_docs_pro/search/reindexed', $indexed, $rows, $duration );
	}

	/**
	 * Build every weighted term row for one document.
	 *
	 * @return list<array{term: string, field: string, weight: int, positions: list<int>}>
	 */
	private function build_rows( Document $document ): array {
		$rows = array();

		// `do_shortcode()` alone never expands a dynamic Gutenberg block (no
		// `save()` markup is persisted for any M5 block — see D-026); a
		// block-authored document indexed without `do_blocks()` first would
		// silently index none of its block content. Computed once and reused
		// below (for both the excerpt and the heading/body rows) rather than
		// re-running the full block-render + shortcode pass twice per
		// document — a real cost when a document embeds dynamic blocks with
		// their own DB queries in `render_callback()`.
		//
		// Unlike a live single-document page render (where WordPress's own
		// query resolution already points global `$post` at the document
		// before `template_redirect` fires), indexing runs as a batch over
		// many documents with no per-document query — any core block reading
		// global `$post`/`get_the_ID()` (Post Title, Featured Image, embeds)
		// would otherwise see whatever `$post` was left over from a previous
		// iteration. `setup_postdata()`/`wp_reset_postdata()` bracket the
		// expansion so `do_blocks()` sees the right document.
		$post = get_post( $document->id() );

		if ( $post instanceof WP_Post ) {
			setup_postdata( $post );
		}

		// A document built with Elementor (M11.8) stores its real content as
		// `_elementor_data` postmeta, not `post_content` — `$elementor`
		// resolves that HTML first (same resolver `DocumentViewFactory` uses,
		// so indexed content always matches what a visitor actually sees),
		// falling back to the existing shortcode/block expansion unchanged
		// for every other document.
		$expanded = $this->elementor->content_html_for( $document ) ?? do_shortcode( do_blocks( $document->content() ) );

		wp_reset_postdata();

		$this->append_field_rows( $rows, 'title', $document->title() );
		$this->append_field_rows( $rows, 'alias', $document->aliases() );
		$this->append_field_rows( $rows, 'keyword', $document->keywords() );
		$this->append_field_rows( $rows, 'excerpt', $this->plain_excerpt( $document, $expanded ) );
		$this->append_field_rows( $rows, 'slug', str_replace( array( '-', '_' ), ' ', $document->slug() ) );

		foreach ( $this->term_names( $document->id(), Schema::CATEGORY_TAXONOMY ) as $name ) {
			$this->append_field_rows( $rows, 'category', $name );
		}

		foreach ( $this->term_names( $document->id(), Schema::TAG_TAXONOMY ) as $name ) {
			$this->append_field_rows( $rows, 'tag', $name );
		}

		foreach ( $this->headings->process( $expanded )['toc'] as $heading ) {
			$this->append_field_rows( $rows, 'heading', (string) $heading['text'] );
		}

		$this->append_field_rows( $rows, 'body', wp_strip_all_tags( $expanded ) );

		return $rows;
	}

	/**
	 * Tokenize one field's text and merge its rows into the accumulator,
	 * deduping same-term-same-field rows by summing their weight (a term
	 * appearing twice in the title still only produces one indexed row, with
	 * `positions` recording every occurrence).
	 *
	 * @param list<array{term: string, field: string, weight: int, positions: list<int>}> $rows Accumulator, by reference.
	 */
	private function append_field_rows( array &$rows, string $field, string $text ): void {
		$weight = self::FIELD_WEIGHTS[ $field ] ?? 1;
		$seen   = array();

		foreach ( $this->tokenize( $text ) as $token ) {
			$term = $token['term'];

			if ( isset( $seen[ $term ] ) ) {
				$rows[ $seen[ $term ] ]['positions'][] = $token['position'];
				continue;
			}

			$seen[ $term ] = count( $rows );
			$rows[]        = array(
				'term'      => $term,
				'field'     => $field,
				'weight'    => $weight,
				'positions' => array( $token['position'] ),
			);
		}
	}

	/**
	 * Normalize text into a stream of `{term, position}` tokens: lowercased,
	 * stripped of markup/punctuation, stopwords and sub-2-character noise
	 * removed, each term capped to the index column's practical length.
	 *
	 * @return list<array{term: string, position: int}>
	 */
	private function tokenize( string $text ): array {
		if ( '' === trim( $text ) ) {
			return array();
		}

		$normalized = strtolower( wp_strip_all_tags( $text ) );
		$normalized = (string) preg_replace( '/[^a-z0-9]+/u', ' ', $normalized );
		$words      = preg_split( '/\s+/', trim( $normalized ), -1, PREG_SPLIT_NO_EMPTY );

		if ( ! is_array( $words ) ) {
			return array();
		}

		$tokens = array();

		foreach ( $words as $position => $word ) {
			$word = substr( $word, 0, 40 );

			if ( strlen( $word ) < 2 || isset( self::STOPWORDS[ $word ] ) ) {
				continue;
			}

			$tokens[] = array(
				'term'     => $word,
				'position' => $position,
			);
		}

		return $tokens;
	}

	/**
	 * A document's excerpt, falling back to an auto-trimmed lead paragraph
	 * when the author never set one explicitly (mirrors what the reader UI
	 * shows, so the indexed excerpt matches what a searcher would see).
	 *
	 * @param string $expanded The document's content already run through
	 *                         `do_blocks()`/`do_shortcode()` by the caller —
	 *                         reused here instead of re-expanding it.
	 */
	private function plain_excerpt( Document $document, string $expanded ): string {
		if ( '' !== $document->excerpt() ) {
			return $document->excerpt();
		}

		return wp_trim_words( wp_strip_all_tags( $expanded ), 30 );
	}

	/**
	 * Assigned taxonomy term names for a document.
	 *
	 * @return list<string>
	 */
	private function term_names( int $doc_id, string $taxonomy ): array {
		$terms = get_the_terms( $doc_id, $taxonomy );

		if ( ! is_array( $terms ) ) {
			return array();
		}

		return array_values( array_map( static fn ( $term ): string => (string) $term->name, $terms ) );
	}
}
