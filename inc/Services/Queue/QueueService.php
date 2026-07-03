<?php
/**
 * Queue service.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services\Queue;

use KMD\DocsPro\Models\Job;
use KMD\DocsPro\Repositories\JobRepository;

/**
 * Public API for enqueueing and managing background work (ROADMAP.md M9
 * "Background Processing Engine"). This is the only class the rest of the
 * plugin calls to dispatch a job — {@see BackgroundProcessor} is the
 * cron-side consumer nothing else needs to know about.
 *
 * Jobs are processed on the next {@see \KMD\DocsPro\Core\Providers\QueueProvider}
 * cron tick (roughly every minute — see that provider's custom cron
 * schedule), not immediately: this is a WP-Cron-backed queue, not a
 * real-time one, and a site with `DISABLE_WP_CRON` defined true and no
 * external system cron hitting `wp-cron.php` will only process jobs when a
 * visitor loads a page (WP-Cron's own trigger mechanism) — documented in
 * KNOWN_LIMITATIONS.md rather than solved by adding a dependency (e.g. Action
 * Scheduler) this milestone deliberately avoids (DEPENDENCIES.md: minimal
 * runtime deps).
 */
final class QueueService {

	private JobRepository $jobs;

	public function __construct( JobRepository $jobs ) {
		$this->jobs = $jobs;
	}

	/**
	 * Enqueue a job.
	 *
	 * @param array<string, mixed> $payload Job-type-specific input.
	 * @param array{delay_seconds?: int, max_attempts?: int} $opts Dispatch options.
	 */
	public function dispatch( string $type, array $payload = array(), array $opts = array() ): int {
		$delay        = max( 0, (int) ( $opts['delay_seconds'] ?? 0 ) );
		$max_attempts = max( 1, (int) ( $opts['max_attempts'] ?? 3 ) );
		$run_after    = gmdate( 'Y-m-d H:i:s', time() + $delay );

		$id = $this->jobs->create( $type, $payload, $run_after, $max_attempts );

		if ( $id > 0 ) {
			/**
			 * Fires after a job is enqueued.
			 *
			 * @param int    $id   Job ID.
			 * @param string $type Job type.
			 */
			do_action( 'kmd_docs_pro/queue/job_dispatched', $id, $type );
		}

		return $id;
	}

	public function status( int $id ): ?Job {
		return $this->jobs->find( $id );
	}

	/**
	 * Cancel a still-queued job (a no-op once it has started running).
	 */
	public function cancel( int $id ): bool {
		return $this->jobs->cancel( $id );
	}

	/**
	 * Re-queue a failed job for another attempt.
	 */
	public function retry( int $id ): bool {
		$retried = $this->jobs->retry( $id );

		if ( $retried ) {
			do_action( 'kmd_docs_pro/queue/job_dispatched', $id, '' );
		}

		return $retried;
	}

	/**
	 * @return array{items: list<Job>, total: int}
	 */
	public function list( int $per_page = 50, int $page = 1, string $status = '' ): array {
		return $this->jobs->all( $per_page, $page, $status );
	}

	/**
	 * @return array<string, int>
	 */
	public function counts(): array {
		return $this->jobs->counts_by_status();
	}

	public function pending_count( string $type = '' ): int {
		return $this->jobs->pending_count( $type );
	}

	/**
	 * Delete completed/cancelled jobs older than `$older_than_days`.
	 */
	public function purge_completed( int $older_than_days = 7 ): int {
		return $this->jobs->purge_completed( $older_than_days );
	}
}
