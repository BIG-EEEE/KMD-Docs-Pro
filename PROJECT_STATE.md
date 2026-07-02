# Project State

> Living status board for KMD Docs Pro. Updated at the end of every milestone.
> **Last updated:** 2026-07-02 (end of M4).

## Snapshot

| Field | Value |
| --- | --- |
| Current version | `0.5.0` |
| Current milestone | **M4 — Intelligent Search Engine + Demo Content Importer** ✅ complete |
| Next milestone | M5 — Blocks / Editor |
| DB schema version | `2` (`kmd_docs_versions`, `kmd_docs_search_index`) — unchanged this milestone; the search table's schema was already final as of M2, only its read/write code was missing |
| Min PHP / WP | 8.2 / 6.4 |
| Runtime deps | `psr/container` |
| Frontend build deps | `prismjs` (M3 — syntax highlighting) |

## Milestone status

| ID | Milestone | Status |
| --- | --- | --- |
| M1 | Enterprise Core Foundation | ✅ Complete |
| M2 | Documentation Engine (data layer, REST, admin) | ✅ Complete |
| M2.5 | Foundation Stabilization (lint/analysis debt cleared) | ✅ Complete |
| M3 | Reader Frontend | ✅ Complete |
| M4 | Intelligent Search Engine + Demo Content Importer | ✅ Complete |
| M5 | Blocks / Editor | ⏭️ Next |
| M6 | Admin UI & Settings Engine | ⬜ Planned |
| M7 | Media & Attachments | ⬜ Planned |
| M8 | REST API surface | ⬜ Planned (Documents/Categories now shipped early; Versions/Search/Settings/Feedback controllers remain) |
| M9+ | See ROADMAP.md | ⬜ Planned |

## What exists now (M1 + M2 + M3 + M4)

The plugin boots through a dependency-injection container and a two-phase
service-provider system (M1), has a working documentation data layer (M2),
renders that data as a complete, production-ready reader experience (M3),
and now has a working search engine plus a demo content generator to
exercise it (M4):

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
- **Reader Frontend (M3)**: a `template_redirect`-takeover renderer that
  produces a complete, self-contained three-column reader UI for `kmd_doc`
  singular/archive requests — no themed WordPress chrome. Left sidebar
  (collapsible unlimited-depth doc tree), content area (fluid typography, 20
  content components authored as shortcodes — callouts, cards, tabs, code
  groups with syntax highlighting, accordions, steps, timeline, badges, API
  blocks, download cards, video embeds, galleries, link previews), right TOC
  rail (scroll-spy, reading progress, reading time, badges), breadcrumbs with
  structured data, prev/next pager, light/dark/system theming with a
  brand-color override, a search modal UI foundation (no engine — see below),
  and WCAG AA accessibility + performance groundwork (SVG icon sprite, native
  `<details>` accordions, click-to-load video facades, `IntersectionObserver`
  scroll-spy, `prefers-reduced-motion` support).
- **Search Engine (M4)**: a real inverted index in `kmd_docs_search_index`
  (`Repositories\SearchIndexRepository`), built and kept in sync by
  `Services\SearchIndexer` (weighted tokenizer: title > alias > heading >
  keyword > excerpt > category/tag > slug > body), queried by
  `Services\SearchService` (ranked scoring, escaped-then-highlighted
  snippets, a prefix-expansion partial-match fallback, per-user recent-search
  history). Indexing is fully incremental — every `kmd_doc` save/trash/delete
  updates the index automatically (`Core\Providers\SearchProvider`), with a
  full-reindex path for bulk rebuilds. Two new document meta fields,
  `keywords`/`aliases`, let editors widen recall beyond what's literally in
  the title/body.
- **Search REST API**: `GET /search`, `GET /search/suggestions`,
  `GET /search/recent` (+`?clear=1`), `POST /search/reindex`,
  `GET /search/status` under `kmd-docs-pro/v1`, all capability/filter-gated
  (`Rest\SearchController`).
- **Search UI (M4)**: the M3 search-modal foundation now calls the real
  `/search` endpoint — debounced, `AbortController`-cancelable fetches,
  full keyboard navigation (arrows/enter/escape) via the ARIA combobox
  `aria-activedescendant` pattern, grouped-by-category and highlighted
  results, loading/empty states, and a `localStorage` recent-search list with
  a "Clear" control.
- **Demo Content Importer (M4)**: "KMD Docs Pro → Documentation → Demo
  Content" admin tool (`Admin\DemoContentTool` + `Services\DemoContentGenerator`)
  generates 10 categories and a realistic, 3-4-level-deep, ~130-document tree
  with hand-authored (not lorem-ipsum) content exercising every M3 content
  component (headings, PHP/JS code blocks, callouts, tabs, accordions,
  timelines, tables, API reference blocks), then automatically triggers a
  full reindex so search works immediately with no manual step. Safe to run
  repeatedly — existing categories are reused, not duplicated.

## What does NOT exist yet

No blocks (content components are shortcodes for now — see AI_MEMORY.md
D-024), no settings UI beyond the M1 foundation (the M3 `brand_color`
setting has no admin control panel yet, only the settings-schema plumbing),
no media handling beyond what the M3 components need inline, no
Version/Settings/Feedback REST controllers, no admin/JS bundle (Quick Edit
fields render but aren't pre-filled by JS yet — see KNOWN_LIMITATIONS.md).
No self-hosted fonts yet (system-ui font stack in effect — see
KNOWN_LIMITATIONS.md). Search has no true fuzzy/edit-distance typo
tolerance yet (only prefix-expansion partial matching — see
KNOWN_LIMITATIONS.md), no multilingual stemming/stopword sets, and reindexing
runs synchronously in one request rather than a batched background job (fine
at the hundreds-of-documents scale targeted today; a 10k+ corpus should move
this to WP-Cron/Action Scheduler — see KNOWN_LIMITATIONS.md). These arrive in
later milestones.

## Verification

- All PHP source files pass `php -l` (verified with a real PHP 8.2.32 CLI).
- `composer install` succeeds for real (network was unavailable during M1's
  build sandbox); `phpcs` (WPCS + PSR-12) and `phpstan` (level 8) run clean —
  **project-wide, with no explicit path arguments** — i.e. `composer lint` and
  `composer analyse` as documented in BUILD_PIPELINE.md now actually work.
  `.phpcs.xml`'s `<file>` list and `.phpstan.neon`'s `paths` list now cover
  `inc`, `templates` (added in M3 — the first of the M2.5-reserved
  `admin`/`frontend`/`blocks` paths to actually exist), and
  `kmd-docs-pro.php`.
- Every M1 + M2 + M3 + M4 file is clean under both tools at the versions currently
  installed (`squizlabs/php_codesniffer` 3.13.5, `phpstan/phpstan` 1.12.33,
  `wp-coding-standards/wpcs` 3.3.0, `php-stubs/wordpress-stubs` 6.9.4). Where a
  finding was a genuine third-party-stub precision gap rather than a real bug
  (WP_REST_Controller property covariance, `wpdb::prepare()`'s nullable
  return, generic-template stub functions given `mixed`, a documented-filter
  shape making a defensive `isset()` look redundant, etc.), it's a
  narrowly-scoped, commented ignore — never a blanket suppression — in
  `.phpstan.neon` or an inline `phpcs:ignore`/`@phpstan-ignore-next-line`.
- Frontend build is clean: `npm run lint:js` (ESLint), `npm run lint:css`
  (Stylelint), `npm run typecheck` (`tsc --noEmit`), and `npm run build`
  (Vite production build) all pass with zero errors, producing
  `dist/manifest.json`, `dist/js/frontend.*.js` (~64kB / ~23kB gzip), and
  `dist/css/frontend-style.*.css` (~40kB / ~7kB gzip).
- No WordPress runtime was available in this build sandbox to click through
  the actual reader page — the reader UI is verified by static analysis and a
  successful production build, not by manual browser testing. State this
  plainly rather than claiming the UI was clicked through.
- No PHPUnit test suite exists yet (`tests/` is not created) — that is M11's
  scope per ROADMAP.md, unchanged by this milestone.

## Known follow-ups

- Provide `phpcs.xml.dist` / `phpstan.neon.dist` if not already present, and
  wire CI to run lint + analyse + test on push. `phpstan-bootstrap.php` must
  stay in sync with the `define()` calls in `kmd-docs-pro.php` if the
  version/DB-version constants change (updated for the M3 version bump).
- Add `admin`, `frontend` (admin/editor bundles), `blocks` to
  `.phpcs.xml`/`.phpstan.neon`/`vite.config.js` once those directories exist
  (M5/M6).
- `.htaccess`/`index.html` hardening for `logs/` is created at runtime by the
  Logger; the shipped `logs/` contains only `.gitkeep`.
- Quick Edit field pre-fill (reading the row's current values into the inline
  edit form on open) needs the M6 admin JS bundle; the PHP-side fields and
  save handler are complete now.
- No self-hosted webfonts yet — the type stack falls back to `system-ui` (M3
  shipped `assets/fonts/` conventions in UI_DESIGN_SYSTEM.md but not actual
  font files; add them whenever brand fonts are chosen).
- `brand_color` has schema/default plumbing (`SettingsProvider`) and reads
  through to `ThemeService`, but no admin settings screen exists yet to set
  it through the UI (M6).
- Search reindexing is synchronous (one request rebuilds the whole index) —
  fine today, but should move to a batched background job before a site
  reaches the 10k+ document range (KNOWN_LIMITATIONS.md).
- Search's "fuzzy matching / typo tolerance" is a prefix-expansion fallback,
  not true edit-distance fuzzy matching; a fixed English stopword list is
  used (no multilingual stemming yet) — both tracked as M4 scope decisions in
  KNOWN_LIMITATIONS.md, not oversights.
- The demo importer's `DemoContentTool` admin page is a classic
  `admin-post.php` form (no AJAX/progress bar) — acceptable for a one-shot,
  infrequent local-testing action; revisit only if a future milestone adds
  the admin JS bundle for other reasons anyway.
