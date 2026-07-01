# Project State

> Living status board for KMD Docs Pro. Updated at the end of every milestone.
> **Last updated:** 2026-07-01 (end of M2).

## Snapshot

| Field | Value |
| --- | --- |
| Current version | `0.3.0` |
| Current milestone | **M2 — Documentation Engine** ✅ complete |
| Next milestone | M3 — Reader Frontend (rendering pipeline, templates, theme override) |
| DB schema version | `2` (`kmd_docs_versions`, `kmd_docs_search_index`) |
| Min PHP / WP | 8.2 / 6.4 |
| Runtime deps | `psr/container` |

## Milestone status

| ID | Milestone | Status |
| --- | --- | --- |
| M1 | Enterprise Core Foundation | ✅ Complete |
| M2 | Documentation Engine (data layer, REST, admin) | ✅ Complete |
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

- All PHP source files pass `php -l` (verified with a real PHP 8.2.32 CLI,
  see Known follow-ups).
- `composer install` now succeeds for real (network was unavailable during
  M1's build sandbox); `phpcs` (WPCS + PSR-12) and `phpstan` (level 8) were run
  against the actual toolchain for the first time this milestone.
- Every M2 file (new and modified) is clean under both `phpcs` and `phpstan`
  level 8. Two narrowly-scoped `.phpstan.neon` ignores were added for known
  `php-stubs/wordpress-stubs` precision gaps in `inc/Rest/*.php` (documented
  inline in the config).
- No PHPUnit test suite exists yet (`tests/` is not created) — that is M11's
  scope per ROADMAP.md, unchanged by this milestone.

## Known follow-ups

- **Pre-existing M1 lint/analysis debt, found while running the real toolchain
  for the first time this milestone**: `phpcs` reports `EscapeOutput`-sniff
  false positives on exception-message `sprintf()` calls in `Core\Container`,
  and `phpstan` level 8 reports 13 findings across `Core\Container`,
  `Core\ErrorHandler`, `Core\Hooks`, `Core\Lifecycle\Deactivator`,
  `Core\Providers\CoreProvider`/`LoggingProvider` (constants not visible to
  static analysis), and `Support\Filesystem`/`Support\Sanitizer` (stub
  precision gaps similar to the ones worked around in `inc/Rest`). None of
  this is new in M2; it was simply never checked before because M1's sandbox
  had no Packagist access. Triage in a follow-up pass, likely alongside M10
  (Security Hardening) or M11 (QA & Tests).
- Provide `phpcs.xml.dist` / `phpstan.neon.dist` if not already present, and
  wire CI to run lint + analyse + test on push.
- `.htaccess`/`index.html` hardening for `logs/` is created at runtime by the
  Logger; the shipped `logs/` contains only `.gitkeep`.
- Quick Edit field pre-fill (reading the row's current values into the inline
  edit form on open) needs the M6 admin JS bundle; the PHP-side fields and
  save handler are complete now.
