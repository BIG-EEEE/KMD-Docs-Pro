# COMPONENT_LIBRARY.md

Catalog of UI components. Each is defined here (markup contract, states, a11y) before it is built in SCSS/TS.
Class names follow `kmd-` BEM. No component ships without keyboard support and AA contrast.

**Status key:** ✅ implemented (M3) · ⬜ planned. Implemented components are
backed by a `templates/partials/*.php` (chrome) or
`templates/partials/components/*.php` (content component, registered as a
shortcode via `Services\ShortcodeService` — see AI_MEMORY.md D-024) plus
matching SCSS under `assets/scss/frontend/` and, where interactive, TS under
`assets/ts/frontend/`.

## Conventions
- Block: `kmd-<component>`; Element: `kmd-<component>__<part>`; Modifier: `kmd-<component>--<variant>`.
- State classes (`is-active`, `is-copied`, `is-selected`, `has-*`) are JS-toggled and separate from BEM modifiers — see `.stylelintrc`'s `selector-class-pattern`.
- Root elements carry `data-kmd-component="<name>"` for TS hydration lookup.

## Chrome components

### 1. Sidebar Navigation — `kmd-sidebar` ✅
Hierarchical doc tree; collapsible sections; current-item highlight (with
auto-expand of the current branch); drawer on mobile with focus trap; logo
area; search entry; version-selector foundation.
- Parts: `__header`, `__logo`, `__version`, `__search`, `__nav`, `__group`, `__item`, `__row`, `__toggle`, `__link`, `__children`.
- A11y: `<nav aria-label="Documentation">`, `aria-current="page"`, expandable groups use `aria-expanded`/`aria-controls`.
- `templates/partials/sidebar.php` + `assets/ts/frontend/sidebar.ts`.

### 2. Top Bar — `kmd-topbar` ✅
Mobile nav toggle, filterable integrator links (`kmd_docs_pro/header/links`), theme toggle.
- `templates/partials/topbar.php`.

### 3. Breadcrumb — `kmd-breadcrumb` ✅
- `<nav aria-label="Breadcrumb">` + ordered list; last item `aria-current="page"`; emits `BreadcrumbList` JSON-LD.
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
state (`IntersectionObserver`); reading progress bar; back-to-top; reading
time; last-updated; version/difficulty badges.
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

### 9. Version Switcher — `kmd-versions` ⬜ (foundation only)
Sidebar carries a version-label button (`__version`); the dropdown itself and
version-set data are M7 scope (full Version Engine).
- A11y: listbox pattern.

### 10. Feedback — `kmd-feedback` ⬜
"Was this helpful?" yes/no; posts to REST. Not yet built — no REST endpoint exists for it (M8).

### 11. Admin Settings Panels — `kmd-admin-panel` ⬜
Sectioned settings forms with validation + toasts. M6 scope.

### 11a. Demo Content Tool ✅ (M4, admin-only, not a reader component)
"KMD Docs Pro → Documentation → Demo Content" — a single-button admin page
(`Admin\DemoContentTool`) that generates 10 categories and ~130 nested demo
documents, then automatically reindexes. Plain WordPress admin markup (a
form + `submit_button()`), not a themed reader component — listed here for
completeness since it's part of the M4 deliverable.

## Content components (shortcodes)

Each registered as a shortcode tag by `Services\ShortcodeService` and backed
by a `templates/partials/components/*.php` partial.

### 12. Callout / Admonition — `kmd-callout` ✅ — `[kmd_callout]`
Variants `--info | --success | --warning | --danger`. Icon + title + body.
- A11y: `role="note"`; danger/warning may use `role="alert"` only when contextually urgent.

### 13. Code Block — `kmd-code` ✅ — `[kmd_code]`
Prism-highlighted syntax container + copy button + optional filename/lang label.
- Copy button: `aria-label="Copy code"`, live-region confirmation "Copied".
- `assets/ts/frontend/highlight.ts` (Prism) + `copy.ts`.

### 14. Code Group (Tabs) — `kmd-codegroup` ✅ — `[kmd_codegroup]` / `[kmd_code]`
Tabbed multiple code samples. Server renders plain stacked sections
(readable without JS); `tabs.ts` builds the ARIA tablist at runtime
(progressive enhancement).
- A11y: WAI-ARIA Tabs pattern (`role="tablist/tab/tabpanel"`, arrow-key nav).

### 15. Tabs — `kmd-tabs` ✅ — `[kmd_tabs]` / `[kmd_tab]`
Generic (non-code) version of the same tabs pattern as #14.

### 16. Accordion — `kmd-accordion` ✅ — `[kmd_accordion]` / `[kmd_accordion_item]`
Built on native `<details>`/`<summary>` — full keyboard/ARIA support with zero JS.

### 17. Card Grid — `kmd-cardgrid` / Card — `kmd-card` ✅ — `[kmd_cards]` / `[kmd_card]`
Linkable cards (icon, title, description).

### 18. Steps — `kmd-steps` ✅ — `[kmd_steps]` / `[kmd_step]`
Numbered vertical process list; each step a titled block.

### 19. Timeline — `kmd-timeline` ✅ — `[kmd_timeline]` / `[kmd_timeline_item]`
Vertical timeline of dated/titled entries (changelog-style content).

### 20. Keyboard Shortcut — `kmd-kbd` ✅ — `[kmd_kbd]`
Styled `<kbd>` for keyboard-combo documentation.

### 21. Badge — `kmd-badge` ✅ — `[kmd_badge]`
Small inline status/label chip (variants mirror callout severities).

### 22. API Endpoint Block — `kmd-api` ✅ — `[kmd_api]`
Method + path + description block for REST/API documentation.

### 23. Download Card — `kmd-download` ✅ — `[kmd_download]`
File download affordance with name/size/type.

### 24. Video Embed — `kmd-video` ✅ — `[kmd_video]`
Click-to-load facade (thumbnail + play control) — no request to
YouTube/Vimeo until the user clicks, for performance and privacy.
- `assets/ts/frontend/video.ts`.

### 25. Image Gallery — `kmd-gallery` ✅ — `[kmd_gallery]` / `[kmd_gallery_item]`
Responsive image grid.

### 26. Link Preview — `kmd-link-preview` ✅ — `[kmd_link_preview]`
Card-style rich link with title/description/favicon.

### 27. Editor Blocks (Gutenberg) ⬜
`Callout`, `CodeGroup`, `Card`, `Steps`, `TOC` — mirror the frontend components; server-render through the same `templates/partials/components/*.php` partials the shortcodes already use, rather than duplicating markup. M5 scope.

## Component States Matrix
Each interactive component defines: default, hover, focus-visible, active, disabled, loading, error.
SCSS partials live under `assets/scss/frontend/_components.scss` (content components) and dedicated partials for chrome (`_sidebar.scss`, `_topbar.scss`, `_prose.scss`, `_code.scss`, `_search-modal.scss`); TS behavior under `assets/ts/frontend/*.ts`.
