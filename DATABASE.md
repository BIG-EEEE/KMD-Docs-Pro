# DATABASE.md

## Storage strategy
- Doc content lives in a **custom post type** `kmd_doc` (leverages WP editor, revisions, permissions).
- Hierarchy via post `parent` + a `menu_order`-based ordering field.
- Two **custom tables** support features WP core storage handles poorly: a search index and version snapshots.

## Custom Post Type & Taxonomies
- CPT `kmd_doc` — `public`, `hierarchical`, `show_in_rest`, custom rewrite `docs/%kmd_doc%`.
- Taxonomy `kmd_doc_category` (hierarchical), `kmd_doc_tag` (flat). Both `show_in_rest`.
- Post meta: `_kmd_order` (int), `_kmd_icon` (string), `_kmd_hidden` (bool), `_kmd_version_group` (string).

## Custom Tables
All tables use `$wpdb->prefix` and the site charset/collate. Created/migrated by `inc/database/Migrator`.

### `{prefix}kmd_docs_search_index`
Inverted index for fast search.
| Column | Type | Notes |
|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | PK |
| `doc_id` | BIGINT UNSIGNED | FK → post ID |
| `term` | VARCHAR(190) | normalized token |
| `field` | ENUM('title','heading','body') | source field |
| `weight` | SMALLINT UNSIGNED | precomputed field weight |
| `positions` | TEXT | JSON array of positions (for phrase/snippet) |
Indexes: PK(`id`), KEY(`term`), KEY(`doc_id`,`field`).

### `{prefix}kmd_docs_versions`
Doc version snapshots.
| Column | Type | Notes |
|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | PK |
| `doc_id` | BIGINT UNSIGNED | FK → post ID |
| `label` | VARCHAR(64) | e.g. "v2.0" |
| `content` | LONGTEXT | snapshot (sanitized) |
| `meta` | LONGTEXT | JSON snapshot of relevant meta |
| `created_by` | BIGINT UNSIGNED | user ID |
| `created_at` | DATETIME | UTC |
Indexes: PK(`id`), KEY(`doc_id`), KEY(`created_at`).

## Options
- `kmd_docs_pro_settings` — single serialized array, schema-validated by SettingsService.
- `kmd_docs_pro_db_version` — migration version marker.

## Migrations
- `Migrator` compares `kmd_docs_pro_db_version` to `KMD_DOCS_PRO_DB_VERSION` and runs ordered migration
  classes in `inc/database/migrations/` (e.g. `M0001_CreateSearchIndex`, `M0002_CreateVersions`).
- Idempotent; use `dbDelta()` for table creation; guarded with try/catch + logging.

## Uninstall
`uninstall.php` drops custom tables and deletes options **only if** `settings.delete_data_on_uninstall` is true.
