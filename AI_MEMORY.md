# AI_MEMORY.md — Single Source of Truth

> **Read this file first, every session, before generating any code or docs.**
> If you (an AI assistant) are resuming this project in a new conversation, load this file
> and `PROJECT_STATE.md` before doing anything else. Do not re-derive decisions already recorded here.
> When a decision changes, update this file in the same response — never silently diverge.

---

## 1. Project Identity

| Field | Value |
|---|---|
| Product name | KMD Docs Pro |
| Type | Premium documentation platform for WordPress |
| Deliverable | `kmd-docs-pro.zip` (installable WordPress plugin) |
| Main plugin file | `kmd-docs-pro.php` |
| Text domain | `kmd-docs-pro` |
| Current version | 0.1.0 (pre-alpha — scaffolding only) |
| License | GPL-2.0-or-later |

## 2. Canonical Naming Conventions (NEVER change these)

| Concern | Convention | Example |
|---|---|---|
| PHP namespace root | `KMD\DocsPro\` (PSR-4 → `inc/`) | `KMD\DocsPro\Services\SearchService` |
| PHP classes | `PascalCase` | `DocumentRepository` |
| PHP methods/vars | `camelCase` | `getBySlug()` |
| PHP constants | `UPPER_SNAKE`, prefixed | `KMD_DOCS_PRO_VERSION` |
| Global functions | `snake_case`, prefixed | `kmd_docs_pro_container()` |
| WP hooks (actions/filters) | slash-namespaced | `kmd_docs_pro/document/rendered` |
| DB tables | `{$wpdb->prefix}kmd_docs_*` | `wp_kmd_docs_documents` |
| Option keys | `kmd_docs_pro_*` | `kmd_docs_pro_settings` |
| REST namespace | `kmd-docs-pro/v1` | `/wp-json/kmd-docs-pro/v1/documents` |
| CSS classes (BEM-ish) | `kmd-*` | `kmd-doc__title` |
| SCSS variables | `$kebab-case` | `$color-accent` |
| TS modules | `camelCase.ts` files, `PascalCase` classes | `SearchController.ts` |
| Custom post type | `kmd_doc` | — |
| Taxonomies | `kmd_doc_category`, `kmd_doc_tag` | — |

## 3. Tech Stack (fixed)

- **PHP 8.2+**, `declare(strict_types=1);` in every PHP file.
- **WordPress 6.4+** minimum.
- **PSR-12** code style + **WordPress Coding Standards (WPCS)** via PHPCS (file-naming rule disabled for PSR-4).
- **Composer** for autoloading + PHP dev tooling. PSR-4 map: `KMD\DocsPro\ → inc/`.
- **PSR-11 container** (`psr/container`) for Dependency Injection. Custom lightweight container in `inc/core`.
- **Vite 5** build. **SCSS** for styles. **TypeScript** (strict) for scripts. **ES Modules** only.
- **No jQuery. No framework runtime shipped for the frontend reader** (vanilla TS + small utilities).
- Blocks: WordPress block editor (Gutenberg) using `@wordpress/*` packages, compiled by Vite.

## 4. Architectural Pillars

1. **Bootstrap** (`kmd-docs-pro.php`) → guards (PHP/WP version), defines constants, requires autoloader, boots `Plugin`.
2. **Plugin core** (`inc/core/Plugin.php`) → builds the container, registers Service Providers, fires lifecycle.
3. **Service Providers** (`inc/core/Providers/*`) → each registers bindings + hooks for one subsystem.
4. **DI Container** (`inc/core/Container.php`) → PSR-11, constructor injection, singletons + factories.
5. **Engines** (subsystems): Documentation, Search, Settings, Media, Theme, Version, Rendering, Asset.
6. **REST layer** (`inc/rest/*`) → controllers extend `WP_REST_Controller`, namespace `kmd-docs-pro/v1`.
7. **Repositories** (`inc/repositories/*`) → all DB access; no SQL outside repositories.
8. **Templates** (`templates/`, `frontend/views`) → rendered via the Rendering Pipeline, overridable by themes.

See `ARCHITECTURE.md` for the full description. Do not contradict it.

## 5. Folder Tree (top level)

```
kmd-docs-pro/
  admin/        frontend/     blocks/       assets/       templates/
  views/        partials/     inc/          languages/    vendor/
  tests/        docs/         logs/         storage/      cache/
  uploads/      build/        dist/         config/       resources/
  .github/
```
`inc/` children: `classes services repositories controllers models database rest ajax helpers core traits interfaces`.
`assets/` children: `css scss js ts fonts icons images videos`.

## 6. Design System (see UI_DESIGN_SYSTEM.md — authoritative)

**Color palette (light theme):**
| Token | Hex | Use |
|---|---|---|
| `$color-bg` | `#ffffff` | Page background |
| `$color-surface` | `#f7f8fa` | Cards, sidebar |
| `$color-border` | `#e4e7ec` | Dividers |
| `$color-text` | `#1a1d23` | Body text |
| `$color-text-muted` | `#5b6472` | Secondary text |
| `$color-accent` | `#2f6bff` | Primary/interactive |
| `$color-accent-hover` | `#1f4fd1` | Hover |
| `$color-success` | `#12a150` | Success |
| `$color-warning` | `#c77700` | Warning |
| `$color-danger` | `#d92d20` | Errors |
| `$color-code-bg` | `#0f1117` | Code blocks |

**Dark theme** mirrors the above via CSS custom properties on `[data-kmd-theme="dark"]`.

**Typography:**
- UI/body: `Inter`, system-ui fallback stack.
- Code: `JetBrains Mono`, monospace fallback.
- Scale (rem): 0.75, 0.875, 1, 1.125, 1.25, 1.5, 1.875, 2.25, 3.
- Line-height: 1.6 body, 1.25 headings.

**Spacing scale (rem):** 0.25, 0.5, 0.75, 1, 1.5, 2, 3, 4 (`$space-1`…`$space-8`).
**Radius:** `$radius-sm 4px`, `$radius-md 8px`, `$radius-lg 12px`.
**Shadows:** `$shadow-sm`, `$shadow-md`, `$shadow-lg` (defined in `_tokens.scss`).

**Animation rules:** durations 120ms (micro), 200ms (default), 320ms (entrance). Easing `cubic-bezier(0.4, 0, 0.2, 1)`. Respect `prefers-reduced-motion` — disable non-essential motion.

**Icons:** custom inline SVG sprite in `assets/icons/`, 24×24 grid, 1.5px stroke, `currentColor`. No icon-font dependency.

## 7. Component List (planned — see COMPONENT_LIBRARY.md)

Sidebar navigation, breadcrumb, docs search box + results, table of contents (on-page), doc article shell, callout/admonition (info/warn/success/danger), code block w/ copy, tabs, accordion, card grid, pagination (prev/next doc), version switcher, theme toggle, feedback ("Was this helpful?"), admin settings panels, block editor blocks (Callout, CodeGroup, Card, Steps).

## 8. Completed Work

- Full project workspace scaffolded (folder tree, governance docs, tooling config, CI workflows). Version 0.1.0.

## 9. Pending Work (high level — see ROADMAP.md)

M1 Foundation → M2 Data layer → M3 Rendering & templates → M4 Search → M5 Blocks →
M6 Admin/Settings → M7 Theme/Version engines → M8 REST API → M9 Performance/Caching →
M10 Security hardening → M11 QA/Tests → M12 Packaging & release.

## 10. Decisions Log (do not re-litigate)

- **D-001** PSR-4 autoloading over WP file-naming; WPCS file-name rule disabled.
- **D-002** Custom lightweight PSR-11 container instead of a heavy framework container — zero runtime deps beyond `psr/container`.
- **D-003** Vite (not Webpack/`@wordpress/scripts`) as the single build tool for JS + SCSS + blocks.
- **D-004** No jQuery anywhere; frontend reader ships vanilla TS.
- **D-005** All DB access via repositories; no raw SQL in services/controllers.
- **D-006** Documents stored as a custom post type (`kmd_doc`) + custom tables for search index and version history.
- **D-007** Themeable via CSS custom properties + template override path `yourtheme/kmd-docs-pro/`.
- **D-008** REST namespace `kmd-docs-pro/v1`; nonce + capability checks on every write route.
- **D-009** Inspiration only from best-in-class docs tools; all code original. Never copy source from any third party.

## 11. Hard Rules (permanent)

No placeholders. No pseudo-code. No TODOs left in shipped code. No omitted files. No simplified
architecture. No duplicated code. No jQuery. No copied third-party source. Strict types everywhere.
Every code response ends with the Quality Gate block (see PROJECT_STATE.md / CONTRIBUTING.md).
