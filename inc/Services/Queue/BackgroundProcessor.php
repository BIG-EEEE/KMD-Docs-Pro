<?php
/**
 * Background job processor.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services\Queue;

use KMD\DocsPro\Interfaces\LoggerInterface;
use KMD\DocsPro\Repositories\JobRepository;
use KMD\DocsPro\Services\Options;
use Throwable;

/**
 * The WP-Cron-side consumer of the job queue (ROADMAP.md M9 "Background
 * Processing Engine") — claims a due batch of queued jobs, runs each through
 * its registered handler, and records the outcome: success (optionally
 * chaining one more job of the same type, for a long operation processed in
 * pages across many cron ticks — see {@see JobHandlerRegistry}'s docblock),
 * or failure with exponential backoff up to the job's own `max_attempts`
 * before it is marked permanently failed.
 *
 * Bound to a recurring cron event by
 * {@see \KMD\DocsPro\Core\Providers\QueueProvider} — nothing else calls
 * {@see self::process_batch()} directly.
 */
final class BackgroundProcessor {

	private const DEFAULT_BATCH_SIZE = 20;

	private JobRepository $jobs;

	private JobHandlerRegistry $handlers;

	private QueueService $queue;

	private Options $options;

	private LoggerInterface $logger;

	public function __construct(
		JobRepository $jobs,
		JobHandlerRegistry $handlers,
		QueueService $queue,
		Options $options,
		LoggerInterface $logger
	) {
		$this->jobs     = $jobs;
		$this->handlers = $handlers;
		$this->queue    = $queue;
		$this->options  = $options;
		$this->logger   = $logger;
	}

	/**
	 * Claim and run one batch of due jobs.
	 *
	 * @internal Cron callback.
	 */
	public function process_batch(): void {
		$batch = $this->jobs->claim_batch( $this->batch_size() );

		foreach ( $batch as $job ) {
			try {
				$outcome = $this->handlers->run( $job->type(), $job->payload() );
			} catch ( Throwable $e ) {
				$this->fail( $job->id(), $job->attempts(), $job->type(), $e->getMessage() );

				continue;
			}

			$done         = ! isset( $outcome['done'] ) || (bool) $outcome['done'];
			$progress     = (int) ( $outcome['progress'] ?? 100 );
			$result       = is_array( $outcome['result'] ?? null ) ? $outcome['result'] : array();
			$next_payload = $outcome['next_payload'] ?? null;

			if ( ! $done && is_array( $next_payload ) ) {
				$this->queue->dispatch( $job->type(), $next_payload );
			}

			$this->jobs->mark_completed( $job->id(), $result, $progress );

			/**
			 * Fires after a job finishes successfully (including a job that
			 * chained a continuation job for the next batch).
			 *
			 * @param int    $id   Job ID.
			 * @param string $type Job type.
			 */
			do_action( 'kmd_docs_pro/queue/job_completed', $job->id(), $job->type() );
		}
	}

	private function fail( int $id, int $attempts, string $type, string $message ): void {
		$backoff = min( 600, 30 * ( 2 ** $attempts ) );

		$this->jobs->mark_failed( $id, $message, $backoff );

		$this->logger->warning(
			'Job {id} ({type}) failed: {message}',
			array(
				'id'      => $id,
				'type'    => $type,
				'message' => $message,
			)
		);

		/**
		 * Fires after a job attempt fails (whether re-queued for retry or
		 * permanently failed).
		 *
		 * @param int    $id      Job ID.
		 * @param string $type    Job type.
		 * @param string $message Error message.
		 */
		do_action( 'kmd_docs_pro/queue/job_failed', $id, $type, $message );
	}

	private function batch_size(): int {
		$stored = $this->options->get( 'settings', array() );
		$stored = is_array( $stored ) ? $stored : array();

		return max( 5, min( 100, (int) ( $stored['background_processing_batch_size'] ?? self::DEFAULT_BATCH_SIZE ) ) );
	}
}
