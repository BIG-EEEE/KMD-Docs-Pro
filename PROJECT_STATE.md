# Project State

> Living status board for KMD Docs Pro. Updated at the end of every milestone.
> **Last updated:** 2026-07-02 (end of M5).

## Snapshot

| Field | Value |
| --- | --- |
| Current version | `0.6.0` |
| Current milestone | **M5 — Premium Gutenberg Experience & Native Documentation Blocks** ✅ complete |
| Next milestone | M6 — Admin UI & Settings Engine |
| DB schema version | `2` (`kmd_docs_versions`, `kmd_docs_search_index`) — unchanged this milestone; blocks are a `post_content` authoring concern, no schema involvement |
| Min PHP / WP | 8.2 / 6.4 |
| Runtime deps | `psr/container` |
| Frontend build deps | `prismjs` (M3 — syntax highlighting) |
| Frontend build devDeps | `@wordpress/blocks`, `@wordpress/block-editor`, `@wordpress/components`, `@wordpress/element`, `@wordpress/i18n` (M5 — externalized at build time, never shipped in the bundle) |

## Milestone status

| ID | Milestone | Status |
| --- | --- | --- |
| M1 | Enterprise Core Foundation | ✅ Complete |
| M2 | Documentation Engine (data layer, REST, admin) | ✅ Complete |
| M2.5 | Foundation Stabilization (lint/analysis debt cleared) | ✅ Complete |
| M3 | Reader Frontend | ✅ Complete |
| M4 | Intelligent Search Engine + Demo Content Importer | ✅ Complete |
| M5 | Premium Gutenberg Experience & Native Documentation Blocks | ✅ Complete |
| M6 | Admin UI & Settings Engine | ⏭️ Next |
| M7 | Media & Attachments | ⬜ Planned |
| M8 | REST API surface | ⬜ Planned (Documents/Categories now shipped early; Versions/Search/Settings/Feedback controllers remain) |
| M9+ | See ROADMAP.md | ⬜ Planned |

## What exists now (M1 + M2 + M3 + M4 + M5)

The plugin boots through a dependency-injection container and a two-phase
service-provider system (M1), has a working documentation data layer (M2),
renders that data as a complete, production-ready reader experience (M3),
has a working search engine plus a demo content generator to exercise it
(M4), and now has a native block-editor authoring experience alongside the
existing shortcodes (M5):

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
- **Gutenberg Block Framework (M5)**: a reusable `Blocks\Contracts\Block` /
  `AbstractBlock` framework (`inc/Blocks/`) where adding a block is three
  steps (`block.json` + a `{Name}Block` class + one line in
  `BlocksProvider::BLOCKS`), a `BlockRegistry`/`PatternRegistry` pair
  holding "what's registered" separately from `BlocksProvider`'s "when," and
  a "KMD Docs Pro" inserter category. Every block is dynamic — no `save()`
  markup, `render_callback` only — so it renders through the exact same
  `templates/partials/components/*.php` partial its M3 shortcode equivalent
  already uses; the M3 reader frontend is unchanged by this milestone.
- **12 native blocks (M5)**, built to full production quality rather than
  spreading effort across all 20 M3 components superficially (a deliberate
  scope call, AI_MEMORY.md D-026): Callout (6 variants), Badge, Divider
  (new), Card, Card Grid, Accordion + Accordion Item, Tabs + Tab, Code
  Block, Code Group, API Endpoint. Full inspector controls, `RichText`/
  `PlainText` inline editing, `InnerBlocks` composition with restricted
  child nesting where appropriate, dark mode + responsive behavior (shared
  `style` handle loads into the editor canvas iframe automatically). Code
  Block gained line numbers, highlighted-line ranges, and a wrap toggle
  (also available on the `[kmd_code]` shortcode). The remaining 10 M3
  components (Steps, Timeline, Keyboard Shortcut, Download Card, File
  Attachment, Button, Link Preview, Responsive Table, Video Embed, Image
  Gallery) stay shortcode-only — see "What does NOT exist yet."
- **Shortcode-to-block migration (M5)**: a per-document "Convert Shortcodes
  to Blocks" row action (`Admin\ShortcodeMigrationTool` +
  `Services\ShortcodeMigrator`) converts the 11 shortcode tags with a block
  equivalent into their block-comment form, recursively and
  attribute-preserving; anything without a block equivalent is left
  untouched. Opt-in, one-directional, per document.
- **8 starter block patterns (M5)** (`Blocks\DocumentationPatterns`): Getting
  Started, Installation Guide, API Reference, FAQ, Tutorial, Release Notes,
  Troubleshooting, Changelog — built from the 12 new blocks plus WordPress
  core blocks (heading/paragraph/list/table).
- **Editor asset pipeline (M5)**: a new `editor`/`editor-style` Vite entry
  pair; `@wordpress/*` imports are externalized against WordPress core's own
  `window.wp.*` runtime globals (not bundled), keeping the editor bundle at
  ~8.4KB.

## What does NOT exist yet

10 of the 20 M3 content components have no block equivalent yet (Steps,
Timeline, Keyboard Shortcut, Download Card, File Attachment, Button, Link
Preview, Responsive Table, Video Embed, Image Gallery) — still fully
functional as shortcodes, just not authorable through the block inserter
(see KNOWN_LIMITATIONS.md and AI_MEMORY.md D-026). No settings UI beyond the
M1 foundation (the M3 `brand_color` setting has no admin control panel yet,
only the settings-schema plumbing), no media handling beyond what the M3
components need inline, no Version/Settings/Feedback REST controllers, no
admin/JS bundle (Quick Edit fields render but aren't pre-filled by JS yet —
see KNOWN_LIMITATIONS.md). No self-hosted fonts yet (system-ui font stack in
effect — see KNOWN_LIMITATIONS.md). Search has no true fuzzy/edit-distance
typo tolerance yet (only prefix-expansion partial matching — see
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
  `.phpcs.xml`'s `<file>` list now covers `inc`, `templates`, `blocks`
  (added in M5, root-level `block.json` metadata directory — a JSON tree,
  not PHP, but harmless to list) and `kmd-docs-pro.php`. `.phpstan.neon`'s
  `paths` list covers `inc` (which already includes `inc/Blocks`
  automatically — no separate entry was needed), `templates`, and
  `kmd-docs-pro.php`; `admin`/`frontend` (M6 admin bundle source
  directories) still don't exist and must not be added before they do.
- Every M1 + M2 + M3 + M4 + M5 file is clean under both tools at the versions
  currently installed (`squizlabs/php_codesniffer` 3.13.5, `phpstan/phpstan`
  1.12.33, `wp-coding-standards/wpcs` 3.3.0, `php-stubs/wordpress-stubs`
  6.9.4; `composer.json`'s `analyse` script now passes
  `--memory-limit=1G` — the default memory limit is no longer enough for a
  clean run now that `inc/Blocks` adds 12 more classes to analyse). Where a
  finding was a genuine third-party-stub precision gap
  rather than a real bug (WP_REST_Controller property covariance,
  `wpdb::prepare()`'s nullable return, generic-template stub functions given
  `mixed`, a documented-filter shape making a defensive `isset()` look
  redundant, etc.), it's a narrowly-scoped, commented ignore — never a
  blanket suppression — in `.phpstan.neon` or an inline
  `phpcs:ignore`/`@phpstan-ignore-next-line`.
- Frontend build is clean: `npm run lint:js` (ESLint), `npm run lint:css`
  (Stylelint), `npm run typecheck` (`tsc --noEmit`), and `npm run build`
  (Vite production build) all pass with zero errors, producing
  `dist/manifest.json`, `dist/js/frontend.*.js` (~64kB / ~23kB gzip),
  `dist/js/editor.*.js` (~8.4kB / ~2.3kB gzip, M5), `dist/css/frontend-style.*.css`
  (~41kB / ~7kB gzip), and `dist/css/editor-style.*.css` (~0.6kB, M5). The
  editor bundle's small size was empirically verified, not just assumed —
  an unminified diagnostic build was inspected to confirm `@wordpress/*`
  packages are read from `window.wp.*` at runtime rather than bundled.
- The `DocumentationPatterns`/`BlockCommentBuilder` pattern-building logic
  was verified with a hand-built standalone PHP harness (no WordPress
  runtime available) that instantiates the real classes with minimal
  function stubs (`__()`, `esc_html()`, `wp_json_encode()`) and checks every
  one of the 8 patterns' block-comment nesting is balanced and every
  attribute blob is valid JSON — the same verification strategy used for
  `ShortcodeMigrator` in M5's mid-milestone work.
- No WordPress runtime was available in this build sandbox to click through
  the actual reader page or the block editor — both the reader UI and the
  M5 editor experience are verified by static analysis, a successful
  production build, and (for the reader/migrator/patterns) hand-built
  logic harnesses, not by manual browser testing. State this plainly rather
  than claiming the UI was clicked through.
- No PHPUnit test suite exists yet (`tests/` is not created) — that is M11's
  scope per ROADMAP.md, unchanged by this milestone.

## Known follow-ups

- Provide `phpcs.xml.dist` / `phpstan.neon.dist` if not already present, and
  wire CI to run lint + analyse + test on push. `phpstan-bootstrap.php` must
  stay in sync with the `define()` calls in `kmd-docs-pro.php` if the
  version/DB-version constants change (updated for the M5 version bump).
- Add `admin` (admin JS bundle source + `.phpcs.xml`/`.phpstan.neon` entry)
  once that directory exists (M6). `blocks`/`editor` (M5) are done.
- Build the remaining 10 M3 content components as blocks (Steps, Timeline,
  Keyboard Shortcut, Download Card, File Attachment, Button, Link Preview,
  Responsive Table, Video Embed, Image Gallery) whenever a future milestone
  picks this up — the `Blocks\AbstractBlock` framework makes each a
  three-step addition, not a redesign.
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
