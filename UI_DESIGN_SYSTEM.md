# UI_DESIGN_SYSTEM.md

Authoritative design tokens and rules. SCSS in `assets/scss/` must derive from these. Original design —
inspired by best-in-class docs tools, copied from none.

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
rewrites `--kmd-color-accent` at `:root`.

## Typography
- **UI/body:** `Inter`, then `system-ui, -apple-system, "Segoe UI", Roboto, sans-serif`.
- **Code:** `"JetBrains Mono"`, then `ui-monospace, SFMono-Regular, Menlo, monospace`.
- Fonts self-hosted in `assets/fonts/` (no third-party font CDN by default).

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

## Spacing scale (rem)
`--kmd-space-1` 0.25 · `-2` 0.5 · `-3` 0.75 · `-4` 1 · `-5` 1.5 · `-6` 2 · `-7` 3 · `-8` 4.

## Radius & Shadow
- Radius: `--kmd-radius-sm` 4px · `-md` 8px · `-lg` 12px · `-full` 999px.
- Shadow: `--kmd-shadow-sm` `0 1px 2px rgba(16,24,40,.06)` · `-md` `0 4px 12px rgba(16,24,40,.08)` · `-lg` `0 12px 32px rgba(16,24,40,.12)`.

## Layout
- Reader grid: fixed sidebar (280px) · fluid content (max 800px) · on-page TOC (240px), collapsing to a single column < 960px; sidebar becomes a drawer < 720px.
- Container max-width 1280px, centered.

## Motion
- Durations: micro 120ms, default 200ms, entrance 320ms. Easing `cubic-bezier(0.4, 0, 0.2, 1)`.
- Under `prefers-reduced-motion: reduce`, disable transitions/animations except opacity fades ≤ 120ms.

## Icons
- Inline SVG sprite (`assets/icons/sprite.svg`), 24×24 viewBox, 1.5px stroke, `stroke="currentColor"`, no fill unless solid. No icon fonts.

## States & Focus
- Every interactive element has a visible focus ring: `0 0 0 3px color-mix(in srgb, var(--kmd-color-accent) 40%, transparent)`.
- Hover, active, disabled, and loading states defined per component in COMPONENT_LIBRARY.md.
