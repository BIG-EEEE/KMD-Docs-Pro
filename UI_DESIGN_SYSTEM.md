# UI_DESIGN_SYSTEM.md

Authoritative design tokens and rules. SCSS in `assets/scss/` must derive from these. Original design —
inspired by best-in-class docs tools, copied from none.

**Implemented in M3** (`assets/scss/frontend/_tokens.scss` is the single
source of truth — every token below is declared there as a CSS custom
property; nothing in this document should drift from that file). Deltas from
the original spec, made during implementation, are called out inline below.

**M5 note:** the Gutenberg block editor introduces no new design tokens.
Every block's `block.json` `style` handle points at the same
`kmd-docs-pro-frontend-style` bundle the reader uses, and WordPress core
loads a block's `style` handle into the editor canvas iframe automatically
— so blocks render pixel-identical to the reader for free, dark mode
included. `assets/scss/editor/index.scss` is intentionally minimal: only
editing-surface-specific affordances (RichText/PlainText placeholder
legibility, inline-edit field spacing) that have no reason to exist on the
frontend.

**M6 note:** the Settings Engine's Branding/Appearance sections read as
runtime overrides of the tokens below, not new tokens — the settings-to-token map:

| Setting | Token(s) overridden |
|---|---|
| `brand_color` | `--kmd-color-accent` |
| `accent_color` | `--kmd-color-accent-secondary` (new token, defaults to `var(--kmd-color-accent)` — a no-op until set) |
| `layout_width` | `--kmd-container-max-width` |
| `sidebar_width` | `--kmd-sidebar-width` |
| `reader_width` | `--kmd-content-max-width` |
| `border_radius` | `--kmd-radius-sm`/`-md`/`-lg` |
| `enable_shadows` (off) | `--kmd-shadow-sm`/`-md`/`-lg` → `none` |

`spacing_preset`, `content_font_scale`, and `typography` don't map to a
single token override — they instead set `data-kmd-density`/
`data-kmd-font-scale`/`data-kmd-typography` attributes on `<html>`, matched
by new attribute-selector rules at the end of
`assets/scss/frontend/_tokens.scss` (the same pattern `data-kmd-theme`
already used for light/dark mode). `logo`/`logo_dark`/`favicon` are
WordPress attachment IDs resolved to URLs by `ThemeService`, consumed by
`templates/partials/sidebar.php` (logo swap, `assets/scss/frontend/
_sidebar.scss`) and the reader templates' `<link rel="icon">`. The admin
experience itself (`assets/scss/admin/`) declares its own fresh, light-only
subset of these same token *names* rather than importing this file — see
BUILD_PIPELINE.md for why the two bundles stay separate.

## Design Principles
- **Content first.** Chrome recedes; the doc is the hero.
- **Calm density.** Generous whitespace, restrained color, one accent.
- **Legible always.** AA contrast minimum; comfortable measure (~72ch) for body text.
- **Motion with purpose.** Subtle, fast, reduced-motion aware.

## Color Tokens
Defined once in `assets/scss/_tokens.scss` and exposed as CSS custom properties (`--kmd-*`) for theming.

### Light (default)
| Token | Value |
|---|---|
| `--kmd-color-bg` | `#ffffff` |
| `--kmd-color-surface` | `#f7f8fa` |
| `--kmd-color-border` | `#e4e7ec` |
| `--kmd-color-text` | `#1a1d23` |
| `--kmd-color-text-muted` | `#5b6472` |
| `--kmd-color-accent` | `#2f6bff` |
| `--kmd-color-accent-hover` | `#1f4fd1` |
| `--kmd-color-success` | `#12a150` |
| `--kmd-color-warning` | `#c77700` |
| `--kmd-color-danger` | `#d92d20` |
| `--kmd-color-code-bg` | `#0f1117` |
| `--kmd-color-code-text` | `#e6e8ec` |

### Dark (`[data-kmd-theme="dark"]`)
| Token | Value |
|---|---|
| `--kmd-color-bg` | `#0f1117` |
| `--kmd-color-surface` | `#171a21` |
| `--kmd-color-border` | `#262b34` |
| `--kmd-color-text` | `#e6e8ec` |
| `--kmd-color-text-muted` | `#9aa4b2` |
| `--kmd-color-accent` | `#5b8bff` |
| `--kmd-color-accent-hover` | `#7aa2ff` |

Brand accent is overridable via the Settings Engine (`kmd_docs_pro_settings.brand_color`), which
rewrites `--kmd-color-accent` at `:root` (`Services\ThemeService::inline_style()`).

An `--kmd-color-accent-contrast` token was added during implementation
(`#ffffff` light / `#0f1117` dark) for text/icons drawn on top of an accent-
colored surface (e.g. a filled button) — the original token list didn't
account for accent-on-accent contrast.

An `--kmd-color-accent-secondary` token was added in M6 (Branding's
"Secondary accent color" setting) — defaults to `var(--kmd-color-accent)`,
so it's a no-op for every site that hasn't set one. Currently consumed by
the Badge component's `--new` modifier.

## Typography
- **UI/body:** `Inter`, then `system-ui, -apple-system, "Segoe UI", Roboto, sans-serif`.
- **Code:** `"JetBrains Mono"`, then `ui-monospace, SFMono-Regular, Menlo, monospace`.
- Fonts self-hosted in `assets/fonts/` (no third-party font CDN by default). **Not yet shipped** — `--kmd-font-ui`/`--kmd-font-code` list `inter`/`"JetBrains Mono"` first but no `.woff2` files exist yet, so the system-ui/monospace fallback is what actually renders until brand fonts are chosen and added (see KNOWN_LIMITATIONS.md).

### Type scale (rem)
| Token | Size |
|---|---|
| `--kmd-fs-xs` | 0.75 |
| `--kmd-fs-sm` | 0.875 |
| `--kmd-fs-base` | 1 |
| `--kmd-fs-md` | 1.125 |
| `--kmd-fs-lg` | 1.25 |
| `--kmd-fs-xl` | 1.5 |
| `--kmd-fs-2xl` | 1.875 |
| `--kmd-fs-3xl` | 2.25 |
| `--kmd-fs-4xl` | 3 |

Line-height: 1.6 body, 1.25 headings. Weights: 400 body, 500 UI, 600 headings, 700 emphasis.

**Fluid typography** (added during implementation, not in the original static
scale): `--kmd-fs-fluid-3xl/-2xl/-xl` use `clamp()` between a mobile floor and
the corresponding static-scale ceiling, for content headings that need to
shrink gracefully on narrow viewports without a media-query breakpoint per
step.

## Spacing scale (rem)
`--kmd-space-1` 0.25 · `-2` 0.5 · `-3` 0.75 · `-4` 1 · `-5` 1.5 · `-6` 2 · `-7` 3 · `-8` 4.

## Radius & Shadow
- Radius: `--kmd-radius-sm` 4px · `-md` 8px · `-lg` 12px · `-full` 999px.
- Shadow: `--kmd-shadow-sm` `0 1px 2px rgba(16,24,40,.06)` · `-md` `0 4px 12px rgba(16,24,40,.08)` · `-lg` `0 12px 32px rgba(16,24,40,.12)`. Dark theme uses higher-opacity black shadows (`_tokens.scss`) since a light-derived shadow reads as invisible on a dark surface.

## Layout
- Reader grid: fixed sidebar (`--kmd-sidebar-width` 280px) · fluid content (`--kmd-content-max-width` max 800px) · on-page TOC (`--kmd-toc-width` 240px).
- **Breakpoints (as implemented):** the TOC rail collapses into a `<details>` disclosure below the content, in normal document flow, at `≤1199px` (a tablet-width value — reading a fixed 240px TOC rail stops being comfortable once the content column itself has to shrink to fit). The sidebar becomes an off-canvas drawer at `≤959px`, not the originally-sketched 720px — 959px aligns the sidebar collapse with the same breakpoint tier as the TOC-rail-to-content-flow change, giving one consistent "tablet and below" tier instead of three separate breakpoints.
- Container max-width 1280px (`--kmd-container-max-width`), centered.
- `--kmd-topbar-height` (56px) is a token because the sticky TOC rail's `top`/`max-height` are computed relative to it.

## Motion
- Durations: micro 120ms, default 200ms, entrance 320ms. Easing `cubic-bezier(0.4, 0, 0.2, 1)`.
- Under `prefers-reduced-motion: reduce`, disable transitions/animations except opacity fades ≤ 120ms.

## Icons
- Inline SVG sprite (`assets/icons/sprite.svg`), 24×24 viewBox, 1.5px stroke, `stroke="currentColor"`, no fill unless solid. No icon fonts. 59 symbols as of M8 (18 added in M6 for the admin experience; 8 more added in M7 for the Media Framework; 1 more added in M8 for the Navigation Builder: `grip`, a solid-fill six-dot drag handle). The one exception is the top-level admin menu's own icon (`dashicons-book-alt`) — the single Dashicon the M6 brief allows, since it's WordPress's own `add_menu_page()` icon slot, not a sprite symbol. Still no Dashicons anywhere on the frontend.

## States & Focus
- Every interactive element has a visible focus ring: `0 0 0 3px color-mix(in srgb, var(--kmd-color-accent) 40%, transparent)`.
- Hover, active, disabled, and loading states defined per component in COMPONENT_LIBRARY.md.

## Media components (M7)
- **Gallery layouts**: `grid`/`masonry`/`carousel`/`justified`, pure CSS strategies keyed off `data-kmd-gallery-layout` — masonry via CSS `columns`, carousel via flex + `scroll-snap-type: x mandatory`, justified via `flex: 1 0 auto` with a fixed row height. No JS layout/packing engine.
- **Loading placeholders**: `blur` (a cached base64 data-URI generated once via `wp_get_image_editor()`), `skeleton` (a CSS-only `linear-gradient` shimmer, `@keyframes kmd-media-shimmer`, disabled entirely under `prefers-reduced-motion: reduce`), or `none` — Media setting `placeholder_style`.
- **Lightbox**: a single lazily-built overlay (`.kmd-lightbox`, `role="dialog"`), `z-index: 100` (above the search modal's `60`). Zoom is a CSS `transform: scale(1.75)` toggle, not a separate zoomed image asset; fullscreen uses the browser's native Fullscreen API on the overlay element itself.
- **Image Comparison**: the "before" image is clipped via `clip-path: inset(0 <n>% 0 0)` on a wrapping element, driven by `compare.ts` translating pointer/touch/arrow-key input into a percentage; degrades to a static 50/50 split with no JS (never a broken layout).

## Navigation components (M8)
- **Version selector**: a native `<select>`, not a custom listbox widget — keyboard-operable by definition, no ARIA combobox pattern needed. Only rendered once more than one non-archived version exists.
- **Sidebar section headings**: a non-interactive `<li role="presentation">` styled as an uppercase, muted label — the Navigation Builder's "heading" node type, visually consistent with the existing `.kmd-toc__title`/dashboard-widget-label uppercase-letterspaced convention already used elsewhere in the reader.
- **Related Articles**: reuses the Card Grid/Card component (#17) verbatim rather than a new card variant — one visual language for "a grid of document links," not two.
- **Continue Reading**: a single-row banner (icon + label + link), `hidden` by default and only revealed by JS when a `localStorage` history entry exists — never rendered as a visible-but-empty state.
- **Reading-completion badge**: a small circular checkmark absolutely positioned against the fixed reading-progress bar (which already establishes the positioning context) — appears once an `IntersectionObserver` on the end of the article fires, never before.
- **Navigation Builder (admin)**: drag rows use the native HTML5 Drag and Drop API with a three-zone drop-position calculation (top/middle/bottom third of the hovered row = before/nest-inside/after) — the same interaction shape WordPress core's own nav-menu editor uses, but implemented in vanilla TypeScript (no jQuery UI Sortable, consistent with the admin bundle's "no third-party admin UI framework" rule since M6). Same-level reordering also has explicit move-up/move-down buttons so keyboard users aren't limited to drag.
