# Project State

> Living status board for KMD Docs Pro. Updated at the end of every milestone.
> **Last updated:** 2026-07-02 (end of M6).

## Snapshot

| Field | Value |
| --- | --- |
| Current version | `0.7.0` |
| Current milestone | **M6 — Premium Admin Experience & Settings Engine** ✅ complete |
| Next milestone | M7 — Media & Attachments / Theme & Version Engines |
| DB schema version | `2` (`kmd_docs_versions`, `kmd_docs_search_index`) — unchanged this milestone; every new setting lives in the existing `kmd_docs_pro_settings` option, no schema involvement |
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
| M6 | Premium Admin Experience & Settings Engine | ✅ Complete |
| M7 | Media & Attachments / Theme & Version Engines | ⏭️ Next |
| M8 | REST API surface | ⬜ Planned (Documents/Categories/Search now shipped; Versions/Settings/Feedback controllers remain) |
| M9+ | See ROADMAP.md | ⬜ Planned |

## What exists now (M1 + M2 + M3 + M4 + M5 + M6)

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
- **Settings Engine (M6)**: a reusable `Admin\Settings\Contracts\SettingsSection`
  framework — a section is a pure field-schema declaration (label,
  description, default, type, choices/min/max where relevant); adding a
  setting anywhere in the plugin is a two-step change (declare the field,
  read it where it's needed), never a bespoke admin-page template.
  `Admin\Settings\SettingsRegistry` holds the 12 built-in sections (General,
  Appearance, Branding, Reader, Search, Editor, Media, Navigation,
  Performance, Advanced, Developer, Import/Export — 42 fields total);
  `Services\SettingsService` derives the full schema/defaults generically
  from every registered section and is the single sanitizer both
  WordPress's Settings API (`register_setting()`'s `sanitize_callback`) and
  the plugin's own Settings page use.
- **"KMD Docs Pro" top-level admin menu (M6)**: Dashboard, Settings, Tools,
  System Health — a dedicated, branded admin experience entirely separate
  from the existing `edit.php?post_type=kmd_doc` Documents menu (M2,
  unchanged). Every page extends a shared `Admin\AbstractAdminPage` (icon
  sprite inlined once, consistent header) — see COMPONENT_LIBRARY.md #11/#28.
- **Dashboard (M6)**: welcome panel, quick actions, and six real-data
  widgets (documentation/search/category/version statistics, health status,
  system information) — every number is a live read from an existing
  repository/service (`wp_count_posts()`, `SearchService::status()`,
  `Services\Analytics`, the `Health` registry), nothing hardcoded.
- **Branding/Appearance settings immediately affect the frontend (M6)**, the
  same `ThemeService::tokens()`/`kmd_docs_pro/theme/tokens` mechanism
  `brand_color` used since M3: logo/dark-logo/favicon (Media Library
  attachment pickers), a secondary accent color, reader content width,
  overall layout width, sidebar width, corner radius, shadows on/off,
  spacing density, typography (system-font opt-out), and the default
  light/dark/system theme mode. `brand_color` itself is now owned by
  `BrandingSection` — `RenderingProvider`'s old inline filter extension was
  removed (AI_MEMORY D-027).
- **Navigation/Reader/Search/Editor/Media/Performance settings wired into
  real consumers (M6)**: sidebar collapse/sticky, TOC scroll-spy on/off,
  breadcrumbs/prev-next/reading-progress on/off, article text size, reading
  speed (feeds `DocumentService`'s reading-time estimate), search debounce/
  history/result-count/highlighting (`SearchService`), Code block/shortcode
  default language/line-numbers/wrap (`ShortcodeService`), gallery lazy-load/
  column cap, video autoplay-muted, search-result cache TTL, document-tree
  cache on/off, and search reindex batch size.
- **Tools page (M6)**: rebuild search index, regenerate demo content, clear
  caches, and download a debug report — every action calls an existing M1/M4
  service (`SearchIndexer::reindex_all()`, `DemoContentGenerator::generate()`,
  `Cache::flush_group()`), capability- and nonce-gated.
- **System Health (M6)**: extends the existing M1 `Health` registry with six
  new checks (database tables, search index coverage, permalinks, uploads
  writability, WP-Cron, REST API reachability) — the same registry Site
  Health's "Info" tab already reads, now also its own full diagnostics page.
- **Import/Export (M6)**: a real JSON export of settings/categories/
  documents/version history, and an import of the same shape (categories/
  documents resolved by slug, parent-before-child, since IDs aren't portable
  across installs) — `Admin\ImportExportTool`.
- **Advanced/Developer settings (M6)**: custom CSS (injected into the reader
  `<head>`, HTML-stripped at sanitize time), a render-timing debug comment,
  and an optional REST-route listing on the System Health page.
- **Admin asset pipeline (M6)**: a new `admin`/`admin-style` Vite entry pair
  (~2.1KB JS / ~10KB CSS), loaded only on this plugin's own admin screens
  (`kmd_docs_pro/admin/screens` filter). No third-party admin UI framework —
  settings-tab switching, the color-field sync, and the logo/favicon media
  picker (wrapping WordPress core's own `wp.media()`) are all hand-written,
  dependency-free TypeScript.

## What does NOT exist yet

10 of the 20 M3 content components have no block equivalent yet (Steps,
Timeline, Keyboard Shortcut, Download Card, File Attachment, Button, Link
Preview, Responsive Table, Video Embed, Image Gallery) — still fully
functional as shortcodes, just not authorable through the block inserter
(see KNOWN_LIMITATIONS.md and AI_MEMORY.md D-026). No dedicated Media Engine
yet (M7) — the M6 Media settings section tunes the M3 gallery/video
components that already exist, not a new attachment-management subsystem.
No Version restore/diff UI (M7) — `Services\VersionManager` can still only
snapshot and list. No `Rest\SettingsController`/`VersionController`/
`FeedbackController` (M8) — the Settings Engine is admin-page-only for now,
not yet exposed over REST. No admin JS bundle for the M2 Quick Edit
fields' pre-fill (still tracked, unrelated to the new M6 admin bundle,
which only loads on the new top-level menu's own screens). No self-hosted
fonts yet (system-ui font stack in effect — see KNOWN_LIMITATIONS.md).
Search has no true fuzzy/edit-distance typo tolerance yet (only
prefix-expansion partial matching — see KNOWN_LIMITATIONS.md), no
multilingual stemming/stopword sets, and reindexing runs synchronously in
one request rather than a batched background job (fine at the
hundreds-of-documents scale targeted today; a 10k+ corpus should move this
to WP-Cron/Action Scheduler — see KNOWN_LIMITATIONS.md). Analytics'
"Most Viewed"/"Searches Today"/"Failed Searches Today" dashboard cards are a
real, hookable architecture with no bundled tracking backend yet (deliberate,
per the M6 brief — see KNOWN_LIMITATIONS.md). These arrive in later
milestones.

## Verification

- All PHP source files pass `php -l` (verified with a real PHP 8.2.32 CLI).
- `composer install` succeeds for real (network was unavailable during M1's
  build sandbox); `phpcs` (WPCS + PSR-12) and `phpstan` (level 8) run clean —
  **project-wide, with no explicit path arguments** — i.e. `composer lint` and
  `composer analyse` as documented in BUILD_PIPELINE.md now actually work.
  `.phpcs.xml`'s `<file>` list covers `inc`, `templates`, `blocks`, and
  `kmd-docs-pro.php` — `inc/Admin/Settings` (M6) needed no new entry, it's
  already inside `inc`. `.phpstan.neon`'s `paths` list covers `inc`
  (already includes every M6 class automatically), `templates`, and
  `kmd-docs-pro.php`; `admin`/`frontend` source-directory entries were never
  needed there in the first place — those are TS/SCSS trees, not PHP.
- Every M1–M6 file is clean under both tools at the versions currently
  installed (`squizlabs/php_codesniffer` 3.13.5, `phpstan/phpstan` 1.12.33,
  `wp-coding-standards/wpcs` 3.3.0, `php-stubs/wordpress-stubs` 6.9.4;
  `composer.json`'s `analyse` script passes `--memory-limit=1G`, added in
  M5). Where a finding was a genuine third-party-stub precision gap rather
  than a real bug, it's a narrowly-scoped, commented ignore — never a
  blanket suppression — in `.phpstan.neon` or an inline
  `phpcs:ignore`/`@phpstan-ignore-next-line`.
- Frontend build is clean: `npm run lint:js` (ESLint), `npm run lint:css`
  (Stylelint), `npm run typecheck` (`tsc --noEmit`), and `npm run build`
  (Vite production build) all pass with zero errors, producing
  `dist/manifest.json`, `dist/js/frontend.*.js` (~64kB / ~23kB gzip),
  `dist/js/editor.*.js` (~8.4kB / ~2.3kB gzip, M5), `dist/js/admin.*.js`
  (~2.1kB / ~1kB gzip, M6), `dist/css/frontend-style.*.css` (~42kB / ~7.5kB
  gzip), `dist/css/editor-style.*.css` (~0.6kB, M5), and
  `dist/css/admin-style.*.css` (~10kB / ~2.3kB gzip, M6).
- The M6 Settings Engine (`SettingsRegistry` + all 11 field-declaring
  sections + `SettingsService`) was verified with a hand-built standalone
  PHP harness (no WordPress runtime available) that instantiates the real
  classes against minimal WP function stubs and checks: every section's
  fields round-trip through `defaults()`/`schema()` consistently (42 fields
  across 11 sections), the "an absent checkbox means false" rule holds,
  `int` fields clamp to their declared `min`/`max`, `select` fields fall
  back to their default on an invalid submitted value, `attachment` fields
  coerce to a non-negative int, and the `css` field type strips a `<script>`
  tag while preserving valid CSS — the same verification strategy used for
  `ShortcodeMigrator`/`DocumentationPatterns` in M5. A second,
  Reflection-based standalone harness walked every constructor in the
  `SettingsService`/`SettingsRegistry`/`Admin\ImportExportTool` dependency
  graph to confirm no circular dependency exists — a real risk this
  milestone hit and fixed (see AI_MEMORY D-027): `ImportExportTool` needs
  `SettingsService`, which needs `SettingsRegistry`, which needs
  `ImportExportSection` — resolved by having that one section resolve
  `ImportExportTool` lazily from the container inside `custom_html()`
  rather than via constructor injection, and by having
  `Services\HierarchyManager`/`DocumentService` read the one setting each
  needs directly via `Services\Options` rather than the full
  `SettingsService` (which sits downstream of the same registry).
- No WordPress runtime was available in this build sandbox to click through
  the actual admin screens, the reader page, or the block editor — all are
  verified by static analysis, a successful production build, and (for the
  settings engine, shortcode migrator, and block patterns) hand-built logic
  harnesses, not by manual browser testing. State this plainly rather than
  claiming the UI was clicked through.
- No PHPUnit test suite exists yet (`tests/` is not created) — that is M11's
  scope per ROADMAP.md, unchanged by this milestone.

## Known follow-ups

- Provide `phpcs.xml.dist` / `phpstan.neon.dist` if not already present, and
  wire CI to run lint + analyse + test on push. `phpstan-bootstrap.php` must
  stay in sync with the `define()` calls in `kmd-docs-pro.php` if the
  version/DB-version constants change (updated for the M6 version bump).
- Build the remaining 10 M3 content components as blocks (Steps, Timeline,
  Keyboard Shortcut, Download Card, File Attachment, Button, Link Preview,
  Responsive Table, Video Embed, Image Gallery) whenever a future milestone
  picks this up — the `Blocks\AbstractBlock` framework makes each a
  three-step addition, not a redesign.
- `.htaccess`/`index.html` hardening for `logs/` is created at runtime by the
  Logger; the shipped `logs/` contains only `.gitkeep`.
- Quick Edit field pre-fill (reading the row's current values into the inline
  edit form on open) still needs its own small admin-JS addition scoped to
  the Documents list screen — unrelated to the new M6 top-level admin
  bundle, which only loads on its own screens. The PHP-side fields and save
  handler are complete now.
- No self-hosted webfonts yet — the type stack falls back to `system-ui` (M3
  shipped `assets/fonts/` conventions in UI_DESIGN_SYSTEM.md but not actual
  font files; add them whenever brand fonts are chosen). The M6 Branding
  "Typography: System" option already lets a site opt out of requesting the
  brand font in the meantime.
- The Settings Engine is admin-page-only — no `Rest\SettingsController`
  exposes it over REST yet (M8).
- Analytics' "Most Viewed"/"Searches Today"/"Failed Searches Today" cards
  are real, hookable architecture (`Services\Analytics`) with no bundled
  tracking backend — an integration supplies the data via
  `kmd_docs_pro/analytics/*` filters; a first-party tracker is unscoped
  future work, not part of this milestone's brief.
- Search reindexing is synchronous (one request rebuilds the whole index) —
  fine today, but should move to a batched background job before a site
  reaches the 10k+ document range (KNOWN_LIMITATIONS.md).
- Search's "fuzzy matching / typo tolerance" is a prefix-expansion fallback,
  not true edit-distance fuzzy matching; a fixed English stopword list is
  used (no multilingual stemming yet) — both tracked as M4 scope decisions in
  KNOWN_LIMITATIONS.md, not oversights.
- The demo importer's `DemoContentTool` admin page is a classic
  `admin-post.php` form (no AJAX/progress bar) — still acceptable for a
  one-shot, infrequent local-testing action even now that the M6 admin JS
  bundle exists; revisit only if this specific page's UX becomes a real
  complaint, not merely because the tooling to improve it now exists.
