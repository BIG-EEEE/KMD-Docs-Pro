<?php
/**
 * Queued job entity.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Models;

/**
 * Immutable value object representing a single row in `{prefix}kmd_docs_jobs`
 * (ROADMAP.md M9) — one unit of deferred work processed by
 * {@see \KMD\DocsPro\Services\Queue\BackgroundProcessor} on a WP-Cron tick.
 *
 * `payload`/`result` are already-decoded arrays by the time this object
 * exists — {@see \KMD\DocsPro\Repositories\JobRepository} owns the JSON
 * encode/decode at the storage boundary, matching how
 * {@see \KMD\DocsPro\Repositories\DocVersionRepository} treats its own
 * JSON `meta` column.
 */
final class Job {

	private int $id;

	private string $type;

	private string $status;

	/** @var array<string, mixed> */
	private array $payload;

	/** @var array<string, mixed> */
	private array $result;

	private int $progress;

	private int $attempts;

	private int $max_attempts;

	private string $error;

	private string $run_after;

	private string $created_at;

	private string $updated_at;

	/**
	 * @param array<string, mixed> $payload Job-type-specific input, opaque outside its registered handler.
	 * @param array<string, mixed> $result  Job-type-specific output, opaque outside its registered handler.
	 */
	public function __construct(
		int $id,
		string $type,
		string $status,
		array $payload,
		array $result,
		int $progress,
		int $attempts,
		int $max_attempts,
		string $error,
		string $run_after,
		string $created_at,
		string $updated_at
	) {
		$this->id          = $id;
		$this->type        = $type;
		$this->status      = $status;
		$this->payload     = $payload;
		$this->result      = $result;
		$this->progress    = $progress;
		$this->attempts    = $attempts;
		$this->max_attempts = $max_attempts;
		$this->error       = $error;
		$this->run_after   = $run_after;
		$this->created_at  = $created_at;
		$this->updated_at  = $updated_at;
	}

	public function id(): int {
		return $this->id;
	}

	public function type(): string {
		return $this->type;
	}

	public function status(): string {
		return $this->status;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function payload(): array {
		return $this->payload;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function result(): array {
		return $this->result;
	}

	public function progress(): int {
		return $this->progress;
	}

	public function attempts(): int {
		return $this->attempts;
	}

	public function max_attempts(): int {
		return $this->max_attempts;
	}

	public function error(): string {
		return $this->error;
	}

	public function run_after(): string {
		return $this->run_after;
	}

	public function created_at(): string {
		return $this->created_at;
	}

	public function updated_at(): string {
		return $this->updated_at;
	}

	public function is_terminal(): bool {
		return in_array( $this->status, array( 'completed', 'failed', 'cancelled' ), true );
	}

	/**
	 * Plain-array representation for the admin Job Queue table / logging.
	 *
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		return array(
			'id'           => $this->id,
			'type'         => $this->type,
			'status'       => $this->status,
			'payload'      => $this->payload,
			'result'       => $this->result,
			'progress'     => $this->progress,
			'attempts'     => $this->attempts,
			'max_attempts' => $this->max_attempts,
			'error'        => $this->error,
			'run_after'    => $this->run_after,
			'created_at'   => $this->created_at,
			'updated_at'   => $this->updated_at,
		);
	}
}
