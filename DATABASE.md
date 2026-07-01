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
  post IDs).

## Custom Tables
All tables use `$wpdb->prefix` and the site charset/collate. Created/migrated by `inc/Database/Migrator`, with
table/column definitions in `inc/Database/Schema.php`.

### `{prefix}kmd_docs_search_index`
Inverted index for fast search (table created in M2; indexer lands in M4 — see `KMD\DocsPro\Services\SearchService`, not yet built).
| Column | Type | Notes |
|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | PK |
| `doc_id` | BIGINT UNSIGNED | FK → post ID |
| `term` | VARCHAR(190) | normalized token |
| `field` | VARCHAR(10) | source field (`title`/`heading`/`body`); **not** `ENUM` — `dbDelta()` cannot reliably detect `ENUM` value-list changes across re-runs, so a short `VARCHAR` is used and the allowed-value contract is enforced in application code instead |
| `weight` | SMALLINT UNSIGNED | precomputed field weight |
| `positions` | TEXT | JSON array of positions (for phrase/snippet) |
Indexes: PK(`id`), KEY(`term`), KEY(`doc_id`,`field`).

### `{prefix}kmd_docs_versions`
Doc version snapshots (table + read/write path created in M2 via `Repositories\DocVersionRepository` and
`Services\VersionManager`; restore/diff UI is M7).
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

## Options
- `kmd_docs_pro_settings` — single serialized array, schema-validated by SettingsService.
- `kmd_docs_pro_db_version` — migration version marker (currently `2`).

## Migrations
- `Migrator` compares `kmd_docs_pro_db_version` to `KMD_DOCS_PRO_DB_VERSION` and runs ordered migration
  classes in `inc/Database/Migrations/`: `M0001_CreateVersionsTable` (version 1), `M0002_CreateSearchIndexTable`
  (version 2). Both are registered with the `Migrator` by `DatabaseProvider::boot()`, which runs before
  `CoreProvider::boot()`'s in-place upgrade check (AI_MEMORY D-018).
- Idempotent; use `dbDelta()` for table creation; each migration's `down()` uses
  `$wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table )` (the `%i` identifier placeholder, WP 6.2+) rather than
  string-interpolating the table name.

## Uninstall
`uninstall.php` drops both custom tables (via each migration's `down()`, injected directly into
`Uninstaller` since migrations are never registered with the `Migrator` during an uninstall request) and
deletes options **only if** `settings.delete_data_on_uninstall` is true.
