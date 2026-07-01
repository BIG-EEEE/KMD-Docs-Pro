# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project

KMD Docs Pro — a self-hosted documentation platform delivered as a WordPress plugin. PHP 8.2+, WordPress 6.4+,
PSR-4/PSR-12/WPCS, a PSR-11 DI container, Vite + TypeScript (strict) + SCSS. No jQuery, no runtime PHP deps beyond
`psr/container`.

**Read `AI_MEMORY.md` before making any change.** It is the authoritative engineering memory (decisions log,
architecture invariants, current folder tree, gotchas) and takes precedence over any other doc if they conflict.
`PROJECT_STATE.md` has the current milestone status. As of this writing the project is at the end of **M1**: only
the DI/bootstrap/lifecycle foundation exists — no `vendor/`, `node_modules/`, `tests/`, `dist/`, custom tables,
CPTs, admin UI, or REST endpoints yet. Don't assume runtime behavior beyond what `PROJECT_STATE.md`'s "What exists
now" / "What does NOT exist yet" sections describe.

## Commands

```bash
composer install                                    # PHP deps + dev tooling (phpcs, phpstan, phpunit, brain/monkey)
npm install                                         # JS/CSS tooling + husky git hooks

npm run dev                                          # Vite dev server (HMR)
npm run build                                        # compile assets -> dist/ (+ manifest.json)
composer install --no-dev --optimize-autoloader      # production autoloader only

composer lint      # phpcs (WPCS + PSR-12), paths: inc, admin, frontend, blocks, kmd-docs-pro.php
composer lint:fix   # phpcbf
composer analyse   # phpstan level 8 (config: .phpstan.neon)
composer test      # phpunit (bootstrap: tests/bootstrap.php — not yet created)

npm run lint:js     # eslint assets/{js,ts}
npm run lint:js:fix
npm run lint:css    # stylelint assets/scss
npm run lint:css:fix
npm run typecheck   # tsc --noEmit
npm run format      # prettier --write assets/**/*.{ts,js,scss}
```

Single-test invocation once `tests/` exists: `vendor/bin/phpunit --filter TestName tests/unit/PathTo/FileTest.php`
(suites are `tests/unit` and `tests/integration`, see `phpunit.xml`).

There is no top-level `test`/`build` npm alias beyond the above — always call the specific script.

## Architecture

### Bootstrap and boot sequence
`kmd-docs-pro.php` contains **no business logic** — only PHP/WP version guards (fails soft with an admin notice,
never a fatal), constant definitions (`KMD_DOCS_PRO_VERSION`, `_DB_VERSION`, `_MIN_PHP`, `_MIN_WP`, `_FILE`, `_DIR`,
`_URL`, `_BASENAME`), the Composer autoload require, and a handoff to `KMD\DocsPro\Core\Plugin::instance()->run()`.
`run()` registers activation/deactivation hooks and defers the real boot to `plugins_loaded` priority 5
(`Plugin::boot()`, idempotent). `uninstall.php` reuses the same bootstrap constants/autoloader (the bootstrap
detects `WP_UNINSTALL_PLUGIN` and skips `run()`) and calls `Plugin::uninstall()` directly.

### Dependency injection
`Core\Container` implements `Psr\Container\ContainerInterface` with `singleton()`, `bind()`, `instance()`,
`alias()`, `make()`, `get()`, `has()`, `forget()`. Unbound concrete classes autowire via reflection; scalar
constructor args need an explicit factory. Built once in `Core\Plugin`; exposed at the edge (templates) via the
`kmd_docs_pro_container()` helper, but constructor injection is the default everywhere in business logic — never
`new` a service directly.

### Two-phase service providers
Each provider implements `Core\Contracts\ServiceProvider`: `register(Container $c)` binds services only (no side
effects), `boot(Container $c)` attaches WordPress hooks. **All providers register before any boot runs**, so
resolving another provider's service inside `boot()` is safe. Current provider set (8, see `AI_MEMORY.md` D-013):
`LoggingProvider`, `CoreProvider`, `SettingsProvider`, `AssetProvider`, `FrontendProvider`, `AdminProvider`,
`RestProvider`, `HealthProvider`. New subsystems get added as new providers, not by growing existing ones.

### Namespace / directory layout — PascalCase is authoritative
PSR-4 root is `KMD\DocsPro\` → `inc/`. Subdirectories are **PascalCase**: `inc/Core`, `inc/Database`,
`inc/Exceptions`, `inc/Interfaces`, `inc/Security`, `inc/Services`, `inc/Support`, `inc/Helpers`. This matters on
case-sensitive production filesystems. `PLUGIN_STRUCTURE.md` shows an older lowercase tree
(`inc/core`, `inc/services`, ...) — that file is illustrative only; **`AI_MEMORY.md`'s folder tree wins** on any
conflict. When adding a class, mirror its namespace path exactly under `inc/`.

Layer responsibilities (planned, not all populated yet): `Core` (container/providers/lifecycle/contracts),
`Services` (business logic "engines"), `Support` (cross-cutting helpers: Paths, Urls, Sanitizer, Request,
Response, Filesystem), `Security` (Capabilities, Nonces), `Database` (Migrator + migrations), `Exceptions`,
`Interfaces`, `Helpers` (prefixed global functions, loaded via Composer's `files` autoload, not class-autoloaded —
`inc/Helpers/functions.php` must never assume it runs through the class autoloader).

Later milestones add `inc/controllers`, `inc/rest`, `inc/ajax`, `inc/repositories`, `inc/models` per
`PLUGIN_STRUCTURE.md`/`ARCHITECTURE.md` §6 — those directories don't exist yet.

### Planned rendering / REST / caching model (see ARCHITECTURE.md for full detail)
- Rendering: `RenderingService` builds an immutable view-model, `TemplateLoader` resolves theme override
  (`wp-content/themes/<theme>/kmd-docs-pro/`) before plugin default (`templates/`), renders in isolated scope,
  applies a `kmd_docs_pro/render/{name}` filter, and returns a string — services never echo.
- REST: namespace `kmd-docs-pro/v1`, registered in `RestProvider` on `rest_api_init`; every write route needs an
  explicit `permission_callback` (never `__return_true`) plus nonce (`X-WP-Nonce`).
- Assets: Vite emits hashed bundles to `dist/` + `dist/manifest.json`; `Services\AssetService` reads the manifest
  and returns `null`/enqueues nothing for unknown entries or a missing manifest — asset code must stay safe to run
  before the first `npm run build`. Entry points are declared once in both `vite.config.js` and `config/app.php`
  (`app.assets.entries.*`) and must be kept in sync.
- Caching: `wp_cache_*` (group `kmd_docs_pro`) for hot reads, transients for expensive aggregates; invalidated on
  `save_post_kmd_doc` and settings updates.

### Public extension points (stable contract — don't rename without a decision entry)
Actions: `kmd_docs_pro/booted`, `/activated`, `/deactivated`, `/uninstall`, `/upgraded`, `/rest/register_routes`,
`/assets/enqueue_frontend`. Filters: `kmd_docs_pro/is_reader_context`, `kmd_docs_pro/admin/screens`,
`kmd_docs_pro/settings/defaults`, `kmd_docs_pro/settings/schema`.

## Non-negotiable rules (from AI_MEMORY.md / CODING_STANDARDS.md)

- `declare(strict_types=1);` as the first statement in every PHP file.
- No placeholder code, no `TODO`, no stubbed method bodies — ship complete units or don't add them.
- No SQL outside repositories; always `$wpdb->prepare()`. Sanitize on input, escape on output
  (`esc_html`/`esc_attr`/`esc_url`/`wp_kses_post`), capability + nonce check on every state change.
- Prefix all globals: functions `kmd_docs_pro_`, constants `KMD_DOCS_PRO_`, hooks `kmd_docs_pro/`.
- No global mutable state, no static singletons in business logic, no suppressed errors (`@`).
- TypeScript strict mode, ES modules only, no `any` without an inline justification, no `console.log` in shipped
  code (`warn`/`error` only).
- SCSS classes match `^kmd-[a-z0-9-]+$`, use design tokens (no hard-coded hex/spacing), max nesting depth 3.
- Conventional Commits, enforced by commitlint (`type(scope): subject`).
- New runtime dependencies require a justified decision entry in `AI_MEMORY.md`'s Decisions Log — dependency
  philosophy is "minimal runtime deps, prefer WordPress core APIs" (`DEPENDENCIES.md`).

## Definition of done

Code must lint (`composer lint` / `npm run lint:js` / `npm run lint:css`), pass static analysis
(`composer analyse`, PHPStan level 8) and tests (`composer test`), and pass `npm run typecheck`. Update
`ARCHITECTURE.md`/`HOOKS_REFERENCE.md`/`REST_API.md`/`CHANGELOG.md` when behavior changes, and update
`AI_MEMORY.md` + `PROJECT_STATE.md` whenever architecture or milestone status changes — these two files are what
the next session reads first, so leaving them stale actively misleads future work.

## Documentation map

Root-level `*.md` files are the project's governance/architecture docs (not just references — they're binding).
Key ones beyond what's summarized above: `SECURITY_GUIDE.md`, `PERFORMANCE_GUIDE.md`, `ACCESSIBILITY.md`,
`DATABASE.md`, `HOOKS_REFERENCE.md`, `REST_API.md`, `UI_DESIGN_SYSTEM.md`, `COMPONENT_LIBRARY.md`,
`TESTING_PLAN.md`, `ROADMAP.md`, `KNOWN_LIMITATIONS.md`. `README.md` has the full index.
