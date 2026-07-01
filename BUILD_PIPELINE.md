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
- `dist/js/*.[hash].js` — ES module bundles: `admin`, `frontend`, `editor` (+ code-split chunks).
- `dist/css/*.[hash].css` — compiled SCSS for admin + frontend.
- `dist/manifest.json` — logical-name → hashed-file map, read by `AssetService`.

## Asset enqueue contract
`AssetService` loads `dist/manifest.json`, resolves handles, and enqueues:
- reader bundle only on `kmd_doc` views,
- admin bundle only on plugin admin screens,
- editor bundle in the block editor.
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
