<?php
/**
 * Document entity.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Models;

/**
 * Immutable value object representing a single `kmd_doc` document.
 *
 * Built by {@see \KMD\DocsPro\Repositories\DocumentRepository} from a
 * `WP_Post` plus its taxonomy terms and post meta — nothing in this class
 * touches the database directly (ARCHITECTURE.md §6: models are typed value
 * objects, repositories own persistence).
 */
final class Document {

	private int $id;

	private string $title;

	private string $slug;

	private string $excerpt;

	private string $content;

	private string $status;

	private int $parent_id;

	private int $sort_order;

	private int $author_id;

	private string $date_created;

	private string $date_modified;

	/**
	 * @var list<int>
	 */
	private array $category_ids;

	/**
	 * @var list<int>
	 */
	private array $tag_ids;

	private string $icon;

	private bool $featured;

	private int $reading_time;

	private string $difficulty;

	private string $last_reviewed;

	/**
	 * @var list<int>
	 */
	private array $related_documents;

	private string $version_group;

	private bool $hidden;

	private string $keywords;

	private string $aliases;

	/**
	 * @param list<int> $category_ids      Category term IDs.
	 * @param list<int> $tag_ids           Tag term IDs.
	 * @param list<int> $related_documents Related document post IDs.
	 */
	public function __construct(
		int $id,
		string $title,
		string $slug,
		string $excerpt,
		string $content,
		string $status,
		int $parent_id,
		int $sort_order,
		int $author_id,
		string $date_created,
		string $date_modified,
		array $category_ids,
		array $tag_ids,
		string $icon,
		bool $featured,
		int $reading_time,
		string $difficulty,
		string $last_reviewed,
		array $related_documents,
		string $version_group,
		bool $hidden,
		string $keywords = '',
		string $aliases = ''
	) {
		$this->id                = $id;
		$this->title             = $title;
		$this->slug              = $slug;
		$this->excerpt           = $excerpt;
		$this->content           = $content;
		$this->status            = $status;
		$this->parent_id         = $parent_id;
		$this->sort_order        = $sort_order;
		$this->author_id         = $author_id;
		$this->date_created      = $date_created;
		$this->date_modified     = $date_modified;
		$this->category_ids      = array_values( $category_ids );
		$this->tag_ids           = array_values( $tag_ids );
		$this->icon              = $icon;
		$this->featured          = $featured;
		$this->reading_time      = $reading_time;
		$this->difficulty        = $difficulty;
		$this->last_reviewed     = $last_reviewed;
		$this->related_documents = array_values( $related_documents );
		$this->version_group     = $version_group;
		$this->hidden            = $hidden;
		$this->keywords          = $keywords;
		$this->aliases           = $aliases;
	}

	public function id(): int {
		return $this->id;
	}

	public function title(): string {
		return $this->title;
	}

	public function slug(): string {
		return $this->slug;
	}

	public function excerpt(): string {
		return $this->excerpt;
	}

	public function content(): string {
		return $this->content;
	}

	public function status(): string {
		return $this->status;
	}

	public function parent_id(): int {
		return $this->parent_id;
	}

	public function sort_order(): int {
		return $this->sort_order;
	}

	public function author_id(): int {
		return $this->author_id;
	}

	public function date_created(): string {
		return $this->date_created;
	}

	public function date_modified(): string {
		return $this->date_modified;
	}

	/**
	 * @return list<int>
	 */
	public function category_ids(): array {
		return $this->category_ids;
	}

	/**
	 * @return list<int>
	 */
	public function tag_ids(): array {
		return $this->tag_ids;
	}

	public function icon(): string {
		return $this->icon;
	}

	public function is_featured(): bool {
		return $this->featured;
	}

	public function reading_time(): int {
		return $this->reading_time;
	}

	public function difficulty(): string {
		return $this->difficulty;
	}

	public function last_reviewed(): string {
		return $this->last_reviewed;
	}

	/**
	 * @return list<int>
	 */
	public function related_documents(): array {
		return $this->related_documents;
	}

	public function version_group(): string {
		return $this->version_group;
	}

	public function is_hidden(): bool {
		return $this->hidden;
	}

	/**
	 * Comma-separated free-text search terms an editor supplies to widen recall
	 * (e.g. "auth, login, sso" on an "Authentication" document) — indexed at a
	 * high weight by {@see \KMD\DocsPro\Services\SearchIndexer} but never
	 * displayed in the reader UI.
	 */
	public function keywords(): string {
		return $this->keywords;
	}

	/**
	 * Comma-separated alternate titles a document might be searched for (e.g.
	 * "SSO" as an alias of "Single Sign-On") — same indexing treatment as
	 * {@see self::keywords()}.
	 */
	public function aliases(): string {
		return $this->aliases;
	}

	/**
	 * Whether this document has no parent (a top-level section).
	 */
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
			'id'                => $this->id,
			'title'             => $this->title,
			'slug'              => $this->slug,
			'excerpt'           => $this->excerpt,
			'content'           => $this->content,
			'status'            => $this->status,
			'parent'            => $this->parent_id,
			'order'             => $this->sort_order,
			'author'            => $this->author_id,
			'date_created'      => $this->date_created,
			'date_modified'     => $this->date_modified,
			'category'          => $this->category_ids,
			'tags'              => $this->tag_ids,
			'icon'              => $this->icon,
			'featured'          => $this->featured,
			'reading_time'      => $this->reading_time,
			'difficulty'        => $this->difficulty,
			'last_reviewed'     => $this->last_reviewed,
			'related_documents' => $this->related_documents,
			'version_group'     => $this->version_group,
			'hidden'            => $this->hidden,
			'keywords'          => $this->keywords,
			'aliases'           => $this->aliases,
		);
	}
}
