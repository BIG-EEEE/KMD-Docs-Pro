# Changelog

All notable changes to KMD Docs Pro are documented here. The format is based on
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and this project adheres
to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

_Nothing yet._

## [0.3.1] — 2026-07-01

**Milestone M2.5 — Foundation Stabilization.** No behavior changes; this
release fixes tooling and clears static-analysis debt uncovered when
`composer install` ran for real for the first time in M2.

### Fixed

- `composer lint` and `composer analyse` were silently broken: `.phpcs.xml`'s
  `<file>` list and `.phpstan.neon`'s `paths` list both referenced
  `admin/`/`frontend/`/`blocks/`, directories that don't exist until
  M3/M5/M6, and both tools fail outright on a nonexistent path. Both configs
  now list only `inc` and `kmd-docs-pro.php`.
- Cleared all 13 pre-existing PHPStan level-8 findings and a dozen PHPCS
  `EscapeOutput.ExceptionNotEscaped` false positives in M1 code
  (`Core\Container`, `Core\ErrorHandler`, `Core\Hooks`,
  `Core\Lifecycle\Deactivator`, `Core\Providers\CoreProvider`/
  `LoggingProvider`, `Support\Filesystem`, `Support\Sanitizer`) — see
  AI_MEMORY.md D-023 for the fix applied to each. Added `phpstan-bootstrap.php`
  so static analysis can see the plugin's `define()`d runtime constants.

### Developer

- `KMD_DOCS_PRO_VERSION` bumped to `0.3.1`; `package.json` follows (also
  correcting a M2 changelog claim that this bump had already happened — it
  hadn't).

## [0.3.0] — 2026-07-01

**Milestone M2 — Documentation Engine.** The data layer and its first
consumers now exist: a hierarchical `kmd_doc` post type with two taxonomies,
two custom tables, a full repository/service layer, a REST API for documents
and categories, and admin list-screen enhancements. Reader templates, search,
and the settings/media/version UIs are still to come.

### Added

- **Data model**: `kmd_doc` custom post type (hierarchical, `show_in_rest`,
  custom rewrite `docs/%kmd_doc%`) with `kmd_doc_category` (hierarchical) and
  `kmd_doc_tag` (flat) taxonomies, registered by the new
  `Core\Providers\DatabaseProvider`. Hierarchy uses the native `post_parent`
  column; sort order uses the native `menu_order` column (see AI_MEMORY D-017)
  rather than a separate order meta field.
- **Metadata**: icon, featured, reading time (auto-estimated from content when
  not supplied), estimated difficulty, last reviewed date, related documents,
  version group, and a hidden/visibility flag — registered via
  `register_post_meta()` with per-field sanitize/auth callbacks
  (`Database\Schema`).
- **Custom capabilities**: the full granular `kmd_doc` capability set
  (`edit_kmd_docs`, `edit_others_kmd_docs`, `publish_kmd_docs`,
  `delete_kmd_docs`, etc.) plus `manage_kmd_docs_categories`, extending
  `Security\Capabilities` and its administrator/editor grants. `Upgrader` now
  reconciles capability grants on in-place version upgrades, not just on
  activation.
- **Custom tables**: `{prefix}kmd_docs_versions` and
  `{prefix}kmd_docs_search_index` (schema only for the latter — indexing
  arrives with the Search Engine in M4), created by two ordered migrations
  (`M0001_CreateVersionsTable`, `M0002_CreateSearchIndexTable`) registered
  with the M1 `Database\Migrator`. `KMD_DOCS_PRO_DB_VERSION` is now `2`.
- **Repositories**: `DocumentRepository` and `CategoryRepository` (WordPress
  post/term APIs, no raw SQL) and `DocVersionRepository` (the one repository
  touching a custom table, exclusively through `$wpdb->prepare()`).
- **Services**: `SlugManager` (unique slugs via WordPress core's own
  collision-detection functions), `UrlManager` (permalinks/edit
  links/REST links), `HierarchyManager` (cached tree, breadcrumbs,
  prev/next, sibling lookup), `DocumentService` and `CategoryService`
  (sanitized CRUD orchestration), and `VersionManager` (snapshot-only version
  foundation — restore/diff is M7).
- **REST API**: `DocumentController` (`/documents`, `/documents/tree`,
  `/documents/{id}`) and `CategoryController` (`/categories`,
  `/categories/{id}`) under `kmd-docs-pro/v1`, registered via the M1
  `kmd_docs_pro/rest/register_routes` seam. Every write route is
  capability-gated; every route (read and write) also runs through the new
  `kmd_docs_pro/rest/permission/{route}` filter documented in
  HOOKS_REFERENCE.md since M1 but not previously wired to anything.
- **Admin**: custom list-table columns (icon, category, order, featured,
  difficulty, reading time, last reviewed), sortable columns, a category
  filter dropdown, a "Featured"/"Remove Featured" bulk action, a Quick Edit
  foundation (fields render; JS pre-fill ships with the M6 admin bundle —
  see KNOWN_LIMITATIONS.md), and a "Documentation Details" meta box covering
  every metadata field. All admin writes route through one capability +
  nonce checked save handler.
- **Reader-context wiring**: the `kmd_docs_pro/is_reader_context` filter
  (dormant since M1) now returns true on a `kmd_doc` singular view; the
  `kmd_docs_pro/document/tree` filter (documented since M1) is now applied.

### Developer

- `KMD_DOCS_PRO_VERSION` bumped to `0.3.0`; `package.json` follows.
- `.phpcs.xml` gained a `custom_capabilities` list so the new capability
  constants don't trip the `WordPress.WP.Capabilities.Unknown` sniff.
- `.phpstan.neon` gained two narrowly-scoped, commented `ignoreErrors` entries
  for known `php-stubs/wordpress-stubs` precision gaps in `inc/Rest/*.php`
  (a non-falsy-string parameter that can't be proven from a property read,
  and permission-callback return types narrower than what WP core's own
  controllers return).
- `composer.lock` is now committed for reproducible CI installs — this is the
  first time `composer install` has actually been run against this project
  (M1's sandbox had no Packagist access); see PROJECT_STATE.md for pre-existing
  M1 lint/analysis findings uncovered by running the real toolchain for the
  first time.

## [0.2.0] — 2026-07-01

**Milestone M1 — Enterprise Core Foundation.** The plugin now boots on a real
dependency-injection architecture. No end-user features ship in this release; it
is the load-bearing foundation every later milestone builds on.

### Added

- **PSR-11 dependency-injection container** (`Core\Container`) with constructor
  autowiring via reflection, singleton/instance/alias bindings, and
  circular-dependency detection.
- **Two-phase service-provider system** (`register` then `boot`) with eight
  providers: Logging, Core, Settings, Asset, Frontend, Admin, REST, Health.
- **Plugin orchestrator** (`Core\Plugin`) as the single composition root, plus a
  logic-free bootstrap (`kmd-docs-pro.php`) that guards PHP/WordPress version
  requirements and shows an admin notice instead of fataling when unmet.
- **Configuration manager** (`Core\Config`) with dot-notation access, loading
  `config/*.php`.
- **Environment detection** (`Core\Environment`) mapped to
  `wp_get_environment_type()`.
- **PSR-3-style logger** (`Core\Logger`) writing JSON-line daily logs to a
  self-hardened `logs/` directory, with a plugin-scoped fatal-error handler
  (`Core\ErrorHandler`).
- **Lifecycle handlers**: install, activate, deactivate, uninstall, and an
  in-place `Upgrader` safety net that reconciles version/schema on load when an
  update bypasses the activation hook.
- **Migration runner** (`Database\Migrator`) against a `MigrationInterface`
  contract — ships with zero migrations (schema begins in M2).
- **Core services**: options, object cache, transients, request, response,
  sanitizer, filesystem wrapper, and a health/self-diagnostics registry wired
  into the WordPress Site Health "Info" screen.
- **Security primitives**: capability manager (custom caps granted to admin and
  editor roles) and a namespaced nonce helper.
- **Asset pipeline** (`Services\AssetService`) that reads the Vite manifest and
  resolves hashed URLs, emitting ES-module script tags. Conditional enqueue
  policy is wired for the reader and admin contexts and stays dormant until the
  corresponding bundles exist.
- **REST foundation**: the `kmd-docs-pro/v1` namespace and a
  `kmd_docs_pro/rest/register_routes` seam (no endpoints yet).
- **Settings foundation**: the `kmd_docs_pro_settings` option with an allowlist
  sanitizer and the `delete_data_on_uninstall` control that gates data teardown.

### Developer

- `composer.json` autoload now includes the global helpers via the `files` entry
  and enables an optimized autoloader.
- `package.json` bumped to `0.2.0` to track the plugin version.

[Unreleased]: https://example.com/kmd-docs-pro/compare/v0.2.0...HEAD
[0.2.0]: https://example.com/kmd-docs-pro/releases/tag/v0.2.0
