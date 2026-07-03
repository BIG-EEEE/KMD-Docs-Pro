<?php
/**
 * Search index repository.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Repositories;

use KMD\DocsPro\Database\Schema;
use wpdb;

/**
 * All persistence for `{prefix}kmd_docs_search_index` (DATABASE.md) — the
 * inverted index {@see \KMD\DocsPro\Services\SearchIndexer} writes to and
 * {@see \KMD\DocsPro\Services\SearchService} reads from. Every query uses
 * `$wpdb->prepare()` (CODING_STANDARDS.md: "No SQL outside repositories"),
 * matching {@see DocVersionRepository}'s pattern for the plugin's other
 * custom table.
 *
 * One row per (document, term, field) — not one row per document — so a
 * multi-term query resolves to a single indexed `WHERE term IN (...)` scan
 * plus a `GROUP BY doc_id` aggregation instead of a `LIKE '%term%'` table
 * scan (ROADMAP.md M4: "Avoid relying on WP_Query LIKE searches").
 */
final class SearchIndexRepository {

	/**
	 * Internal-only post meta recording when a document was last indexed
	 * (not part of the public `Document` schema) — the single source of
	 * truth for this key, shared by {@see \KMD\DocsPro\Services\SearchIndexer::index_document()}
	 * (writer) and {@see self::stale_document_ids()} (reader), so the two
	 * never drift out of sync on the literal meta key string.
	 */
	public const META_INDEXED_AT = '_kmd_search_indexed_at';

	private wpdb $wpdb;

	public function __construct( wpdb $wpdb ) {
		$this->wpdb = $wpdb;
	}

	/**
	 * Replace every indexed row for one document (delete-then-insert keeps a
	 * single write path for both the incremental and full-reindex cases).
	 *
	 * @param list<array{term: string, field: string, weight: int, positions: list<int>}> $rows Rows to insert.
	 */
	public function replace_document( int $doc_id, array $rows ): int {
		$this->delete_for_document( $doc_id );

		return $this->insert_rows( $doc_id, $rows );
	}

	/**
	 * Delete every indexed row for one document (stale-entry removal on
	 * trash/delete, or before a fresh incremental write).
	 */
	public function delete_for_document( int $doc_id ): void {
		$this->wpdb->delete(
			Schema::search_index_table( $this->wpdb->prefix ),
			array( 'doc_id' => $doc_id ),
			array( '%d' )
		);
	}

	/**
	 * Delete the whole index (used by a full reindex before rebuilding).
	 */
	public function truncate(): void {
		$wpdb  = $this->wpdb;
		$table = Schema::search_index_table( $wpdb->prefix );

		// @phpstan-ignore-next-line argument.type (prepare() only returns null for an empty $query, never for this literal).
		$wpdb->query( $wpdb->prepare( 'TRUNCATE TABLE %i', $table ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- %i is the identifier placeholder (WP 6.2+).
	}

	/**
	 * Batch-insert term rows for one document.
	 *
	 * @param list<array{term: string, field: string, weight: int, positions: list<int>}> $rows Rows to insert.
	 */
	private function insert_rows( int $doc_id, array $rows ): int {
		if ( array() === $rows ) {
			return 0;
		}

		$wpdb     = $this->wpdb;
		$table    = Schema::search_index_table( $wpdb->prefix );
		$inserted = 0;

		foreach ( $rows as $row ) {
			$encoded_positions = wp_json_encode( array_values( $row['positions'] ) );

			$result = $wpdb->insert(
				$table,
				array(
					'doc_id'    => $doc_id,
					'term'      => $row['term'],
					'field'     => $row['field'],
					'weight'    => $row['weight'],
					'positions' => false !== $encoded_positions ? $encoded_positions : '[]',
				),
				array( '%d', '%s', '%s', '%d', '%s' )
			);

			if ( false !== $result ) {
				++$inserted;
			}
		}

		return $inserted;
	}

	/**
	 * Aggregate weighted scores per document for a set of normalized terms.
	 *
	 * @param list<string> $terms  Normalized (lowercased) terms to match exactly.
	 * @param list<string> $fields Restrict matching to these `field` values (empty = all fields — used by
	 *                             {@see \KMD\DocsPro\Services\SearchService::suggestions()} to match titles/aliases only).
	 * @return array<int, float> `doc_id => score`, highest first.
	 */
	public function score_documents( array $terms, int $limit, array $fields = array() ): array {
		if ( array() === $terms ) {
			return array();
		}

		$wpdb  = $this->wpdb;
		$table = Schema::search_index_table( $wpdb->prefix );

		$term_placeholders = implode( ', ', array_fill( 0, count( $terms ), '%s' ) );
		$values            = array_merge( array( $table ), $terms );
		$field_clause      = '';

		if ( array() !== $fields ) {
			$field_clause = ' AND field IN (' . implode( ', ', array_fill( 0, count( $fields ), '%s' ) ) . ')';
			$values       = array_merge( $values, $fields );
		}

		$values[] = $limit;

		$sql = "SELECT doc_id, SUM(weight) AS score FROM %i WHERE term IN ({$term_placeholders}){$field_clause} GROUP BY doc_id ORDER BY score DESC LIMIT %d"; // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- $term_placeholders/$field_clause are runs of %s placeholders filled by the prepare() call below.

		$prepared = $wpdb->prepare( $sql, $values ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql is built entirely from literal SQL plus a run of %s/%i/%d placeholders (see the ignore two lines above); $values supplies exactly one value per placeholder.

		$rows = $wpdb->get_results( $prepared, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $prepared is the direct, unmodified result of $wpdb->prepare() one line above; phpcs cannot trace that through the intermediate variable.

		if ( ! is_array( $rows ) ) {
			return array();
		}

		$scores = array();

		foreach ( $rows as $row ) {
			$scores[ (int) ( $row['doc_id'] ?? 0 ) ] = (float) ( $row['score'] ?? 0 );
		}

		return $scores;
	}

	/**
	 * Distinct indexed terms for one document, optionally restricted to
	 * given `field` values — used by {@see \KMD\DocsPro\Services\RelatedContentService}
	 * to find other documents sharing the same indexed heading/keyword terms
	 * without re-tokenizing content a second time.
	 *
	 * @param list<string> $fields Restrict to these `field` values (empty = all fields).
	 * @return list<string>
	 */
	public function terms_for_document( int $doc_id, array $fields = array() ): array {
		$wpdb  = $this->wpdb;
		$table = Schema::search_index_table( $wpdb->prefix );

		if ( array() === $fields ) {
			$terms = $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT term FROM %i WHERE doc_id = %d', $table, $doc_id ) );

			return is_array( $terms ) ? array_values( array_map( 'strval', $terms ) ) : array();
		}

		$field_placeholders = implode( ', ', array_fill( 0, count( $fields ), '%s' ) );
		$values             = array_merge( array( $table, $doc_id ), $fields );

		$sql = "SELECT DISTINCT term FROM %i WHERE doc_id = %d AND field IN ({$field_placeholders})"; // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- $field_placeholders is a run of %s placeholders filled by the prepare() call below.

		$prepared = $wpdb->prepare( $sql, $values ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql is built entirely from literal SQL plus a run of %i/%d/%s placeholders (see the ignore line above); $values supplies exactly one value per placeholder.

		$terms = $wpdb->get_col( $prepared ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $prepared is the direct, unmodified result of $wpdb->prepare() one line above; phpcs cannot trace that through the intermediate variable.

		return is_array( $terms ) ? array_values( array_map( 'strval', $terms ) ) : array();
	}

	/**
	 * Distinct indexed terms starting with a prefix — the "partial matching"
	 * foundation (ROADMAP.md M4): a `LIKE 'prefix%'` scan against the indexed
	 * `term` column uses a left-anchored range scan (unlike a leading-wildcard
	 * `%term%` scan, which cannot use the index).
	 *
	 * @return list<string>
	 */
	public function terms_starting_with( string $prefix, int $limit ): array {
		if ( '' === $prefix ) {
			return array();
		}

		$wpdb  = $this->wpdb;
		$table = Schema::search_index_table( $wpdb->prefix );
		$like  = $wpdb->esc_like( $prefix ) . '%';

		$terms = $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT term FROM %i WHERE term LIKE %s LIMIT %d', $table, $like, $limit ) );

		return is_array( $terms ) ? array_values( array_map( 'strval', $terms ) ) : array();
	}

	/**
	 * Total number of distinct indexed documents.
	 */
	public function indexed_document_count(): int {
		$wpdb  = $this->wpdb;
		$table = Schema::search_index_table( $wpdb->prefix );

		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(DISTINCT doc_id) FROM %i', $table ) );
	}

	/**
	 * Total number of indexed term rows.
	 */
	public function row_count(): int {
		$wpdb  = $this->wpdb;
		$table = Schema::search_index_table( $wpdb->prefix );

		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $table ) );
	}

	/**
	 * Document IDs with indexed rows that no longer correspond to a real
	 * post — left behind when a document is deleted through a path that
	 * bypasses {@see \KMD\DocsPro\Services\SearchIndexer::delete_document()}
	 * (e.g. direct database manipulation, or a plugin conflict). A `LEFT
	 * JOIN` against `wp_posts` rather than one `get_post_type()` call per
	 * distinct indexed document ID keeps this a single query regardless of
	 * corpus size (ROADMAP.md M9 "orphan cleanup").
	 *
	 * @return list<int>
	 */
	public function orphaned_doc_ids( int $limit = 500 ): array {
		$wpdb  = $this->wpdb;
		$table = Schema::search_index_table( $wpdb->prefix );

		$ids = $wpdb->get_col(
			$wpdb->prepare(
				'SELECT DISTINCT si.doc_id FROM %i si LEFT JOIN %i p ON p.ID = si.doc_id WHERE p.ID IS NULL LIMIT %d',
				$table,
				$wpdb->posts,
				$limit
			)
		);

		return is_array( $ids ) ? array_values( array_map( 'intval', $ids ) ) : array();
	}

	/**
	 * Document IDs whose content has changed since they were last indexed —
	 * either never indexed at all, or whose `post_modified_gmt` is newer than
	 * the {@see self::META_INDEXED_AT} bookkeeping meta {@see \KMD\DocsPro\Services\SearchIndexer::index_document()}
	 * stamps on every successful index write. A single `LEFT JOIN` against
	 * `wp_postmeta` rather than one `get_post_meta()` call per document keeps
	 * this one query regardless of corpus size (ROADMAP.md M9 "stale index
	 * detection").
	 *
	 * @param list<string> $statuses Post statuses a reindex covers.
	 * @return list<int>
	 */
	public function stale_document_ids( string $post_type, array $statuses, int $limit = 200 ): array {
		$wpdb = $this->wpdb;

		$status_placeholders = implode( ', ', array_fill( 0, count( $statuses ), '%s' ) );
		$values              = array_merge( array( $wpdb->posts, $wpdb->postmeta, self::META_INDEXED_AT, $post_type ), $statuses, array( '', $limit ) );

		$sql = 'SELECT p.ID FROM %i p'
			. ' LEFT JOIN %i pm ON pm.post_id = p.ID AND pm.meta_key = %s'
			. " WHERE p.post_type = %s AND p.post_status IN ({$status_placeholders})" // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- $status_placeholders is a run of %s placeholders filled by the prepare() call below.
			. ' AND ( pm.meta_value IS NULL OR pm.meta_value = %s OR p.post_modified_gmt > pm.meta_value )'
			. ' ORDER BY p.ID ASC LIMIT %d';

		$prepared = $wpdb->prepare( $sql, $values ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql is built entirely from literal SQL plus a run of %i/%s/%d placeholders (see the ignore above); $values supplies exactly one value per placeholder.

		$ids = $wpdb->get_col( $prepared ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $prepared is the direct, unmodified result of $wpdb->prepare() one line above; phpcs cannot trace that through the intermediate variable.

		return is_array( $ids ) ? array_values( array_map( 'intval', $ids ) ) : array();
	}
}
