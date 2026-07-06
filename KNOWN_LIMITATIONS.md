# KNOWN_LIMITATIONS.md

Honest, living list of constraints and deferred scope. Update as decisions are made.

## Current (end of M8)
- **Version-group `compare()` only recognizes documents cloned from one
  another.** `VersionGroupService::clone_version()` tags every duplicate
  with an internal `_kmd_cloned_from` post meta; `compare()` uses that as
  its match key. Two version groups that were never cloned from one
  another (independently authored, or documents manually reassigned
  between versions) compare as fully disjoint sets — added/removed with
  nothing recognized as "changed," even if the content is functionally the
  same page. Slug matching was considered and rejected: `kmd_doc` is one
  flat slug namespace, so `wp_unique_post_slug()` always renames a cloned
  document's slug away from its source (AI_MEMORY.md D-029).
- **Version-group compare is structural, not a line-by-line text diff.**
  A document is marked "changed" if its title or content string differs
  at all — there's no word/line-level diff view showing exactly what
  changed, only which documents changed.
- **Broken-link detection doesn't check external links.** `LinkAuditService::scan()`
  only verifies internal `<a href>` targets (via `url_to_postid()`) and
  Media Framework shortcode attachment references (via `get_post_status()`)
  — both local database lookups. A link to a now-dead third-party page is
  never flagged; checking that would mean one HTTP request per link across
  a scan that could span thousands of documents, which doesn't fit in a
  single admin-triggered request.
- **The Navigation Builder's re-nesting (moving an item under a different
  parent) is drag-only.** Same-level reordering has a keyboard-operable
  move-up/move-down button pair; changing which parent an item nests
  under currently requires a mouse/touch drag gesture.
- **Reading history and "Continue reading" have no server-side storage —
  entirely `localStorage`, scoped to one browser.** A visitor who reads on
  their phone and later opens the site on a laptop sees no continuity;
  WordPress has no concept of an anonymous visitor's identity to key
  server-side history against, so this mirrors the M4 recent-searches
  feature's same client-side-only scope.
- **"Frequently Read Together" has no bundled co-view tracking.**
  `RelatedContentService::frequently_read_together()` is a real, hookable
  filter (`kmd_docs_pro/related/frequently_read_together`) returning an
  empty list until an integration supplies real co-view data — the same
  "honest empty state over a bundled tracker" pattern M6's Analytics and
  M7's download-count seam established.
- **Related Articles ranking doesn't factor in real traffic/click data.**
  It ranks by shared categories/tags/indexed heading and keyword terms
  only — a genuinely useful signal, but not personalized or
  popularity-weighted (that would need the same analytics integration
  "Frequently Read Together" and the Dashboard's "Most Viewed" card both
  already wait on).
- **No REST controller for versions, navigation, redirects, or link audit
  results.** All of M8's admin surfaces are `admin_post.php`-form-driven,
  same shape as every M6 admin page — nothing here is exposed for a
  headless/JS-driven admin client yet (M10).

## Current (end of M9)
- **The job queue is WP-Cron-backed, not a real-time or distributed
  system.** A queued job runs on the next cron tick (roughly every
  minute, via a custom schedule) — never immediately. On a host with
  `DISABLE_WP_CRON` defined true and no external system cron hitting
  `wp-cron.php`, jobs only process when a visitor loads a page (WP-Cron's
  own trigger mechanism), which can mean a long delay on a very low-traffic
  site. This was a deliberate choice — Action Scheduler (the common
  alternative) is a third-party dependency this milestone's
  "minimal runtime deps" policy declined to add.
- **`JobRepository::claim_batch()` is not a true distributed lock.** It's
  a claim-then-verify pattern (select candidate IDs, then `UPDATE ...
  WHERE status = 'queued'` on exactly those IDs) — safe for a
  single-server WP-Cron install (a `doing_cron` transient already
  prevents two cron requests running at once there), but a multi-server
  WP-Cron setup could theoretically double-claim a row in the race window
  between the `SELECT` and the `UPDATE`.
- **Cache hit/miss/invalidation counters only accumulate across requests
  on a persistent object cache.** On the default per-request-only
  WordPress cache, `CacheManager`'s stats reset every request — the
  System Health "Cache" panel states this plainly rather than presenting
  it as a true historical ratio.
- **`RenderCache` caches the full page, not individual fragments.**
  Sidebar/breadcrumb/related-article *data* is cached separately (so a
  logged-in editor's uncached render still benefits from a warm document
  tree), but there is deliberately no separate cached-HTML layer for those
  fragments beyond the full-page cache — caching the same content at two
  layers was judged not worth the added invalidation complexity.
- **The `debug_profiling_enabled` query-timing readout requires
  `SAVEQUERIES` to also be defined true.** This is intentional (query
  logging has real memory/CPU overhead WordPress itself gates behind that
  constant) — turning on only the plugin setting shows an empty state, by
  design, not a bug.
- **No automated Lighthouse/CI performance budget gate exists yet** —
  PERFORMANCE_GUIDE.md's budgets remain targets verified manually, not
  enforced in CI.

## Current (end of M7)
- **Download count and PDF page count have no bundled tracking backend.**
  `Services\Media\DownloadService::download_count()`/`pdf_page_count()` are
  real methods returning `?int`, `null` until an integration hooks
  `kmd_docs_pro/media/download_count`/`kmd_docs_pro/media/pdf_page_count` —
  the same "honest empty state over a bundled tracker" pattern M6's
  Analytics established, not an oversight.
- **Video chapters only work for self-hosted (`file` provider) video.**
  Seeking a native `<video>` element to a timestamp is a one-line browser
  API; seeking a YouTube/Vimeo `<iframe>` would require depending on each
  provider's own JS SDK just for chapter-seek support — out of scope for
  what the M7 brief itself calls a "foundation." A YouTube/Vimeo embed with
  a `chapters` attribute simply ignores it (no error, the chapters list
  isn't rendered).
- **Transcript is a plain collapsed content slot, not a synchronized/
  auto-scroll transcript.** `[kmd_video]`'s enclosed content renders inside
  a `<details>` element; there is no timestamp-linked highlighting as the
  video plays.
- **Gallery layouts are pure CSS — no masonry "packing" algorithm.** The
  `masonry` layout uses CSS `columns` (items flow top-to-bottom then
  wrap to the next column), which is visually similar to but not
  identical to a true bin-packing masonry layout (e.g. Pinterest's) that
  places each item in the shortest current column. Acceptable for a
  documentation site's image counts; a JS packing engine was deliberately
  not added (AI_MEMORY.md D-028: no JS packing/masonry engine).
- **None of the 4 new M7 components (Image Card, File Attachment, Asset
  Grid/File List, Image Comparison) have block equivalents yet** —
  shortcode-only, the same authoring-surface gap as the remaining M3
  components below. The `Blocks\AbstractBlock` framework (M5) makes each a
  three-step addition whenever a future milestone picks this up.
- **SVG uploads are off by default and real-validated, not merely gated.**
  `svg_upload_enabled` defaults to `false`; even when a site owner turns it
  on, every uploaded SVG is parsed and rejected if it contains a
  `<script>`/`<foreignObject>` element, an `on*` event-handler attribute,
  a reference to an external resource, or any element outside a hard-coded
  safe-tag allowlist. This is deliberately conservative — a site that needs
  a specific SVG feature the allowlist rejects should file that as a
  scoped follow-up, not work around the validator.
- **No live browser/WordPress verification of the Media Framework.** Like
  every prior milestone, M7 was verified via `php -l`, `phpcs`/`phpstan`
  (zero errors), `npm run lint:js`/`lint:css`/`typecheck`/`build` (zero
  errors), and three hand-built standalone PHP harnesses (video-provider/
  chapter logic, gallery-layout resolution against a stubbed
  `SettingsService`, and SVG validation against four fixture files —a safe
  SVG and three unsafe ones, confirming exactly the safe one passes). There
  was no WordPress + MySQL runtime available to actually upload a file,
  click through a gallery, or open the lightbox in a browser. Treat the
  Media Framework as statically-verified, not manually tested, until
  someone loads the plugin in a real WordPress install.
- **Analytics has no bundled tracking backend.** `Services\Analytics::most_viewed()`/
  `searches_today()`/`failed_searches_today()` are real methods that return
  `null`/an empty list until an integration hooks
  `kmd_docs_pro/analytics/most_viewed`/`searches_today`/`failed_searches_today`
  — the Dashboard renders an honest "not tracked yet" empty state rather
  than a misleading zero. This is the brief's own explicit scope
  ("placeholder architecture where real tracking is not yet implemented"),
  not an oversight. `popular_categories()` is real (WordPress core's own
  per-term post counts), no tracker needed.
- **The Settings Engine is admin-page-only — not yet exposed over REST.**
  `Rest\SettingsController` is still M8 scope; the only way to read/write
  settings programmatically today is `Services\SettingsService` (PHP) or
  the Import/Export JSON file.
- **No "custom JS" settings field.** Advanced settings offers `custom_css`
  (HTML-stripped at sanitize time) but deliberately no arbitrary-script
  injection field — a real XSS-adjacent risk surface the M6 brief never
  explicitly asked for, so it wasn't added speculatively.
- **No live browser/WordPress verification of the new admin screens.** Like
  every prior milestone, M6 was verified via `php -l`, `phpcs`/`phpstan`
  (zero errors), `npm run lint:js`/`lint:css`/`typecheck`/`build` (zero
  errors), a hand-built standalone PHP harness exercising the real
  `SettingsRegistry`/`SettingsService` classes (schema/defaults
  consistency, bool-absence-means-false, int clamping, select fallback,
  attachment coercion, CSS sanitization), and a second Reflection-based
  harness confirming no circular dependency exists across the
  `SettingsService`/`ImportExportTool` object graph. There was no
  WordPress + MySQL runtime available to actually click through the
  Dashboard, save a setting, run a Tools action, or pick a media library
  image. Treat the admin experience as statically-verified, not manually
  tested, until someone loads the plugin in a real WordPress install.
- **8 of the original M3 content components have no block equivalent yet.**
  Steps, Timeline, Keyboard Shortcut, Download Card, File Attachment
  (implemented in M7 as `[kmd_file]` — previously on this list as a true
  gap, now in the same "shortcode exists, no block yet" bucket as the
  others), Link Preview, Video Embed, and Image Gallery remain
  shortcode-only — still fully functional, just not authorable through the
  block inserter. (Button and Table — previously the two genuine gaps with
  no shortcode, no partial, no block at all — were both built in M11.5 to
  the full shortcode+block+partial standard; see COMPONENT_LIBRARY.md
  #33/#34. No components remain in that "entirely unimplemented" bucket.)
  This is a deliberate "quality over quantity" scope call for M5
  (AI_MEMORY.md D-026),
  not an oversight: 12 blocks were built to full production quality
  (inspector controls, dark mode, accessibility, InnerBlocks composition)
  rather than spreading the same effort across all 20 superficially. The
  block framework (`Blocks\AbstractBlock`, ARCHITECTURE.md §7a) makes adding
  each of the remaining 8 a three-step, same-shape change whenever a future
  milestone picks this up. `Services\ShortcodeMigrator::convertible_tags()`
  only lists the 11 shortcode tags with a real block equivalent — an
  unlisted tag (e.g. `[kmd_steps]`) is never matched by the migration regex,
  so it's left completely untouched rather than partially/incorrectly
  converted.
- **The shortcode→block migration is one-directional and opt-in.**
  `Admin\ShortcodeMigrationTool`'s row action converts a document's
  convertible shortcodes to blocks; there is no reverse "convert blocks back
  to shortcodes" tool, and nothing runs the conversion automatically —
  existing shortcode content keeps working unchanged unless an editor
  explicitly clicks "Convert Shortcodes to Blocks" on that document.
- **No live WordPress/browser verification of the block editor.** Like M3/M4,
  M5 was verified via `php -l`, `phpcs`/`phpstan` (zero errors),
  `npm run lint:js`/`lint:css`/`typecheck`/`build` (zero errors, confirmed
  `~8KB` editor bundle via unminified bundle-content inspection to verify
  `@wordpress/*` externalization actually worked), and a hand-built
  standalone PHP harness that exercises `DocumentationPatterns` +
  `BlockCommentBuilder` and checks every pattern's block-comment nesting is
  balanced and every attribute blob is valid JSON. There was no WordPress +
  MySQL runtime available to actually open the block editor, insert a block,
  or click through a pattern in the inserter. Treat the editor experience as
  statically-verified, not manually tested, until someone loads the plugin
  in a real WordPress install.
- **Search has no true fuzzy/edit-distance typo tolerance.** `Services\SearchService` falls back to
  prefix-expansion matching (`LIKE 'prefix%'` against indexed terms) when an exact-term search returns too
  few hits — the "foundation for fuzzy matching" ROADMAP.md M4 asked for, not a complete Levenshtein/trigram
  fuzzy matcher. A misspelled query with no shared prefix (e.g. "authentification" for "authentication")
  will not currently match. See AI_MEMORY.md D-025.
- **Search stopwords are a fixed English list.** `Services\SearchIndexer::STOPWORDS` has no per-language
  configuration and no multilingual stemming — full multilingual search tuning is future work (the M4 brief's
  "foundation for future multilingual support" refers to the index schema being field/language-agnostic, not
  a shipped multilingual feature).
- **Reindexing is synchronous, not a background job.** `SearchIndexer::reindex_all()` runs inside a single
  request (batched via `WP_Query`, 100 documents per page) — fine at the hundreds-of-documents scale this
  plugin targets today (including the M4 demo importer's ~130 documents), but a site with 10k+ documents
  should have this moved to a batched WP-Cron/Action Scheduler job before running a full reindex, to avoid a
  long-running admin request. Tracked as a scale follow-up, not solved speculatively now.
- **`wpautop()` can still mangle whitespace-sensitive shortcode-authored code.** `wpautop()` inserts `<p>`/
  `<br>` into raw text sitting inside `[kmd_code]` before the shortcode handler runs;
  `ShortcodeService::unwrap_code()` strips it back out, but hand-written whitespace-sensitive code containing
  blank lines can still be affected in the classic editor. Fully resolved for content authored through the
  M5 Code Block, which never goes through `wpautop()` at all (block attributes bypass classic-editor content
  filters entirely).
- **No self-hosted webfonts yet.** `UI_DESIGN_SYSTEM.md`'s type tokens name Inter/JetBrains Mono first, but no
  `.woff2` files exist in `assets/fonts/` yet, so the reader currently renders in the `system-ui`/monospace
  fallback stack. Add font files whenever brand fonts are chosen; no code change needed beyond that.
- **No live browser/WordPress verification of the reader UI or search flow in this environment.** M3 and M4
  were both verified via `php -l`, `phpcs`/`phpstan` (zero errors), and a successful `npm run build` +
  `lint:js`/`lint:css`/`typecheck` — there was no WordPress + MySQL runtime available to click through the
  actual rendered page, run the demo importer, or execute a real search query. Treat the reader UI and search
  engine as statically-verified, not manually tested, until someone loads the plugin in a real WordPress
  install.
- **Quick Edit fields render but are not pre-filled by JavaScript.** `Admin\DocumentColumns` renders the Quick
  Edit box's icon/featured/difficulty inputs and `Admin\DocumentMetaBox::save()` persists whatever is submitted,
  but nothing yet copies a row's current values into those fields when Quick Edit opens. The M6 admin bundle
  (`assets/ts/admin/`) exists now but is deliberately scoped to the new top-level "KMD Docs Pro" menu's own
  screens, not the Documents list screen — Quick Edit pre-fill is still a small, separate, unscoped addition.
  Editing via the full screen's "Documentation Details" meta box is unaffected and fully pre-filled.
- **Version restore/diff is not implemented.** `Services\VersionManager` can snapshot a document's current
  state and list its snapshots, but restoring one or viewing a diff is the full Version Engine, M7. Its
  snapshot also does not capture `_elementor_data` for a document built with Elementor (M11.8) — deliberately
  out of scope, since nothing reads the log back to restore from it either way.
- **The Elementor Table widget (M11.8) authors rows as one pipe-separated text field each**, not a
  row-of-cells grid UI — Elementor's Repeater control cannot itself contain another Repeater, so a literal
  nested structure isn't representable the way Gutenberg's InnerBlocks allows. Per-cell alignment (a
  cosmetic-only knob on the `[kmd_table_cell]` shortcode/block) isn't exposed on this authoring surface;
  every cell renders with the default `left` alignment.

## Planned product limitations (v1)
- **Search** is a custom lightweight inverted index (implemented M4), not a full search engine like
  Elasticsearch/Algolia — great for typical doc sets (hundreds to low thousands of docs), not tuned for very
  large corpora, true fuzzy/typo-tolerant matching, or multilingual stemming (see "Current" above).
  Pluggable via the `kmd_docs_pro/search/*` hooks (HOOKS_REFERENCE.md) for sites that outgrow it.
- **Versioning** snapshots content/meta, not media binaries; restoring a version restores text + meta, not re-uploads.
- **No translation management UI** — relies on standard WP i18n + third-party translation plugins.
- **No multisite-network admin UI** in v1 (works per-site; network features deferred).
- **Dark mode** themes plugin UI via tokens; it cannot restyle an arbitrary host theme's chrome outside the docs area.
- **Import/export** (M6) covers settings, categories, documents, and version history as one JSON file —
  not media binaries (attachments referenced by content aren't re-uploaded) and not a full site-migration tool
  (no serialized-widget/menu/theme-option handling); a site's uploaded images still need to already exist at
  the same URLs on the target install, or be re-uploaded separately.

## Technical constraints
- Requires PHP 8.2+ and WP 6.4+; older environments are unsupported (graceful admin notice, no fatal).
- `vendor/` must be present in the shipped artifact (handled by build; not required in the repo).

## Deferred / future
See ROADMAP "future modules" and AI_MEMORY §9. Candidates: analytics, AI search, translation UI, network admin.
