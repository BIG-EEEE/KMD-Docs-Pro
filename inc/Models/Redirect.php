<?php
/**
 * Redirect entity.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Models;

/**
 * Immutable value object representing a single row in
 * `{prefix}kmd_docs_redirects` (ROADMAP.md M8) — a source path that should
 * 301/302 to either a `kmd_doc` post (by ID, so it keeps resolving correctly
 * even if that document's slug changes again later) or an arbitrary URL.
 */
final class Redirect {

	private int $id;

	private string $source_path;

	private string $target_type;

	private string $target_value;

	private int $status_code;

	private int $hit_count;

	private string $created_at;

	private string $updated_at;

	public function __construct(
		int $id,
		string $source_path,
		string $target_type,
		string $target_value,
		int $status_code,
		int $hit_count,
		string $created_at,
		string $updated_at
	) {
		$this->id           = $id;
		$this->source_path  = $source_path;
		$this->target_type  = $target_type;
		$this->target_value = $target_value;
		$this->status_code  = $status_code;
		$this->hit_count    = $hit_count;
		$this->created_at   = $created_at;
		$this->updated_at   = $updated_at;
	}

	public function id(): int {
		return $this->id;
	}

	public function source_path(): string {
		return $this->source_path;
	}

	public function target_type(): string {
		return $this->target_type;
	}

	public function target_value(): string {
		return $this->target_value;
	}

	public function status_code(): int {
		return $this->status_code;
	}

	public function hit_count(): int {
		return $this->hit_count;
	}

	public function created_at(): string {
		return $this->created_at;
	}

	public function updated_at(): string {
		return $this->updated_at;
	}

	/**
	 * Plain-array representation for REST responses / admin UI / logging.
	 *
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		return array(
			'id'           => $this->id,
			'source_path'  => $this->source_path,
			'target_type'  => $this->target_type,
			'target_value' => $this->target_value,
			'status_code'  => $this->status_code,
			'hit_count'    => $this->hit_count,
			'created_at'   => $this->created_at,
			'updated_at'   => $this->updated_at,
		);
	}
}
