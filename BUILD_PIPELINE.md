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
Four entries exist as of M5 (`vite.config.js`'s `build.rollupOptions.input`):
`frontend`/`frontend-style` (M3, reader) and `editor`/`editor-style` (M5,
block editor). `admin` (M6) is still planned — do not add an entry pointing
at a source directory that doesn't exist yet, since Vite fails the whole
build on a missing entry point.
- `dist/js/frontend.[hash].js` (~64KB / ~23KB gzip) — reader TS: theme
  toggle, sidebar, TOC scroll-spy, search modal, tabs, copy buttons, Prism
  highlighting, table wrapping, video facade.
- `dist/js/editor.[hash].js` (~8.4KB / ~2.3KB gzip) — registers all 12
  M5 blocks. Deliberately tiny: it imports `@wordpress/blocks`,
  `@wordpress/block-editor`, `@wordpress/components`, `@wordpress/element`,
  `@wordpress/i18n`, but none of those packages are actually bundled — see
  "WordPress package externalization" below.
- `dist/css/frontend-style.[hash].css` / `dist/css/editor-style.[hash].css`
  — compiled SCSS. `frontend-style` is the one CSS handle referenced by
  every block's `block.json` `style` field, so it loads into both the
  reader page and the block-editor canvas iframe automatically (WordPress
  core behavior) — component styling is pixel-identical in both places with
  no duplication. `editor-style` only carries editing-surface-specific
  affordances (RichText/PlainText placeholder legibility, inline-edit field
  spacing) that have no reason to ship to the frontend.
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
- admin bundle only on plugin admin screens (M6, not yet built).
Scripts as `type="module"`; theme tokens injected as inline `:root` custom properties.

## Quality steps (run in CI, runnable locally)
```bash
composer lint      # PHPCS (WPCS + PSR-12)
composer analyse   # PHPStan level 8
composer test      # PHPUnit
npm run lint:js && npm run lint:css && npm run typecheck
```

## Packaging
`bin/build-zip.sh` assembles the distributable `kmd-docs-pro.zip` (see PACKAGE_CHECKLIST.md).
