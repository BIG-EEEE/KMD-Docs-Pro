# DATABASE.md

## Storage strategy
- Doc content lives in a **custom post type** `kmd_doc` (leverages WP editor, revisions, permissions).
- Hierarchy via post `post_parent` + the native `menu_order` column for sort order — **the single source of
  truth for ordering** (see AI_MEMORY D-017; an earlier draft of this file specified a separate `_kmd_order`
  meta field, which was never implemented in favor of the native column already exposed by core's Page
  Attributes box on a hierarchical, `page-attributes`-supporting post type).
- Two **custom tables** support features WP core storage handles poorly: a search index and version snapshots.
  Both are created in M2 even though the search indexer itself is M4 scope (ROADMAP.md M2 acceptance criteria).

## Custom Post Type & Taxonomies
- CPT `kmd_doc` — `public`, `hierarchical`, `show_in_rest` (`rest_base` `kmd-docs`), custom rewrite
  `docs/%kmd_doc%`, `has_archive` `docs`. `capability_type` `array('kmd_doc', 'kmd_docs')` with `map_meta_cap`
  true — see `Security\Capabilities` for the full grant map. Supports: title, editor, excerpt, thumbnail,
  page-attributes, custom-fields, author. Defined in `inc/Database/Schema.php`, registered by
  `Core\Providers\DatabaseProvider` on `init`.
- Taxonomy `kmd_doc_category` (hierarchical, `show_admin_column`), `kmd_doc_tag` (flat). Both `show_in_rest`.
  Both taxonomies' `manage_terms`/`edit_terms`/`delete_terms` capabilities are the single
  `manage_kmd_docs_categories` capability (`assign_terms` is `edit_kmd_docs`) — see AI_MEMORY D-020.
- Post meta (all `register_post_meta()`-registered with sanitize/auth callbacks in `Schema::meta_fields()`):
  `_kmd_icon` (string), `_kmd_hidden` (bool — visibility/"hide from navigation"), `_kmd_version_group`
  (string), `_kmd_featured` (bool), `_kmd_reading_time` (int minutes — auto-estimated from content word count
  at ~200wpm when not explicitly supplied), `_kmd_difficulty` (string enum: `beginner`/`intermediate`/`advanced`
  or empty), `_kmd_last_reviewed` (string `Y-m-d` date or empty), `_kmd_related` (array of related document
  post IDs), `_kmd_keywords` (string, M4 — comma-separated free-text search terms indexed at high weight but
  never displayed in the reader), `_kmd_aliases` (string, M4 — comma-separated alternate titles, same
  indexing treatment).

## Custom Tables
All tables use `$wpdb->prefix` and the site charset/collate. Created/migrated by `inc/Database/Migrator`, with
table/column definitions in `inc/Database/Schema.php`.

### `{prefix}kmd_docs_search_index`
Inverted index for fast search (table schema created in M2; the indexer and query engine are M4 — see
`KMD\DocsPro\Services\SearchIndexer`/`SearchService`, `Repositories\SearchIndexRepository`). One row per
`(doc_id, term, field)`, not one row per document — a multi-term query resolves to a single indexed
`WHERE term IN (...)` scan plus a `GROUP BY doc_id, SUM(weight)` aggregation, never a `LIKE '%term%'` table
scan (ROADMAP.md M4: "Avoid relying on `WP_Query` LIKE searches").
| Column | Type | Notes |
|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | PK |
| `doc_id` | BIGINT UNSIGNED | FK → post ID |
| `term` | VARCHAR(190) | normalized (lowercased, punctuation-stripped) token |
| `field` | VARCHAR(10) | source field: `title`/`alias`/`heading`/`keyword`/`excerpt`/`category`/`tag`/`slug`/`body` (M4); **not** `ENUM` — `dbDelta()` cannot reliably detect `ENUM` value-list changes across re-runs, so a short `VARCHAR` is used and the allowed-value contract is enforced in application code (`SearchIndexer::FIELD_WEIGHTS`) instead |
| `weight` | SMALLINT UNSIGNED | precomputed field weight (title=10 > alias=9 > heading=7 > keyword=6 > excerpt=4 > category/tag=3 > slug=2 > body=1 — `SearchIndexer::FIELD_WEIGHTS`) |
| `positions` | TEXT | JSON array of token positions within the field (phrase/snippet foundation) |
Indexes: PK(`id`), KEY(`term`), KEY(`doc_id`,`field`).

**Write path** (`SearchIndexer::index_document()`): tokenizes every indexed field (a fixed English
stopword list is dropped — see KNOWN_LIMITATIONS.md), assigns each unique `(term, field)` pair one row with
its field weight, and **delete-then-insert**s all of a document's rows in one call
(`SearchIndexRepository::replace_document()`) — a single write path serves both incremental updates
(`save_post_kmd_doc`/`wp_trash_post`/`before_delete_post`, wired in `Core\Providers\SearchProvider`) and the
full-reindex path (`SearchIndexer::reindex_all()`, batched `WP_Query` over every non-trashed `kmd_doc`,
synchronous — see KNOWN_LIMITATIONS.md for the scale caveat).

**Read path** (`SearchService::search()`): normalizes the query with the *same* tokenizer used to build the
index (`SearchIndexer::extract_terms()`, so query and index terms are guaranteed to match the same way),
then `SearchIndexRepository::score_documents()` does one `SUM(weight) ... GROUP BY doc_id` query per search.
If too few documents match on exact terms, a second pass expands each query term via
`SearchIndexRepository::terms_starting_with()` (a `LIKE 'prefix%'` left-anchored range scan, index-friendly
unlike a leading-wildcard scan) — the "foundation for fuzzy matching, typo tolerance, partial matching"
ROADMAP.md M4 calls for; true edit-distance fuzzy matching is not implemented (KNOWN_LIMITATIONS.md).
Results are cached 60 seconds per `(query, limit, can-see-drafts)` tuple via the existing `Services\Cache`.

### `{prefix}kmd_docs_versions`
Doc version snapshots — a single document's immutable content-revision history (table + read/write
path created in M2 via `Repositories\DocVersionRepository` and `Services\VersionManager`; restore/
diff of an individual snapshot remains unbuilt). Distinct from `kmd_docs_version_groups` below (a
named collection of *many* documents — see AI_MEMORY D-029 for why these are two separate tables).
| Column | Type | Notes |
|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | PK |
| `doc_id` | BIGINT UNSIGNED | FK → post ID |
| `label` | VARCHAR(64) | e.g. "v2.0"; may be blank |
| `content` | LONGTEXT | snapshot of `post_content` at capture time |
| `meta` | LONGTEXT | JSON snapshot of title/excerpt/icon/featured/difficulty/reading_time/last_reviewed/version_group |
| `created_by` | BIGINT UNSIGNED | user ID (`0` for system/CLI) |
| `created_at` | DATETIME | UTC |
Indexes: PK(`id`), KEY(`doc_id`), KEY(`created_at`).

Versions are append-only: `DocVersionRepository` intentionally exposes no update/delete method.

### `{prefix}kmd_docs_version_groups` (M8)
Named documentation streams (e.g. "v1.0", "beta") that a document's `_kmd_version_group` meta value
refers to by slug — see `Models\VersionGroup`/`Repositories\VersionGroupRepository`/
`Services\VersionGroupService`.
| Column | Type | Notes |
|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | PK |
| `slug` | VARCHAR(64) | unique |
| `label` | VARCHAR(190) | display label |
| `status` | VARCHAR(20) | `draft`/`beta`/`stable`/`latest`/`archived` — `VARCHAR` not `ENUM` for the same `dbDelta()` re-run reason as the search index's `field` column; enforced in `Database\Schema::VERSION_STATUSES` |
| `is_default` | TINYINT(1) UNSIGNED | at most one row should have this set (`VersionGroupRepository::clear_default()` enforces it at write time, not a DB constraint) |
| `sort_order` | INT | display order |
| `created_at` / `updated_at` | DATETIME | UTC |
Indexes: PK(`id`), UNIQUE KEY(`slug`), KEY(`status`).

A cloned version's documents carry an internal `_kmd_cloned_from` post meta (not part of the public
`Document` schema, not registered via `Schema::meta_fields()`) pointing at their source document —
the match key `VersionGroupService::compare()` uses, since `kmd_doc`'s single flat slug namespace
means a cloned document's slug is never the same as its source's (AI_MEMORY D-029).

### `{prefix}kmd_docs_redirects` (M8)
Source path → target (a `kmd_doc` post or an arbitrary URL) mappings, resolved on a 404 — see
`Models\Redirect`/`Repositories\RedirectRepository`/`Services\RedirectService`.
| Column | Type | Notes |
|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | PK |
| `source_path` | VARCHAR(255) | unique, leading-slash-normalized relative path |
| `target_type` | VARCHAR(10) | `post` or `url` |
| `target_value` | VARCHAR(255) | a post ID (as a string) or an absolute/relative URL |
| `status_code` | SMALLINT UNSIGNED | `301` or `302` |
| `hit_count` | BIGINT UNSIGNED | incremented each time the redirect is followed |
| `created_at` / `updated_at` | DATETIME | UTC |
Indexes: PK(`id`), UNIQUE KEY(`source_path`).

A `post`-type redirect's target URL is resolved fresh via `get_permalink()` on every hit, never
cached at creation time, so it keeps working even if that document's slug changes again later.
`DocumentService::update()` auto-creates a row here whenever a document's live permalink actually
changes (gated by the `redirects_enabled` Navigation setting).

### `{prefix}kmd_docs_jobs` (M9)
The background job queue — see `Models\Job`/`Repositories\JobRepository`/`Services\Queue\QueueService`.
| Column | Type | Notes |
|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | PK |
| `type` | VARCHAR(64) | job type string, e.g. `search_reindex_batch` — maps to a `Services\Queue\JobHandlerRegistry` handler |
| `status` | VARCHAR(20) | `queued`/`running`/`completed`/`failed`/`cancelled` — `VARCHAR` not `ENUM` for the same `dbDelta()` re-run reason as the search index's `field` column; enforced in `Database\Schema::JOB_STATUSES` |
| `payload` | LONGTEXT | JSON, job-type-specific input, opaque outside its registered handler |
| `result` | LONGTEXT | JSON, job-type-specific output |
| `progress` | TINYINT UNSIGNED | 0-100 |
| `attempts` / `max_attempts` | SMALLINT UNSIGNED | retry bookkeeping — a failed attempt under `max_attempts` re-queues with a backoff delay rather than failing permanently |
| `error` | TEXT | last error message, if any |
| `run_after` | DATETIME | UTC — a job is only claimed once `run_after <= NOW()`, the delay/backoff mechanism |
| `created_at` / `updated_at` | DATETIME | UTC |
Indexes: PK(`id`), KEY(`status`, `run_after`) (the claim query's access pattern), KEY(`type`).

`Services\Queue\BackgroundProcessor::process_batch()` (hooked to a custom 1-minute WP-Cron
schedule, `Core\Providers\QueueProvider`) claims a due batch via a claim-then-verify pattern —
`SELECT` candidate IDs, then `UPDATE ... WHERE status = 'queued'` on exactly those IDs — safe under
WP-Cron's own single-request-at-a-time locking on one server, not a true distributed lock (see
KNOWN_LIMITATIONS.md).

## Options
- `kmd_docs_pro_settings` — single serialized array, schema-validated by SettingsService.
- `kmd_docs_pro_db_version` — migration version marker (currently `4`).
- `kmd_docs_pro_navigation_overrides` — the Sidebar Builder's per-version manual override tree
  (M8), a single serialized array keyed by version slug (`''` = the default/unversioned tree). See
  `Services\NavigationBuilder`. Not a table: a small, nested tree is a natural fit for one option,
  the same reasoning `kmd_docs_pro_settings` already established.
- `kmd_docs_pro_cache_pool_epochs` (M9) — one small serialized array, `pool => integer epoch`,
  read by every `Services\Caching\CacheManager` cache key and incremented by
  `flush_pool()`/`flush_all()`. This is how a whole cache pool invalidates in O(1) against
  WordPress's `wp_cache_*()` API, which has no native "delete by prefix" — see ARCHITECTURE.md §7e.

## Migrations
- `Migrator` compares `kmd_docs_pro_db_version` to `KMD_DOCS_PRO_DB_VERSION` and runs ordered migration
  classes in `inc/Database/Migrations/`: `M0001_CreateVersionsTable` (version 1), `M0002_CreateSearchIndexTable`
  (version 2), `M0003_CreateNavigationTables` (version 3 — `kmd_docs_version_groups` +
  `kmd_docs_redirects`), `M0004_CreateJobsQueueTable` (version 4 — `kmd_docs_jobs`). All four are
  registered with the `Migrator` by `DatabaseProvider::boot()`, which runs before
  `CoreProvider::boot()`'s in-place upgrade check (AI_MEMORY D-018).
- Idempotent; use `dbDelta()` for table creation; each migration's `down()` uses
  `$wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table )` (the `%i` identifier placeholder, WP 6.2+) rather than
  string-interpolating the table name.

## Uninstall
`uninstall.php` drops all five custom tables (via each migration's `down()`, injected directly into
`Uninstaller` since migrations are never registered with the `Migrator` during an uninstall request) and
deletes options **only if** `settings.delete_data_on_uninstall` is true.
