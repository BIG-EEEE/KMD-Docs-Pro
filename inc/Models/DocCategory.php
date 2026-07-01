<?php
/**
 * Document category entity.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Models;

/**
 * Immutable value object representing a single `kmd_doc_category` term.
 *
 * Built by {@see \KMD\DocsPro\Repositories\CategoryRepository} from a
 * `WP_Term` — this class never touches the taxonomy API directly.
 */
final class DocCategory {

	private int $id;

	private string $name;

	private string $slug;

	private string $description;

	private int $parent_id;

	private int $count;

	public function __construct(
		int $id,
		string $name,
		string $slug,
		string $description,
		int $parent_id,
		int $count
	) {
		$this->id          = $id;
		$this->name        = $name;
		$this->slug        = $slug;
		$this->description = $description;
		$this->parent_id   = $parent_id;
		$this->count       = $count;
	}

	public function id(): int {
		return $this->id;
	}

	public function name(): string {
		return $this->name;
	}

	public function slug(): string {
		return $this->slug;
	}

	public function description(): string {
		return $this->description;
	}

	public function parent_id(): int {
		return $this->parent_id;
	}

	public function count(): int {
		return $this->count;
	}

	public function is_top_level(): bool {
		return 0 === $this->parent_id;
	}

	/**
	 * Plain-array representation for REST responses / caching.
	 *
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		return array(
			'id'          => $this->id,
			'name'        => $this->name,
			'slug'        => $this->slug,
			'description' => $this->description,
			'parent'      => $this->parent_id,
			'count'       => $this->count,
		);
	}
}
