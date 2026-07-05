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
| `brand_color` / `brand_color_dark` | `--kmd-color-accent` (light `:root` / `[data-kmd-theme="dark"]`) |
| `bg_color` / `bg_color_dark` | `--kmd-color-bg` |
| `card_color` / `card_color_dark` | `--kmd-color-card` |
| `border_color` / `border_color_dark` | `--kmd-color-border` |
| `text_color` / `text_color_dark` | `--kmd-color-text` |
| `text_muted_color` / `text_muted_color_dark` | `--kmd-color-text-muted` |
| `accent_color` | `--kmd-color-accent-secondary` (new token, defaults to `var(--kmd-color-accent)` — a no-op until set; same value in both modes) |
| `layout_width` | `--kmd-container-max-width` |
| `sidebar_width` | `--kmd-sidebar-width` |
| `reader_width` | `--kmd-content-max-width` |
| `border_radius` | `--kmd-radius-sm`/`-md`/`-lg` |
| `enable_shadows` (off) | `--kmd-shadow-sm`/`-md`/`-lg` → `none` |

**M11.7 note:** the six "core palette" settings above (`brand_color` plus the
five new `bg_color`/`card_color`/`border_color`/`text_color`/
`text_muted_color` fields) each got a `_dark`-suffixed sibling
(`Services\ThemeService::CORE_PALETTE`), so a site can configure a genuinely
different palette per mode instead of the dark theme always reusing the
light-mode values. `ThemeService::inline_style()` emits the light overrides
under `:root` and the dark overrides under `[data-kmd-theme="dark"]` — the
same selector `_tokens.scss`'s own dark-mode block uses, which is what lets
an override actually win in dark mode (see AI_MEMORY.md D-038, which also
fixes a print-order bug where `wp_head()` — enqueuing this file's own
`:root` defaults — was running *after* these override blocks and silently
defeating every one of them since M3).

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
Defined once in `assets/scss/frontend/_tokens.scss` and exposed as CSS custom properties (`--kmd-*`) for theming.
Values below are the **M11.5** palette, ported from a reference documentation
site's design during the reader re-skin (AI_MEMORY.md D-035) — token *names*
are unchanged from earlier milestones, only values shifted (green accent,
warmer off-white background, distinct raised-card surface). Superseded the
M11.3 "premium SaaS" blue-accent values, which had themselves superseded the
original spec below this table's prior revision.

### Light (default)
| Token | Value |
|---|---|
| `--kmd-color-bg` | `#f6f5f2` |
| `--kmd-color-card` | `#ffffff` |
| `--kmd-color-surface` | `#f0eee8` |
| `--kmd-color-surface-raised` | `#e9e7e0` |
| `--kmd-color-border` | `#e3e1d9` |
| `--kmd-color-text` | `#111827` |
| `--kmd-color-text-muted` | `#6b7280` |
| `--kmd-color-accent` | `#1c4b42` |
| `--kmd-color-accent-hover` | `#163b34` |
| `--kmd-color-accent-contrast` | `#ffffff` |
| `--kmd-color-success` / `-text` | `#15803d` |
| `--kmd-color-warning` / `-text` | `#b45309` |
| `--kmd-color-danger` / `-text` | `#b91c1c` |
| `--kmd-color-code-bg` | `#0f1713` |
| `--kmd-color-code-text` | `#e5e9e6` |

### Dark (`[data-kmd-theme="dark"]`)
| Token | Value |
|---|---|
| `--kmd-color-bg` | `#0c100e` |
| `--kmd-color-card` | `#121815` |
| `--kmd-color-surface` | `#121815` |
| `--kmd-color-surface-raised` | `#182019` |
| `--kmd-color-border` | `#263029` |
| `--kmd-color-text` | `#edefec` |
| `--kmd-color-text-muted` | `#8b968f` |
| `--kmd-color-accent` | `#4fae93` |
| `--kmd-color-accent-hover` | `#63c1a6` |
| `--kmd-color-accent-contrast` | `#172200` |
| `--kmd-color-success-text` | `#3fbe72` |
| `--kmd-color-warning-text` | `#e3a63c` |
| `--kmd-color-danger-text` | `#f06b6b` |

`--kmd-color-success`/`-warning`/`-danger` (the base, non `-text` tokens) stay
fixed across themes — they double as opaque badge *backgrounds* with white
text (API method badges), so brightening them for dark-mode text contrast
would undermine that white-on-badge pairing. The `-text` variants exist
specifically for text-on-surface usage (callout icons, tinted badge text,
feedback state) and are what actually brightens in dark mode.

Brand accent is overridable via the Settings Engine (`kmd_docs_pro_settings.brand_color`), which
rewrites `--kmd-color-accent` at `:root` (`Services\ThemeService::inline_style()`).
`--kmd-color-accent-wash` is derived (`color-mix()`), not hardcoded, so it
tracks a configured Branding accent automatically instead of assuming the
default green.

An `--kmd-color-accent-contrast` token was added during implementation
for text/icons drawn on top of an accent-colored surface (e.g. a filled
button) — the original token list didn't account for accent-on-accent
contrast.

`--kmd-color-card` and `--kmd-color-surface-raised` were added in M11.3 —
the page background (`--kmd-color-bg`) is a hair off pure white/black so
that actual cards (`--kmd-color-card`) read as a distinct, raised surface
without needing a heavy border (the "white space instead of borders"
layering trick), and `-surface-raised` is a further step up for content
nested inside an already-raised surface (nested cards, accordion/tabs
headers, popovers).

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
M11.3's restricted 12-step scale (AI_MEMORY.md D-035):
`--kmd-space-1` 0.25 · `-2` 0.5 · `-3` 0.75 · `-4` 1 · `-4-5` 1.25 · `-5` 1.5 · `-6` 2 · `-6-5` 2.5 · `-7` 3 · `-8` 4 · `-9` 5 · `-10` 6.
The two half-step tokens (`-4-5`, `-6-5`) use a hyphenated-fraction name (a
common token-system convention, e.g. Tailwind's `3.5`) rather than
renumbering every step above them.

## Radius & Shadow
M11.5 values, ported from the reference documentation template alongside the
color palette:
- Radius: `--kmd-radius-sm` 6px · `-md` 10px · `-lg` 16px · `-xl` 20px · `-2xl` 18px · `-full` 999px.
- Shadow: `--kmd-shadow-xs` `0 1px 2px rgb(17 24 20 / 5%)` · `-sm` `0 2px 8px -2px rgb(17 24 20 / 8%)` · `-md` `0 8px 28px -8px rgb(17 24 20 / 16%)` · `-lg` `0 20px 48px -12px rgb(17 24 20 / 22%)` · `-xl` `0 24px 56px -14px rgb(17 24 20 / 24%)`. Dark theme uses higher-opacity black shadows (`_tokens.scss`) since a light-derived shadow reads as invisible on a dark surface.

## Layout
M11.5 values, ported from the reference documentation template:
- Reader grid: fixed sidebar (`--kmd-sidebar-width` 276px) · fluid content (`--kmd-content-max-width` max 760px) · on-page TOC (`--kmd-toc-width` 272px).
- **Breakpoints (as implemented):** the TOC rail collapses into a `<details>` disclosure below the content, in normal document flow, at `≤1199px` (a tablet-width value — reading a fixed TOC rail stops being comfortable once the content column itself has to shrink to fit). The sidebar becomes an off-canvas drawer at `≤959px`, not the originally-sketched 720px — 959px aligns the sidebar collapse with the same breakpoint tier as the TOC-rail-to-content-flow change, giving one consistent "tablet and below" tier instead of three separate breakpoints.
- Container max-width 1440px (`--kmd-container-max-width`), centered.
- `--kmd-topbar-height` (64px) is a token because the sticky TOC rail's `top`/`max-height` are computed relative to it.

## Motion
M11.5 values, ported from the reference documentation template:
- Durations: micro 120ms, default 200ms, entrance 360ms.
- Easing: `--kmd-ease` `cubic-bezier(0.65, 0, 0.35, 1)` (general-purpose) · `--kmd-ease-out` `cubic-bezier(0.16, 1, 0.3, 1)` (entrances — a whole panel like the mobile drawer or search modal sliding/fading in).
- Under `prefers-reduced-motion: reduce`, disable transitions/animations except opacity fades ≤ 120ms.

## Icons
- Inline SVG sprite (`assets/icons/sprite.svg`), 24×24 viewBox, 1.5px stroke, `stroke="currentColor"`, no fill unless solid. No icon fonts. 59 symbols as of M8 (18 added in M6 for the admin experience; 8 more added in M7 for the Media Framework; 1 more added in M8 for the Navigation Builder: `grip`, a solid-fill six-dot drag handle). The one exception is the top-level admin menu's own icon (`dashicons-book-alt`) — the single Dashicon the M6 brief allows, since it's WordPress's own `add_menu_page()` icon slot, not a sprite symbol. Still no Dashicons anywhere on the frontend.

## States & Focus
- Every interactive element has a visible focus ring: `--kmd-focus-ring: 0 0 0 3px color-mix(in srgb, var(--kmd-color-accent) 25%, transparent)`.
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
