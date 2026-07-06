# Changelog

All notable changes to KMD Docs Pro are documented here. The format is based on
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and this project adheres
to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

**M11.5/M11.6 — Reader re-skin, Header Builder, first live-WordPress
verification, and 8 critical production bugs found and fixed.** The reader
frontend was rebuilt to literally port a reference documentation site's HTML
structure, class naming, and CSS/interaction design (renamed to the `kmd-`
convention) while keeping every existing backend service, shortcode, block,
and REST endpoint unchanged. This is also the first time in the project's
history that the plugin was stood up against a real, running WordPress
instance and clicked through in a browser rather than verified by static
analysis alone — three separate live-browser sessions surfaced eight
previously-undetectable bugs in total, all fixed and re-verified live.

### Added

- **Elementor integration** (M11.8/M11.9): Elementor can now author a
  document's article body — the reader shell (sidebar, header, footer,
  TOC, search, navigation, versioning) stays entirely owned by KMD Docs
  Pro. A true soft dependency: installs without Elementor are completely
  unaffected. 20 new widgets under a "KMD Docs" panel category (Callout,
  Notice, Badge, Divider, Card, Card Grid, Accordion, Tabs, Steps,
  Timeline, Code Block, Code Group, API Endpoint, Table, Button, Download
  Card, File Attachment, Gallery, Image Comparison, Link Preview) render
  through the exact same partials the shortcodes and Gutenberg blocks use,
  so output is identical regardless of authoring surface. Existing
  `[kmd_*]` shortcodes work inside Elementor content. Search indexing, the
  table of contents, and version-group cloning all treat Elementor content
  as first-class input. A new "Enable Elementor editing" toggle (Advanced
  settings, on by default) lets admins disable the integration without
  deactivating the Elementor plugin itself.
- **Header Builder** (`KMD Docs Pro → Header`): an admin-configurable,
  drag-and-drop (plus keyboard move-up/down) layout editor for the reader
  top bar. Toggle and reorder the 7 built-in chrome slots (brand, version
  selector, search, integration links, theme toggle, GitHub button,
  profile button) and add fully custom link buttons (label, URL, optional
  icon, open-in-new-tab). Entirely optional — leaving it untouched renders
  the same fixed default header every install has always had.
- Optional "Contact Support" link (General settings: `support_label`,
  `support_url`) above the permanent "Powered by KMD Docs Pro" sidebar
  footer credit. Empty URL hides it, same convention as the GitHub/profile
  buttons.
- New `help-circle` icon in `Support\Icon`'s registry, and a public
  `Icon::names()` for admin icon-picker autocompletion.
- GitHub and Profile icon-buttons in the topbar, each shown only when its
  URL is configured — two new optional Settings fields (`github_url`,
  `profile_url`) on the General section.
- **Table** component: `[kmd_table]` / `[kmd_table_row]` / `[kmd_table_cell]`
  shortcodes plus matching Table / Table Row / Table Cell blocks — closes a
  gap that had existed since M5.
- **Button** component: `[kmd_button]` shortcode plus a matching Button
  block — closes the other gap that had existed since M5.
- `feedback.ts` wires up the previously-inert "Was this helpful?" widget in
  the TOC rail (client-side only, no persistence, matching its existing
  non-persistent design intent).
- `dom.ts`'s new `buildRestUrl()` helper constructs REST URLs correctly
  under both pretty permalinks and plain (`?rest_route=`) permalinks.
- N-level animated sidebar-group collapse (`grid-template-rows` transition
  on `.kmd-sidebar__children`, keyed per-node so it works at any nesting
  depth, not just one flat level).
- `copy.ts` gained an `execCommand('copy')` fallback for non-HTTPS/older
  browser contexts.
- Mobile drawer overflow (`partials/header-actions.php`, `.kmd-sidebar__actions`):
  the version selector, integration links, GitHub/profile buttons, and any
  Header Builder custom links — everything `_topbar.scss` hides from the top
  bar at `≤767px` — now reappear as a vertical list inside the hamburger
  drawer at that same width, instead of becoming unreachable on a phone.
  `version-selector.ts` now wires up every matching instance (`qsa`, not
  `qs`) since the version `<select>` can now exist in two places at once,
  only one of which is ever visible.
- **Dark-mode core palette**: Branding gained 5 new light-mode color fields
  (`bg_color`, `card_color`, `border_color`, `text_color`,
  `text_muted_color`) plus a dark-mode override for all 6 core palette
  fields (`brand_color_dark`, `bg_color_dark`, `card_color_dark`,
  `border_color_dark`, `text_color_dark`, `text_muted_color_dark`) — a site
  can now configure a genuinely different palette for dark mode instead of
  reusing its light-mode colors.

### Fixed

- **A `_load_textdomain_just_in_time` "translation loading triggered too
  early" notice appeared on both the frontend and wp-admin** whenever
  Elementor was active. `ElementorProvider` was reading a Settings value
  before `init` fired, which indirectly called a translation function too
  early (WordPress 6.7+ flags this). Fixed by deferring that read into the
  hook callbacks that actually need it, all of which only ever fire at or
  after `init`.
- **Cloning an Elementor-built document's version group produced a blank
  clone.** `VersionGroupService::clone_version()` only ever duplicated
  `post_content`, which Elementor leaves empty (its real content lives in
  `_elementor_data` postmeta) — fixed by copying that postmeta onto the
  clone, with a `wp_slash()` fix for a second bug this surfaced (reading a
  postmeta value and writing it straight back corrupts embedded quotes,
  since `update_post_meta()` always unslashes its input once).
- **The search modal never opened on the documentation home/archive page** —
  only from inside a single document. `archive-kmd-doc.php` never echoed
  `$search_modal_html` at all (it was in the view-model, RenderingProvider
  already passed it, the template just never rendered it) — a pre-existing
  gap dating back to when the search modal was introduced, unrelated to the
  M11.5 re-skin. Fixed by adding the same `echo $search_modal_html;` line
  `single-kmd-doc.php` already had.
- **Header Builder custom links, GitHub/profile buttons, integration links,
  and the version selector all vanished with no mobile equivalent** once
  the top bar's own `≤767px` responsive rules hid them — see the mobile
  drawer overflow entry above.
- **Shortcodes and Gutenberg blocks never rendered on the live frontend.**
  `DocumentViewFactory` and `SearchIndexer` now run document content
  through `apply_filters('the_content', ...)` / `do_blocks()`+`do_shortcode()`
  before further processing, instead of only ever seeing raw, unexpanded
  `post_content` — this affected every document containing a shortcode or
  block, on both the reader page and search results, from the moment those
  content types were introduced.
- **Search 404'd on any site using plain permalinks.** URL construction
  assumed the pretty-permalink REST path shape; `buildRestUrl()` now builds
  the correct URL for both permalink structures.
- **The entire admin bundle (CSS/JS) failed to load on all 7 plugin submenu
  pages**, leaving Settings and other admin screens unstyled and
  non-interactive. Root cause: `AdminProvider` guessed WordPress's internal
  hook-suffix naming instead of using the real value `add_menu_page()`/
  `add_submenu_page()` return. `AdminMenu` now records and exposes the
  actual hook suffix for every registered page.
- **Settings "Save Settings" did nothing on any tab.** The Import/Export
  section's file-upload form was rendered nested inside the main Settings
  `<form>`; per HTML5 parsing rules the browser closed the form-element
  pointer at the inner form's `</form>`, orphaning the Save button outside
  any form. `SettingsPage` now renders sections with their own
  `custom_html()`-based forms as siblings after the main form closes,
  instead of nested inside it.
- Sidebar collapse/expand no longer loses accessibility semantics: closed
  groups now also get `inert` (not just `hidden`/CSS height), so their
  contents are excluded from tab order and the accessibility tree while
  animating shut.
- Table header parsing (both the shortcode and the block code paths) no
  longer renders a blank `<th>` for an empty/whitespace-only header segment
  (a bare `array_filter()` was previously miscategorizing the literal
  string `"0"` as empty too, since fixed with an explicit predicate).
- `github_url`/`profile_url` Settings fields now use the `url` field type
  (was `text`), so they're validated/sanitized as URLs.
- `ButtonBlock`/`TableBlock` now sanitize boolean attributes via
  `Sanitizer::bool()` instead of a raw `(bool)` cast.
- Rebuilding the search index no longer risks losing global post context
  for the documents being reindexed — `SearchIndexer::build_rows()` now
  brackets shortcode/block expansion with `setup_postdata()`/
  `wp_reset_postdata()`, and expands each document's content exactly once
  per reindex instead of three times.
- **The mobile hamburger menu button showed on desktop and did nothing
  when clicked there.** A CSS cascade ordering bug: `_layout.scss`'s
  `@media (width >= 960px) { .kmd-topbar__menu { display: none; } }`
  compiled before `_topbar.scss`'s own unconditional `display: flex` rule
  (source order follows `index.scss`'s `@use` list), so the unconditional
  rule always won at every viewport. Moved the hide rule into
  `_topbar.scss`, physically after the base rule, so both live in one file
  in the correct order regardless of future `@use` reordering.
- **The topbar's bold brand text showed the raw WordPress site title
  instead of the configured "Documentation title" setting.** Dropped
  `get_bloginfo('name')` from the topbar entirely; `$site_name` (the
  `documentation_title` setting) is now the sole brand line, matching that
  setting's own description and every other template's existing usage.
- **Branding/Appearance color overrides never visibly took effect on either
  reader template, since M3.** `single-kmd-doc.php`/`archive-kmd-doc.php`
  printed `wp_head()` — which enqueues the frontend stylesheet's own `:root`
  color defaults — *after* the theme override `<style>` block. Both are
  `:root` selectors with identical specificity, so the stylesheet's default,
  printed later, always won the cascade tie-break. `brand_color`,
  `accent_color`, `layout_width`, and `enable_shadows` were all silently
  affected. Fixed by moving `wp_head()` to print immediately after the
  FOUC-prevention bootstrap script, before the override styles.

### Changed

- Design tokens (`_tokens.scss`), sidebar, topbar, code blocks, cards,
  tabs, callouts, and most other reader-frontend SCSS retuned to match the
  ported reference design's palette, radii, shadows, and motion curves —
  token *names* are unchanged, only values.
- `AdminProvider` no longer hardcodes a submenu hook-suffix prefix constant;
  it reads real hook suffixes from `AdminMenu` instead.
- `templates/partials/topbar.php` restructured from a fixed sequence of
  inline blocks into a lookup table of per-type render closures plus a
  loop over `Services\HeaderService::items()` — item order/visibility is
  now a runtime property (Header Builder override, or the same fixed
  default order as before) instead of a source-code property. Every
  built-in item's markup/escaping is unchanged from before this refactor.

## [0.12.2] — 2026-07-08

**Design token overhaul + Remove the SVG Sprite System Entirely.** Two
consolidated changes landing together: a stricter pixel-spec pass over the
whole token system, and the complete removal of the sprite-based icon
architecture.

### Changed

- **Design tokens re-tuned toward a "premium SaaS docs" look** (GitBook/
  Linear/Stripe-Docs "white space instead of borders" layering): a new
  `--kmd-color-card` (pure white) distinct from `--kmd-color-bg` (a hair off
  white), a derived `--kmd-color-accent-wash` (`color-mix()`, tracks a
  configured Branding accent automatically instead of a fixed blue), an
  extended 12-step spacing scale, softened/larger card shadows, a single
  true ease-out timing curve everywhere, and retuned fluid heading ceilings.
  A real, previously-silent bug was fixed alongside this: `.kmd-prose` never
  actually consumed its own `--kmd-fs-base` custom property as a
  `font-size`, so the Article-text-size (small/large) setting silently did
  nothing — it now does.
- **New `Support\Icon` (PHP) and `assets/ts/shared/icons.ts` (TypeScript)
  render every icon inline** — no sprite file, no `<use>`/`xlink:href`, no
  same-document reference of any kind. `Support\IconHelper` (document/
  nav-item icon slugs) now delegates to `Icon::render()`; its own public
  contract is unchanged.
- **Topbar brand lockup is now two lines**: bold site name over a small
  uppercase subtitle (the existing "Documentation title" setting), instead
  of one line.

### Removed

- `Support\IconSprite`, `assets/icons/sprite.svg`, and the `icon_sprite`
  cache pool — deleted, not deprecated.

## [0.12.1] — 2026-07-08

**Milestone M11.1 — Critical Bug Fix Sprint (Production Readiness).** A live
WordPress test surfaced multiple production issues; this is exclusively a
bug-fix pass, no new features.

### Fixed

- **Release blocker: every frontend/admin SVG icon rendered blank.** The
  icon sprite's root `<svg style="display:none">` wrapper triggers a
  well-documented WebKit/Safari bug: `<use>` elements fail to render
  content from an ancestor with `display:none`, even when the `<use>`
  itself is elsewhere in the visible DOM. Changed to
  `position:absolute;width:0;height:0;overflow:hidden` (the standard
  sprite-hiding technique that doesn't trigger this bug) in
  `assets/icons/sprite.svg`.
- **Every GET/link-triggered admin action was silently rejected as an
  expired nonce.** `Security\Nonces::url()` appended the nonce under
  WordPress's default `_wpnonce` query-arg name, but
  `Nonces::check_admin()` checks `_kmd_nonce` by default — the two never
  agreed. This broke the Navigation Builder's "Reset to automatic
  navigation" link, every Version Manager row action (Set Default,
  Restore, Archive, Clone, Delete), Redirect Manager's Delete action,
  Link Audit's "Run Scan", and more. Fixed by making `Nonces::url()`
  pass the same `_kmd_nonce` field name explicitly.
- **Navigation Builder's Save button always failed nonce verification**
  independently of the above — it minted its nonce via a raw
  `wp_create_nonce()` call instead of the shared `Nonces::create()`
  helper, so it never had the plugin's namespaced action string the
  verifier checks against.
- **Settings with backslashes (e.g. Advanced → Custom CSS) silently lost
  them on save.** `SettingsPage::handle_save()` unslashed the whole
  `$_POST` array before handing it to the sanitizer, which unslashes
  every string-typed field again internally — a double `stripslashes()`
  pass that corrupts any literal backslash the user typed.
- **A version upgrade could leave stale cached output live for up to 24
  hours.** An in-place file update (the normal deploy path) doesn't fire
  WordPress's activation hook, and nothing previously invalidated the
  Enterprise Caching Layer on a version change — `Upgrader::maybe_upgrade()`
  now flushes every cache pool when the stored version differs from the
  running code version.

See AI_MEMORY.md D-033 for full root-cause detail on each fix.

## [0.12.0] — 2026-07-08

**Milestone M11 — Premium UI, UX & Visual Design System.** A visual-polish
pass across the reader and admin — no architecture changes, no new
subsystems, no unrelated features.

### Added

- **Documentation title setting**: a new "Documentation title" field on
  General settings (default "Documentation") controls the sidebar header
  and browser-tab title shown to readers — previously this always showed
  the plugin's own internal brand string ("KMD Docs Pro") with no way to
  customize it.
- **Footer branding**: a permanent, non-removable "Powered by KMD Docs Pro"
  credit now renders at the bottom of every reader page, linking to
  `https://kwesimooredigital.com/kmd-docs-pro`.

### Changed

- **Every remaining frontend Dashicon replaced with the plugin's own SVG
  sprite.** Document/navigation-item icon fields now render through a new
  `Support\IconHelper::render()` helper instead of `<span class="dashicons
  {slug}">` — the old markup only ever displayed for logged-in users whose
  admin bar happened to load the Dashicons stylesheet; anonymous readers
  saw nothing. The icon field is now documented as a sprite icon name
  (e.g. "book", "code", "terminal") rather than a Dashicon slug; legacy
  `dashicons-` prefixed values still resolve wherever their base name
  matches a sprite symbol.
- **Design tokens extended**: new shadow (`-xs`/`-xl`), radius (`-xl`),
  surface (`-raised`), overlay, easing (`-out`), and letter-spacing
  (`-tight`/`-wide`) tokens, applied across sidebar, search, cards,
  callouts, code blocks, and admin buttons/tabs/tables for a more
  consistent elevation and spacing system.
- **Dark mode contrast fix**: `--kmd-color-success/-warning/-danger` stay
  fixed across themes (they also serve as opaque API-method-badge
  backgrounds with white text); new `-text` suffixed variants carry the
  dark-mode-brightened values actually used everywhere these tokens serve
  as *text*, restoring the same 4.5:1 contrast guarantee M10 established
  for light mode.
- **Sidebar, search, and code-block polish**: active-item border indicator,
  hover/keyboard-selection states, thin custom scrollbars, backdrop blur,
  copy-success feedback, and mobile-width adjustments.
- **Responsive**: the content/TOC-rail grid is now centered and capped
  above 1600px so it no longer stretches edge-to-edge on ultrawide
  monitors.
- Prose typography, blockquotes, tables, and lists gained corrected RTL
  logical CSS properties, a tinted blockquote treatment, and shared
  letter-spacing tokens.

## [0.11.0] — 2026-07-08

**Milestone M10 — Accessibility, Internationalization & Enterprise
Readiness.** A hardening pass across M1–M9: no new end-user features.

### Fixed

- **Multisite**: network-activating the plugin only ever ran migrations
  and granted role capabilities on whichever single site the activation
  hook fired against. `Activator`/`Deactivator` now loop every site on
  network activation/deactivation; a new `wp_initialize_site` hook
  provisions sites created afterward on an already-network-activated
  install.
- **Accessibility**: keyboard-operable video-chapter and lightbox-thumbnail
  controls; a live-region status announcement and valid `role="group"`
  result grouping in the search modal; `role="status"`/`role="alert"` on
  every admin notice; `scope="col"` on every admin data table header;
  WCAG-AA-contrast `--kmd-color-success`/`--kmd-color-warning` tokens;
  keyboard Indent/Outdent controls in the Navigation Builder (closing the
  one drag-and-drop-only gap for cross-level re-nesting).
- **Internationalization**: every remaining untranslated PHP string wrapped;
  every user-facing frontend/admin TypeScript string now translatable via
  `wp_localize_script()` payloads read through new `t()`/`ta()` helpers.
- **RTL**: sidebar drawer, TOC rail, breadcrumb/pager icons, timeline,
  callout accent border, and nav-tree indentation converted to logical CSS
  properties or an explicit `[dir="rtl"]` mirror rule.
- **Browser compatibility**: `toc.ts`'s `IntersectionObserver` usage is now
  feature-detected like every other module already was.

### Changed

- `SearchService`'s hand-rolled result cache (a local key, no invalidation
  hook) migrated onto `CacheManager`'s `search_results` pool, so it's
  correctly invalidated on document/taxonomy changes instead of relying on
  a bare TTL.
- Removed two reserved-but-never-populated cache pools
  (`version_meta`, `settings`) and several other dead methods found during
  a codebase cleanup pass (`RedirectRepository::count()`,
  `VersionGroupRepository::count()`, `QueueService::status()`,
  `JobRepository::update_progress()`, `JobHandlerRegistry::has()`).
- Hoisted a "which post statuses count as a real document" array,
  previously hand-copied in five files, into one
  `Schema::ELIGIBLE_DOCUMENT_STATUSES` constant.

## [0.10.0] — 2026-07-06

**Milestone M9 — Enterprise Performance, Scalability & Production
Optimization.** An enterprise caching layer, a WP-Cron-backed background
job queue, batched/self-repairing search indexing, database maintenance
tooling, and a System Health page expanded into a full production
diagnostics dashboard — engineered for 10,000–100,000+ document
installations, with no regressions to any existing feature.

### Added

- **Enterprise Caching Layer**: `Services\Caching\CacheManager` — nine
  named cache pools (breadcrumb, TOC, nav tree, search results, related,
  version metadata, settings, icon sprite, full-page render), each backed
  by an epoch-stamped key so `flush_pool()` invalidates an entire pool in
  O(1) against WordPress's `wp_cache_*()` API (which has no native
  "flush by prefix"). `CacheInvalidator` centralizes every invalidation
  rule (document/taxonomy/settings/navigation/version-group changes).
  Caching is automatically bypassed for any signed-in user who can see
  draft/hidden content, so nothing here can ever serve cached content
  meant only for a public reader to someone who should see more.
  `Services\Caching\RenderCache` caches the complete rendered HTML of a
  document/archive page for anonymous visitors.
- **Background Processing Engine**: a new `kmd_docs_jobs` table
  (`Models\Job`/`Repositories\JobRepository`) and a WP-Cron-backed queue
  (`Services\Queue\QueueService`/`JobHandlerRegistry`/`BackgroundProcessor`,
  a custom 1-minute cron schedule) — no third-party queue dependency.
  Built-in job types: `search_reindex_batch` (self-chaining across cron
  ticks), `search_index_document` (queued incremental indexing, on by
  default), `cache_warm`, `db_maintenance`. Failed jobs retry with
  exponential backoff up to their own `max_attempts`.
- **Search scalability**: `SearchIndexer::reindex_batch()` processes one
  page at a time; a full reindex can run synchronously (unchanged) or as
  a self-chaining queued job across cron ticks. `SearchMaintenanceService`
  detects documents whose index has drifted from their current content
  (`_kmd_search_indexed_at` bookkeeping meta) and queues a targeted
  re-index for exactly those documents.
- **Database Optimization**: `DatabaseMaintenanceService` (orphaned
  search-index/redirect cleanup, expired-transient sweeping, old-job
  purging), `OptimizationService` (plain-English recommendations),
  `QueryProfiler` (opt-in query-timing readout). Runs daily via cron when
  enabled, or on demand from System Health.
- **System Health production dashboard**: Recommendations, Cache, Search
  Index, Database, Rendering, and Background Jobs sections (the last with
  Cancel/Retry row actions), plus an expanded Environment panel
  (OPcache/persistent-object-cache/WP-Cron detection).
- **6 new Performance settings**: `render_cache_enabled`,
  `render_cache_ttl`, `background_indexing_enabled`,
  `background_processing_batch_size`, `automatic_maintenance_enabled`,
  `debug_profiling_enabled`.
- **Developer instrumentation**: `Support\Timer::measure()` and 7 new
  hooks — `kmd_docs_pro/cache/hit`, `/cache/miss`, `/cache/invalidated`,
  `/queue/job_dispatched`, `/job_completed`, `/job_failed`,
  `/render/timing`.
- **Icon sprite caching**: `Support\IconSprite` now caches across
  requests via the new caching layer, keyed on the plugin version.

### Changed

- `ToolsPage`'s "Clear Caches" action now flushes every cache pool via
  `CacheManager::flush_all()` instead of the single object-cache group.
- `DatabaseProvider` now registers the M9 job-queue migration and
  repository alongside the existing M2/M8 ones.

## [0.9.0] — 2026-07-04

**Milestone M8 — Navigation Intelligence & Version Management.** Real
documentation version streams (create/clone/archive/restore/set-default/
compare), a drag-and-drop Sidebar Builder with automatic-navigation
fallback, automatic redirects on slug/hierarchy changes, a Related Content
engine, a broken-link/missing-media auditor, an upgraded breadcrumb trail,
a real version selector, and client-side reading history/continue-reading.

### Added

- **Version groups**: `kmd_docs_version_groups` table + `VersionGroupService` —
  create, clone (full document-tree duplication preserving hierarchy and
  cross-document `related_documents` links), archive/restore, set-default,
  and a structural compare between two versions. Distinct from the
  existing per-document content-snapshot mechanism (`VersionManager`,
  unchanged). An untagged document is treated as belonging to the default
  version, so existing content needs no migration.
- **Redirect Manager**: `kmd_docs_redirects` table + `RedirectService`.
  `DocumentService::update()` now automatically records a 301 redirect
  whenever a document's live permalink changes; a `post`-type redirect
  target is re-resolved fresh on every hit so it keeps working even if
  that document's slug changes again later. Resolved on 404, never
  intercepting a request the reader would otherwise render.
- **Sidebar Builder**: `NavigationBuilder` (per-version manual override
  tree — unlimited nesting, hidden items, external links, section
  headings) + `NavigationService` (the sidebar's actual read path,
  falling back to fully automatic navigation when no override exists). A
  new admin page renders a native-HTML5-drag-and-drop tree editor with
  keyboard-operable move-up/move-down buttons for same-level reordering.
- **Related Content Engine**: `RelatedContentService` ranks documents by
  shared categories, tags, and indexed heading/keyword terms (reusing the
  existing search index). Rendered as a new "Related Articles" section on
  every document. "Frequently Read Together" is a real, hookable seam
  with no bundled co-view tracking.
- **Broken Link Detector**: `LinkAuditService` scans every published
  document for dead internal links and missing Media Framework
  attachment references, cached for 24 hours. A new admin page runs the
  scan and shows results.
- **Real version selector**: the sidebar's previously-static version label
  is now a working `<select>`; switching versions navigates to the
  documentation home filtered to that version.
- **Breadcrumb upgrade**: the trail now assembles in one service
  (`BreadcrumbService`) and can include a version crumb and a primary
  category crumb, with a new filter for full customization.
- **Reading History / Continue Reading**: entirely client-side
  (`localStorage`) — recently-viewed tracking, a reading-completion
  badge, and a "Continue reading" prompt on the documentation home.
- **4 new admin pages**: Versions, Navigation (Sidebar Builder), Redirects,
  Link Audit — under the existing "KMD Docs Pro" top-level menu.
- **12 total Navigation settings** (6 new): related articles on/off +
  count, version selector on/off, automatic redirects on/off, reading
  history on/off, continue-reading on/off.
- **1 new icon**: `grip` (Navigation Builder drag handle) — 59 symbols total.

### Changed

- `templates/partials/sidebar.php` now renders `NavigationService`'s
  normalized node shape (document/category/link/heading) instead of raw
  hierarchy-tree tuples.
- `templates/partials/breadcrumb.php` no longer assembles its item list
  inline — it only renders what `BreadcrumbService::items_for()` returns.

## [0.8.0] — 2026-07-03

**Milestone M7 — Media & Asset Experience Platform.** A reusable Media
Framework — seven services, one provider, no rendering logic of its own —
turning image, gallery, video, download, and file handling into a real,
DI-integrated subsystem built on top of (never duplicating) WordPress's own
Media Library and attachment APIs.

### Added

- **Media Framework**: `Core\Providers\MediaProvider` binds seven
  `Services\Media\*` singletons — `MediaService` (attachment→responsive-image
  data + file metadata), `ImageService` (size presets, alignment/radius/
  shadow, blur-placeholder generation), `GalleryService` (layout
  resolution, column clamping), `VideoService` (provider detection, chapter
  parsing), `DownloadService` (unified download/file view-model, download
  count), `AssetManager` (document-attachment relationships, category,
  version history, MIME/SVG upload validation), `LightboxService`
  (enabled-check + attribute builder). `ShortcodeService` now injects all
  seven rather than computing Media-adjacent view-models inline.
- **5 new content components**: Image Card (`[kmd_image]` — alignment,
  radius, shadow, blur/skeleton placeholder, lightbox), File Attachment
  (`[kmd_file]` — real attachment metadata or free-text, inline PDF
  preview), Asset Grid/File List (`[kmd_assets]`/`[kmd_asset]`), Image
  Comparison (`[kmd_compare]` — drag-handle before/after slider).
- **Gallery layouts**: `grid`/`masonry`/`carousel` (`slider` accepted as an
  alias)/`justified`, all pure CSS (no JS packing engine); `[kmd_gallery]`
  and its items gained attachment-ID awareness, real `srcset`/`sizes`, and
  lightbox wiring.
- **Lightbox**: keyboard navigation, touch swipe, click-to-zoom, browser
  Fullscreen API toggle, captions, thumbnail strip, next-image preload,
  and a focus trap (`assets/ts/frontend/lightbox.ts`).
- **Video enhancements**: poster images, a WebVTT captions track, chapter
  markers (self-hosted video only), and a collapsed transcript slot.
- **Download Card enhancements**: optional attachment-ID metadata, version,
  description, last-updated date, a download-count display (hookable
  seam), a PDF "open in new tab" affordance, and 3 layout variants.
- **SVG upload security**: real `DOMDocument`-based validation rejecting
  `<script>`/`<foreignObject>` elements, `on*` event-handler attributes,
  external resource references, and any element outside a safe allowlist —
  wired into `upload_mimes`/`wp_handle_upload_prefilter`. Off by default
  (Media setting `svg_upload_enabled`).
- **9 total Media settings** (6 new): image quality, gallery layout,
  lightbox on/off, SVG uploads on/off, loading placeholder style, and
  download layout.
- **8 new icons**: `zoom-in`, `zoom-out`, `expand`, `minimize`,
  `chevron-left`, `list`, `split`, `pdf`.

### Changed

- `ShortcodeService`'s video-provider detection moved to
  `Services\Media\VideoService::detect_provider()` — delegated to, not
  duplicated, once a second caller needed the same logic.
- `.kmd-video`'s aspect-ratio-clipped box renamed `.kmd-video__player` so
  the new transcript slot (a sibling, not a child) isn't clipped by
  `overflow: hidden`.

## [0.7.0] — 2026-07-02

**Milestone M6 — Premium Admin Experience & Settings Engine.** A reusable
Settings Engine — declarative field-schema sections, generic sanitization
and rendering, no per-field bespoke code — and a full "KMD Docs Pro"
top-level admin experience (Dashboard, Settings, Tools, System Health),
entirely separate from the existing Documents menu. Every number on the
Dashboard and every settings field is real: live repository/service reads,
genuine sanitize/persist/consume wiring, not sample data or inert controls.

### Added

- **Settings Engine**: `Admin\Settings\Contracts\SettingsSection` (a pure
  field-schema declaration) + `SettingsRegistry` + `Services\SettingsService`,
  which derives the full settings schema/defaults/sanitizer generically from
  every registered section — adding a setting anywhere is a two-step change,
  never a new admin-page template. 12 built-in sections, 42 fields total:
  General, Appearance, Branding, Reader, Search, Editor, Media, Navigation,
  Performance, Advanced, Developer, Import/Export.
- **Branding/Appearance settings immediately affect the frontend** (the
  brief's explicit requirement), via the same `ThemeService::tokens()`
  mechanism `brand_color` used since M3: logo/dark-logo/favicon (Media
  Library pickers), a secondary accent color, reader/layout/sidebar widths,
  corner radius, shadows on/off, spacing density, "system font" typography
  opt-out, and the default light/dark/system theme mode.
- **Navigation/Reader/Search/Editor/Media/Performance settings wired into
  real consumers**: sidebar collapse/sticky, TOC scroll-spy on/off,
  breadcrumbs/prev-next/reading-progress on/off, article text size, reading
  speed, search debounce/history/result-count/highlighting, Code
  block/shortcode default language/line-numbers/wrap, gallery lazy-load/
  column cap, video autoplay-muted, search cache TTL, document-tree cache
  on/off, and reindex batch size.
- **"KMD Docs Pro" top-level admin menu**: Dashboard (welcome panel, quick
  actions, 6 real-data widgets), Settings (the tabbed Settings Engine UI),
  Tools (rebuild search index / regenerate demo content / clear caches /
  download debug report — every action calls an existing M1/M4 service),
  and System Health (extends the M1 `Health` registry with 6 new checks:
  database tables, search index coverage, permalinks, uploads writability,
  WP-Cron, REST API reachability).
- **Import/Export**: a real JSON export of settings/categories/documents/
  version history, and an import of the same shape — categories/documents
  resolved by slug in parent-before-child order (IDs aren't portable across
  installs), tags set by name.
- **Analytics foundation**: `Services\Analytics` — a real, hookable seam
  (`kmd_docs_pro/analytics/most_viewed`/`searches_today`/
  `failed_searches_today`) for view/search tracking no backend ships with
  the plugin yet, plus one genuinely real method (`popular_categories()`).
- **Admin asset pipeline**: a new `admin`/`admin-style` Vite entry pair
  (~2.1KB JS / ~10KB CSS), loaded only on this plugin's own screens.
  Settings-tab switching, the color-field sync, and the logo/favicon media
  picker (wrapping WordPress core's own `wp.media()`) are hand-written,
  dependency-free TypeScript — no third-party admin UI framework.
- **50-symbol icon sprite**: 18 new admin-chrome icons (dashboard, settings,
  palette, droplet, layout, code, image, compass, gauge, tool, terminal,
  exchange, refresh, trash, server, activity, shield, upload).

### Developer

- `KMD_DOCS_PRO_VERSION` bumped to `0.7.0`; `package.json` follows.
  `KMD_DOCS_PRO_DB_VERSION` is unchanged at `2` — every new setting lives in
  the existing `kmd_docs_pro_settings` option, no schema changes.
- `Core\Providers\SettingsProvider` and `AdminProvider` were both rewritten;
  `RenderingProvider`'s M3-era inline `brand_color` settings-filter
  extension was removed in favor of `BrandingSection` owning that field
  directly (same stored key, same consumer — a pure ownership move).
- `Support\IconSprite` was extracted from `RenderingProvider`'s inline
  sprite read (now a singleton bound by `AssetProvider`), reused by every
  M6 admin page and the M3 reader templates.
- A genuine circular-dependency risk was found and fixed during
  development: `Admin\ImportExportTool` needs `SettingsService`, which
  needs `SettingsRegistry`, which needs to build
  `Admin\Settings\Sections\ImportExportSection` — resolved by having that
  section resolve `ImportExportTool` lazily from the container rather than
  via constructor injection, and by having `Services\HierarchyManager`/
  `DocumentService` read their one needed setting via `Services\Options`
  directly rather than the full engine (see AI_MEMORY D-027).

## [0.6.0] — 2026-07-02

**Milestone M5 — Premium Gutenberg Experience & Native Documentation
Blocks.** A dedicated block framework, plus 12 of the 20 M3 content
components rebuilt as native, production-quality Gutenberg blocks — a
deliberate "quality over quantity" scope call (see AI_MEMORY.md D-026):
fewer blocks done exceptionally well, and a reusable framework so the
remaining ones are a straightforward follow-up rather than a rewrite. Every
block is dynamic and renders through the exact same
`templates/partials/components/*.php` partial its M3 shortcode equivalent
already uses, so nothing about the M3 reader frontend changes or regresses.

### Added

- **Block framework** (`inc/Blocks/`): a `Contracts\Block` interface +
  `AbstractBlock` base class reduce adding a block to three steps
  (`block.json`, a `{Name}Block` class, one line in `BlocksProvider`);
  `BlockRegistry`/`PatternRegistry` hold "what's registered" separately from
  `Core\Providers\BlocksProvider`'s "when," the same split `Database\Migrator`
  already established. New `kmd_docs_pro/blocks/register` and
  `kmd_docs_pro/blocks/register_patterns` filters let integrations add their
  own blocks/patterns.
- **12 native blocks** in a new "KMD Docs Pro" inserter category: Callout
  (6 variants including a new `tip` type), Badge, Divider (new — solid/
  dashed/dotted, 3 spacing sizes), Card, Card Grid (2/3/4 columns), Accordion
  + Accordion Item (native `<details>`, zero JS), Tabs + Tab, Code Block,
  Code Group, and API Endpoint. Full inspector controls
  (`InspectorControls` + `@wordpress/components`), `RichText`/`PlainText`
  inline editing, `InnerBlocks` composition where relevant (with
  `allowedBlocks` scoping and `block.json`'s `"parent"` field restricting
  Accordion Item/Tab to their container), and dark mode + responsive
  behavior inherited for free since every block's `style` handle is the
  same one the frontend uses, loaded automatically into the editor canvas
  iframe by WordPress core.
- **Code Block enhancements** (both the block and `[kmd_code]` shortcode):
  line numbers (default on), highlighted-line ranges (`"1,3-5"`, rendered as
  a CSS-only sibling overlay rather than a fragile line-height-dependent
  Prism plugin), and a wrap toggle.
- **Shortcode-to-block migration tool**: a per-document "Convert Shortcodes
  to Blocks" row action on the Documents list (`Admin\ShortcodeMigrationTool`,
  `Services\ShortcodeMigrator`) converts the 11 shortcode tags with a block
  equivalent into their block-comment form, recursively and
  attribute-preserving; any shortcode without a block equivalent yet (e.g.
  `[kmd_steps]`) is left completely untouched. Opt-in and one-directional —
  nothing converts automatically.
- **8 starter block patterns** (`Blocks\DocumentationPatterns`, registered
  under the "KMD Docs Pro" pattern category): Getting Started, Installation
  Guide, API Reference, FAQ, Tutorial, Release Notes, Troubleshooting,
  Changelog — built entirely from the 12 new blocks plus WordPress core
  blocks (heading, paragraph, list, table), sharing the same
  `Blocks\BlockCommentBuilder` serialization the migrator uses.
- **Editor asset pipeline**: a new `editor`/`editor-style` Vite entry pair.
  `vite.config.js` externalizes every `@wordpress/*` import against the
  `window.wp.*` runtime globals WordPress core already provides, keeping the
  editor bundle at ~8.4KB instead of bundling WordPress's own packages a
  second time. Self-authored ambient TypeScript declarations
  (`assets/ts/editor/shared/wordpress-shims.d.ts`) cover the two
  `@wordpress/*` packages that ship no bundled types.

### Developer

- `KMD_DOCS_PRO_VERSION` bumped to `0.6.0`; `package.json` follows.
  `KMD_DOCS_PRO_DB_VERSION` is unchanged at `2` — no schema changes this
  milestone.
- `Core\Plugin::PROVIDERS` gained `BlocksProvider`, registered between
  `RenderingProvider` and `SettingsProvider`.
- New devDependencies: `@wordpress/blocks`, `@wordpress/block-editor`,
  `@wordpress/components`, `@wordpress/element`, `@wordpress/i18n` (all
  build-time only — externalized at runtime, never shipped in the bundle).
- `.phpcs.xml` gained `<file>./blocks</file>`; `.phpstan.neon`'s `paths`
  already covered `inc` project-wide, so `inc/Blocks` needed no separate
  entry.

## [0.5.0] — 2026-07-02

**Milestone M4 — Intelligent Search Engine + Demo Content Importer.** The
`kmd_docs_search_index` table created back in M2 finally has code writing to
and reading from it: a real inverted-index search engine, wired end-to-end
from the M3 search modal through to a new REST API. Alongside it, a one-click
demo content generator produces realistic, deeply-nested documentation for
exercising search, the reader UI, and rendering performance without manual
content entry.

### Added

- **Search indexing**: `Services\SearchIndexer` tokenizes and writes a
  weighted inverted index (`Repositories\SearchIndexRepository` against
  `kmd_docs_search_index`) — one row per `(document, term, field)`, so a
  multi-term query resolves via an indexed `term IN (...)` scan and a
  `SUM(weight) GROUP BY doc_id` aggregation, never a `LIKE` table scan. Field
  weights: title (10) > alias (9) > heading (7) > keyword (6) > excerpt (4) >
  category/tag (3) > slug (2) > body (1). Indexing is fully incremental —
  every `kmd_doc` save, trash, or permanent delete updates the index
  automatically (`Core\Providers\SearchProvider`) — plus a batched full
  reindex (`SearchIndexer::reindex_all()`) for bulk rebuilds.
- **Two new document meta fields**: `keywords` and `aliases` (comma-separated
  free text), letting editors widen search recall beyond what's literally in
  a document's title or body — indexed at high weight, never shown in the
  reader UI. Exposed through the REST schema and a new pair of fields in the
  "Documentation Details" meta box.
- **Search query engine**: `Services\SearchService` — ranked, visibility-
  filtered results (published-and-not-hidden, or `edit_kmd_docs`, matching
  `DocumentController`'s own rule); escaped-then-`<mark>`-highlighted
  snippets; a prefix-expansion partial-match fallback (the "foundation for
  fuzzy matching, typo tolerance" — true edit-distance fuzzy matching is not
  implemented, see KNOWN_LIMITATIONS.md); per-`(query, limit, visibility)`
  60-second result caching; server-side recent-search history per logged-in
  user (`user_meta`, a cross-device complement to the client-side
  `localStorage` list).
- **Search REST API** under `kmd-docs-pro/v1` (`Rest\SearchController`):
  `GET /search`, `GET /search/suggestions` (lightweight title/alias/heading
  autocomplete), `GET /search/recent` (+`?clear=1`), `POST /search/reindex`
  and `GET /search/status` (both `manage_kmd_docs_settings`-gated). Every
  check runs through the existing `kmd_docs_pro/rest/permission/{route}`
  filter.
- **Search UI**: the M3 search modal now calls the real `/search` endpoint —
  debounced (250ms), `AbortController`-cancelable requests; full keyboard
  navigation (arrows/enter/escape) via the ARIA combobox
  `aria-activedescendant` pattern; results grouped by category with
  highlighted snippets, reading-time/last-updated/version/difficulty badges;
  loading and empty states; a `localStorage` recent-searches list with a
  "Clear" control. `assets/ts/frontend/dom.ts` gained a shared `trapFocus()`
  helper (extracted from the M3 sidebar drawer) reused by the search modal.
- **Demo Content Importer**: "KMD Docs Pro → Documentation → Demo Content"
  admin tool (`Admin\DemoContentTool` + `Services\DemoContentGenerator`)
  generates 10 categories (Getting Started, Installation, API Reference,
  Authentication, Webhooks, Troubleshooting, FAQs, Release Notes,
  Configuration, Advanced Usage) and roughly 130 documents nested 3-4 levels
  deep, with hand-authored (not lorem-ipsum) content exercising every M3
  content component — headings, PHP/JS code blocks, callouts, tabs,
  accordions, timelines, tables, and API reference blocks. Generation
  automatically triggers a full reindex, so search works immediately with no
  manual step. Safe to run repeatedly: existing categories are reused, not
  duplicated.

### Developer

- `KMD_DOCS_PRO_VERSION` bumped to `0.5.0`; `package.json` follows.
  `KMD_DOCS_PRO_DB_VERSION` is unchanged at `2` — the search index table's
  schema was already final as of M2; this milestone only added the code that
  reads and writes it.
- `Core\Plugin::PROVIDERS` gained `SearchProvider`, registered after
  `DocumentationProvider` (it indexes that layer's data).

## [0.4.0] — 2026-07-02

**Milestone M3 — Premium Reader Frontend.** The documentation engine now has a
face: a complete, production-ready reader experience rendered as a
self-contained document (not a themed WordPress page), with a three-column
responsive layout, a full content-component library, light/dark theming, and
accessibility/performance built in from the start. No search engine yet (UI
foundation only — indexing is M4).

### Added

- **Rendering pipeline**: `Core\TemplateLoader` (theme-override resolution:
  `get_stylesheet_directory()/kmd-docs-pro/{name}.php` first, plugin
  `templates/{name}.php` fallback), `Services\RenderingService`
  (view-model/render/output filter pipeline — wires the
  `kmd_docs_pro/view_model/{name}` and `kmd_docs_pro/render/{name}` filters
  documented since M1 but never previously connected to anything),
  `Services\ThemeService` (brand-color override, CSS custom property token
  output, synchronous FOUC-prevention bootstrap script), and the new
  `Core\Providers\RenderingProvider` that wires all of it plus a
  `template_redirect` takeover so a `kmd_doc` singular or archive request
  renders a complete `<!DOCTYPE html>` document — `wp_head()`/
  `wp_body_open()`/`wp_footer()` still fire for plugin/theme compatibility,
  but there is no `get_header()`/`get_footer()` theme chrome, so the reader
  does not look like a WordPress page.
- **Content processing**: `Services\HeadingProcessor`, a single-pass
  `DOMDocument` transform that assigns every `h2`-`h6` a stable, deduplicated
  `id`, injects an anchor-link control, and returns a flat outline — the
  shared source of truth for both in-content anchor links and the auto-built,
  scroll-spy Table of Contents, so headings are parsed exactly once per
  render.
- **View assembly**: `Services\DocumentViewFactory` builds the per-document
  view-model (cached per document + modified-time via the existing `Cache`
  service) plus `popular()`/`recently_updated()` document lists for the
  navigation foundation.
- **20 content components**, authored as shortcodes (not Gutenberg blocks —
  those arrive with M5; see AI_MEMORY.md D-024) via the new
  `Services\ShortcodeService` and backed by 21 overridable
  `templates/partials/components/*.php` partials: callout, cards/card,
  tabs/tab, code group/code (with copy button + Prism syntax highlighting),
  accordion/accordion item (native `<details>`, no JS required for full
  keyboard/ARIA support), steps, timeline/timeline item, keyboard-shortcut
  (`kbd`), badge, API endpoint block, download card, video embed
  (click-to-load facade — no third-party network request until the user
  clicks), image gallery/gallery item, and link preview.
- **Reader layout templates**: `templates/single-kmd-doc.php` and
  `templates/archive-kmd-doc.php` (with a real empty state, not a placeholder),
  plus partials for the sidebar (collapsible unlimited-depth doc tree, search
  entry, version-selector foundation), top bar (mobile nav toggle, theme
  toggle, filterable integrator links), on-page TOC rail (scroll-spy, reading
  progress, back-to-top, reading time, last-updated, version/difficulty
  badges), breadcrumb (with `BreadcrumbList` JSON-LD structured data),
  prev/next document pager, and a search modal UI foundation (Ctrl+K
  shortcut, recent-searches foundation — no search engine wired yet).
- **Design system implementation**: 10 SCSS partials under
  `assets/scss/frontend/` implementing every UI_DESIGN_SYSTEM.md token
  (light + `[data-kmd-theme="dark"]`) and every COMPONENT_LIBRARY.md
  component, and a self-authored inline SVG icon sprite
  (`assets/icons/sprite.svg` — no icon font, no third-party icon set).
- **Frontend behavior**: 10 TypeScript modules under `assets/ts/frontend/`
  covering the mobile sidebar drawer with focus trap, theme toggle
  (light/dark/system, persisted, respects OS), TOC scroll-spy + reading
  progress + back-to-top, search modal shell, progressive-enhancement ARIA
  tabs (server renders plain stacked sections; JS builds the tablist at
  runtime), copy-to-clipboard buttons, responsive table wrapping, video-embed
  click-to-load, and Prism-based syntax highlighting.
- **New runtime-adjacent build dependency**: `prismjs` (+ `@types/prismjs`
  dev dependency) for self-hosted syntax highlighting — see AI_MEMORY.md
  D-024 and DEPENDENCIES.md for the justification (WordPress core has no
  highlighting capability of its own).

### Changed

- `Core\Plugin::PROVIDERS` now includes `RenderingProvider`, ordered between
  `DocumentationProvider` and `SettingsProvider` (it must boot before
  `SettingsProvider` so the new `brand_color` settings key is registered
  before settings are seeded — see AI_MEMORY.md D-024).
- `kmd_docs_pro/settings/defaults` and `/settings/schema` gained a
  `brand_color` key, feeding `ThemeService`'s accent-color override.
- `kmd_docs_pro/is_reader_context` now also returns true on the `kmd_doc`
  archive, not just the singular view.

### Developer

- `KMD_DOCS_PRO_VERSION` bumped to `0.4.0`; `package.json` follows.
  `KMD_DOCS_PRO_DB_VERSION` is unchanged at `2` — this milestone made no
  schema changes.
- `.phpcs.xml` and `.phpstan.neon` both gained a `templates` path/file entry
  (the first of the M3/M5/M6-reserved paths noted in M2.5 to actually be
  created); `.phpcs.xml`'s `PrefixAllGlobals` rule gained a scoped
  `templates/*` exclude-pattern (template-local scratch variables run inside
  `TemplateLoader::evaluate()`'s function scope via `extract()`, not true
  global scope).
- `vite.config.js` fixed to only build the `frontend`/`frontend-style`
  entries that actually exist (stale `admin`/`editor` entries from an earlier
  draft would have broken the build the moment they were reached) and pinned
  `manifest: 'manifest.json'` (Vite 5 otherwise defaults to
  `dist/.vite/manifest.json`, which `AssetService` does not look for).
- `.stylelintrc`'s `selector-class-pattern` fixed to actually allow BEM
  `__element`/`--modifier` syntax plus `is-*`/`has-*` JS-toggled state
  classes (the pattern shipped from M1 only matched flat `kmd-foo-bar`
  names).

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
