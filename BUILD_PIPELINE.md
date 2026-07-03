# BUILD_PIPELINE.md

## Overview
Two toolchains: **Composer** (PHP deps + autoloader) and **Vite** (SCSS + TypeScript + blocks → `dist/`).

## Local setup
```bash
composer install          # PHP deps + dev tooling
npm install               # JS/CSS build tooling + git hooks (husky)
npm run dev               # Vite dev server (HMR for admin/editor assets)
```

## Build
```bash
composer install --no-dev --optimize-autoloader   # runtime autoloader only
npm run build                                      # compiles assets → dist/ + manifest.json
```

## What Vite produces
Six entries exist as of M6 (`vite.config.js`'s `build.rollupOptions.input`):
`frontend`/`frontend-style` (M3, reader; grew in M7 with the Media
Framework's TS/SCSS, and in M8 with the Navigation/Version layer's),
`editor`/`editor-style` (M5, block editor), and `admin`/`admin-style` (M6,
the top-level admin experience; grew in M8 with the Navigation Builder).
Every entry must point at a source directory that already exists — Vite
fails the whole build on a missing entry point.
- `dist/js/frontend.[hash].js` (~73KB / ~26KB gzip) — reader TS: theme
  toggle, sidebar, TOC scroll-spy, search modal, tabs, copy buttons, Prism
  highlighting, table wrapping, video facade (M7: +chapter-seek, captions
  track), lightbox (M7), gallery carousel nav (M7), image comparison drag
  handle (M7), version-selector.ts (M8), reading-history.ts (M8).
- `dist/js/editor.[hash].js` (~8.4KB / ~2.3KB gzip) — registers all 12
  M5 blocks. Deliberately tiny: it imports `@wordpress/blocks`,
  `@wordpress/block-editor`, `@wordpress/components`, `@wordpress/element`,
  `@wordpress/i18n`, but none of those packages are actually bundled — see
  "WordPress package externalization" below.
- `dist/js/admin.[hash].js` (~8.3KB / ~2.8KB gzip, grew in M8 with
  `navigation-builder.ts`'s drag-and-drop tree editor) — settings-tab
  switching, the color-field sync, the logo/favicon media picker (wraps
  WordPress core's own `wp.media()`, enqueued via `wp_enqueue_media()`
  only on the Settings screen), and the Sidebar Builder. No third-party
  admin UI framework or sortable library.
- `dist/css/frontend-style.[hash].css` (~54KB / ~9.2KB gzip, grew in M7
  with `_media.scss` and in M8 with `_navigation.scss` — version selector,
  sidebar section headings, related articles, continue-reading, reading-
  complete badge) / `dist/css/editor-style.[hash].css`
  — compiled SCSS. `frontend-style` is the one CSS handle referenced by
  every block's `block.json` `style` field, so it loads into both the
  reader page and the block-editor canvas iframe automatically (WordPress
  core behavior) — component styling is pixel-identical in both places with
  no duplication. `editor-style` only carries editing-surface-specific
  affordances (RichText/PlainText placeholder legibility, inline-edit field
  spacing) that have no reason to ship to the frontend.
- `dist/css/admin-style.[hash].css` (~11.6KB / ~2.6KB gzip, grew in M8
  with `_navigation-builder.scss`) — the M6 admin experience, entirely
  scoped under `.kmd-admin`. Declares its own fresh token set rather than
  importing `assets/scss/frontend/_tokens.scss` — the admin and frontend
  bundles are deliberately separate builds, so nothing from one leaks into
  the other.
- `dist/manifest.json` — logical-name → hashed-file map, read by `AssetService`.

## WordPress package externalization
`assets/ts/editor/**` imports `@wordpress/*` packages like any npm
dependency, but they must never actually be bundled — WordPress core already
ships and enqueues its own copies as `wp-blocks`/`wp-block-editor`/
`wp-components`/`wp-element`/`wp-i18n` script handles, exposed at runtime as
`window.wp.blocks`, `window.wp.blockEditor`, etc. `vite.config.js`'s
`wordpressExternals()` is a small Rollup plugin, registered with
**`enforce: 'pre'`** (load-bearing — without it, Vite's own built-in
resolver wins the resolution race first and bundles the real ~10,000-module
packages instead), that intercepts each bare `@wordpress/*` specifier and
returns a tiny virtual module reading the matching property off
`window.wp.*`. `BlocksProvider::register_assets()` declares those same
`wp-*` handles as the `editor` entry's script dependencies, so WordPress
enqueues them before the plugin's own bundle runs. Only the exports each
block file actually imports are declared in `WORDPRESS_EXPORTS` — add a new
name there (and to the matching `Blocks\{Name}Block`'s dependency list, if
it's a new package) when a future block needs one that isn't already
externalized.

## Asset enqueue contract
`AssetService` loads `dist/manifest.json`, resolves handles, and enqueues:
- reader bundle only on `kmd_doc` views,
- editor bundle + both stylesheets registered (not force-enqueued —
  `register_block_type()`'s `editorScript`/`style`/`editorStyle` fields
  activate them only where WordPress core actually needs them) at `init`
  priority 5, before block types register at priority 10,
- admin bundle only on this plugin's own admin screens (M6) — resolved via
  the `kmd_docs_pro/admin/screens` filter, populated by
  `AdminProvider::add_plugin_screens()` with the "KMD Docs Pro" top-level
  menu's hook suffixes. `wp_enqueue_media()` is called additionally on the
  Settings screen specifically, for the logo/favicon media picker.
Scripts as `type="module"`; theme tokens injected as inline `:root` custom properties.

## Quality steps (run in CI, runnable locally)
```bash
composer lint      # PHPCS (WPCS + PSR-12)
composer analyse   # PHPStan level 8
composer test      # PHPUnit
npm run lint:js && npm run lint:css && npm run typecheck
```

## M9 — Enterprise Performance, Scalability & Production Optimization
M9 is a backend/admin engineering milestone — no new Vite entries, no new
frontend TS/SCSS. Every JS/CSS bundle size listed above is unchanged from
M8. What's new is entirely PHP: the caching layer (`inc/Services/Caching/`),
the background job queue (`inc/Services/Queue/`, a new `kmd_docs_jobs`
table + migration `M0004_CreateJobsQueueTable`), the database maintenance
services (`inc/Services/Maintenance/`), and three new service providers
(`CacheProvider`, `QueueProvider`, `MaintenanceProvider`). `KMD_DOCS_PRO_DB_VERSION`
bumped `3` → `4`; plugin version `0.9.0` → `0.10.0`. `QueueProvider`
registers a custom `kmd_docs_pro_minutely` WP-Cron schedule (core's
shortest built-in interval is hourly); `MaintenanceProvider` schedules a
daily tick. Both are cleared on deactivation via `Core\Lifecycle\Deactivator::SCHEDULED_HOOKS`.

## Packaging
`bin/build-zip.sh` assembles the distributable `kmd-docs-pro.zip` (see PACKAGE_CHECKLIST.md).
