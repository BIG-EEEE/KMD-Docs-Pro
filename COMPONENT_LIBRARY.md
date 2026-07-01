# COMPONENT_LIBRARY.md

Catalog of UI components. Each is defined here (markup contract, states, a11y) before it is built in SCSS/TS.
Class names follow `kmd-` BEM. No component ships without keyboard support and AA contrast.

## Conventions
- Block: `kmd-<component>`; Element: `kmd-<component>__<part>`; Modifier: `kmd-<component>--<variant>`.
- Root elements carry `data-kmd-component="<name>"` for TS hydration lookup.

## Components

### 1. Sidebar Navigation — `kmd-sidebar`
Hierarchical doc tree; collapsible sections; current-item highlight; drawer on mobile.
- Parts: `__section`, `__group`, `__link`, `__toggle`.
- A11y: `<nav aria-label="Documentation">`, `aria-current="page"`, expandable groups use `aria-expanded`.

### 2. Breadcrumb — `kmd-breadcrumb`
- `<nav aria-label="Breadcrumb">` + ordered list; last item `aria-current="page"`.

### 3. Search — `kmd-search`
Input + results popover; debounced; keyboard nav (↑/↓/Enter/Esc).
- A11y: combobox pattern (`role="combobox"`, `aria-expanded`, `aria-controls`, `aria-activedescendant`).

### 4. On-page Table of Contents — `kmd-toc`
Auto-built from `h2/h3`; scroll-spy active state.
- A11y: `<nav aria-label="On this page">`.

### 5. Article Shell — `kmd-doc`
Header (title, meta), content (`kmd-doc__body`), footer (feedback, prev/next).

### 6. Callout / Admonition — `kmd-callout`
Variants `--info | --success | --warning | --danger`. Icon + title + body.
- A11y: `role="note"`; danger/warning may use `role="alert"` only when contextually urgent.

### 7. Code Block — `kmd-code`
Syntax container + copy button + optional filename/lang label.
- Copy button: `aria-label="Copy code"`, live-region confirmation "Copied".

### 8. Code Group (Tabs) — `kmd-codegroup`
Tabbed multiple code samples.
- A11y: WAI-ARIA Tabs pattern (`role="tablist/tab/tabpanel"`, arrow-key nav).

### 9. Accordion — `kmd-accordion`
- A11y: button headers with `aria-expanded` + `aria-controls`.

### 10. Card Grid — `kmd-cardgrid` / Card — `kmd-card`
Linkable cards (icon, title, description).

### 11. Steps — `kmd-steps`
Numbered vertical process list; each step a titled block.

### 12. Pagination (Prev/Next Doc) — `kmd-pager`
Two large tappable targets with direction labels.

### 13. Version Switcher — `kmd-versions`
Dropdown of doc-set versions; current marked.
- A11y: listbox pattern.

### 14. Theme Toggle — `kmd-theme-toggle`
Light/dark/system; persists to `localStorage` + respects OS.
- A11y: `aria-pressed` or radio group; announces state.

### 15. Feedback — `kmd-feedback`
"Was this helpful?" yes/no; posts to REST.

### 16. Admin Settings Panels — `kmd-admin-panel`
Sectioned settings forms with validation + toasts.

### 17. Editor Blocks (Gutenberg)
`Callout`, `CodeGroup`, `Card`, `Steps`, `TOC` — mirror the frontend components; server-render where dynamic.

## Component States Matrix
Each interactive component defines: default, hover, focus-visible, active, disabled, loading, error.
SCSS partials live under `assets/scss/components/_<component>.scss`; TS behavior under `assets/ts/frontend/components/<Component>.ts`.
