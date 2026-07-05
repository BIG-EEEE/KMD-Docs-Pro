# COMPONENT_LIBRARY.md

Catalog of UI components. Each is defined here (markup contract, states, a11y) before it is built in SCSS/TS.
Class names follow `kmd-` BEM. No component ships without keyboard support and AA contrast.

**Status key:** ✅ implemented (M3) · 🧱 also a native block (M5) · ⬜
planned. Implemented components are backed by a `templates/partials/*.php`
(chrome) or `templates/partials/components/*.php` (content component,
registered as a shortcode via `Services\ShortcodeService` — see
AI_MEMORY.md D-024) plus matching SCSS under `assets/scss/frontend/` and,
where interactive, TS under `assets/ts/frontend/`. A 🧱 component is
registered a *second* time as a Gutenberg block
(`Blocks\{Name}Block` — see ARCHITECTURE.md §7a) that renders through the
exact same partial — the shortcode keeps working unchanged either way.

## Conventions
- Block: `kmd-<component>`; Element: `kmd-<component>__<part>`; Modifier: `kmd-<component>--<variant>`.
- State classes (`is-active`, `is-copied`, `is-selected`, `has-*`) are JS-toggled and separate from BEM modifiers — see `.stylelintrc`'s `selector-class-pattern`.
- Root elements carry `data-kmd-component="<name>"` for TS hydration lookup.

## Chrome components

### 1. Sidebar Navigation — `kmd-sidebar` ✅
Hierarchical doc tree; collapsible sections; current-item highlight (with
auto-expand of the current branch); drawer on mobile with focus trap; logo
area; search entry; a real version selector (M8). **M8**: nodes now come
from `Services\NavigationService::tree_for()` — a fully automatic tree by
default, or a manually configured `Services\NavigationBuilder` override
(Sidebar Builder, #11g) — covering four node types: document, category,
external link, and section heading.
- Parts: `__header`, `__logo`, `__version-select-wrap`, `__version-select`, `__search`, `__nav`, `__group`, `__item`, `__item--heading`, `__row`, `__toggle`, `__link`, `__children`.
- A11y: `<nav aria-label="Documentation">`, `aria-current="page"`, expandable groups use `aria-expanded`/`aria-controls`, version `<select>` has an `aria-label`.
- `templates/partials/sidebar.php` + `assets/ts/frontend/sidebar.ts` + `assets/ts/frontend/version-selector.ts` (M8).

### 2. Top Bar — `kmd-topbar` ✅
Mobile nav toggle, filterable integrator links (`kmd_docs_pro/header/links`), theme toggle.
- `templates/partials/topbar.php`.

### 3. Breadcrumb — `kmd-breadcrumb` ✅
- `<nav aria-label="Breadcrumb">` + ordered list; last item `aria-current="page"`; emits `BreadcrumbList` JSON-LD.
  **M8**: the trail can now include a version crumb (when the document
  belongs to a non-default version) and a primary-category crumb, assembled
  by `Services\BreadcrumbService::items_for()` rather than built inline —
  the template only renders the list it's given. A new
  `kmd_docs_pro/breadcrumb/items` filter customizes the full assembled trail.
- `templates/partials/breadcrumb.php`.

### 4. Search — `kmd-search` ✅ fully wired (M4)
Modal overlay, Ctrl/Cmd+K shortcut, focus-trapped, wired to the real
`GET /search` REST endpoint: debounced (250ms) and `AbortController`-canceled
input, grouped-by-category results with `<mark>`-highlighted snippets,
reading time/last-updated/version/difficulty badges per result, loading and
"no results" states, and a `localStorage` recent-searches list (with a
"Clear" control) shown when the input is empty. Full keyboard navigation
(↑/↓ to move, Enter to select, Esc to close).
- A11y: combobox pattern (`role="combobox"`, `aria-expanded`, `aria-controls`, `aria-activedescendant` tracking the highlighted result).
- `templates/partials/search-modal.php` + `assets/ts/frontend/search.ts`. Server-side: `Rest\SearchController`, `Services\SearchService`.

### 5. On-page Table of Contents — `kmd-toc` ✅
Auto-built from `h2`-`h6` via `Services\HeadingProcessor`; scroll-spy active
state (`IntersectionObserver`); reading progress bar (**M8**: gains a
reading-completion checkmark badge, `assets/ts/frontend/reading-history.ts`
via an `IntersectionObserver` on the end of the article); back-to-top;
reading time; last-updated; version/difficulty badges.
- A11y: `<nav aria-label="On this page">`.
- `templates/partials/toc-rail.php` + `assets/ts/frontend/toc.ts`.

### 6. Article Shell — `kmd-doc` ✅
Header (title, meta), content (`kmd-doc__body`), footer (prev/next).
- `templates/single-kmd-doc.php`.

### 7. Pagination (Prev/Next Doc) — `kmd-pager` ✅
Two large tappable targets with direction labels.
- `templates/partials/prev-next.php`.

### 8. Theme Toggle — `kmd-theme-toggle` ✅
Light/dark/system; persists to `localStorage` + respects OS; synchronous
FOUC-prevention bootstrap script (`ThemeService::bootstrap_script()`).
- A11y: `aria-pressed` per option, announces state.
- `assets/ts/frontend/theme.ts`.

### 9. Version Switcher — `kmd-versions` ✅ (M8)
A real `<select>` in the sidebar header, populated from every non-archived
`Services\VersionGroupService::list()` entry; switching versions navigates
to the documentation home with `?kmd_version=slug`
(`Core\Providers\NavigationProvider` registers the query var,
`RenderingProvider` resolves the "active version" and asks
`NavigationService` for that version's tree). Only rendered when more than
one version exists (Navigation setting `version_selector_enabled`); a
single-version/no-version site sees the same static label as before M8.
- A11y: native `<select>`, keyboard-operable by definition; `aria-label`.
- `templates/partials/sidebar.php` + `assets/ts/frontend/version-selector.ts`.

### 10. Feedback — `kmd-feedback` ⬜
"Was this helpful?" yes/no; posts to REST. Not yet built — no REST endpoint exists for it (M9).

### 10a. Related Articles — `kmd-related` ✅ (M8)
A 3-column card grid (reusing the Card Grid/Card visual language) below a
document's content, ranked by shared categories/tags/indexed heading and
keyword terms. Hidden entirely when nothing scores above zero.
- Navigation setting: `show_related_articles` (default on), `related_articles_count`.
- `templates/partials/related-articles.php`, rendered by `Services\RelatedContentService::related()`.

### 10b. Continue Reading — `kmd-continue-reading` ✅ (M8)
A prompt on the documentation home linking back to the visitor's most
recently viewed document (client-side `localStorage`, populated by
`assets/ts/frontend/reading-history.ts`). Hidden (`hidden` attribute)
until JS finds a history entry — never a broken/empty box for a
first-time visitor or with JS disabled.
- Navigation setting: `continue_reading_enabled` (default on).
- `templates/archive-kmd-doc.php` (static markup slot) + `reading-history.ts`.

### 11. Admin Settings Panels — `kmd-settings` ✅ (M6)
Sectioned settings forms with validation — one `<form>` for all 12
sections, tab strip + panels, generic per-field-type rendering (bool,
select, int, text, textarea, color, attachment/media picker, CSS). Feedback
is WordPress's own dismissible `admin_notices`, not a custom toast
component (a deliberate choice — see KNOWN_LIMITATIONS.md).
- A11y: `role="tablist"`/`aria-selected` tab strip; every field has an
  associated `<label>`; focus-visible ring matches the reader's.
- `Admin\SettingsPage` + `Admin\Settings\SettingsRegistry`/`SettingsService`
  (ARCHITECTURE.md §7b) + `assets/ts/admin/settings-tabs.ts`.

### 11a. Demo Content Tool ✅ (M4, admin-only, not a reader component)
"KMD Docs Pro → Documentation → Demo Content" — a single-button admin page
(`Admin\DemoContentTool`) that generates 10 categories and ~130 nested demo
documents, then automatically reindexes. Plain WordPress admin markup (a
form + `submit_button()`), not a themed reader component — listed here for
completeness since it's part of the M4 deliverable.

### 11b. Dashboard — `kmd-admin` (Dashboard page) ✅ (M6)
Welcome panel, quick actions, and six real-data stat cards (documentation,
search, category overview, version overview, health status, system
information) laid out in a responsive `.kmd-grid`.
- `Admin\DashboardPage`.

### 11c. Tools Page ✅ (M6)
Four action cards (rebuild search index, regenerate demo content, clear
caches, download debug report) plus a live diagnostics summary.
- `Admin\ToolsPage`.

### 11d. System Health Page ✅ (M6)
Full `Health` registry results table, an environment-info table, and an
optional registered-REST-routes list (Developer setting).
- `Admin\HealthPage`.

### 11e. Import/Export ✅ (M6)
Export button (JSON download: settings/categories/documents/versions) and
an import upload form with per-data-type checkboxes.
- `Admin\ImportExportTool`, reached via the Import/Export settings tab's `custom_html()`.

### 11f. Versions Page ✅ (M8)
A version-groups table (label/slug/status/default, with set-default/
archive-restore/edit-navigation/clone/delete row actions), a create form,
and a compare tool (two `<select>`s + a structural added/removed/changed
result).
- `Admin\VersionsPage`.

### 11g. Navigation Builder Page ✅ (M8)
The Sidebar Builder: a per-version drag-and-drop tree editor
(`#kmd-nav-builder`) with add-document/add-category/add-link/add-heading
controls, a hide toggle and keyboard-operable move-up/move-down buttons
per row (drag is used for re-nesting only), and save/reset actions.
- A11y: every capability except cross-level re-nesting is keyboard-operable
  (buttons, not solely `draggable` rows).
- `Admin\NavigationBuilderPage` + `assets/ts/admin/navigation-builder.ts`.

### 11h. Redirect Manager Page ✅ (M8)
A redirects table (source/target/status code/hit count) with a create
form (document-ID or arbitrary-URL target) and per-row delete.
- `Admin\RedirectManagerPage`.

### 11i. Link Audit Page ✅ (M8)
A "Run Scan" action card plus cached results: broken internal links and
missing Media Framework attachment references, each linking to the
offending document's editor.
- `Admin\LinkAuditPage`.

## Content components (shortcodes)

Each registered as a shortcode tag by `Services\ShortcodeService` and backed
by a `templates/partials/components/*.php` partial.

### 12. Callout / Admonition — `kmd-callout` ✅🧱 — `[kmd_callout]` / Callout block
Variants `--info | --success | --warning | --danger | --note | --tip` (`tip` added M5). Icon + title (RichText-editable in the block) + body (InnerBlocks).
- A11y: `role="note"`; danger/warning may use `role="alert"` only when contextually urgent.
- Block: `Blocks\CalloutBlock`, `blocks/callout/block.json`.

### 13. Code Block — `kmd-code` ✅🧱 — `[kmd_code]` / Code Block
Prism-highlighted syntax container + copy button + optional filename/lang label. M5 adds line numbers (default on), highlighted-line ranges (`highlight="1,3-5"`, rendered as a CSS-only sibling overlay — no fragile Prism line-height JS plugin), and a wrap toggle, on both the shortcode and the block.
- Copy button: `aria-label="Copy code"`, live-region confirmation "Copied".
- `assets/ts/frontend/highlight.ts` (Prism) + `copy.ts`.
- Block: `Blocks\CodeBlock`, `blocks/code/block.json`. The `code` attribute is intentionally *not* run through `sanitize_textarea_field()` (would strip `<`/`>` out of real code samples) — escaped at output only, same as the shortcode path.

### 14. Code Group (Tabs) — `kmd-codegroup` ✅🧱 — `[kmd_codegroup]` / `[kmd_code]` / Code Group block
Tabbed multiple code samples. Server renders plain stacked sections
(readable without JS); `tabs.ts` builds the ARIA tablist at runtime
(progressive enhancement).
- A11y: WAI-ARIA Tabs pattern (`role="tablist/tab/tabpanel"`, arrow-key nav).
- Block: `Blocks\CodeGroupBlock` (InnerBlocks, JS-restricted to Code blocks), `blocks/code-group/block.json`.

### 15. Tabs — `kmd-tabs` ✅🧱 — `[kmd_tabs]` / `[kmd_tab]` / Tabs + Tab blocks
Generic (non-code) version of the same tabs pattern as #14.
- Block: `Blocks\TabsBlock` (InnerBlocks, JS-restricted to Tab blocks) + `Blocks\TabBlock` (`"parent": ["kmd-docs-pro/tabs"]` — only insertable inside a Tabs block).

### 16. Accordion — `kmd-accordion` ✅🧱 — `[kmd_accordion]` / `[kmd_accordion_item]` / Accordion + Accordion Item blocks
Built on native `<details>`/`<summary>` — full keyboard/ARIA support with zero JS.
- Block: `Blocks\AccordionBlock` (InnerBlocks, JS-restricted to Accordion Item blocks) + `Blocks\AccordionItemBlock` (`open` toggle attribute, `"parent": ["kmd-docs-pro/accordion"]`).

### 17. Card Grid — `kmd-cardgrid` / Card — `kmd-card` ✅🧱 — `[kmd_cards]` / `[kmd_card]` / Card Grid + Card blocks
Linkable cards (icon, title, description).
- Block: `Blocks\CardGridBlock` (`columns` 2/3/4, InnerBlocks) + `Blocks\CardBlock` (`title`/`icon`/`url` attributes + InnerBlocks description). Card has no `"parent"` restriction — it's meaningful standalone as well as inside a grid.

### 18. Steps — `kmd-steps` ✅ — `[kmd_steps]` / `[kmd_step]`
Numbered vertical process list; each step a titled block.

### 19. Timeline — `kmd-timeline` ✅ — `[kmd_timeline]` / `[kmd_timeline_item]`
Vertical timeline of dated/titled entries (changelog-style content).

### 20. Keyboard Shortcut — `kmd-kbd` ✅ — `[kmd_kbd]`
Styled `<kbd>` for keyboard-combo documentation.

### 21. Badge — `kmd-badge` ✅🧱 — `[kmd_badge]` / Badge block
Small inline status/label chip (variants mirror callout severities, plus `new`/`beta`/`deprecated`).
- Block: `Blocks\BadgeBlock` (leaf block, `label` via `PlainText`).

### 21a. Divider — `kmd-divider` ✅🧱 — `[kmd_divider]` / Divider block (M5)
Styled `<hr>` to separate sections. Variants `--solid | --dashed | --dotted`; spacing `--sm | --md | --lg`.
- Block: `Blocks\DividerBlock` (leaf block, `style`/`spacing` attributes).

### 22. API Endpoint Block — `kmd-api` ✅🧱 — `[kmd_api]` / API Endpoint block
Method + path + description block for REST/API documentation.
- Block: `Blocks\ApiEndpointBlock` (`method`/`path`/`auth` attributes + unrestricted InnerBlocks — compose the body from Code Group, a table, and paragraphs rather than dedicated sub-fields; a deliberate design choice, not a gap).

### 23. Download Card — `kmd-download` ✅ — `[kmd_download]`
File download affordance with name/size/type. **M7**: optional `id` attribute
pulls real Media Library metadata (`Services\Media\DownloadService`) instead
of free-text fields; adds version/description/last-updated/download-count
(hookable seam, empty until a tracker is wired) and a `card`/`list`/`compact`
layout (Media setting `download_layout`); a PDF gets an inline "open in a new
tab" affordance. The original free-text `url`/`label`/`size`/`type`
attributes still work unchanged.

### 24. Video Embed — `kmd-video` ✅ — `[kmd_video]`
Click-to-load facade (thumbnail + play control) — no request to
YouTube/Vimeo until the user clicks, for performance and privacy.
**M7**: optional poster image, a WebVTT captions track, chapter markers
(self-hosted `file` provider only — see KNOWN_LIMITATIONS.md), and a
collapsed transcript slot. `Services\Media\VideoService` now owns provider
detection and chapter parsing.
- `assets/ts/frontend/video.ts`.

### 25. Image Gallery — `kmd-gallery` ✅ — `[kmd_gallery]` / `[kmd_gallery_item]`
Responsive image grid. **M7**: 4 real layouts — `grid`, `masonry`, `carousel`
(`slider` accepted as an alias), `justified` — all pure CSS, no JS packing
engine (Media setting `gallery_style` sets the default; a `layout` attribute
overrides per-gallery). Gallery items gain optional attachment-ID awareness
(real `srcset`/`sizes` via `Services\Media\MediaService`), lightbox wiring,
and a blur/skeleton loading placeholder (Media setting `placeholder_style`).
- `assets/ts/frontend/gallery.ts` (carousel prev/next buttons only).

### 26. Link Preview — `kmd-link-preview` ✅ — `[kmd_link_preview]`
Card-style rich link with title/description/favicon.

### 27. Editor Blocks (Gutenberg) ✅ (M5 — 12 of 20 blocks, see ARCHITECTURE.md §7a)
"KMD Docs Pro" inserter category. 12 blocks shipped to production quality —
Callout, Badge, Divider, Card, Card Grid, Accordion, Accordion Item, Tabs,
Tab, Code Block, Code Group, API Endpoint (each marked 🧱 above) — every one
dynamic (`render_callback` only), server-rendering through the exact same
partial its shortcode uses. Full inspector controls (`InspectorControls` +
`@wordpress/components`), `RichText`/`PlainText` inline editing, dark mode
and responsive behavior inherited for free from the shared `style` handle
(loaded into both the editor canvas iframe and the frontend). Steps,
Timeline, Keyboard Shortcut, Download Card, File Attachment (#29, built in
M7 as `[kmd_file]`), Link Preview, Video Embed, and Image Gallery remain
shortcode-only for now — a scoped "quality over quantity" call
(KNOWN_LIMITATIONS.md), not an oversight; the framework makes each a
straightforward follow-up. **M11.5**: Table (#33) and Button (#34) — the
last two components that were genuine gaps (no shortcode, no partial, no
block at all) — are now built to the same shortcode+block+partial standard
as the rest of this list, closing that gap entirely.
- A shortcode-to-block migration tool (`Admin\ShortcodeMigrationTool`) converts existing content, opt-in, per document.
- 8 starter block patterns (`Blocks\DocumentationPatterns`): Getting Started, Installation Guide, API Reference, FAQ, Tutorial, Release Notes, Troubleshooting, Changelog.

### 28. Image Card — `kmd-image` ✅ (M7) — `[kmd_image]`
Standalone responsive image with alignment (`left`/`center`/`right`/`full`),
corner-radius and shadow modifiers, a size preset or an explicit Media
Library attachment ID, a blur-up/skeleton loading placeholder, and lightbox
wiring. Not a block yet — shortcode-only, same as most of #18–#26.

### 29. File Attachment — `kmd-file` ✅ (M7) — `[kmd_file]`
Inline file reference distinct from Download Card (#23): built for referencing
a file from within a document's body copy rather than as a standalone
download affordance. Real Media Library metadata via an attachment `id`, or
free-text fields (same fallback contract as Download Card). A PDF gets an
inline `<iframe>` preview (see #31) in addition to the "open"/"download"
actions.

### 30. Asset Grid / File List — `kmd-asset-grid` ✅ (M7) — `[kmd_assets]` / `[kmd_asset]`
A grid or list of Media Library attachments — filename, size, friendly
type label, admin-assigned category (`Services\Media\AssetManager`), and a
thumbnail for image attachments. `layout="grid"` (default) or `layout="list"`.

### 31. PDF Preview ✅ (M7, part of #29 File Attachment)
Not a separate shortcode — an inline `<iframe>` preview automatically shown
by File Attachment (and the PDF branch of Download Card) when the
referenced file's MIME type is `application/pdf`, plus "open in new tab"/
"download" actions and a page-count display (`Services\Media\DownloadService::pdf_page_count()`,
a hookable seam — see KNOWN_LIMITATIONS.md).

### 32. Image Comparison — `kmd-compare` ✅ (M7) — `[kmd_compare]`
Before/after slider over exactly two images (attachment IDs or URLs) with a
drag handle (`assets/ts/frontend/compare.ts` — mouse, touch, and
arrow-key-accessible). A distinct component from Gallery, not a gallery
layout, since it operates on exactly two images with different interaction
semantics.

### 33. Table — `kmd-table` ✅🧱 (M11.5) — `[kmd_table]` / `[kmd_table_row]` / `[kmd_table_cell]` / Table + Table Row + Table Cell blocks
Responsive data table: `headers` (pipe-separated), `caption`, `striped`, and
`sticky_header` on the container; per-cell `align` (`left`/`center`/`right`).
Modeled directly on the Card Grid / Card pair (#17) — a container shortcode/
block plus a row and a leaf-cell shortcode/block, all three server-rendered
through `templates/partials/components/table.php`/`table-row.php`/
`table-cell.php`. Reuses the existing `.kmd-table-wrap`/`table` base rules in
`_prose.scss` (no new stylesheet); the existing boolean-cell enhancement in
`assets/ts/frontend/tables.ts` applies automatically since output lands
inside `.kmd-prose`. Empty/whitespace-only header segments are filtered out
rather than rendered as blank `<th>` cells (both the shortcode and block
code paths share this filtering behavior).
- `inc/Services/ShortcodeService.php` (`render_table()`/`render_table_row()`/`render_table_cell()`), `inc/Blocks/TableBlock.php`/`TableRowBlock.php`/`TableCellBlock.php`.

### 34. Button — `kmd-button` ✅🧱 (M11.5) — `[kmd_button]` / Button block
Standalone call-to-action link: `url`, `label`, `variant` (`primary`/
`secondary`/`ghost`), `size` (`sm`/`md`), optional `icon` (validated against
the `Support\Icon` registry), and `target` (opens in a new tab with
`rel="noopener noreferrer"`). A simple leaf shortcode/block modeled on
Divider (#12's sibling) for the block shape and Download Card (#23) for the
icon+label markup composition — no `InnerBlocks`, label edited via
`RichText` in the editor. New `.kmd-button`/`--primary`/`--secondary`/
`--ghost`/`--sm` rules in `_components.scss`, built entirely from existing
`--kmd-*` tokens.
- `inc/Services/ShortcodeService.php` (`render_button()`), `inc/Blocks/ButtonBlock.php`, `templates/partials/components/button.php`.

### Lightbox ✅ (M7, cross-cutting — not its own shortcode)
Click-to-zoom viewer wired onto Gallery items (#25) and Image Card (#28) via
`Services\Media\LightboxService` (opt-out: Media setting `lightbox_enabled`).
Keyboard navigation (arrow keys, escape), touch swipe, click-to-zoom, a
browser-native Fullscreen API toggle, captions, a thumbnail strip,
next-image preload, and a focus trap. Images are grouped for prev/next
navigation by their nearest `[data-kmd-component="gallery"]` ancestor (a
standalone Image Card is its own one-image group).
- `assets/ts/frontend/lightbox.ts`.

## Component States Matrix
Each interactive component defines: default, hover, focus-visible, active, disabled, loading, error.
SCSS partials live under `assets/scss/frontend/_components.scss` (content components) and dedicated partials for chrome (`_sidebar.scss`, `_topbar.scss`, `_prose.scss`, `_code.scss`, `_search-modal.scss`); TS behavior under `assets/ts/frontend/*.ts`. The M6 admin experience (#11/#11b–#11e) is a fully separate build under `assets/scss/admin/` (`_tokens.scss`, `_layout.scss`, `_cards.scss`, `_tables.scss`, `_forms.scss`, `_tabs.scss`, `_buttons.scss`, `_empty-states.scss`) and `assets/ts/admin/*.ts` — never imported from or into the reader/editor bundles (BUILD_PIPELINE.md: three deliberately separate bundles).
