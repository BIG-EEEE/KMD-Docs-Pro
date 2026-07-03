<?php
/**
 * Search maintenance service.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services;

use KMD\DocsPro\Database\Schema;
use KMD\DocsPro\Repositories\SearchIndexRepository;
use KMD\DocsPro\Services\Queue\QueueService;

/**
 * Search index health (ROADMAP.md M9 "stale index detection", "automatic
 * repair", "index statistics"): finds documents whose indexed rows are
 * older than their current content and queues a targeted re-index for
 * exactly those documents — never a full {@see SearchIndexer::reindex_all()}
 * just to fix a handful of drifted entries.
 */
final class SearchMaintenanceService {

	/**
	 * Every post status a reindex covers — must mirror
	 * {@see SearchIndexer::reindex_batch()}'s own query so "stale" and
	 * "indexed" agree on what's in scope.
	 *
	 * @var list<string>
	 */
	private const ELIGIBLE_STATUSES = array( 'publish', 'draft', 'pending', 'private', 'future' );

	/**
	 * How many stale documents one {@see self::repair()} call queues at
	 * once — bounded so a site with a large, freshly-imported drift doesn't
	 * flood the queue in a single request.
	 */
	private const REPAIR_BATCH_LIMIT = 200;

	private SearchIndexRepository $index;

	private QueueService $queue;

	public function __construct( SearchIndexRepository $index, QueueService $queue ) {
		$this->index = $index;
		$this->queue = $queue;
	}

	/**
	 * Document IDs whose indexed content is out of date.
	 *
	 * @return list<int>
	 */
	public function find_stale( int $limit = 200 ): array {
		return $this->index->stale_document_ids( Schema::POST_TYPE, self::ELIGIBLE_STATUSES, $limit );
	}

	/**
	 * Document IDs with indexed rows but no corresponding post.
	 *
	 * @return list<int>
	 */
	public function find_orphaned( int $limit = 500 ): array {
		return $this->index->orphaned_doc_ids( $limit );
	}

	/**
	 * Queue a targeted re-index job for every currently stale document.
	 *
	 * @return array{queued: int}
	 */
	public function repair(): array {
		$stale = $this->find_stale( self::REPAIR_BATCH_LIMIT );

		foreach ( $stale as $doc_id ) {
			$this->queue->dispatch( 'search_index_document', array( 'doc_id' => $doc_id ) );
		}

		return array( 'queued' => count( $stale ) );
	}

	/**
	 * Index health snapshot for the System Health dashboard.
	 *
	 * @return array{indexed_documents: int, indexed_rows: int, stale_count: int, orphaned_count: int, pending_queue_count: int}
	 */
	public function stats(): array {
		return array(
			'indexed_documents'   => $this->index->indexed_document_count(),
			'indexed_rows'        => $this->index->row_count(),
			'stale_count'         => count( $this->find_stale( 500 ) ),
			'orphaned_count'      => count( $this->find_orphaned( 500 ) ),
			'pending_queue_count' => $this->queue->pending_count( 'search_index_document' ) + $this->queue->pending_count( 'search_reindex_batch' ),
		);
	}
}
