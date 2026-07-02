<?php
/**
 * Search result entity.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Models;

/**
 * Immutable value object for a single ranked search result, assembled by
 * {@see \KMD\DocsPro\Services\SearchService} from a {@see Document} plus its
 * computed score and highlighted snippet. Never touches the database itself
 * (ARCHITECTURE.md §6: models are typed value objects).
 */
final class SearchHit {

	private int $doc_id;

	private string $title;

	private string $url;

	/**
	 * Pre-escaped HTML: plain text run through `esc_html()` with `<mark>`
	 * tags wrapped around matched terms — safe to output verbatim.
	 */
	private string $snippet_html;

	private float $score;

	/**
	 * @var list<string>
	 */
	private array $breadcrumb;

	private string $category;

	private int $reading_time;

	private string $date_modified;

	private string $version_group;

	private string $difficulty;

	/**
	 * @param list<string> $breadcrumb Ancestor titles, root first (excludes the document itself).
	 */
	public function __construct(
		int $doc_id,
		string $title,
		string $url,
		string $snippet_html,
		float $score,
		array $breadcrumb,
		string $category,
		int $reading_time,
		string $date_modified,
		string $version_group,
		string $difficulty
	) {
		$this->doc_id        = $doc_id;
		$this->title         = $title;
		$this->url           = $url;
		$this->snippet_html  = $snippet_html;
		$this->score         = $score;
		$this->breadcrumb    = array_values( $breadcrumb );
		$this->category      = $category;
		$this->reading_time  = $reading_time;
		$this->date_modified = $date_modified;
		$this->version_group = $version_group;
		$this->difficulty    = $difficulty;
	}

	public function doc_id(): int {
		return $this->doc_id;
	}

	public function title(): string {
		return $this->title;
	}

	public function url(): string {
		return $this->url;
	}

	public function snippet_html(): string {
		return $this->snippet_html;
	}

	public function score(): float {
		return $this->score;
	}

	/**
	 * Return a copy of this hit with a different score (used by the
	 * `kmd_docs_pro/search/rank` filter, which adjusts score post-hoc without
	 * needing to rebuild the rest of the hit).
	 */
	public function with_score( float $score ): self {
		return new self(
			$this->doc_id,
			$this->title,
			$this->url,
			$this->snippet_html,
			$score,
			$this->breadcrumb,
			$this->category,
			$this->reading_time,
			$this->date_modified,
			$this->version_group,
			$this->difficulty
		);
	}

	/**
	 * @return list<string>
	 */
	public function breadcrumb(): array {
		return $this->breadcrumb;
	}

	public function category(): string {
		return $this->category;
	}

	public function reading_time(): int {
		return $this->reading_time;
	}

	public function date_modified(): string {
		return $this->date_modified;
	}

	public function version_group(): string {
		return $this->version_group;
	}

	public function difficulty(): string {
		return $this->difficulty;
	}

	/**
	 * Plain-array representation for REST responses.
	 *
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		return array(
			'id'            => $this->doc_id,
			'title'         => $this->title,
			'url'           => $this->url,
			'snippet'       => $this->snippet_html,
			'score'         => $this->score,
			'breadcrumb'    => $this->breadcrumb,
			'category'      => $this->category,
			'reading_time'  => $this->reading_time,
			'date_modified' => $this->date_modified,
			'version_group' => $this->version_group,
			'difficulty'    => $this->difficulty,
		);
	}
}
