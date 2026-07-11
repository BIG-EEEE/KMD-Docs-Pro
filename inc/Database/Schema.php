<?php
/**
 * Data-model schema definitions.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Database;

/**
 * Single source of truth for the documentation data model: the `kmd_doc`
 * post type, its two taxonomies, its post-meta fields, and the two custom
 * tables described in DATABASE.md.
 *
 * This class only builds arrays and SQL strings — it never calls
 * `register_post_type()`/`dbDelta()` itself. {@see
 * \KMD\DocsPro\Core\Providers\DatabaseProvider} performs the actual
 * WordPress registration using these definitions, keeping the "what" (schema)
 * separate from the "when/how" (provider boot wiring).
 *
 * Ordering note: hierarchy uses the native `post_parent` column, and sort
 * order uses the native `menu_order` column — both already built into a
 * hierarchical post type with `page-attributes` support. This intentionally
 * supersedes the `_kmd_order` post-meta field described in an earlier draft of
 * DATABASE.md so ordering has exactly one source of truth (see AI_MEMORY D-017).
 */
final class Schema {

	public const POST_TYPE = 'kmd_doc';

	public const CATEGORY_TAXONOMY = 'kmd_doc_category';

	public const TAG_TAXONOMY = 'kmd_doc_tag';

	public const META_ICON = '_kmd_icon';

	public const META_HIDDEN = '_kmd_hidden';

	public const META_VERSION_GROUP = '_kmd_version_group';

	public const META_FEATURED = '_kmd_featured';

	public const META_READING_TIME = '_kmd_reading_time';

	public const META_DIFFICULTY = '_kmd_difficulty';

	public const META_LAST_REVIEWED = '_kmd_last_reviewed';

	public const META_RELATED = '_kmd_related';

	public const META_KEYWORDS = '_kmd_keywords';

	public const META_ALIASES = '_kmd_aliases';

	/**
	 * Allowed values for the `_kmd_difficulty` meta field.
	 *
	 * @var list<string>
	 */
	public const DIFFICULTY_LEVELS = array( 'beginner', 'intermediate', 'advanced' );

	/**
	 * Every `post_status` a document can have and still count as "real" for
	 * search indexing/counting purposes (M10 cleanup — previously the same
	 * five-element array was hand-copied in `SearchIndexer`,
	 * `SearchService`, `SearchMaintenanceService`, and `OptimizationService`,
	 * a real drift risk since nothing enforced the copies staying in sync).
	 *
	 * @var list<string>
	 */
	public const ELIGIBLE_DOCUMENT_STATUSES = array( 'publish', 'draft', 'pending', 'private', 'future' );

	/**
	 * Allowed values for a version group's `status` column (M8 "Navigation
	 * Intelligence & Version Management").
	 *
	 * @var list<string>
	 */
	public const VERSION_STATUSES = array( 'draft', 'beta', 'stable', 'latest', 'archived' );

	/**
	 * Allowed values for a redirect's `target_type` column.
	 *
	 * @var list<string>
	 */
	public const REDIRECT_TARGET_TYPES = array( 'post', 'url' );

	/**
	 * Allowed values for a queued job's `status` column (M9 "Enterprise
	 * Performance, Scalability & Production Optimization").
	 *
	 * @var list<string>
	 */
	public const JOB_STATUSES = array( 'queued', 'running', 'completed', 'failed', 'cancelled' );

	/**
	 * `register_post_type( self::POST_TYPE, ... )` arguments.
	 *
	 * @param string $slug The configurable documentation URL slug (M12
	 *                      General setting `documentation_slug`, default
	 *                      `docs`) — callers resolve the stored value and
	 *                      pass it in; this class stays pure data/no side
	 *                      effects (AI_MEMORY.md "Schema is pure data").
	 * @return array<string, mixed>
	 */
	public static function post_type_args( string $slug = 'docs' ): array {
		return array(
			'labels'              => array(
				'name'          => __( 'Documentation', 'kmd-docs-pro' ),
				'singular_name' => __( 'Document', 'kmd-docs-pro' ),
				'add_new_item'  => __( 'Add New Document', 'kmd-docs-pro' ),
				'edit_item'     => __( 'Edit Document', 'kmd-docs-pro' ),
				'search_items'  => __( 'Search Documents', 'kmd-docs-pro' ),
				'all_items'     => __( 'All Documents', 'kmd-docs-pro' ),
				'menu_name'     => __( 'Documentation', 'kmd-docs-pro' ),
			),
			'public'              => true,
			'hierarchical'        => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_rest'        => true,
			'rest_base'           => 'kmd-docs',
			'menu_icon'           => 'dashicons-media-document',
			'supports'            => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'custom-fields', 'author' ),
			'has_archive'         => $slug,
			'rewrite'             => array(
				'slug'       => $slug . '/%kmd_doc%',
				'with_front' => false,
			),
			'capability_type'     => array( 'kmd_doc', 'kmd_docs' ),
			'map_meta_cap'        => true,
			'query_var'           => true,
			'exclude_from_search' => false,
		);
	}

	/**
	 * `register_taxonomy( self::CATEGORY_TAXONOMY, ... )` arguments.
	 *
	 * @param string $slug The configurable documentation URL slug — see
	 *                      {@see self::post_type_args()}.
	 * @return array<string, mixed>
	 */
	public static function category_taxonomy_args( string $slug = 'docs' ): array {
		return array(
			'labels'            => array(
				'name'          => __( 'Documentation Categories', 'kmd-docs-pro' ),
				'singular_name' => __( 'Category', 'kmd-docs-pro' ),
				'menu_name'     => __( 'Categories', 'kmd-docs-pro' ),
			),
			'public'            => true,
			'hierarchical'      => true,
			'show_ui'           => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'rest_base'         => 'kmd-doc-categories',
			'query_var'         => true,
			'rewrite'           => array( 'slug' => $slug . '/category' ),
			'capabilities'      => self::taxonomy_capabilities(),
		);
	}

	/**
	 * `register_taxonomy( self::TAG_TAXONOMY, ... )` arguments.
	 *
	 * @param string $slug The configurable documentation URL slug — see
	 *                      {@see self::post_type_args()}.
	 * @return array<string, mixed>
	 */
	public static function tag_taxonomy_args( string $slug = 'docs' ): array {
		return array(
			'labels'            => array(
				'name'          => __( 'Documentation Tags', 'kmd-docs-pro' ),
				'singular_name' => __( 'Tag', 'kmd-docs-pro' ),
				'menu_name'     => __( 'Tags', 'kmd-docs-pro' ),
			),
			'public'            => true,
			'hierarchical'      => false,
			'show_ui'           => true,
			'show_admin_column' => false,
			'show_in_rest'      => true,
			'rest_base'         => 'kmd-doc-tags',
			'query_var'         => true,
			'rewrite'           => array( 'slug' => $slug . '/tag' ),
			'capabilities'      => self::taxonomy_capabilities(),
		);
	}

	/**
	 * Shared taxonomy capability map for both documentation taxonomies, gated
	 * behind the single `manage_kmd_docs_categories` capability (see
	 * Security\Capabilities).
	 *
	 * @return array<string, string>
	 */
	private static function taxonomy_capabilities(): array {
		return array(
			'manage_terms' => 'manage_kmd_docs_categories',
			'edit_terms'   => 'manage_kmd_docs_categories',
			'delete_terms' => 'manage_kmd_docs_categories',
			'assign_terms' => 'edit_kmd_docs',
		);
	}

	/**
	 * `register_post_meta()` field definitions for the CPT.
	 *
	 * Each entry maps a meta key to the args `register_post_meta()` expects.
	 * Sanitization here is the WordPress-core safety net for direct meta
	 * access; the REST controllers and admin save handlers additionally run
	 * values through {@see \KMD\DocsPro\Services\DocumentService} before this
	 * layer is ever reached.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function meta_fields(): array {
		return array(
			self::META_ICON          => array(
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => array( self::class, 'current_user_can_edit' ),
				'show_in_rest'      => true,
			),
			self::META_HIDDEN        => array(
				'type'              => 'boolean',
				'single'            => true,
				'default'           => false,
				'sanitize_callback' => 'rest_sanitize_boolean',
				'auth_callback'     => array( self::class, 'current_user_can_edit' ),
				'show_in_rest'      => true,
			),
			self::META_VERSION_GROUP => array(
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => array( self::class, 'current_user_can_edit' ),
				'show_in_rest'      => true,
			),
			self::META_FEATURED      => array(
				'type'              => 'boolean',
				'single'            => true,
				'default'           => false,
				'sanitize_callback' => 'rest_sanitize_boolean',
				'auth_callback'     => array( self::class, 'current_user_can_edit' ),
				'show_in_rest'      => true,
			),
			self::META_READING_TIME  => array(
				'type'              => 'integer',
				'single'            => true,
				'default'           => 0,
				'sanitize_callback' => 'absint',
				'auth_callback'     => array( self::class, 'current_user_can_edit' ),
				'show_in_rest'      => true,
			),
			self::META_DIFFICULTY    => array(
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'sanitize_callback' => array( self::class, 'sanitize_difficulty' ),
				'auth_callback'     => array( self::class, 'current_user_can_edit' ),
				'show_in_rest'      => true,
			),
			self::META_LAST_REVIEWED => array(
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => array( self::class, 'current_user_can_edit' ),
				'show_in_rest'      => true,
			),
			self::META_RELATED       => array(
				'type'              => 'array',
				'single'            => true,
				'default'           => array(),
				'sanitize_callback' => array( self::class, 'sanitize_related' ),
				'auth_callback'     => array( self::class, 'current_user_can_edit' ),
				'show_in_rest'      => array(
					'schema' => array(
						'type'  => 'array',
						'items' => array( 'type' => 'integer' ),
					),
				),
			),
			self::META_KEYWORDS      => array(
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => array( self::class, 'current_user_can_edit' ),
				'show_in_rest'      => true,
			),
			self::META_ALIASES       => array(
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => array( self::class, 'current_user_can_edit' ),
				'show_in_rest'      => true,
			),
		);
	}

	/**
	 * `register_post_meta()` auth callback shared by every documentation field.
	 */
	public static function current_user_can_edit(): bool {
		return current_user_can( 'edit_kmd_docs' );
	}

	/**
	 * Constrain a difficulty value to the known enum, defaulting to ''.
	 *
	 * @param mixed $value Raw value.
	 */
	public static function sanitize_difficulty( mixed $value ): string {
		$value = is_string( $value ) ? strtolower( sanitize_key( $value ) ) : '';

		return in_array( $value, self::DIFFICULTY_LEVELS, true ) ? $value : '';
	}

	/**
	 * Sanitize the related-documents meta to a list of positive post IDs.
	 *
	 * @param mixed $value Raw value.
	 * @return list<int>
	 */
	public static function sanitize_related( mixed $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$ids = array_map( 'absint', $value );
		$ids = array_values( array_unique( array_filter( $ids, static fn ( int $id ): bool => $id > 0 ) ) );

		return $ids;
	}

	/**
	 * Table name for the version-snapshot table (unprefixed by design; the
	 * caller supplies `$wpdb->prefix`).
	 */
	public static function versions_table( string $wpdb_prefix ): string {
		return $wpdb_prefix . 'kmd_docs_versions';
	}

	/**
	 * Table name for the search-index table.
	 */
	public static function search_index_table( string $wpdb_prefix ): string {
		return $wpdb_prefix . 'kmd_docs_search_index';
	}

	/**
	 * Table name for the version-groups table (M8): named documentation
	 * streams (e.g. "v1.0", "v2.0", "beta") that a document's existing
	 * `_kmd_version_group` meta value refers to by slug.
	 */
	public static function version_groups_table( string $wpdb_prefix ): string {
		return $wpdb_prefix . 'kmd_docs_version_groups';
	}

	/**
	 * Table name for the redirects table (M8): source path → target
	 * (document or arbitrary URL) mappings, resolved on a 404.
	 */
	public static function redirects_table( string $wpdb_prefix ): string {
		return $wpdb_prefix . 'kmd_docs_redirects';
	}

	/**
	 * Table name for the background job queue table (M9): queued/running/
	 * completed/failed units of deferred work (search indexing, cache
	 * warming, database maintenance), processed by
	 * `Services\Queue\BackgroundProcessor` on a WP-Cron tick.
	 */
	public static function jobs_table( string $wpdb_prefix ): string {
		return $wpdb_prefix . 'kmd_docs_jobs';
	}

	/**
	 * `dbDelta()`-compatible CREATE TABLE statement for the versions table.
	 *
	 * @param string $table           Fully-prefixed table name.
	 * @param string $charset_collate `$wpdb->get_charset_collate()`.
	 */
	public static function versions_table_sql( string $table, string $charset_collate ): string {
		return "CREATE TABLE {$table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			doc_id BIGINT UNSIGNED NOT NULL,
			label VARCHAR(64) NOT NULL DEFAULT '',
			content LONGTEXT NOT NULL,
			meta LONGTEXT NOT NULL,
			created_by BIGINT UNSIGNED NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY doc_id (doc_id),
			KEY created_at (created_at)
		) {$charset_collate};";
	}

	/**
	 * `dbDelta()`-compatible CREATE TABLE statement for the search index table.
	 *
	 * The indexer itself lands in ROADMAP M4 (Search Engine); the table is
	 * created now so the schema in DATABASE.md is fully realized and the
	 * activation acceptance criteria in ROADMAP.md M2 are met.
	 *
	 * @param string $table           Fully-prefixed table name.
	 * @param string $charset_collate `$wpdb->get_charset_collate()`.
	 */
	public static function search_index_table_sql( string $table, string $charset_collate ): string {
		return "CREATE TABLE {$table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			doc_id BIGINT UNSIGNED NOT NULL,
			term VARCHAR(190) NOT NULL,
			field VARCHAR(10) NOT NULL DEFAULT 'body',
			weight SMALLINT UNSIGNED NOT NULL DEFAULT 1,
			positions TEXT NOT NULL,
			PRIMARY KEY  (id),
			KEY term (term),
			KEY doc_field (doc_id, field)
		) {$charset_collate};";
	}

	/**
	 * `dbDelta()`-compatible CREATE TABLE statement for the version-groups
	 * table (M8).
	 *
	 * @param string $table           Fully-prefixed table name.
	 * @param string $charset_collate `$wpdb->get_charset_collate()`.
	 */
	public static function version_groups_table_sql( string $table, string $charset_collate ): string {
		return "CREATE TABLE {$table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			slug VARCHAR(64) NOT NULL,
			label VARCHAR(190) NOT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'draft',
			is_default TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
			sort_order INT NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY slug (slug),
			KEY status (status)
		) {$charset_collate};";
	}

	/**
	 * `dbDelta()`-compatible CREATE TABLE statement for the redirects table (M8).
	 *
	 * @param string $table           Fully-prefixed table name.
	 * @param string $charset_collate `$wpdb->get_charset_collate()`.
	 */
	public static function redirects_table_sql( string $table, string $charset_collate ): string {
		return "CREATE TABLE {$table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			source_path VARCHAR(255) NOT NULL,
			target_type VARCHAR(10) NOT NULL DEFAULT 'post',
			target_value VARCHAR(255) NOT NULL,
			status_code SMALLINT UNSIGNED NOT NULL DEFAULT 301,
			hit_count BIGINT UNSIGNED NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY source_path (source_path)
		) {$charset_collate};";
	}

	/**
	 * `dbDelta()`-compatible CREATE TABLE statement for the job queue table (M9).
	 *
	 * `payload`/`result` are JSON-encoded LONGTEXT (mirrors the existing
	 * `positions`/`meta` JSON-in-LONGTEXT columns on the search index and
	 * versions tables) rather than a normalized column-per-job-type shape,
	 * since a job's payload is opaque to everything except the one handler
	 * registered for its `type`.
	 *
	 * @param string $table           Fully-prefixed table name.
	 * @param string $charset_collate `$wpdb->get_charset_collate()`.
	 */
	public static function jobs_table_sql( string $table, string $charset_collate ): string {
		return "CREATE TABLE {$table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			type VARCHAR(64) NOT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'queued',
			payload LONGTEXT NOT NULL,
			result LONGTEXT NOT NULL,
			progress TINYINT UNSIGNED NOT NULL DEFAULT 0,
			attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
			max_attempts SMALLINT UNSIGNED NOT NULL DEFAULT 3,
			error TEXT NOT NULL,
			run_after DATETIME NOT NULL,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY status_run_after (status, run_after),
			KEY type (type)
		) {$charset_collate};";
	}
}
