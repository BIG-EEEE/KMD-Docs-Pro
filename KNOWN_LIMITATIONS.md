# KNOWN_LIMITATIONS.md

Honest, living list of constraints and deferred scope. Update as decisions are made.

## Current (end of M5)
- **10 of the 20 M3 content components have no block equivalent yet.** Steps,
  Timeline, Keyboard Shortcut, Download Card, File Attachment, Button, Link
  Preview, Responsive Table, Video Embed, and Image Gallery remain
  shortcode-only (`[kmd_steps]`, `[kmd_video]`, etc.) — still fully
  functional, just not authorable through the block inserter. This is a
  deliberate "quality over quantity" scope call for M5 (AI_MEMORY.md D-026),
  not an oversight: 12 blocks were built to full production quality
  (inspector controls, dark mode, accessibility, InnerBlocks composition)
  rather than spreading the same effort across all 20 superficially. The
  block framework (`Blocks\AbstractBlock`, ARCHITECTURE.md §7a) makes adding
  each of the remaining 10 a three-step, same-shape change whenever a future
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
- **`brand_color` has no admin UI yet.** The M3 rendering pipeline reads and applies
  `kmd_docs_pro_settings.brand_color` (`Services\ThemeService`), and `SettingsProvider`'s schema/defaults
  already include the key, but there is no settings screen to set it through yet — only direct option
  manipulation or a filter. The Admin UI & Settings Engine (M6) adds the control panel.
- **No live browser/WordPress verification of the reader UI or search flow in this environment.** M3 and M4
  were both verified via `php -l`, `phpcs`/`phpstan` (zero errors), and a successful `npm run build` +
  `lint:js`/`lint:css`/`typecheck` — there was no WordPress + MySQL runtime available to click through the
  actual rendered page, run the demo importer, or execute a real search query. Treat the reader UI and search
  engine as statically-verified, not manually tested, until someone loads the plugin in a real WordPress
  install.
- **Quick Edit fields render but are not pre-filled by JavaScript.** `Admin\DocumentColumns` renders the Quick
  Edit box's icon/featured/difficulty inputs and `Admin\DocumentMetaBox::save()` persists whatever is submitted,
  but nothing yet copies a row's current values into those fields when Quick Edit opens (that wiring needs the
  M6 admin JS bundle, which doesn't exist until `npm run build` has something to compile). Editing via the full
  screen's "Documentation Details" meta box is unaffected and fully pre-filled.
- **Version restore/diff is not implemented.** `Services\VersionManager` can snapshot a document's current
  state and list its snapshots, but restoring one or viewing a diff is the full Version Engine, M7.

## Planned product limitations (v1)
- **Search** is a custom lightweight inverted index (implemented M4), not a full search engine like
  Elasticsearch/Algolia — great for typical doc sets (hundreds to low thousands of docs), not tuned for very
  large corpora, true fuzzy/typo-tolerant matching, or multilingual stemming (see "Current" above).
  Pluggable via the `kmd_docs_pro/search/*` hooks (HOOKS_REFERENCE.md) for sites that outgrow it.
- **Versioning** snapshots content/meta, not media binaries; restoring a version restores text + meta, not re-uploads.
- **No translation management UI** — relies on standard WP i18n + third-party translation plugins.
- **No multisite-network admin UI** in v1 (works per-site; network features deferred).
- **Dark mode** themes plugin UI via tokens; it cannot restyle an arbitrary host theme's chrome outside the docs area.
- **Import/export** covers settings (JSON), not full content migration in v1.

## Technical constraints
- Requires PHP 8.2+ and WP 6.4+; older environments are unsupported (graceful admin notice, no fatal).
- `vendor/` must be present in the shipped artifact (handled by build; not required in the repo).

## Deferred / future
See ROADMAP "future modules" and AI_MEMORY §9. Candidates: analytics, AI search, translation UI, network admin.
