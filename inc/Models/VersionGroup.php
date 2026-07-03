<?php
/**
 * Documentation version-group entity.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Models;

/**
 * Immutable value object representing a single row in
 * `{prefix}kmd_docs_version_groups` (ROADMAP.md M8) — a named documentation
 * stream (e.g. "v1.0", "v2.0", "beta") that a {@see Document}'s existing
 * `version_group()` meta value refers to by {@see self::slug()}.
 *
 * Distinct from {@see DocVersion}, which is an immutable per-document
 * content snapshot ("revision history" for one document) — a VersionGroup
 * is a named collection of many documents ("a whole edition of the docs").
 */
final class VersionGroup {

	private int $id;

	private string $slug;

	private string $label;

	private string $status;

	private bool $is_default;

	private int $sort_order;

	private string $created_at;

	private string $updated_at;

	public function __construct(
		int $id,
		string $slug,
		string $label,
		string $status,
		bool $is_default,
		int $sort_order,
		string $created_at,
		string $updated_at
	) {
		$this->id         = $id;
		$this->slug       = $slug;
		$this->label      = $label;
		$this->status     = $status;
		$this->is_default = $is_default;
		$this->sort_order = $sort_order;
		$this->created_at = $created_at;
		$this->updated_at = $updated_at;
	}

	public function id(): int {
		return $this->id;
	}

	public function slug(): string {
		return $this->slug;
	}

	public function label(): string {
		return $this->label;
	}

	public function status(): string {
		return $this->status;
	}

	public function is_default(): bool {
		return $this->is_default;
	}

	public function is_archived(): bool {
		return 'archived' === $this->status;
	}

	public function sort_order(): int {
		return $this->sort_order;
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
			'id'         => $this->id,
			'slug'       => $this->slug,
			'label'      => $this->label,
			'status'     => $this->status,
			'is_default' => $this->is_default,
			'sort_order' => $this->sort_order,
			'created_at' => $this->created_at,
			'updated_at' => $this->updated_at,
		);
	}
}
