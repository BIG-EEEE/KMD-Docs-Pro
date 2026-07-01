<?php
/**
 * Document version snapshot entity.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Models;

/**
 * Immutable value object representing a single row in
 * `{prefix}kmd_docs_versions` (see DATABASE.md).
 *
 * Built by {@see \KMD\DocsPro\Repositories\DocVersionRepository}. This is the
 * M2 "version-ready" foundation consumed by
 * {@see \KMD\DocsPro\Services\VersionManager}; restore/diff UI is a later
 * milestone (ROADMAP.md M7).
 */
final class DocVersion {

	private int $id;

	private int $doc_id;

	private string $label;

	private string $content;

	/**
	 * @var array<string, mixed>
	 */
	private array $meta;

	private int $created_by;

	private string $created_at;

	/**
	 * @param array<string, mixed> $meta Snapshotted metadata at the time of capture.
	 */
	public function __construct(
		int $id,
		int $doc_id,
		string $label,
		string $content,
		array $meta,
		int $created_by,
		string $created_at
	) {
		$this->id         = $id;
		$this->doc_id     = $doc_id;
		$this->label      = $label;
		$this->content    = $content;
		$this->meta       = $meta;
		$this->created_by = $created_by;
		$this->created_at = $created_at;
	}

	public function id(): int {
		return $this->id;
	}

	public function doc_id(): int {
		return $this->doc_id;
	}

	public function label(): string {
		return $this->label;
	}

	public function content(): string {
		return $this->content;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function meta(): array {
		return $this->meta;
	}

	public function created_by(): int {
		return $this->created_by;
	}

	public function created_at(): string {
		return $this->created_at;
	}

	/**
	 * Plain-array representation for REST responses / logging.
	 *
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		return array(
			'id'         => $this->id,
			'doc_id'     => $this->doc_id,
			'label'      => $this->label,
			'content'    => $this->content,
			'meta'       => $this->meta,
			'created_by' => $this->created_by,
			'created_at' => $this->created_at,
		);
	}
}
