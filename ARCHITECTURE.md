# ARCHITECTURE.md

Authoritative description of how KMD Docs Pro is structured. Code must conform to this document.
Changes here require a matching update to `AI_MEMORY.md` (Decisions Log).

## 1. Guiding Principles
- **Single responsibility** per class; thin controllers, rich services, DB-only repositories.
- **Dependency Injection** everywhere via a PSR-11 container; no `new` for services, no static singletons in business logic.
- **Framework-agnostic core** where practical; WordPress touchpoints isolated behind services.
- **No SQL outside repositories.** No output without escaping. No input without sanitization + capability + nonce.
- **Everything overridable** by themes and via hooks; nothing hard-coded that a site owner may reasonably want to change.

## 2. Plugin Lifecycle
1. **Load** — `kmd-docs-pro.php` runs on plugin load. It:
   - Verifies PHP ≥ 8.2 and WP ≥ 6.4; if not, prints an admin notice and returns (never fatals).
   - Defines constants: `KMD_DOCS_PRO_VERSION`, `KMD_DOCS_PRO_FILE`, `KMD_DOCS_PRO_DIR`, `KMD_DOCS_PRO_URL`, `KMD_DOCS_PRO_MIN_PHP`, `KMD_DOCS_PRO_MIN_WP`.
   - Requires `vendor/autoload.php`.
   - Instantiates `KMD\DocsPro\Core\Plugin` and calls `boot()`.
2. **Activation** (`register_activation_hook`) — runs migrations, registers CPT/taxonomies once, flushes rewrite rules, seeds default settings.
3. **Boot** (`plugins_loaded`) — container built, providers registered & booted, hooks attached.
4. **Runtime** — request handled (admin screen, REST route, block render, or frontend doc view).
5. **Deactivation** — flush rewrite rules, clear scheduled events; no data destruction.
6. **Uninstall** (`uninstall.php`) — optional data removal gated behind a "delete data on uninstall" setting.

## 3. Bootstrap & Autoloading
- **Autoloading:** Composer PSR-4, `KMD\DocsPro\ → inc/`. No manual `require` of class files. `vendor/` is committed only in the release artifact, not necessarily in the repo (see DEPENDENCIES.md).
- **Bootstrap file** contains no business logic — only guards, constants, and handoff to `Core\Plugin`.

## 4. Dependency Injection
- `Core\Container` implements `Psr\Container\ContainerInterface`.
- Registration methods: `singleton($id, $factory)`, `bind($id, $factory)`, `instance($id, $object)`.
- Resolution: `get($id)` returns the resolved service; auto-wires constructor dependencies by type-hint when no explicit factory is registered.
- The container is created once in `Core\Plugin` and exposed via `kmd_docs_pro_container()` helper for edge cases (templates), but injection is always preferred.

## 5. Service Providers
Each provider implements `Core\Contracts\ServiceProvider` with `register(Container $c): void` and `boot(Container $c): void`.
- `register()` binds services only (no side effects).
- `boot()` attaches WordPress hooks and performs wiring.

Providers, current status (M1–M9, all real; boot order per
`Plugin::PROVIDERS`): `LoggingProvider`, `DatabaseProvider`, `CacheProvider`,
`CoreProvider`, `DocumentationProvider`, `SearchProvider`,
`RenderingProvider`, `BlocksProvider`, `SettingsProvider`, `MediaProvider`,
`NavigationProvider`, `QueueProvider`, `MaintenanceProvider`,
`AssetProvider`, `FrontendProvider`, `AdminProvider`, `RestProvider`,
`HealthProvider`. `DatabaseProvider` owns the `kmd_doc` post type/
taxonomies/tables/migrations/repositories (including the M9 job-queue
table); `DocumentationProvider` owns the document/category service layer,
admin list-screen wiring, and REST controller registration;
`RenderingProvider` (M3) owns the `template_redirect` reader takeover and
the rendering/theme/heading-processing/view-factory/shortcode services
(its M3-era `brand_color` settings-filter extension was removed in M6);
`SearchProvider` (M4, extended M9) owns the search indexer/maintenance/
service/controller, keeps the inverted index in sync with every document
save/trash/delete (queued by default since M9), registers the `/search/*`
REST routes, and wires the demo content admin tool. `BlocksProvider` (M5)
owns the Gutenberg block framework — see §7a. `SettingsProvider` (M6,
rewritten) owns the full Settings Engine — see §7b. `MediaProvider` (M7)
owns the Media Framework — see §7c. `NavigationProvider` (M8) owns the
Navigation/Version layer — see §7d. `CacheProvider`/`QueueProvider`/
`MaintenanceProvider` (M9) own the caching layer, background job queue,
and scheduled database maintenance respectively — see §7e. `AdminProvider`
(M6, rewritten) owns the "KMD Docs Pro" top-level admin menu and the admin
bundle's enqueue policy, in addition to its M1 enqueue-mechanism role.
(`ThemeProvider` from an earlier draft is superseded — theming is
`Services\ThemeService`, bound and booted by `RenderingProvider`, not a
separate provider.)

Boot order matters for one pair: `DatabaseProvider` boots before
`CoreProvider` so its migrations are registered with the `Migrator` before
`CoreProvider`'s boot triggers the in-place upgrade check (AI_MEMORY D-018).
Every other provider added since M5 (`BlocksProvider`, `MediaProvider`,
`NavigationProvider`, `CacheProvider`, `QueueProvider`,
`MaintenanceProvider`) has no ordering constraint relative to the rest of
the list — each resolves its dependencies from the container lazily, at
render/read/cron time, long after every provider has both registered and
booted (AI_MEMORY D-026/D-028/D-029/D-030). `BlocksProvider` is the one
exception with an *internal* ordering requirement: its own `boot()`
registers editor/style asset handles at `init` priority 5, one tick before
it registers block types at `init` priority 10, since
`register_block_type()`'s `editorScript`/`style`/`editorStyle`
string-handle references only take effect for handles that already exist.
Registration order never matters for any provider (every provider
registers before any boots).

## 6. Layered Responsibilities
| Layer | Directory | Responsibility |
|---|---|---|
| Bootstrap | root `kmd-docs-pro.php` | Guards, constants, handoff |
| Core | `inc/Core` | Plugin, Container, Providers, lifecycle, contracts |
| Admin | `inc/Admin` | List-screen columns/sorting/filtering/bulk actions, meta boxes, shortcode migration/import-export tools (thin, `Bootable`), the "KMD Docs Pro" top-level admin pages and the Settings Engine (`inc/Admin/Settings`, M6) |
| REST | `inc/Rest` | `WP_REST_Controller` subclasses (+ shared `AbstractController`), schema, permissions |
| Blocks | `inc/Blocks` | Gutenberg block framework — contracts, `AbstractBlock`, concrete blocks, `BlockRegistry`, `PatternRegistry`, `BlockCommentBuilder`, `DocumentationPatterns` (M5) |
| Services | `inc/Services` | Business logic / "engines" |
| Repositories | `inc/Repositories` | All persistence (CPT/taxonomy via WP APIs; custom tables via `$wpdb->prepare()`) |
| Models | `inc/Models` | Typed value objects / entities (`Document`, `DocCategory`, `DocVersion`) |
| Database | `inc/Database` | Schema definitions (`Schema`), migrations, migration runner (`Migrator`) |
| Interfaces | `inc/Interfaces` | Contracts implemented across layers |
| Helpers | `inc/Helpers` | Pure functions, prefixed global helpers |
| Templates | root `templates/` | Reader views + partials, theme-overridable (M3), resolved by `Core\TemplateLoader` |

Note: subdirectories are PascalCase (`inc/Core`, not `inc/core`) — see
AI_MEMORY.md D-010. `inc/controllers`/`inc/ajax`/`inc/traits` from an earlier
draft of this table were never built; admin request handling lives in
`inc/Admin` instead (see AI_MEMORY D-016).

## 7. The Engines (Services)
- **Documentation Engine** (`DocumentationService`) — CRUD orchestration for docs, ordering, hierarchy, breadcrumbs, prev/next.
- **Rendering Pipeline** (`RenderingService` + `TemplateLoader`, M3 — implemented) — resolves a template (theme override → plugin default), builds a view-model, renders, runs through content filters, returns HTML. Never echoes directly from services; returns strings. `Core\Providers\RenderingProvider` is the only caller that echoes, via its `template_redirect` hook.
- **Content Processing** (`HeadingProcessor`, M3 — implemented) — single-pass `DOMDocument` transform: assigns stable deduplicated `id`s to `h2`-`h6`, injects anchor-link controls, returns a flat outline consumed as both in-content anchors and the on-page Table of Contents.
- **View Assembly** (`DocumentViewFactory`, M3 — implemented) — builds the cached per-document view-model (keyed by post ID + modified time via `Services\Cache`) and the `popular()`/`recently_updated()` navigation lists. Content passed to `HeadingProcessor` is first run through `apply_filters('the_content', ...)` (M11.5 fix — this is what expands shortcodes and Gutenberg blocks; using raw `post_content` produced literal `[kmd_*]`/block-comment text in both the rendered body and the TOC).
- **Content Components** (`ShortcodeService`, M3 — implemented, M7/M11.5 — extended) — registers 31 shortcode tags backing the 30+ named content components in COMPONENT_LIBRARY.md; each delegates to an overridable `templates/partials/components/*.php` partial. Gutenberg blocks (M5, §7a) render through the exact same partials rather than duplicating markup (AI_MEMORY D-026). M7 added Image Card/File Attachment/Asset Grid/File List/Image Comparison and extended Download Card/Video/Gallery in place, all delegating to the new Media Framework (§7c) for their view-models rather than computing them inline. M11.5 added Table/Table Row/Table Cell and Button, closing what had been the only two genuine (no shortcode at all) content-component gaps since M5.
- **Search Engine** (`SearchIndexer` + `SearchService` + `SearchIndexRepository`, M4 — implemented) — write/read split mirroring `DocumentService`/`DocumentRepository`: `SearchIndexer` tokenizes and writes the inverted index (one row per `doc_id`/`term`/`field`, weighted title > alias > heading > keyword > excerpt > category/tag > slug > body), kept in sync incrementally by `SearchProvider` on every document save/trash/delete, with a batched full-reindex path; `SearchService` only ever reads it, returning ranked, visibility-filtered `SearchHit[]` with escaped-and-highlighted snippets, a prefix-expansion partial-match fallback, and 60-second result caching. The M3 search modal (`templates/partials/search-modal.php` + `assets/ts/frontend/search.ts`) now calls the real `GET /search` endpoint.
- **Settings Engine** (`SettingsService`, M6 — implemented, see §7b) — derives the full settings schema/defaults/sanitizer generically from every registered `Admin\Settings\Contracts\SettingsSection`; single option `kmd_docs_pro_settings`. `brand_color` (M3) now lives in `BrandingSection`, its original source of truth.
- **Analytics** (`Services\Analytics`, M6 — implemented) — a real, hookable seam (`kmd_docs_pro/analytics/*` filters) for view/search-volume tracking no backend ships with the plugin yet, plus one genuinely real method (`popular_categories()`) needing no external tracker. Consumed by the Dashboard's stat widgets.
- **Media Framework** (`Services\Media\*`, M7 — implemented, see §7c) — seven services (`MediaService`, `ImageService`, `GalleryService`, `VideoService`, `DownloadService`, `AssetManager`, `LightboxService`) handling responsive images, gallery layouts, video provider/chapter logic, download/file view-models, attachment-document relationships + upload security, and lightbox wiring — every one a thin wrapper over a WordPress core attachment/upload API, never a duplication of one.
- **Theme Engine** (`ThemeService`, M3 — implemented) — resolves brand-color override → CSS custom properties (`kmd_docs_pro/theme/tokens` filter); light/dark/system persisted client-side (`assets/ts/frontend/theme.ts`) with a synchronous FOUC-prevention bootstrap script (`ThemeService::bootstrap_script()`).
- **Version Snapshot Engine** (`VersionManager` + `DocVersionRepository`, M2 — still snapshot/list only) — a single document's immutable content-revision history. Distinct from the M8 Version Group Engine below (see §7d and AI_MEMORY D-029) — restore/diff of an individual snapshot remains unscoped future work.
- **Version Group Engine** (`VersionGroupService`, M8 — implemented, see §7d) — named documentation streams ("v1.0", "beta") with a status/default flag, real clone (full document-tree duplication), archive/restore, and a structural compare.
- **Navigation Engine** (`NavigationService` + `NavigationBuilder`, M8 — implemented, see §7d) — the sidebar's actual read path: an optional per-version manual override tree, falling back to the existing hierarchy tree filtered by version.
- **Related Content Engine** (`RelatedContentService`, M8 — implemented, see §7d) — ranks documents by shared categories/tags/indexed search terms.
- **Asset Pipeline** (`AssetService`) — reads `dist/manifest.json`, enqueues hashed JS/CSS with correct dependencies and `defer`/`type=module`.

## 7a. Block Framework (M5 — implemented)

**Contract.** `Blocks\Contracts\Block` defines `name()`, `metadata_path()`,
`render(array $attributes, string $content, WP_Block $block): string`.
`Blocks\AbstractBlock` implements `name()`/`metadata_path()` from a single
`protected const SLUG` each concrete block declares, so adding a block is:
(1) a `blocks/{slug}/block.json`, (2) a `Blocks\{Name}Block` class extending
`AbstractBlock` whose `render()` calls
`RenderingService::render_component()`, (3) one line in
`BlocksProvider::BLOCKS`. Nothing else changes.

**Every block is dynamic** — no `save()` markup is stored in `post_content`
beyond the block comment and its attributes; `register_block_type()` is
called with a `render_callback` only. This means every block renders through
the *exact same* `templates/partials/components/*.php` partial its M3
shortcode equivalent already uses — the reader frontend cannot regress,
because blocks are just a second way to produce the same PHP-rendered
markup (AI_MEMORY D-026).

**Registries.** `Blocks\BlockRegistry` and `Blocks\PatternRegistry` are
plain domain objects (not hook-aware) holding "what's registered" separate
from `BlocksProvider`'s "when it's registered" — the same split
`Database\Migrator` already established. `kmd_docs_pro/blocks/register` and
`kmd_docs_pro/blocks/register_patterns` let an integration add its own
blocks/patterns without touching `BlocksProvider`.

**InnerBlocks composition.** Container blocks (Card, Card Grid, Accordion,
Accordion Item, Tabs, Tab, Code Group, API Endpoint) use
`useInnerBlocksProps()`/`InnerBlocks.Content` for nested content.
`block.json`'s `"parent"` field restricts a child block's *global*
insertability (used only for Accordion Item → Accordion and Tab → Tabs,
since those genuinely only make sense nested); `allowedBlocks` passed to
`useInnerBlocksProps()` restricts what a *specific* InnerBlocks area
accepts (JS-side only). Card and Code deliberately have no parent
restriction — both are meaningful standalone as well as nested.

**Editor build.** `assets/ts/editor/` registers all 12 blocks via
`@wordpress/blocks`' `registerBlockType()`, written with
`@wordpress/element`'s `createElement()` (no JSX toolchain). `vite.config.js`
externalizes every `@wordpress/*` import against the `window.wp.*` runtime
globals WordPress itself provides — see BUILD_PIPELINE.md — so the shipped
editor bundle is ~8KB, not a multi-megabyte bundled copy of WordPress's own
packages.

**Migration.** `Services\ShortcodeMigrator` converts the 11 shortcode tags
that have a block equivalent into their block-comment form
(`Blocks\BlockCommentBuilder`, shared with `DocumentationPatterns` below),
recursively, leaving any shortcode without a block equivalent untouched.
`Admin\ShortcodeMigrationTool` exposes it as a per-document "Convert
Shortcodes to Blocks" row action on the Documents list — opt-in,
one-directional, nothing is converted automatically.

**Patterns.** `Blocks\DocumentationPatterns` builds 8 named starter patterns
(Getting Started, Installation Guide, API Reference, FAQ, Tutorial, Release
Notes, Troubleshooting, Changelog) entirely from the 12 registered blocks
plus WordPress core blocks (heading, paragraph, list, table), serialized
with the same `BlockCommentBuilder` the migrator uses, registered under the
"KMD Docs Pro" pattern category.

**Scope.** 12 of the 20 named content components from the M5 brief ship as
production-quality blocks (Callout, Badge, Divider, Card, Card Grid,
Accordion + Accordion Item, Tabs + Tab, Code Block, Code Group, API
Endpoint); the remaining components (Steps, Timeline, Keyboard Shortcut,
Download Card, File Attachment, Button, Link Preview, Responsive Table,
Video Embed, Image Gallery) stayed shortcode-only for now — a deliberate
"quality over quantity" scope call, not an oversight (AI_MEMORY D-026,
KNOWN_LIMITATIONS.md). The framework above makes adding each of them a
three-step, same-shape change. (M7 update: File Attachment, listed here as
"shortcode-only" but not actually built yet at M5 time, now genuinely
exists as `[kmd_file]` — same status as the others in this list, real
shortcode, no block. Button and Responsive Table are still fully
unimplemented — see KNOWN_LIMITATIONS.md.)

## 7b. Settings Engine & Admin Experience (M6 — implemented)

**Contract.** `Admin\Settings\Contracts\SettingsSection` declares `slug()`,
`label()`, `icon()`, `description()`, `fields()` (a `string => array` map:
`type`, `label`, `description?`, `default`, plus `choices`/`min`/`max` where
the type needs them), and `custom_html()` (escaped extra markup after the
generated fields, '' by default). A section is a pure declaration — it never
touches sanitization, persistence, or WordPress hooks directly.
`Admin\Settings\AbstractSettingsSection` supplies the two optional methods,
so a typical section only implements the first four.

**The engine is generic, not per-field.** `Services\SettingsService` derives
`defaults()`/`schema()` by iterating every registered section's `fields()`
once; `sanitize()` walks the resulting schema and dispatches by declared
`type` (`bool`, `int`, `text`, `textarea`, `css`, `url`, `color`, `select`,
`attachment`) — adding a new field anywhere in the plugin never requires
new sanitization code, only a new field declaration. `bool` fields resolve
absence-from-payload to `false` (see below); `select` validates against the
field's own `choices` keys, falling back to its default; `int`/`attachment`
clamp to declared `min`/`max` (attachment additionally floors at 0); `css`
strips HTML tags (`wp_strip_all_tags()`, the same approach WordPress core's
own Additional CSS control uses) while preserving valid CSS syntax.

**Registry.** `Admin\Settings\SettingsRegistry` holds the 12 built-in
sections (General, Appearance, Branding, Reader, Search, Editor, Media,
Navigation, Performance, Advanced, Developer, Import/Export — 42 fields
total) as a plain domain object, the same "what's registered, separate from
when" split `BlockRegistry`/`PatternRegistry` (M5) and `Migrator` already
established. `kmd_docs_pro/settings/register` lets an integration add its
own section.

**Two sanitize paths, one implementation.** `Core\Providers\SettingsProvider`
registers the single `kmd_docs_pro_settings` option with WordPress's own
Settings API, whose `sanitize_callback` delegates to
`SettingsService::sanitize()` (pure, stateless — defense in depth for any
code that calls `update_option()` directly). `Admin\SettingsPage`'s own
`admin-post.php` handler calls `SettingsService::update()` instead, which
sanitizes, persists via `Services\Options`, and fires
`kmd_docs_pro/settings/updated` (documented since M1, wired up now).

**One `<form>`, JS-only tab switching.** Every section's fields render into
the same `<form>` (`Admin\SettingsPage`); `assets/ts/admin/settings-tabs.ts`
only toggles which panel is `hidden`. This is why an unchecked `bool` field
can be resolved to `false` purely from its absence in the submitted
payload — every field, across every tab, is always present in one POST.

**A dedicated top-level admin experience**, entirely separate from the
existing `edit.php?post_type=kmd_doc` Documents menu (unchanged):
`Admin\AdminMenu` registers "KMD Docs Pro" → Dashboard / Settings / Tools /
System Health, each a subclass of `Admin\AbstractAdminPage` (a consistent
header plus an `icon()` helper — see §11 — `render_body()` is the only
method a new page needs to implement). `Admin\Screens` is the single source
of truth for page slugs/URLs.

**Branding/Appearance immediately affect the frontend.** Every field in
those two sections is read by `Services\ThemeService::tokens()` and
re-emitted as a `--kmd-*` CSS custom-property override through the exact
`kmd_docs_pro/theme/tokens` mechanism `brand_color` established in M3 — see
UI_DESIGN_SYSTEM.md's "M6 note" for the settings-to-token map. Fields that
don't map to a single token (spacing density, article text size, "system
font" typography) instead set `data-kmd-*` attributes on `<html>`, consumed
by attribute-selector rules in `assets/scss/frontend/_tokens.scss`.

**A circular-dependency risk, found and fixed.** `Admin\ImportExportTool`
needs `SettingsService` (to export/import the settings blob); building
`SettingsRegistry` (which `SettingsService` needs) requires eagerly
constructing every registered section, including
`Admin\Settings\Sections\ImportExportSection`. Constructor-injecting
`ImportExportTool` there would have created exactly the cycle the
container's guard rejects. Fixed by having that one section accept
`Core\Container` and resolve `ImportExportTool` lazily inside
`custom_html()` — called only after the registry has already finished
building and been cached. `Services\HierarchyManager` and
`Services\DocumentService` (both reachable from `ImportExportTool`'s own
dependency chain via `DocumentService`) read their one needed setting
directly via `Services\Options` instead of `SettingsService`, for the same
reason. See AI_MEMORY D-027 for the full trace and how it was verified
(a Reflection-based dependency-graph walk, since no WordPress runtime
exists in this sandbox to actually instantiate the container).

**Analytics foundation.** `Services\Analytics` is a real, hookable seam for
metrics the plugin doesn't track itself (`kmd_docs_pro/analytics/
most_viewed`/`searches_today`/`failed_searches_today`, all null/empty by
default) plus one genuinely real method (`popular_categories()`, sorted by
WordPress core's own per-term post counts) — the Dashboard renders an
honest empty state rather than a misleading zero when nothing has hooked
the tracking filters.

## 7c. Media Framework (M7 — implemented)

**Seven services, one provider, no rendering of its own.**
`Core\Providers\MediaProvider` binds seven `Services\Media\*` singletons —
`MediaService`, `ImageService`, `GalleryService`, `VideoService`,
`DownloadService`, `AssetManager`, `LightboxService` — every one a data/
validation layer only. Rendering stays exactly where it already lived
(`Services\ShortcodeService` + `templates/partials/components/*.php`), so
the Media Framework can never become a second, parallel rendering path.
`ShortcodeService` now injects all seven and delegates to them for every
Media-adjacent shortcode's view-model.

**Extend WordPress, never duplicate it.** Every method wraps a core
attachment/upload API: `MediaService::image_data()` wraps
`wp_get_attachment_image_src()`/`_srcset()`/`_sizes()`;
`ImageService::blur_placeholder()` wraps `wp_get_image_editor()` (works
with whichever of GD/Imagick the host actually has); `AssetManager::validate_mime()`
wraps `wp_check_filetype_and_ext()`. No new image-processing or
responsive-image dependency was added (DEPENDENCIES.md policy unchanged).

**Upload-time security is real, not decorative.** `MediaProvider::boot()`
hooks `upload_mimes` (adds/removes the `svg` MIME type per the
`svg_upload_enabled` Media setting, off by default) and
`wp_handle_upload_prefilter` (runs `AssetManager::validate_mime()` on every
upload, plus `AssetManager::validate_svg()` — a real `DOMDocument`-based
scan rejecting `<script>`/`<foreignObject>` elements, `on*` event-handler
attributes, external `href`/`xlink:href` references, and any element
outside a hard-coded safe-tag allowlist — on any `.svg` upload). This runs
for every upload through the normal Media Library, not just a
plugin-specific upload form.

**Gallery layouts are pure CSS.** `grid`/`masonry`/`carousel` (`slider` is
an accepted alias)/`justified` are keyed off one `data-kmd-gallery-layout`
attribute — `GalleryService::resolve_layout()` only validates/normalizes
the requested layout name, it never computes a packing/masonry algorithm in
PHP or JS. "Comparison"/"Before-After" (`[kmd_compare]`) is a separate
two-image component, not a gallery layout, since its drag-handle
interaction is fundamentally different from an N-image grid.

**Video chapters are self-hosted-video-only.** `VideoService::detect_provider()`
(moved from `ShortcodeService`, which now delegates rather than duplicating
the logic) and `parse_chapters()` back a chapter-seek feature that only
works for the `file` provider — seeking a native `<video>` element is a
one-line browser API; seeking a YouTube/Vimeo `<iframe>` would require
depending on each provider's own JS SDK just for this, out of scope for a
"foundation" (see KNOWN_LIMITATIONS.md).

**File Manager relationships live in attachment post meta.** `AssetManager`
stores which `kmd_doc` documents reference an attachment
(`_kmd_attached_documents`), its admin-assigned category
(`_kmd_asset_category`), and its version-replacement history
(`_kmd_asset_versions`) as post meta on the attachment post itself — no
schema change, no new table; DB version stays `2`. The attachment remains a
normal WordPress attachment post uploaded through the normal Media Library.

**Download count and PDF page count are hookable seams, not bundled
tracking.** `DownloadService::download_count()`/`pdf_page_count()` return
`?int`, both null until an integration hooks
`kmd_docs_pro/media/download_count`/`kmd_docs_pro/media/pdf_page_count` —
the same "honest empty state over a bundled tracker" pattern
`Services\Analytics` established in M6.

## 7d. Navigation & Version Management (M8 — implemented)

**Two tables, `Core\Providers\NavigationProvider` binds everything.**
`kmd_docs_version_groups` and `kmd_docs_redirects` (migration
`M0003_CreateNavigationTables`, DB version 3) back
`Services\VersionGroupService`/`Repositories\VersionGroupRepository` and
`Services\RedirectService`/`Repositories\RedirectRepository`.
`NavigationProvider` binds all eight new services, registers the
`kmd_version` query var, and resolves redirects on `template_redirect`
(gated on `is_404()` — never in conflict with `RenderingProvider`'s own
`template_redirect` takeover, since a request can never be both `is_404()`
and a matched `kmd_doc` singular/archive view).

**A version group is a named collection of documents, not a content
snapshot.** `Models\VersionGroup` (slug/label/status/is_default/sort_order)
is a completely different concept from the pre-existing
`Models\DocVersion`/`Services\VersionManager` (a single document's
immutable revision history, unchanged since M2) — see AI_MEMORY D-029 for
why these stayed two separate systems rather than merging. A document
belongs to a version via its existing `version_group()` meta value;
`VersionGroupService` provides create/update/archive/restore/set_default/
delete, plus two operations that go beyond simple CRUD:

- **`clone_version()`** duplicates every document in a source version into
  a brand-new version group, preserving hierarchy via a parent-before-child
  ID remap (the same technique `Admin\ImportExportTool`/
  `DemoContentGenerator` use for portable tree import) and reusing
  `DocumentService::create()` for every duplicate — never a second
  creation path. Each clone is tagged with an internal `_kmd_cloned_from`
  post meta pointing at its source document (not part of the public
  `Document` schema, the same "plugin-internal bookkeeping meta" pattern
  `Services\Media\AssetManager` established in M7).
- **`compare()`** structurally diffs two version groups (added/removed/
  changed/unchanged), matched via that same `_kmd_cloned_from` lineage —
  **not by slug**, since `kmd_doc` is one flat slug namespace and
  `wp_unique_post_slug()` always renames a cloned document's slug away
  from its source. Two version groups with no clone relationship compare
  as fully disjoint sets, an honest result rather than a false match.

**An untagged document belongs to whichever version is default.**
`Services\NavigationService::belongs_to_version()`'s explicit rule: a
document with `version_group() === ''` is treated as belonging to the
site's current default version group (or the empty-string "no versions
configured" default when none exists). This is the load-bearing rule that
keeps every pre-M8 document appearing in the sidebar exactly as before,
with zero migration, even after an admin configures and defaults a real
version group.

**The Sidebar Builder is additive, never a required configuration step.**
`Services\NavigationBuilder` stores an optional, per-version override tree
(unlimited nesting, hidden items, external links, section headings,
explicit ordering) as one validated/sanitized JSON option
(`navigation_overrides`). `Services\NavigationService::tree_for()` is the
sidebar's only read path: it uses the override when
`NavigationBuilder::has_override()` is true, otherwise auto-generates from
the existing `HierarchyManager::tree()` filtered to the active version —
so a site that never opens the Navigation Builder page keeps exactly the
same automatic navigation it always had. Every node (whichever source
produced it) is normalized to one shape
(`{type, document, label, url, icon, children}`) so
`templates/partials/sidebar.php` never needs to know which path produced
a given node. The admin editor (`assets/ts/admin/navigation-builder.ts`)
uses the native HTML5 Drag and Drop API for re-nesting, plus a
keyboard-operable move-up/move-down button pair for same-level reordering
(no third-party sortable library, consistent with every other admin
bundle module since M6).

**Redirects resolve on a 404, and a `post`-type target is always resolved
fresh.** `DocumentService::update()` compares a document's `get_permalink()`
before and after a write; if it actually changed (a slug edit or a
hierarchy move), `RedirectService::record_slug_change()` records a 301
from the old path to the document's ID — gated by the `redirects_enabled`
Navigation setting. `RedirectService::resolve_target_url()` re-resolves a
`post`-type target via `get_permalink()` on every hit rather than caching
the URL at creation time, so a redirect keeps working even if that
document's slug changes *again* later.

**Related Content reuses the M4 search index rather than re-tokenizing
content.** `RelatedContentService::related()` ranks by shared categories,
shared tags, and shared indexed heading/keyword terms — the last via a new
`SearchIndexRepository::terms_for_document()` method, the inverse of the
existing `score_documents()` query. Bounded to a handful of taxonomy
queries per call, never one query per document in the library.
"Frequently Read Together" is a hookable seam with no bundled co-view
tracking (`kmd_docs_pro/related/frequently_read_together`); "Popular"/
"Recently Updated" reuse `DocumentViewFactory`'s existing M3 methods
unchanged.

**The Broken Link Detector never makes a network request.** `LinkAuditService::scan()`
checks internal `<a href>` targets via `url_to_postid()` and Media
Framework shortcode `id=` attachment references via `get_post_status()` —
both local DB lookups, batched across every published document, cached for
24 hours via `Transients`. External link rot is explicitly out of scope
(one HTTP request per link doesn't fit a single admin-triggered request).

**Breadcrumb assembly moved from the template into a service.**
`Services\BreadcrumbService::items_for()` builds the full trail (Home →
version, when non-default → primary category, when assigned → hierarchy
ancestors → current document) in one place;
`templates/partials/breadcrumb.php` only renders the list it's given. A
new `kmd_docs_pro/breadcrumb/items` filter lets an integration fully
customize the assembled trail.

**Reading History / Continue Reading has no server-side storage layer.**
`Services\ReadingHistoryService` is a two-method settings gate
(`is_enabled()`/`continue_reading_enabled()`); the actual
recently-viewed list, reading-completion tracking
(`IntersectionObserver` on the end of the article), and "Continue reading"
prompt all live in `assets/ts/frontend/reading-history.ts`'s `localStorage`
store — the same "client-side, for anonymous visitors" pattern the M4
recent-searches feature established, since WordPress has no concept of an
anonymous visitor's identity to key server-side history against.

## 7e. Enterprise Performance, Scalability & Production Optimization (M9 — implemented)

**Enterprise Caching Layer** (`inc/Services/Caching/`, namespace `Services\Caching` —
named to avoid colliding with the pre-existing `Services\Cache` object-cache
wrapper class): `CacheKeys` (the one place every cache key shape is defined),
`CacheManager` (pool-scoped `remember()`/`warm()`/`forget()`/`flush_pool()`/
`flush_all()`, backed by the existing `Services\Cache` object-cache wrapper),
`CacheInvalidator` (the single hook-driven invalidation map — one document
save/trash/delete, taxonomy edit, settings update, navigation-override save,
or version-group change flushes exactly the pools it can affect), and
`RenderCache` (the full-page HTML cache built on top of `CacheManager`).
Six named pools: `breadcrumb`, `toc`, `nav_tree`, `search_results`,
`related`, `render` (the former `icon_sprite` pool was removed in M11.4
alongside the sprite system itself — `Support\Icon` is pure static PHP with
nothing left to cache) — there is deliberately no separate
`sidebar` pool (the sidebar partial is a pure function of `nav_tree` plus
view-only parameters, and caching it separately would duplicate the same
data at two layers) and no separate `version_meta`/`settings` pools either
(M10 cleanup: both were reserved-but-never-populated seams with no real
producer — removed rather than left as dead capacity; `SearchService`'s
own result cache was migrated onto `search_results` in the same pass,
replacing its previous hand-rolled, invalidation-blind cache key).

Because WordPress's `wp_cache_*()` API has no "delete every key matching a
prefix" primitive, each pool's key is stamped with an integer "epoch"
(stored in one option, `cache_pool_epochs`); `flush_pool()` just increments
that pool's epoch, orphaning every previously-built key for it in O(1) —
the standard technique for prefix-style invalidation against a backend that
can't enumerate its own keys. `CacheManager::remember()` also enforces one
uniform security rule for the whole layer: it bypasses the cache entirely
(always recomputes, never reads or writes) whenever
`current_user_can('edit_kmd_docs')` is true, so nothing here can ever serve
draft/hidden content meant only for a public reader to someone who can see
more — this single rule satisfies "never cache personalized or
security-sensitive data" for every pool at once, rather than each call site
needing its own judgment call.

`RenderCache::remember_page()` caches the *complete* HTML output of a
`kmd_doc` singular/archive request (gated by the `render_cache_enabled`
Performance setting) — by the time it runs, every expensive input
(heading/TOC processing, the navigation tree, breadcrumbs, related content)
has already gone through its own `CacheManager`-backed data cache, so this
is deliberately the *only* place the final assembled string itself is
cached, avoiding the double-caching-the-same-thing anti-pattern.

**Background Processing Engine** (`inc/Services/Queue/`): a WP-Cron-backed
job queue, not a third-party dependency (Action Scheduler was considered
and rejected — DEPENDENCIES.md's "minimal runtime deps" policy). A new
custom table `kmd_docs_jobs` (`Models\Job`/`Repositories\JobRepository`)
holds `type`/`status`/`payload`/`result`/`progress`/`attempts`/`run_after`.
`Services\Queue\QueueService` is the public dispatch API
(`dispatch()`/`cancel()`/`retry()`/`list()`/`counts()`);
`Services\Queue\JobHandlerRegistry` maps a job `type` string to the
callable that performs it; `Services\Queue\BackgroundProcessor` is the
actual cron-hooked consumer — claims a due batch
(`JobRepository::claim_batch()`, a claim-then-verify pattern, not a true
distributed lock — see that class's docblock), runs each job's handler,
and on failure re-queues with exponential backoff up to the job's own
`max_attempts` before marking it permanently failed.
`Core\Providers\QueueProvider` registers a custom 1-minute cron schedule
(core's shortest built-in interval is hourly) and every built-in handler:
`search_reindex_batch` (self-chaining — see below), `search_index_document`,
`cache_warm`, `db_maintenance`. A job that needs more than one batch to
finish (a full reindex) returns `done: false` plus a `next_payload`; the
processor enqueues one more job of the same type rather than the caller
managing pagination itself.

**Search Scalability**: `SearchIndexer::reindex_batch()` processes exactly
one page of documents (extracted from what used to be `reindex_all()`'s
inline loop); `reindex_all()` now just drives it to completion
synchronously in one request (the Tools-page "Rebuild Index" button), while
the `search_reindex_batch` queue job type drives the identical method
across many cron ticks instead — never one long-running request rebuilding
a 10,000+ document index. Every successful `index_document()` call stamps
an internal `_kmd_search_indexed_at` post meta
(`Repositories\SearchIndexRepository::META_INDEXED_AT`);
`Services\SearchMaintenanceService::find_stale()` compares that against
`post_modified_gmt` in one `LEFT JOIN` query (not a `get_post_meta()` call
per document) to find documents whose index has drifted, and `repair()`
queues a targeted `search_index_document` job for each. Incremental
indexing on save is now queued by default (`background_indexing_enabled`
Performance setting) rather than run inline during the save request,
falling back to the pre-M9 synchronous behavior when turned off.

**Database Optimization** (`inc/Services/Maintenance/`):
`DatabaseMaintenanceService` (orphaned search-index rows and redirects
left behind by documents deleted outside the normal write path, expired
transients — core has no bulk sweep for these — and old completed/
cancelled job rows), `OptimizationService` (turns raw signals into
plain-English recommendations: no persistent object cache, OPcache
disabled, stale/orphaned counts, tree caching disabled on a large
library), `QueryProfiler` (reads core's own `$wpdb->queries`, only
populated when both `SAVEQUERIES` and the `debug_profiling_enabled`
setting are on). `Core\Providers\MaintenanceProvider` schedules one daily
cron tick that runs cleanup and search repair when
`automatic_maintenance_enabled` is on.

**System Health** (`Admin\HealthPage`, expanded from the M6 diagnostics
page into a full production dashboard): Cache (per-pool hit/miss/
invalidation counts), Search (indexed/stale/orphaned/pending-queue
counts), Database (custom-table row counts + a "run maintenance now"
action), Rendering (render-cache hit/miss counts + optional query-timing
detail), Background Jobs (a paginated table with Cancel/Retry row
actions, admin_post-handled with the same capability+nonce guard every
other admin action in this plugin uses), and an expanded Environment
panel (OPcache/persistent-object-cache/WP-Cron detection, next
scheduled queue tick and daily maintenance run).

**Developer Instrumentation**: `Support\Timer::measure()` (a generic
callable-timing utility); new hooks `kmd_docs_pro/cache/hit`,
`/cache/miss`, `/cache/invalidated`, `/queue/job_dispatched`,
`/job_completed`, `/job_failed`, `/render/timing` (fired only when
`debug_profiling_enabled` is on) — see HOOKS_REFERENCE.md.

## 7f. Elementor Integration (M11.8/M11.9 — implemented)

**Soft dependency, not a Composer package.** `Core\Providers\ElementorProvider`
is the only place that knows Elementor might exist: `register()`/`boot()`
both return immediately unless `Integrations\Elementor\ElementorSupport::is_active()`
(`did_action('elementor/loaded')`, verified to fire before this plugin's own
`plugins_loaded` boot regardless of file-load order — AI_MEMORY.md D-039).
On an install without Elementor this provider registers zero hooks and
resolves zero widgets. A PHPStan `scanFiles` stub
(`phpstan-stubs/elementor.php`) declares the slice of Elementor's API this
integration references, since Elementor never ships in `vendor/`.

**Content-only, one pipeline.** `Integrations\Elementor\ElementorContentResolver::content_html_for( Document ): ?string`
is the single seam — both `DocumentViewFactory::for_document()` and
`SearchIndexer::build_rows()` call it first, falling back to the existing
`apply_filters('the_content', ...)` / `do_shortcode(do_blocks(...))`
pipeline unchanged when it returns `null`. It calls Elementor's own
documented `Frontend::get_builder_content_for_display()` rather than
relying on Elementor's `the_content` filter hook, since that hook's
callback requires `is_main_query()`/`in_the_loop()` — both false in this
plugin's loop-less reader templates. `HeadingProcessor` (pure
DOMDocument/XPath) needed no changes to extract headings from Elementor's
output. Asset loading needed no new code: Elementor's own
`Frontend::enqueue_styles()` hooks `wp_enqueue_scripts` (fired by WP core
from inside `wp_head()`, which both reader templates already call) and
independently detects a built-with-Elementor post via
`is_singular()`/`get_the_ID()`.

**Widgets.** `Integrations\Elementor\Widgets\AbstractKmdWidget` (extends
`\Elementor\Widget_Base`) plus 20 concrete widgets, registered by
`Integrations\Elementor\ElementorWidgetRegistry` under a "KMD Docs" panel
category. Every widget gathers Elementor control settings into the exact
view-model shape the matching `*Block::render()`/`ShortcodeService::render_*()`
method already builds, then calls the same
`RenderingService::render_component()` partial — output is identical
across shortcode, block, and Elementor by construction. List-shaped
components (Accordion, Tabs, Steps, Timeline, Card Grid, Code Group,
Gallery) use one self-contained widget with an Elementor Repeater control
rather than mirroring Gutenberg's InnerBlocks parent/child split — the
idiomatic Elementor pattern. Widgets deliberately do **not** use
constructor injection, unlike every other class in this codebase: Elementor
instantiates an actually-placed widget itself
(`Elements_Manager::create_element_instance()` calls
`new get_class($registered_instance)( $element_data, $element_args )`
positionally), so services are resolved lazily via `kmd_docs_pro_container()`
from within `render()`/`register_controls()` instead — the "edge context
where constructor injection is not possible" case that helper exists for.
Existing `[kmd_*]` shortcodes remain usable inside Elementor content via
`Widget_Base::parse_text_editor()`, Elementor core's own WYSIWYG-expansion
helper.

**CPT support.** `add_post_type_support( Schema::POST_TYPE, 'elementor' )`
on `init` priority 20 (after `DatabaseProvider`'s own `init` priority 10
`register_post_type()` call), only when Elementor is active and the
`elementor_enabled` Advanced setting (default on) is true.

## 8. Rendering Pipeline (detail)

**Reader takeover.** `Core\Providers\RenderingProvider` hooks
`template_redirect` (not `template_include`): for a `kmd_doc` singular or
archive request, it builds the view-model, renders the matching template, and
`echo`s a complete, self-contained `<!DOCTYPE html>` document followed by
`exit` — bypassing the active theme's `get_header()`/`get_footer()` entirely
so the reader never looks like a themed WordPress page (AI_MEMORY D-024).
`wp_head()`, `wp_body_open()`, and `wp_footer()` are still called at the
correct points inside that document, so plugins/themes hooking those actions
(analytics, SEO meta, admin bar) keep working.

`request → template_redirect → RenderingService::render($template, $viewModel)`
1. Build immutable view-model (arrays) — no DB calls inside templates. `DocumentViewFactory` assembles and caches the per-document view-model.
2. `TemplateLoader::locate($name)` checks `get_stylesheet_directory()/kmd-docs-pro/{name}.php`, then plugin `templates/{name}.php`, filterable via `kmd_docs_pro/template/locate`.
3. `kmd_docs_pro/view_model/{name}` filters the view-model immediately before render.
4. `TemplateLoader::evaluate()` renders in an isolated static-method scope (the one sanctioned use of `extract()` in the codebase — see AI_MEMORY "Gotchas").
5. `kmd_docs_pro/render/{name}` filters the rendered HTML string.
6. Return string to caller — `RenderingProvider::render_single()`/`render_archive()` are the only callers that `echo` it, at the very edge, followed by `exit`.

## 9. Template System
- Overridable path: `wp-content/themes/<theme>/kmd-docs-pro/{name}.php` — one flat override directory, mirroring the plugin's own `templates/{name}.php` structure (there is no separate `frontend/views`/`frontend/partials` split; an earlier draft of this document sketched one, but it was never implemented and M3 consolidated on a single `templates/` root — AI_MEMORY D-024).
- Partials in `templates/partials/`, full views (`single-kmd-doc.php`, `archive-kmd-doc.php`) at the `templates/` root. Content-component partials live in `templates/partials/components/` and are rendered via `RenderingService::render_component()`, which prefixes the lookup path.
- All dynamic values escaped at output (`esc_html`, `esc_attr`, `wp_kses_post`) — except previously-sanitized document body HTML being echoed by the shortcode-expansion partials, which is `wp_kses_post()`-sanitized at write time (`DocumentService::sanitize_common()`), matching core's own `the_content()` output policy; each such `echo` carries a scoped, justified `phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped`.

## 10. REST Architecture
- Namespace `kmd-docs-pro/v1`, registered by `RestProvider` on `rest_api_init`.
- Controllers extend `Rest\AbstractController` (itself a thin `WP_REST_Controller`
  subclass), define `get_item_schema()`, register routes with explicit
  `permission_callback` (never `__return_true` for writes).
- Read routes: public where docs are public, else capability-checked. Write routes: `current_user_can()` + nonce (`X-WP-Nonce`, validated by WordPress core before any `permission_callback` runs).
- Every permission check's result also passes through
  `kmd_docs_pro/rest/permission/{resource}.{action}` (e.g. `documents.create`)
  via `AbstractController::check_permission()`, so integrations can override
  authorization per route without re-registering it.
- Implemented: `DocumentController` (`/documents`, `/documents/tree`,
  `/documents/{id}`, M2), `CategoryController` (`/categories`,
  `/categories/{id}`, M2), `SearchController` (`/search`,
  `/search/suggestions`, `/search/recent`, `/search/reindex`,
  `/search/status`, M4). Still to come: `VersionController`,
  `SettingsController`, `FeedbackController` (M8) — the M6 Settings Engine
  is admin-page-only for now, not yet exposed over REST.
- See `REST_API.md` for the full endpoint contract.

## 11. Asset Pipeline
- Vite builds `assets/ts/**` and `assets/scss/**` → `dist/` with `dist/manifest.json` (pinned via `vite.config.js`'s `manifest` option — Vite 5 otherwise defaults to `dist/.vite/manifest.json`).
- `AssetService` maps logical handles → hashed files. Six entries exist as of M6: `frontend`/`frontend-style` (M3, reader), `editor`/`editor-style` (M5, block editor), and `admin`/`admin-style` (M6, the top-level admin experience — ~2.1KB JS / ~10KB CSS). `AdminProvider` enqueues the admin pair only on this plugin's own screens, resolved via the `kmd_docs_pro/admin/screens` filter (populated by `AdminProvider::add_plugin_screens()`).
- Scripts enqueued as ES modules; styles enqueued with theme tokens injected inline as `:root` custom properties by `ThemeService::inline_style()`.
- The editor entry (`assets/ts/editor/main.ts`) imports `@wordpress/*` packages, but `vite.config.js`'s `wordpressExternals()` Rollup plugin intercepts every such import at `enforce: 'pre'` and rewrites it to read from `window.wp.*` at runtime instead of bundling the real npm packages — WordPress core already ships and enqueues those packages as `wp-*` script handles, which `AssetService::register_entry()` declares as the editor bundle's dependencies. See BUILD_PIPELINE.md for the mechanism and AI_MEMORY D-026 for why `enforce: 'pre'` is required (without it, Vite's own resolver wins the race and bundles ~10,000 real modules instead of ~50 stub ones).
- The admin bundle's `assets/ts/admin/media-picker.ts` similarly wraps a WordPress core JS API (`wp.media()`, enqueued via `wp_enqueue_media()` only on the Settings screen) rather than adding a third-party media picker dependency, with a small ambient `Window.wp.media` type shim (same "usage-scoped ambient declaration" approach as the M5 editor build).
- `Support\Icon` (M11.4, replacing the M6 `Support\IconSprite` sprite-file service entirely) is a static, dependency-free icon library: `Icon::render($name, $args)` returns a complete, self-contained `<svg>...</svg>` string built from an internal path-data lookup — no `<symbol>`/`<use>`/`xlink:href`, no sprite file, no per-request read/cache step, since there is nothing left to read. Both the M6 admin pages and the M3 reader templates call it directly (or via `Support\IconHelper::render()` for document/nav-item icon slugs).

## 12. Caching

Superseded by the M9 Enterprise Caching Layer — see §7e for the full
architecture (`Services\Caching\CacheManager`/`RenderCache`/
`CacheInvalidator`, the pool + epoch-invalidation design, and the
"never cache for an editor" security rule). What remains true from M1-M8
and still applies underneath the M9 layer:

- `Services\Cache` (the low-level `wp_cache_*` wrapper, group
  `kmd_docs_pro`) and `Services\Transients` are the two primitives every
  higher-level cache — `CacheManager` included — is built on.
  `Services\HierarchyManager`'s document-tree cache (M2) still caches
  directly through `Services\Cache` rather than `CacheManager`, unchanged;
  it predates the M9 pool system and nothing required migrating it.
- Search results are still cached via `Services\Cache` directly in
  `SearchService::search()` (M4, unchanged) — 60 seconds per
  `(query, limit, can-see-drafts)` tuple, using the `search_cache_ttl`
  Performance setting.
- The search *index itself* (persisted rows in `kmd_docs_search_index`,
  not a cache) is kept in sync by `SearchProvider`/`SearchIndexer` on
  every document save/trash/delete — queued by default since M9 (see §7e)
  rather than always running inline during the save request.
- `Services\Transients` still backs expensive aggregates: the M4
  `search_index_meta` option (`last_reindexed_at`/counts/duration) and
  M8's `LinkAuditService` 24-hour scan cache, both unchanged.
- See PERFORMANCE_GUIDE.md for TTL policy and DATABASE.md for every cache
  and cron artifact's storage location.

## 13. Security (summary — see SECURITY_GUIDE.md)
Capability-gated actions, nonce-verified writes, sanitized input, escaped output, prepared statements only, least-privilege REST permissions, no untrusted deserialization, signed/validated file handling in Media Engine.

## 14. Testing (summary — see TESTING_PLAN.md)
Unit tests for services/repositories with Brain Monkey; integration tests against the WP test suite; e2e for critical reader flows. CI gates on lint + static analysis + tests.
