# Project State

> Living status board for KMD Docs Pro. Updated at the end of every milestone.
> **Last updated:** 2026-07-01 (end of M2.5).

## Snapshot

| Field | Value |
| --- | --- |
| Current version | `0.3.0` |
| Current milestone | **M2.5 — Foundation Stabilization** ✅ complete |
| Next milestone | M3 — Reader Frontend (rendering pipeline, templates, theme override) |
| DB schema version | `2` (`kmd_docs_versions`, `kmd_docs_search_index`) |
| Min PHP / WP | 8.2 / 6.4 |
| Runtime deps | `psr/container` |

## Milestone status

| ID | Milestone | Status |
| --- | --- | --- |
| M1 | Enterprise Core Foundation | ✅ Complete |
| M2 | Documentation Engine (data layer, REST, admin) | ✅ Complete |
| M2.5 | Foundation Stabilization (lint/analysis debt cleared) | ✅ Complete |
| M3 | Reader Frontend | ⏭️ Next |
| M4 | Search | ⬜ Planned |
| M5 | Blocks / Editor | ⬜ Planned |
| M6 | Admin UI & Settings Engine | ⬜ Planned |
| M7 | Media & Attachments | ⬜ Planned |
| M8 | REST API surface | ⬜ Planned (Documents/Categories now shipped early; Versions/Search/Settings/Feedback controllers remain) |
| M9+ | See ROADMAP.md | ⬜ Planned |

## What exists now (M1 + M2)

The plugin boots through a dependency-injection container and a two-phase
service-provider system (M1), and now has a working documentation data layer
(M2):

- Composition root + logic-free bootstrap with requirement guards; PSR-11
  container; Config, Environment, Logger, ErrorHandler; full
  activation/deactivation/uninstall/in-place-upgrade lifecycle; core services
  (options, cache, transients, request, response, sanitizer, filesystem,
  health); asset pipeline; settings option foundation.
- **`kmd_doc` post type** (hierarchical, `show_in_rest`) with
  `kmd_doc_category` / `kmd_doc_tag` taxonomies, full metadata field set,
  and the granular capability set backing them (`Core\Providers\DatabaseProvider`).
- **Two custom tables**: `kmd_docs_versions` (used) and `kmd_docs_search_index`
  (schema only; indexing lands in M4), applied by ordered migrations through
  the M1 `Migrator`.
- **Repository + service layer**: `DocumentRepository`, `CategoryRepository`,
  `DocVersionRepository`; `SlugManager`, `UrlManager`, `HierarchyManager`,
  `DocumentService`, `CategoryService`, `VersionManager` (snapshot foundation).
- **REST API**: `/kmd-docs-pro/v1/documents` (list/tree/get/create/update/delete)
  and `/kmd-docs-pro/v1/categories` (list/get/create/update/delete), capability
  + filter gated, registered via `Core\Providers\DocumentationProvider`.
- **Admin**: documents list-screen columns/sorting/filtering/bulk actions,
  Quick Edit foundation, and a full metadata meta box.
- Health checks surfaced in WordPress Site Health.

## What does NOT exist yet

No reader frontend/templates, no search indexing/query logic (table exists,
indexer doesn't), no blocks, no settings UI beyond the M1 foundation, no media
handling, no Version/Search/Settings/Feedback REST controllers, no admin/JS
bundle (Quick Edit fields render but aren't pre-filled by JS yet — see
KNOWN_LIMITATIONS.md). These arrive in later milestones.

## Verification

- All PHP source files pass `php -l` (verified with a real PHP 8.2.32 CLI).
- `composer install` succeeds for real (network was unavailable during M1's
  build sandbox); `phpcs` (WPCS + PSR-12) and `phpstan` (level 8) run clean —
  **project-wide, with no explicit path arguments** — i.e. `composer lint` and
  `composer analyse` as documented in BUILD_PIPELINE.md now actually work.
  Before M2.5 both were silently broken: `.phpcs.xml`'s `<file>` list and
  `.phpstan.neon`'s `paths` list both referenced `admin/`, `frontend/`,
  `blocks/` directories that don't exist yet (they arrive with M3/M5/M6),
  which made bare `phpcs`/`phpstan analyse` invocations fail outright.
- Every M1 + M2 file is clean under both tools at the versions currently
  installed (`squizlabs/php_codesniffer` 3.13.5, `phpstan/phpstan` 1.12.33,
  `wp-coding-standards/wpcs` 3.3.0, `php-stubs/wordpress-stubs` 6.9.4). Where a
  finding was a genuine third-party-stub precision gap rather than a real bug
  (WP_REST_Controller property covariance, `wpdb::prepare()`'s nullable
  return, generic-template stub functions given `mixed`, etc.), it's a
  narrowly-scoped, commented ignore — never a blanket suppression — in
  `.phpstan.neon` or an inline `phpcs:ignore`/`@phpstan-ignore-next-line`.
- No PHPUnit test suite exists yet (`tests/` is not created) — that is M11's
  scope per ROADMAP.md, unchanged by this milestone.

## Known follow-ups

- Provide `phpcs.xml.dist` / `phpstan.neon.dist` if not already present, and
  wire CI to run lint + analyse + test on push. `phpstan-bootstrap.php` (new
  in M2.5) must stay in sync with the `define()` calls in `kmd-docs-pro.php`
  if the version/DB-version constants change.
- Add `admin`, `frontend`, `blocks` back to `.phpcs.xml`/`.phpstan.neon` once
  those directories exist (M3/M5/M6).
- `.htaccess`/`index.html` hardening for `logs/` is created at runtime by the
  Logger; the shipped `logs/` contains only `.gitkeep`.
- Quick Edit field pre-fill (reading the row's current values into the inline
  edit form on open) needs the M6 admin JS bundle; the PHP-side fields and
  save handler are complete now.
