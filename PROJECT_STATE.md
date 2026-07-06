# Project State

> Living status board for KMD Docs Pro. Updated at the end of every milestone.
> **Last updated:** 2026-07-06 (end of M11.9).

## Snapshot

| Field | Value |
| --- | --- |
| Current version | `0.12.2` (unreleased changes staged in `CHANGELOG.md` under `[Unreleased]` — not yet version-bumped) |
| Current milestone | **M11.8/M11.9 — Elementor Content-Layer Integration** ✅ complete, live-verified against a real Elementor 4.1.4 install — see AI_MEMORY.md D-039 |
| Next milestone | M12 — Final release / comprehensive documentation pass; the REST API surface placeholder (Versions/Navigation/Redirects/Settings/Media/Feedback controllers) remains deferred further — see "Known follow-ups" |
| DB schema version | `4` (unchanged since M9 — M11.x sub-phases are UI/visual/bug-fix passes, no schema change) |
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
| M7 | Media & Asset Experience Platform | ✅ Complete |
| M8 | Navigation Intelligence & Version Management | ✅ Complete |
| M9 | Enterprise Performance, Scalability & Production Optimization | ✅ Complete |
| M10 | Accessibility, Internationalization & Enterprise Readiness | ✅ Complete |
| M11 | Premium UI, UX & Visual Design System | ✅ Complete |
| M11.1 | Critical Bug Fix Sprint (Production Readiness) | ✅ Complete |
| M11.2 | Icon slug rendering / component follow-ups | ✅ Complete |
| M11.3 | Design token overhaul (strict pixel-spec pass) | ✅ Complete |
| M11.4 | Remove the SVG Sprite System Entirely | ✅ Complete |
| M11.5 | Reader Re-skin + First-Ever Live WordPress Verification | ✅ Complete |
| M11.6 | Header Builder + Two More Live-Found Topbar Bugs | ✅ Complete |
| M11.6b | Archive Search Modal + Mobile Header Overflow Fixes | ✅ Complete |
| M11.7 | Dark-Mode Core Palette + Critical Cascade-Order Bug Fix | ✅ Complete |
| M11.8/M11.9 | Elementor Content-Layer Integration (20 widgets, soft dependency) | ✅ Complete |
| M12+ | Final release / comprehensive documentation pass; see ROADMAP.md | ⏭️ Next |

> **Milestone-numbering note**: as with M7/M8 (whose briefs each redefined
> the next placeholder milestone into something else), this M9 brief
> superseded `ROADMAP.md`/the prior snapshot's placeholder "M9 — REST API
> surface." That work is real and still needed — it now becomes M10. The
> live brief given at milestone time is always authoritative over the
> static `ROADMAP.md` template; this file is kept in sync with reality, not
> the template.

## What exists now (M1 through M11.1)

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
- **Media Framework (M7)**: seven services under `inc/Services/Media/`
  (`MediaService`, `ImageService`, `GalleryService`, `VideoService`,
  `DownloadService`, `AssetManager`, `LightboxService`), bound by a new
  `Core\Providers\MediaProvider`. Every service is a thin, typed wrapper over
  a WordPress core attachment/upload API (`wp_get_attachment_image_src()`,
  `wp_get_image_editor()`, `wp_check_filetype_and_ext()`, ...) — no
  duplicated responsive-image math, no bundled image-processing library.
- **Upload-time security (M7)**: `MediaProvider` hooks `upload_mimes` and
  `wp_handle_upload_prefilter` so every upload gets real MIME/extension
  cross-validation, and SVG uploads are rejected by default (Media setting
  `svg_upload_enabled`, off by default) — even when enabled, an uploaded SVG
  is parsed via `DOMDocument` and rejected if it contains `<script>`/
  `<foreignObject>`, an `on*` event-handler attribute, an external
  `href`/`xlink:href` reference, or any element outside a safe allowlist
  (`AssetManager::validate_svg()`).
- **5 new content components (M7)**, authored as shortcodes on the same
  `RenderingService::render_component()` pipeline every M3/M5 component
  uses: `[kmd_image]` (Image Card — alignment/radius/shadow/blur-or-skeleton
  placeholder/lightbox), `[kmd_file]` (File Attachment with an inline PDF
  preview), `[kmd_assets]`/`[kmd_asset]` (Asset Grid/File List), `[kmd_compare]`
  (Image Comparison drag-handle slider). `[kmd_download]`, `[kmd_video]`,
  `[kmd_gallery]`/`[kmd_gallery_item]` (all M3) were extended in place —
  attachment-ID-aware metadata, gallery layouts, video posters/captions/
  chapters/transcript — rather than duplicated into new tags. 27 shortcode
  tags total.
- **4 real gallery layouts (M7)**: `grid`/`masonry`/`carousel` (`slider` is
  an accepted alias)/`justified`, implemented as pure CSS strategies keyed
  off `data-kmd-gallery-layout` — no JS packing/layout engine. The carousel
  layout gets optional prev/next buttons (`gallery.ts`) as a progressive
  enhancement over native scroll-snap (which already works via touch swipe
  or trackpad without JS).
- **Lightbox (M7)** (`lightbox.ts` + `Services\Media\LightboxService`):
  keyboard navigation (arrow keys, escape), touch swipe, click-to-zoom,
  browser Fullscreen API toggle, captions, thumbnail strip, next-image
  preload, and a focus trap — opt-out via the Media setting
  `lightbox_enabled`. Standalone images (Image Card) and Gallery items are
  grouped for prev/next navigation by their nearest
  `[data-kmd-component="gallery"]` ancestor.
- **Video enhancements (M7)**: poster images, a WebVTT captions track,
  chapter markers, and a collapsed transcript `<details>` slot. Chapters are
  scoped to self-hosted (`file` provider) video only — seeking a native
  `<video>` element is trivial, seeking a YouTube/Vimeo `<iframe>` would
  require depending on each provider's JS SDK just for this, out of scope
  for a "foundation" (see KNOWN_LIMITATIONS.md). `Services\Media\VideoService`
  now owns provider detection; `ShortcodeService` delegates to it instead of
  duplicating the logic it had inlined since M3.
- **File Manager (M7)** (`AssetManager`): attach/detach a Media Library
  attachment to/from a `kmd_doc` document, an admin-assigned free-text
  category, and a version-replacement history — all stored as post meta on
  the attachment itself, mirroring how `Models\Document`'s
  `related_documents` field already relates one document to others.
- **Download count / PDF page count (M7)**: real, hookable seams
  (`kmd_docs_pro/media/download_count`, `kmd_docs_pro/media/pdf_page_count`)
  with no bundled tracking backend — the same "honest empty state over a
  bundled tracker" pattern M6's Analytics dashboard cards established.
- **9 new Media settings (M7)**: the existing `MediaSection` (3 M6 fields)
  gained `image_quality`, `gallery_style`, `lightbox_enabled`,
  `svg_upload_enabled` (default off), `placeholder_style`, and
  `download_layout` — no new section, per the Settings Engine's own
  "adding a setting is a two-step change" design.
- **8 new icons (M7)**: `zoom-in`, `zoom-out`, `expand`, `minimize`,
  `chevron-left`, `list`, `split`, `pdf` added to the self-authored inline
  SVG sprite (`assets/icons/sprite.svg`) — still no third-party icon font or
  Dashicons on the frontend.
- **Version Groups (M8)**: a new `kmd_docs_version_groups` table
  (`Models\VersionGroup`, `Repositories\VersionGroupRepository`,
  `Services\VersionGroupService`) — named documentation streams (e.g.
  "v1.0", "beta") with a status (draft/beta/stable/latest/archived) and an
  is-default flag, distinct from the M2 `DocVersion`/`VersionManager`
  per-document content-snapshot mechanism (unchanged). Real create, clone
  (full document-tree duplication preserving hierarchy/related-document
  links via a parent-before-child ID remap, tagged with an internal
  `_kmd_cloned_from` post-meta lineage marker), archive/restore,
  set-default, and a structural compare (added/removed/changed/unchanged,
  matched via that same clone-lineage marker) between two versions. An
  untagged document (`version_group() === ''`) is treated as belonging to
  whichever version is currently default, so existing M1–M7 content needs
  no migration and keeps appearing exactly as before even after version
  groups are configured.
- **Redirect Manager (M8)**: a new `kmd_docs_redirects` table
  (`Models\Redirect`, `Repositories\RedirectRepository`,
  `Services\RedirectService`). `DocumentService::update()` now records an
  automatic 301 redirect whenever a document's live permalink actually
  changes (slug or hierarchy move) — gated by the new
  `redirects_enabled` Navigation setting. `Core\Providers\NavigationProvider`
  resolves redirects on a genuine 404 (never intercepting a request
  `RenderingProvider` would otherwise render) and re-resolves a `post`-type
  target's URL fresh on every hit, so a redirect keeps working even if that
  document's slug changes *again* later.
- **Sidebar Builder / Navigation Service (M8)**: `Services\NavigationBuilder`
  stores an optional, hand-edited override tree per version (unlimited
  nesting, hidden items, external links, section headings, drag-and-drop
  reordering) as a validated/sanitized JSON option; `Services\NavigationService`
  is the sidebar's actual read path — it uses the override when one exists
  for the active version, otherwise auto-generates from the existing
  `HierarchyManager::tree()` filtered to that version. A version with no
  override configured needs zero admin interaction; navigation just works,
  exactly as before M8.
- **Related Content Engine (M8)**: `Services\RelatedContentService::related()`
  ranks other documents by shared categories, shared tags, and shared
  indexed heading/keyword terms (reusing the M4 search index rather than
  re-tokenizing content), bounded to a handful of taxonomy queries per call.
  Rendered as a new "Related Articles" section on every document (Navigation
  setting `show_related_articles`, default on). "Frequently Read Together"
  is a real, hookable seam with no bundled co-view tracking (the same
  "honest empty state" pattern M6's Analytics established); "Popular
  Guides"/"Recently Updated" reuse the existing M3
  `DocumentViewFactory::popular()`/`recently_updated()` methods unchanged.
- **Broken Link Detector (M8)**: `Services\LinkAuditService::scan()`, an
  admin-triggered (Tools-page-style) scan across every published document's
  raw content for internal `<a href>` links that don't resolve to a real
  post and Media Framework shortcode (`kmd_download`/`kmd_file`/`kmd_image`/
  `kmd_gallery_item`/`kmd_asset`) attachment references whose target no
  longer exists. Results cache for 24 hours via `Services\Transients`.
  External link rot is out of scope (would need a network request per link
  — see KNOWN_LIMITATIONS.md).
- **Breadcrumb upgrade (M8)**: `Services\BreadcrumbService::items_for()`
  now assembles the full trail (Home → version, when non-default → primary
  category, when assigned → hierarchy ancestors → current document) in one
  place; `templates/partials/breadcrumb.php` only renders the list it's
  given instead of building it inline. A new `kmd_docs_pro/breadcrumb/items`
  filter lets an integration fully customize the trail.
- **Real version selector (M8)**: the sidebar's version button (a static
  label since M3) is now a working `<select>` populated from every
  non-archived version group; switching versions navigates to the
  documentation home with a `?kmd_version=` query var
  (`Core\Providers\NavigationProvider` registers the query var;
  `RenderingProvider` resolves the "active version" — a document's own
  version when reading one, else the requested/default version on the
  archive — and asks `NavigationService` for that version's tree).
- **Reading History / Continue Reading (M8)**: entirely client-side
  (`assets/ts/frontend/reading-history.ts`, `localStorage`, the same
  "client-side for anonymous visitors" pattern the M4 recent-searches
  feature established) — no server-side per-visitor storage exists or is
  planned, since WordPress has no concept of an anonymous visitor's
  identity to key it against. Tracks recently-viewed documents, a reading-
  completion indicator (`IntersectionObserver` on the end of the article,
  a checkmark badge next to the reading-progress bar), and a "Continue
  reading" prompt on the documentation home. `Services\ReadingHistoryService`
  is a thin settings gate (`reading_history_enabled`/`continue_reading_enabled`),
  not a storage layer.
- **6 new Navigation settings (M8)**: the existing `NavigationSection` (6
  M6 fields, 12 total now) gained `show_related_articles`,
  `related_articles_count`, `version_selector_enabled`, `redirects_enabled`,
  `reading_history_enabled`, and `continue_reading_enabled` — no new
  section.
- **4 new admin pages (M8)**: Versions (create/clone/archive/restore/
  set-default/delete/compare), Navigation (the drag-and-drop Sidebar
  Builder, `assets/ts/admin/navigation-builder.ts` — vanilla TS, no
  third-party sortable library), Redirects (list/create/delete), and Link
  Audit (run scan / view cached results) — all under the existing "KMD Docs
  Pro" top-level menu, following the exact `AbstractAdminPage`/`Screens`/
  `admin_post.php` pattern every M6 admin page already established.
- **1 new icon (M8)**: `grip` (a drag-handle glyph for the Navigation
  Builder's draggable rows) added to the sprite — 59 symbols total.
- **Enterprise Caching Layer (M9, trimmed in M10)**: `inc/Services/Caching/`
  (`CacheKeys`, `CacheManager`, `CacheInvalidator`, `RenderCache`) — seven
  cache pools (breadcrumb, TOC, nav tree, search results, related, icon
  sprite, full-page render; the original `version_meta`/`settings` pools
  were removed in M10 as reserved-but-never-populated dead capacity, and
  `SearchService`'s own hand-rolled result cache was migrated onto the
  `search_results` pool so it finally gets real invalidation instead of a
  bare TTL), each invalidated by exactly the content/config changes that
  can affect it via one central
  `CacheInvalidator`. Every pool automatically bypasses caching for any
  signed-in user who can see draft/hidden content
  (`current_user_can('edit_kmd_docs')`) — the one rule that keeps the whole
  layer safe for personalized/security-sensitive content without every call
  site needing its own check. `RenderCache` caches the complete rendered
  HTML of a document/archive page for anonymous visitors
  (`render_cache_enabled` Performance setting).
- **Background Processing Engine (M9)**: a new `kmd_docs_jobs` table
  (`Models\Job`/`Repositories\JobRepository`) and a WP-Cron-backed queue
  (`Services\Queue\QueueService`/`JobHandlerRegistry`/`BackgroundProcessor`,
  a custom 1-minute cron schedule) — no third-party queue dependency.
  Built-in job types: `search_reindex_batch` (self-chaining across cron
  ticks for a 10,000+ document reindex), `search_index_document` (queued
  incremental indexing, on by default), `cache_warm`, `db_maintenance`.
  Failed jobs retry with exponential backoff up to their own
  `max_attempts` before being marked permanently failed. A System Health
  "Background Jobs" table lists every job with Cancel/Retry row actions.
- **Search scalability upgrades (M9)**: `SearchIndexer::reindex_batch()`
  processes one page at a time (extracted from what used to be
  `reindex_all()`'s inline loop); a full reindex can now run either
  synchronously in one request (unchanged Tools-page button) or as a
  self-chaining queued job across many cron ticks. Every indexed document
  is stamped with an internal `_kmd_search_indexed_at` post meta;
  `Services\SearchMaintenanceService` finds documents whose index has
  drifted from their current content (`find_stale()`) and queues a
  targeted re-index for exactly those documents (`repair()`), never a full
  rebuild to fix a handful of stale entries.
- **Database Optimization (M9)**: `inc/Services/Maintenance/`
  (`DatabaseMaintenanceService`, `OptimizationService`, `QueryProfiler`) —
  orphaned search-index-row/redirect cleanup, expired-transient sweeping,
  old-job purging, plain-English optimization recommendations (missing
  persistent object cache, OPcache disabled, stale search entries,
  document-tree caching disabled on a large library), and an opt-in
  query-timing readout (`SAVEQUERIES` + `debug_profiling_enabled`). Runs
  daily via cron when `automatic_maintenance_enabled` is on, or on demand
  from System Health.
- **System Health expanded into a production diagnostics dashboard (M9)**:
  the existing M6 page (`Admin\HealthPage`) gained Recommendations, Cache
  (per-pool hit/miss/invalidation counts), Search Index, Database (table
  row counts + "Run Maintenance Now"), Rendering (render-cache hit/miss +
  optional query-timing detail), and Background Jobs sections, plus an
  expanded Environment panel (OPcache/persistent-object-cache/WP-Cron
  detection, next scheduled queue tick and daily maintenance run).
- **6 new Performance settings (M9)**: the existing `PerformanceSection` (3
  M6 fields) gained `render_cache_enabled`, `render_cache_ttl`,
  `background_indexing_enabled`, `background_processing_batch_size`,
  `automatic_maintenance_enabled`, and `debug_profiling_enabled` — no new
  section.
- **Developer instrumentation (M9)**: `Support\Timer::measure()` (a
  generic callable-timing utility) and 7 new hooks —
  `kmd_docs_pro/cache/hit`, `/cache/miss`, `/cache/invalidated`,
  `/queue/job_dispatched`, `/job_completed`, `/job_failed`,
  `/render/timing` (the last one only fires when `debug_profiling_enabled`
  is on).
- **Icon sprite caching (M9)**: `Support\IconSprite` now caches the
  sprite's contents across requests via the M9 caching layer (keyed on the
  plugin version, so an update busts it automatically), on top of its
  existing per-request instance cache.
- **Accessibility, Internationalization & Enterprise Readiness (M10)**: a
  hardening pass across M1–M9, not a new feature milestone. Highlights:
  keyboard-operable video-chapter/lightbox-thumbnail controls (converted
  from bare `<img>`/`<li>` to real `<button>`s), a live-region status
  announcement + valid `role="group"` result grouping in the search modal,
  every admin success/error notice now carries `role="status"`/`role="alert"`,
  every admin data table header now has `scope="col"`, WCAG-AA-contrast
  `--kmd-color-success`/`--kmd-color-warning` tokens, and real keyboard
  indent/outdent controls in the Navigation Builder (closing the one
  drag-and-drop-only gap for cross-level re-nesting). Every user-facing
  frontend/admin TS string is now translatable via two new
  `wp_localize_script()` payloads (`kmdDocsPro.i18n`, `kmdDocsProAdmin.i18n`)
  read through `dom.ts`'s `t()`/`ta()` helpers. RTL support: sidebar
  drawer/TOC rail/breadcrumb+pager icons/timeline/callout accent
  border/nav-tree indentation converted to logical CSS properties or an
  explicit `[dir="rtl"]` mirror rule. A real, previously-shipped multisite
  bug was fixed — `Activator`/`Deactivator` never handled WordPress's own
  `$network_wide` activation-hook argument, so a network-activated site
  only ever got its database tables and role capabilities on whichever
  single site the hook happened to fire against; both now loop every site
  via `switch_to_blog()`, and a new `wp_initialize_site` hook provisions
  any site created afterward on an already-network-activated install.
  Caching layer cleanup: two reserved-but-never-populated pools
  (`version_meta`, `settings`) were removed, and `SearchService`'s own
  hand-rolled result cache was migrated onto `CacheManager`'s
  `search_results` pool, replacing a cache key with no real invalidation
  hook at all with one `CacheInvalidator` now correctly flushes on
  document/taxonomy changes.
- **Premium UI, UX & Visual Design System (M11)**: a visual-polish pass
  across the whole reader and admin — no architecture changes. New design
  tokens (`--kmd-shadow-xs/-xl`, `--kmd-radius-xl`, `--kmd-color-surface-raised`,
  `--kmd-color-overlay`, `--kmd-ease-out`, `--kmd-ls-tight`/`-wide`) extend the
  M3/M6 token system rather than replacing it. A real, previously-shipped gap
  was fixed: the reader's sidebar header and browser-tab title were sourced
  from `config/app.php`'s `app.name` (the plugin's own brand string, "KMD Docs
  Pro") instead of a site-configurable value; a new `documentation_title`
  General setting (default "Documentation") now drives `RenderingProvider`'s
  `$site_name` instead. A permanent "Powered by KMD Docs Pro" footer
  (`templates/partials/footer.php`, linking to
  `https://kwesimooredigital.com/kmd-docs-pro`) now renders on every reader
  page — intentionally not gated by any setting. Every remaining frontend
  Dashicon usage (document/nav-item icon fields, previously rendered as
  `<span class="dashicons {slug}">`, which only ever painted for logged-in
  users whose admin bar happened to load the Dashicons stylesheet — anonymous
  readers saw nothing) was replaced with the plugin's own SVG sprite via a
  new `Support\IconHelper::render()` helper; the icon meta/block fields are
  now documented as sprite icon names rather than dashicon slugs. Dark mode
  got its own `--kmd-color-success-text`/`-warning-text`/`-danger-text`
  tokens — the base `--kmd-color-success`/`-warning`/`-danger` tokens stay
  fixed across themes because they also serve as opaque API-method-badge
  backgrounds with white text; brightening them for dark-mode text contrast
  (the same problem M10 solved for light mode, in reverse) would have broken
  that white-on-badge contrast instead. The content/TOC grid is now capped
  and centered above a 1600px viewport so it doesn't stretch edge-to-edge on
  ultrawide monitors.
- **Critical Bug Fix Sprint (M11.1)**: a live WordPress test surfaced
  production issues; this milestone is exclusively fixes, no new features.
  The release-blocker — every SVG icon rendering blank — traced to
  `assets/icons/sprite.svg`'s root `<svg style="display:none">` wrapper, a
  well-documented WebKit/Safari bug where `<use>` can't render content
  from an ancestor with `display:none` even though the `<use>` itself is
  elsewhere in the visible DOM; changed to the standard
  `position:absolute;width:0;height:0;overflow:hidden` sprite-hiding
  technique. Separately, `Security\Nonces::url()` appended its nonce under
  `_wpnonce` while `Nonces::check_admin()` checked `_kmd_nonce` by
  default — a single shared-helper bug that silently broke every
  GET/link-triggered admin action in the plugin (Navigation Builder's
  Reset link, every Version Manager row action, Redirect Manager's
  Delete, Link Audit's Run Scan, Tools Page, Health Page, and
  Import/Export's Export link); one of these call sites
  (`ShortcodeMigrationTool`) had already independently worked around the
  bug by passing `'_wpnonce'` explicitly to `check_admin()`, which is now
  removed since the shared helper is fixed. Navigation Builder's Save
  button had its own second, independent nonce bug (a raw
  `wp_create_nonce()` call bypassing the shared namespacing helper).
  `SettingsPage::handle_save()` was unslashing `$_POST` before handing it
  to `SettingsService`, which unslashes every string-typed field again
  internally — a double `stripslashes()` pass that silently stripped
  literal backslashes from saved values (most visible in Advanced →
  Custom CSS). `Core\Lifecycle\Upgrader` now flushes every
  `CacheManager` pool on a detected version change, since an in-place
  file update doesn't fire the activation hook that would otherwise be
  the only other cache-invalidating event. A broad code-path audit of
  Settings, Dashboard, Search, Media components, and every Gutenberg
  block found no further defects — see AI_MEMORY.md D-033 for the full
  root-cause writeup.
- **Remove the SVG Sprite System Entirely (M11.4)**: the `<symbol>`/`<use>`/
  sprite-file architecture (already patched once in M11.1 for a WebKit
  rendering bug) is now fully replaced with self-contained inline `<svg>`
  markup, judged more reliable across the range of hosting environments a
  commercial plugin runs on than saving a handful of duplicate inline-SVG
  bytes. `Support\IconSprite` and `assets/icons/sprite.svg` are deleted
  (not deprecated); a new `Support\Icon::render($name, $args)` (PHP) and
  `assets/ts/shared/icons.ts` (the handful of icons built client-side) are
  now the only two places icon markup is produced. `Support\IconHelper`
  (document/nav-item icon slugs) now delegates to `Icon::render()`, public
  contract unchanged. The icon-sprite `CacheManager` pool was removed
  (nothing left to cache). The topbar brand lockup is now two lines — bold
  site name over a small uppercase "Documentation title" subtitle —
  matching a stricter "true copy" re-check against the reference design.
- **Reader Re-skin + First-Ever Live WordPress Verification (M11.5)**: a
  local WP+SQLite instance (served by PHP's built-in server) was the first
  real WordPress runtime any session has ever tested this plugin against —
  every prior milestone's "verified" claim was static analysis + standalone
  harnesses only. It immediately surfaced four previously-undiscoverable
  bugs, all now fixed (full write-up in AI_MEMORY.md D-035): **shortcodes
  and Gutenberg blocks never actually rendered on the live frontend**
  (`Document::content()`'s raw `post_content` was never run through
  `do_blocks()`/`do_shortcode()`/`the_content` anywhere — fixed in
  `DocumentViewFactory`, `SearchIndexer`, and `single-kmd-doc.php`); **the
  search modal 404'd on every query on a plain-permalink site** (naive URL
  string concatenation broke against `rest_url()`'s query-string form —
  fixed with a new `buildRestUrl()` helper in `assets/ts/frontend/dom.ts`);
  **the admin JS/CSS bundle never loaded on any of the 7 "KMD Docs Pro"
  submenu pages** (`AdminProvider` guessed at a WordPress-internal
  hook-suffix computation instead of reading the real value
  `add_menu_page()`/`add_submenu_page()` already return — `Admin\AdminMenu`
  now captures and exposes the real suffixes); **the Settings page's Save
  button did nothing on every tab** (`ImportExportSection`'s own upload
  `<form>` was nested inside the shared settings `<form>`, which silently
  closes the outer form early per HTML5 parsing rules — fixed by rendering
  any fields-less section as a sibling panel outside the form instead of
  inside it). Alongside the bug hunt: the reader frontend's visual design
  was re-skinned (token palette, sidebar accent bar + N-level animated
  collapse, pill-style tabs, card icon badges, code syntax colors), two new
  optional topbar links (GitHub/profile, `github_url`/`profile_url`
  Settings fields) were added, the previously-inert "Was this helpful?"
  feedback widget was wired up (client-side only, no backend), and two new
  content components — **Table** (`[kmd_table]`/`[kmd_table_row]`/
  `[kmd_table_cell]` + matching blocks) and **Button** (`[kmd_button]` +
  block) — close out the last two "no shortcode, no block, no partial at
  all" gaps `KNOWN_LIMITATIONS.md` had tracked since M5. A 10-angle
  automated code review of the whole session's diff caught and fixed
  several more real issues before landing: a sidebar accessibility
  regression (`inert` now applied on collapse), an `array_filter()` PHP
  gotcha silently dropping a literal `"0"` table header, triplicated
  content-expansion work consolidated to compute once and reuse, and a
  missing `setup_postdata()` around block rendering during batch reindexing.
- **Header Builder + two more live-found topbar bugs (M11.6)**: a follow-up
  live-browser session found two more real bugs the M11.5 re-skin left
  behind (full write-up in AI_MEMORY.md D-036). **The mobile hamburger
  button showed on desktop and did nothing when clicked there** — a CSS
  cascade ordering bug: `_layout.scss`'s `@media (width >= 960px) {
  .kmd-topbar__menu { display: none; } }` compiled *before*
  `_topbar.scss`'s own unconditional `display: flex` rule (source order
  follows `index.scss`'s `@use` list, `layout` before `topbar`), so the
  unconditional rule always won regardless of viewport — fixed by moving
  the hide rule into `_topbar.scss`, after the base rule, so both live in
  one file in the right order. **The topbar's bold brand text showed the
  raw WordPress site title instead of the configured "Documentation
  title"** — `topbar.php` had `get_bloginfo('name')` as the primary line
  and the actual `documentation_title` setting as a small subtitle,
  backwards from that setting's own description and from every other
  template's usage — fixed by dropping `bloginfo('name')` entirely and
  rendering `$site_name` as the sole brand line. Also added: an optional
  "Contact Support" link (`support_label`/`support_url` General settings)
  above the permanent "Powered by KMD Docs Pro" footer credit, and a new
  **Header Builder** (`KMD Docs Pro → Header`) — an admin-configurable,
  drag-and-drop (plus keyboard move-up/down) editor over the topbar's 7
  built-in chrome slots (brand, version, search, integration links, theme
  toggle, GitHub, profile) with toggle/reorder, plus fully custom
  admin-added link buttons (label/url/icon/target). Entirely optional —
  `Services\HeaderBuilder`/`HeaderService` mirror the M8 Sidebar Builder's
  "manual override, falls back to the fixed default otherwise" shape.
  `templates/partials/topbar.php` was restructured into a lookup table of
  per-type render closures plus a loop, so item order became a runtime
  property instead of a source-code property, reusing 100% of the existing
  per-type markup.
- **Archive search modal + mobile header overflow (M11.6b)**: two more
  live-found issues (AI_MEMORY.md D-037). The search modal never opened
  from the documentation home/archive page — `archive-kmd-doc.php` never
  echoed `$search_modal_html` at all, a pre-existing gap dating back to M4,
  not a regression from M11.5/M11.6 — fixed with the same line
  `single-kmd-doc.php` already had. Separately, everything `_topbar.scss`
  hides from the top bar at `≤767px` (version selector, integration links,
  GitHub/profile buttons, Header Builder custom links) had no mobile
  equivalent — fixed with a new `partials/header-actions.php` partial
  rendering the same items as a vertical list inside the hamburger drawer,
  shown only at that same breakpoint so exactly one copy is ever visible.
- **Dark-mode core palette + critical cascade-order bug fix (M11.7,
  AI_MEMORY.md D-038)**: `single-kmd-doc.php`/`archive-kmd-doc.php` were
  printing `wp_head()` (which enqueues the frontend stylesheet's own
  `:root` color defaults) *after* the theme override `<style>` block —
  identical `:root` specificity plus document order meant the stylesheet's
  defaults silently won, so `brand_color`/`accent_color`/`layout_width`/
  `enable_shadows` had never visibly worked on either template since M3.
  Fixed by moving `wp_head()` immediately after the bootstrap `<script>`.
  Separately, Branding gained a full per-mode "core palette": 5 new
  light-mode color fields (`bg_color`/`card_color`/`border_color`/
  `text_color`/`text_muted_color`) plus a `_dark` sibling for all 6 core
  fields (11 new setting keys total) — `ThemeService::tokens( 'dark' )` now
  reads the `_dark` variants and `inline_style()` emits a
  `[data-kmd-theme="dark"]` block alongside `:root`. No schema/REST/SCSS
  changes needed elsewhere (the settings schema, admin field renderer, and
  `_tokens.scss` dark selector were all already generic). Passes
  `composer lint`/`composer analyse` clean; live-verified against
  `C:\wp-kmd\wordpress` later the same day — the theme-override `<style>`
  block confirmed printing after every core stylesheet, configured accent
  color correctly taking effect.
- **Elementor content-layer integration (M11.8/M11.9, AI_MEMORY.md D-039)**:
  Elementor can now author a `kmd_doc` document's article body only — the
  reader shell (sidebar/header/footer/TOC/search/navigation/versioning)
  stays fully owned by KMD Docs Pro at all times, and the whole integration
  is a true soft dependency (`Core\Providers\ElementorProvider` no-ops
  entirely, zero hooks/bindings beyond one dependency-free checker class,
  when Elementor isn't active). `Integrations\Elementor\ElementorContentResolver`
  is the single seam both `DocumentViewFactory` and `SearchIndexer` check
  before falling back to the existing shortcode/block pipeline unchanged —
  one content pipeline, never a parallel one. 20 new Elementor widgets
  (`inc/Integrations/Elementor/Widgets/`), one per existing shortcode/block
  component, all render through the exact same `RenderingService::render_component()`
  partials, registered under a new "KMD Docs" panel category. Existing
  `[kmd_*]` shortcodes work inside Elementor content via Elementor's own
  `parse_text_editor()` WYSIWYG-expansion helper. Asset loading needed no
  new code — Elementor's own `wp_enqueue_scripts` hook already polices
  per-post loading correctly. `elementor_enabled` (Advanced settings,
  default on) is the admin off-switch. Two real bugs were found and fixed
  during live verification against a real Elementor 4.1.4 install: widgets
  can't use constructor injection (Elementor instantiates them itself,
  positionally, bypassing the container — fixed with lazy
  `kmd_docs_pro_container()` resolution instead), and cloning an
  Elementor-built document's version group produced a blank clone twice
  over (missing postmeta copy, then a `wp_slash()` gotcha corrupting the
  copied JSON) — both fixed in `VersionGroupService::clone_version()`.
  `VersionManager`'s append-only snapshot log deliberately does not gain
  Elementor-awareness (see "What does NOT exist yet").

## What does NOT exist yet

None of the 4 new M7 Media components (Image Card, File Attachment, Asset
Grid/File List, Image Comparison) have block equivalents yet —
shortcode-only, same authoring-surface gap as 7 of the original M3
components (Steps, Timeline, Keyboard Shortcut, Download Card, Link
Preview, Video Embed, Image Gallery — the latter three gained M7 shortcode
enhancements but still no block); all fully functional, just not in the
block inserter (see KNOWN_LIMITATIONS.md and AI_MEMORY.md D-026). Button
and Responsive Table were the only two components with no shortcode, no
block, and no partial at all — both were built in M11.5 (AI_MEMORY.md
D-035), closing this gap entirely. Download count and PDF page
count are hookable seams
(`kmd_docs_pro/media/download_count`, `kmd_docs_pro/media/pdf_page_count`)
with no bundled tracking backend — an integration supplies the numbers,
same pattern as M6's Analytics cards. Video chapters only work for
self-hosted video (YouTube/Vimeo would need their own JS SDKs — out of
scope, see KNOWN_LIMITATIONS.md). `Services\VersionManager`'s original
per-document snapshot mechanism (distinct from M8's version *groups*, see
above) still only snapshots and lists — no restore/diff UI for an
individual `DocVersion` content snapshot exists yet, unchanged, tracked for
a future milestone; its snapshot also does not capture `_elementor_data`
(M11.8, AI_MEMORY.md D-039) — deliberately out of scope, since nothing
reads the log back to restore from it anyway. Version-group `compare()` is a structural (added/
removed/changed-by-content-equality) comparison, not a line-by-line text
diff, and only recognizes two versions as comparable via the clone-lineage
meta `clone_version()` writes — two independently authored version groups
compare as fully disjoint sets (see KNOWN_LIMITATIONS.md). The Navigation
Builder's drag-and-drop reorders and nests; it has no undo/redo or a
"preview before save" step — a bad save can be undone by simply re-editing
or hitting "Reset to automatic navigation." Broken-link detection covers
internal links and Media Framework attachment references only — external
link rot (a link to a now-dead third-party page) isn't checked (would need
a network request per link — see KNOWN_LIMITATIONS.md). No
`Rest\SettingsController`/`VersionController`/`VersionGroupController`/
`RedirectController`/`FeedbackController`/`MediaController` (M10) — the
Settings Engine, Media Framework, and M8's whole Navigation/Version layer
are all admin/shortcode-only for now, not yet exposed over REST.
No admin JS bundle for the M2 Quick Edit fields' pre-fill (still tracked,
unrelated to the M6 admin bundle, which only loads on the top-level menu's
own screens). No self-hosted fonts yet (system-ui font stack in effect —
see KNOWN_LIMITATIONS.md). Search has no true fuzzy/edit-distance typo
tolerance yet (only prefix-expansion partial matching — see
KNOWN_LIMITATIONS.md), no multilingual stemming/stopword sets. Reindexing
can now run as a self-chaining batched queue job instead of one long
synchronous request (M9) — but the queue itself is WP-Cron-backed, not a
guaranteed-real-time or distributed system; see M9's own limitations below.
Analytics' "Most Viewed"/"Searches Today"/"Failed Searches Today" dashboard
cards are a real, hookable architecture with no bundled tracking backend
yet (deliberate, per the M6 brief — see KNOWN_LIMITATIONS.md).
`JobRepository::claim_batch()` (M9) is a claim-then-verify pattern, not a
true atomic distributed lock — safe for a single-server WP-Cron install,
theoretically racy on a multi-server WP-Cron setup (see
KNOWN_LIMITATIONS.md). Cache hit/miss/invalidation counters on the System
Health "Cache" panel (M9) only accumulate across requests when a
persistent object cache (Redis/Memcached) is active — on the default
per-request-only cache they reset every request, stated on the page
itself rather than presented as a true historical ratio. These arrive in
later milestones.

## Verification

- **M11.5 is the first milestone verified against a real, live WordPress
  instance** (local WP core + the `sqlite-database-integration` drop-in,
  served by PHP's built-in server, real Playwright browser automation via
  an installed system Edge). Every bullet below this one describes
  static-analysis/standalone-harness verification only — accurate for the
  milestone it was written for, but superseded wherever M11.5 re-tested the
  same surface live. Actually click-tested and confirmed working in a real
  browser: the reader frontend end-to-end (a real multi-level nested
  document tree, sidebar collapse at multiple simultaneous depths, dark
  mode, the search modal with real ranked/highlighted results, copy
  buttons, the feedback widget); every one of the 8 "KMD Docs Pro" admin
  pages (Dashboard, Settings — all 12 tabs, save round-trip, color picker,
  media picker — Tools, System Health, Versions, Navigation Builder,
  Redirects, Link Audit), including real create/save/scan actions on each;
  and the new Table/Button shortcodes and blocks with a hand-authored test
  document. Not exercised live: real MySQL (only SQLite, which is
  meaningfully slower for bulk writes — see the Tools → Rebuild Search
  Index caveat in "Known follow-ups"), a real multi-threaded web server
  (only PHP's single-threaded built-in server), and any third-party
  plugin/theme interaction.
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
- Every M1–M9 file is clean under both tools at the versions currently
  installed (`squizlabs/php_codesniffer` 3.13.5, `phpstan/phpstan` 1.12.33,
  `wp-coding-standards/wpcs` 3.3.0, `php-stubs/wordpress-stubs` 6.9.4;
  `composer.json`'s `analyse` script passes `--memory-limit=1G`, added in
  M5). Where a finding was a genuine third-party-stub precision gap rather
  than a real bug, it's a narrowly-scoped, commented ignore — never a
  blanket suppression — in `.phpstan.neon` or an inline
  `phpcs:ignore`/`@phpstan-ignore-next-line`; M7 added one such ignore
  (`DOMElement`/`DOMAttr::$localName` isn't ours to rename to snake_case);
  M8 added the same "`prepare()` only returns null for an empty query"
  pattern (`VersionGroupRepository::clear_default()`,
  `RedirectRepository::increment_hits()`) already used throughout the
  repository layer since M2, reused again in M9
  (`JobRepository`/`SearchIndexRepository`/`RedirectRepository`'s new
  methods, `MaintenanceRepository`). M9's `phpcs` run surfaces the same
  pre-existing `WordPress.NamingConventions.ValidHookName.UseUnderscores`
  warning class every prior milestone's slash-named hook already
  triggered (e.g. `kmd_docs_pro/queue/job_dispatched`) — an accepted,
  long-standing tradeoff (the `kmd_docs_pro/...` hook naming convention is
  the documented public contract, HOOKS_REFERENCE.md), not a new issue;
  `composer lint` reports 0 errors.
- Frontend build is clean: `npm run lint:js` (ESLint), `npm run lint:css`
  (Stylelint), `npm run typecheck` (`tsc --noEmit`), and `npm run build`
  (Vite production build) all pass with zero errors, producing
  `dist/manifest.json`, `dist/js/frontend.*.js` (~73kB / ~26kB gzip, grew
  in M8 with `version-selector.ts`/`reading-history.ts`),
  `dist/js/editor.*.js` (~8.4kB / ~2.3kB gzip, M5), `dist/js/admin.*.js`
  (~8.3kB / ~2.8kB gzip, grew in M8 with `navigation-builder.ts`),
  `dist/css/frontend-style.*.css` (~54kB / ~9.2kB gzip, grew in M8 with
  `_navigation.scss`), `dist/css/editor-style.*.css` (~0.6kB, M5), and
  `dist/css/admin-style.*.css` (~11.6kB / ~2.6kB gzip, grew in M8 with
  `_navigation-builder.scss`). M9 added no new frontend assets — it's a
  backend/admin engineering milestone, so these bundles are unchanged in
  size from M8.
- The M9 caching/queue/maintenance layer was verified with standalone PHP
  harnesses (no WordPress/MySQL runtime available in this sandbox, same
  strategy as M5–M8): one exercises `CacheManager`'s epoch-stamped key
  scheme against a stubbed `wp_cache_*()` in-memory store (confirms
  `flush_pool()` orphans every previously-built key for that pool while
  leaving other pools' cached values intact, and that `remember()` never
  reads or writes when a stubbed `current_user_can('edit_kmd_docs')`
  returns true); one exercises `JobRepository`'s claim/complete/fail state
  machine against a stubbed `$wpdb` (confirms a failed job under its
  `max_attempts` re-queues with a later `run_after` rather than
  terminally failing, and that `claim_batch()` only returns rows it just
  moved to `running`); one exercises
  `SearchIndexer::reindex_batch()`'s offset/`done` bookkeeping against a
  synthetic document set spanning multiple batch sizes (confirms the
  final batch's `done: true` matches the total count and no document is
  processed twice across batches). The Reflection-based DI-cycle harness
  (M6) was re-run with every new M9 class (18 services/repositories/
  models across `Services\Caching`, `Services\Queue`,
  `Services\Maintenance`, plus `Models\Job`) added to its checked-class
  list; no circular dependency was introduced. The settings-engine
  functional harness (M6) was re-run and now reports 60 fields across 11
  sections (was 54 after M8).
- The M8 Navigation/Version layer was verified with standalone PHP
  harnesses (no WordPress/MySQL runtime available in this sandbox, same
  strategy as M5–M7): one exercises `NavigationBuilder::save_tree()`/
  `get_tree()`/`has_override()`/`delete_tree()` against a stubbed
  `get_option()`/`update_option()` in-memory store (confirms recursive node
  sanitization, an unknown `type` string falling back to `document`, and
  the override round-trip); one exercises the exact regex patterns
  `LinkAuditService::find_broken_links()`/`find_broken_attachments()` use,
  copied inline, against a synthetic mixed internal/external/anchor/mailto
  link sample and a multi-shortcode-tag sample (confirms external links and
  non-`href`-bearing shortcodes are correctly excluded); one exercises
  `VersionGroupService::clone_version()`'s parent-before-child topological
  remap loop in isolation against a synthetic 4-document tree with a
  cross-branch `related_documents` reference (confirms creation order,
  parent-ID remapping to the *new* IDs, and that a related-doc reference
  outside the cloned set is dropped rather than left dangling). The
  Reflection-based DI-cycle harness (M6) was re-run with all eight new M8
  services/repositories, the 4 new admin pages, and `DocumentService`'s new
  `RedirectService` dependency added to its checked-class list (37 classes
  total, was 22 at the M7 checkpoint); no circular dependency was
  introduced. The settings-engine functional harness (M6) was re-run and
  now reports 54 fields across 11 sections (was 48 after M7).
- The M7 Media Framework was verified with three standalone PHP harnesses
  (no WordPress runtime available, same strategy as M5/M6): one exercises
  `VideoService::detect_provider()`/`parse_chapters()`/`format_timestamp()`
  against real URLs and a multi-chapter string (confirms sort-by-timestamp
  and `h:mm:ss`/`m:ss` formatting); one exercises
  `GalleryService::resolve_layout()` against a stubbed `SettingsService`
  (confirms the `slider`→`carousel` alias, invalid-layout fallback to the
  configured default, and column clamping); one exercises
  `AssetManager::validate_svg()` against four fixture files — a safe SVG,
  one with `<script>`, one with an `onload` attribute, one with an external
  `href` — confirming exactly the safe one passes. The Reflection-based
  DI-cycle harness (M6) was re-run with all seven new Media services and
  `ShortcodeService`'s three new constructor dependencies added to its
  checked-class list; no circular dependency was introduced. The
  settings-engine functional harness (M6) was re-run and now reports 48
  fields across 11 sections (was 42); a targeted spot-check confirmed all 6
  new `MediaSection` field defaults.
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
  the actual admin screens (including M8's 4 new ones), the reader page, or
  the block editor — all are verified by static analysis, a successful
  production build, and (for the settings engine, shortcode migrator, block
  patterns, and M8's navigation/version/link-audit logic) hand-built logic
  harnesses, not by manual browser testing. In particular, the Navigation
  Builder's actual drag-and-drop interaction and the Versions page's
  clone/compare admin-post round-trip were never exercised against a real
  `kmd_doc` post table — only their pure logic was. State this plainly
  rather than claiming the UI was clicked through.
- No PHPUnit test suite exists yet (`tests/` is not created) — M11 was a
  visual-design milestone with no test-infrastructure scope; still open for
  a future milestone per ROADMAP.md.

## Known follow-ups

- **M11.6**: the Header Builder's save/persist/reload round-trip and its
  effect on the live reader topbar (reorder, disable a built-in, add a
  custom link) were all verified live via Playwright; the "Reset to
  default header" admin-post action was only confirmed to *render* (the
  link appears once an override exists) — clicking it and confirming the
  option is actually deleted was not separately exercised in this session,
  though it shares `handle_reset()`'s exact code shape with
  `NavigationBuilderPage::handle_reset()`, which was exercised in M8. A
  built-in header slot can only be toggled off, never deleted from the
  list — this is a deliberate simplification (see AI_MEMORY.md D-036), not
  a bug: it keeps "all 7 built-ins are always present" an invariant the
  editor never has to reconcile against a separate "add a built-in back"
  picker, at the cost of an admin not being able to fully remove, say, the
  version selector's *slot* (only ever hide it).
- **M11.5**: Tools → "Rebuild Search Index" timed out (PHP's default 30s
  `max_execution_time`) against the SQLite test environment specifically —
  the fatal occurs inside the SQLite compatibility shim's own SQL
  translation layer, not in this plugin's code, and is very likely a
  non-issue on real MySQL hosting (SQLite-via-translation-layer is far
  slower than native MySQL at the ~9,500-row bulk insert a full reindex of
  the ~90-document demo set produces). Re-verify on real MySQL hosting
  before treating this as confirmed-broken; if it does reproduce, the
  existing M9 batched-queue reindex path (`search_reindex_batch` background
  job) is the already-built alternative to the Tools page's synchronous
  button. Three lower-priority findings from the same milestone's code
  review were reported but deliberately not fixed (see AI_MEMORY.md D-035's
  code-review section is silent on these three by design — they're
  right-sized to leave alone): the `variant`/`size`/`align` enum whitelists
  for the new Table/Button components are independently re-validated in
  three places each (the Block class, `ShortcodeService`, and the template
  partial) rather than validated once; `assets/ts/frontend/feedback.ts`
  uses a two-step remove-then-add pattern instead of the
  `classList.toggle(class, condition)` idiom the rest of this milestone's
  new/touched TS uses; and `SettingsPage::render_body()`'s fields-less-
  section-renders-outside-the-form fix (see D-035 Bug 4) is a correct proxy
  today but not an enforced invariant — a future `SettingsSection` with
  both real fields and a form-bearing `custom_html()` on the same tab would
  need its own explicit handling, not just append to the existing
  two-loop split.
- **M11.1**: no live WordPress install or real browser was available in this
  sandbox — every fix in this milestone was verified by tracing the actual
  request/render code paths (nonce action/field strings, sanitizer call
  chains, DOM selector agreement between PHP output and TS) to a provable
  root cause, not by clicking through a running site. State this plainly
  rather than claiming a live click-through, same as M3's original
  disclosure. The sprint's "visual polish to GitBook/Mintlify/Stripe/Vercel
  quality," full responsive audit (mobile/tablet/desktop), and cross-browser
  (Chrome/Firefox/Safari/Edge) verification items are inherently visual/
  interactive checks that need an actual browser — recommend a real
  browser-based QA pass (including the newly-fixed Safari SVG rendering)
  before the M12 release. `color-mix()` (badges/callouts tinting) and
  `:has()` (`html:has(.kmd-reader)` smooth-scroll in `_base.scss`) are both
  real CSS features with incomplete support in some older browser versions
  still in use — worth a support-matrix check against the plugin's actual
  target audience before final release; neither causes broken layout when
  unsupported, only a silently-skipped enhancement.
- **M10**: the Versions/Redirects/Link-Audit admin pages' stateful row
  actions (Set Default/Archive/Restore/Delete/Run Scan) remain `<a href>`
  GET links, not `<button>`s posting a form — they are fully keyboard
  operable today (a real, focusable link), but WCAG 4.1.2 best practice
  prefers a `button` role for an action rather than navigation. Converting
  them means moving from nonce-in-URL GET requests to POST forms across
  ~6 admin pages, deferred as a larger, separate change rather than rushed
  into this hardening pass. RTL coverage converted the highest-impact,
  structurally-significant physical CSS properties (sidebar drawer, TOC
  rail, breadcrumb/pager icon mirroring, timeline, callout accent border,
  nav-tree indentation in both the frontend and the admin Navigation
  Builder) to logical properties or an explicit `[dir="rtl"]` rule — the
  remaining, lower-impact physical properties scattered through
  `_media.scss`/`_code.scss`/`_cards.scss` were not exhaustively swept.
- **M11**: wp-admin has no RTL logical-property coverage at all (unlike the
  reader frontend's M10 pass) — deferred, since WP admin's own RTL stylesheet
  already handles the chrome around this plugin's admin pages, and auditing
  this plugin's own admin SCSS for RTL was judged out of scope for a "polish,
  don't redesign" milestone. `_media.scss`'s remaining physical left/right
  properties (video controls, lightbox, gallery) were likewise left as-is,
  same call as M10's.
- Provide `phpcs.xml.dist` / `phpstan.neon.dist` if not already present, and
  wire CI to run lint + analyse + test on push. `phpstan-bootstrap.php` must
  stay in sync with the `define()` calls in `kmd-docs-pro.php` if the
  version/DB-version constants change (updated for the M8 version bump).
- Build the remaining 10 M3 content components, plus M7's 4 new components
  (Image Card, File Attachment, Asset Grid/File List, Image Comparison), as
  blocks whenever a future milestone picks this up — the
  `Blocks\AbstractBlock` framework makes each a three-step addition, not a
  redesign.
- Download count and PDF page count are hookable seams with no bundled
  tracking backend (`kmd_docs_pro/media/download_count`,
  `kmd_docs_pro/media/pdf_page_count`) — an integration supplies the numbers;
  a first-party tracker is unscoped future work, not part of this
  milestone's brief (same pattern as M6's Analytics cards).
- Video chapters only work for self-hosted (`file` provider) video —
  extending this to YouTube/Vimeo would mean depending on each provider's
  own JS SDK just for seek support, deliberately out of scope for a
  "foundation" (KNOWN_LIMITATIONS.md).
- No Media, Settings, Version(-group), Navigation, or Redirect REST
  controller yet — all of M7's Media Framework and M8's whole Navigation/
  Version layer are admin/shortcode-only for now (M9).
- "Frequently Read Together" is a real, hookable seam
  (`kmd_docs_pro/related/frequently_read_together`) with no bundled
  co-view tracking — an integration supplies the list; a first-party
  tracker is unscoped future work (same pattern as M6's Analytics cards
  and M7's download-count seam).
- Broken-link detection doesn't check external links (would need a
  network request per link, per-document, across a scan that could span
  thousands of documents — genuinely out of scope for a single
  admin-triggered request; a future milestone could move this to a queued/
  cron-driven background check).
- Version-group `compare()` only recognizes two versions as the same
  underlying pages via the `_kmd_cloned_from` lineage meta `clone_version()`
  writes — comparing two independently authored version groups (never
  cloned from one another) returns everything as added/removed, since
  nothing establishes they represent the same content. A slug-based match
  was considered and rejected: `kmd_doc` is a single flat slug namespace,
  so `wp_unique_post_slug()` always renames a cloned document's slug away
  from its source, making slug matching unusable here (AI_MEMORY.md D-029).
- The Navigation Builder's drag-and-drop (HTML5 Drag and Drop API) is the
  only way to *re-nest* an item under a different parent — reordering
  within the same level has a keyboard-operable move-up/move-down button
  pair alongside it, so only cross-level moves require a pointer.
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
