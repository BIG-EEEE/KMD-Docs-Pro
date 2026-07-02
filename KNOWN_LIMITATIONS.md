# KNOWN_LIMITATIONS.md

Honest, living list of constraints and deferred scope. Update as decisions are made.

## Current (end of M3)
- **Search is UI-only — no query engine.** The M3 reader ships a complete search modal (Ctrl+K shortcut,
  recent-searches foundation, keyboard nav) but it has no results source; the `kmd_docs_search_index` table
  (M2) still has nothing writing to or reading from it. Both the indexer and the query engine are M4 scope.
- **Content components are shortcodes, not Gutenberg blocks.** All 20 M3 content components (`[kmd_callout]`,
  `[kmd_tabs]`, etc.) are classic-editor shortcodes — see AI_MEMORY.md D-024 for why this milestone didn't
  build throwaway block scaffolding ahead of M5. One residual edge case: `wpautop()` inserts `<p>`/`<br>` into
  raw text sitting inside `[kmd_code]` before the shortcode handler runs; `ShortcodeService::unwrap_code()`
  strips it back out, but hand-written whitespace-sensitive code containing blank lines can still be affected
  in the classic editor. Fully resolved once the M5 Gutenberg code block bypasses `wpautop()` entirely.
- **No self-hosted webfonts yet.** `UI_DESIGN_SYSTEM.md`'s type tokens name Inter/JetBrains Mono first, but no
  `.woff2` files exist in `assets/fonts/` yet, so the reader currently renders in the `system-ui`/monospace
  fallback stack. Add font files whenever brand fonts are chosen; no code change needed beyond that.
- **`brand_color` has no admin UI yet.** The M3 rendering pipeline reads and applies
  `kmd_docs_pro_settings.brand_color` (`Services\ThemeService`), and `SettingsProvider`'s schema/defaults
  already include the key, but there is no settings screen to set it through yet — only direct option
  manipulation or a filter. The Admin UI & Settings Engine (M6) adds the control panel.
- **No live browser verification of the reader UI in this environment.** M3 was verified via `php -l`,
  `phpcs`/`phpstan` (zero errors), and a successful `npm run build` + `lint:js`/`lint:css`/`typecheck` — there
  was no WordPress runtime available to click through the actual rendered page. Treat the UI as
  statically-verified, not manually tested, until someone loads it in a real WordPress install.
- **Quick Edit fields render but are not pre-filled by JavaScript.** `Admin\DocumentColumns` renders the Quick
  Edit box's icon/featured/difficulty inputs and `Admin\DocumentMetaBox::save()` persists whatever is submitted,
  but nothing yet copies a row's current values into those fields when Quick Edit opens (that wiring needs the
  M6 admin JS bundle, which doesn't exist until `npm run build` has something to compile). Editing via the full
  screen's "Documentation Details" meta box is unaffected and fully pre-filled.
- **Version restore/diff is not implemented.** `Services\VersionManager` can snapshot a document's current
  state and list its snapshots, but restoring one or viewing a diff is the full Version Engine, M7.

## Planned product limitations (v1)
- **Search** is a custom lightweight inverted index, not a full search engine — great for typical doc sets
  (thousands of docs), not tuned for very large corpora or fuzzy multilingual stemming. Pluggable via hooks.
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
