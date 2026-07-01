# AI Memory

> Durable engineering memory for AI agents working on KMD Docs Pro. Read this
> first. It records decisions, invariants, and the current shape of the code so a
> new session does not re-derive or contradict prior work.
> **Last updated:** 2026-07-01 (end of M1).

## Hard rules (never violate)

1. Strict types in every PHP file (`declare(strict_types=1);`).
2. No placeholder code, no `TODO`, no stubbed method bodies. Ship complete units
   or don't add them.
3. No duplicated logic — one responsibility, one home (DRY/SOLID/KISS).
4. WPCS + PSR-12. Everything namespaced under `KMD\DocsPro\`. Prefix all globals.
5. Dependency injection only. The container is the sole global surface, reachable
   from edge/template code via `kmd_docs_pro_container()`; business logic uses
   constructor injection.
6. Nothing runs in the bootstrap except guards, constants, autoload, and handoff.
7. Sanitize on input, escape on output, capability + nonce checks on every state
   change.

## Architecture invariants

- **Two-phase boot.** Providers implement `register(Container)` (bindings only,
  no side effects) then `boot(Container)` (hooks/side effects). All providers
  register before any boots, so cross-provider resolution in `boot()` is safe.
- **Boot timing.** Bootstrap calls `Plugin::run()` immediately (registers
  activation/deactivation hooks, schedules boot). `Plugin::boot()` runs on
  `plugins_loaded` priority 5 and is idempotent.
- **Container built once.** `Plugin::container()` builds the container and runs
  the register phase. Lifecycle callbacks (activate/uninstall) use it WITHOUT
  booting, so they never attach runtime hooks.
- **Constants are the source of truth** for version/paths, defined in the
  bootstrap: `KMD_DOCS_PRO_VERSION` (`0.2.0`), `KMD_DOCS_PRO_DB_VERSION` (`0`),
  `KMD_DOCS_PRO_MIN_PHP` (`8.2`), `KMD_DOCS_PRO_MIN_WP` (`6.4`),
  `KMD_DOCS_PRO_FILE|DIR|URL|BASENAME`. Providers read these directly.

## Key decisions

- **[D-010] PSR-4 subdirectories are PascalCase.** `inc/Core`, `inc/Services`,
  `inc/Support`, `inc/Security`, `inc/Database`, `inc/Exceptions`,
  `inc/Interfaces`, `inc/Helpers`. This is REQUIRED for PSR-4 autoloading on
  case-sensitive filesystems (Linux production). Earlier lowercase paths in
  PLUGIN_STRUCTURE.md were illustrative only — the PascalCase layout is
  authoritative.
- **[D-011] Namespaces `Support` and `Security` added.** Minor extension of the
  namespace map for cross-cutting helpers (`Support`: Paths, Urls, Sanitizer,
  Request, Response, Filesystem) and security primitives (`Security`:
  Capabilities, Nonces). Reflected in ARCHITECTURE.md.
- **[D-012] DRY consolidations** (avoid parallel/placeholder subsystems):
  - The event bus IS WordPress actions/filters. `Core\Hooks` wraps them; there is
    no separate event dispatcher.
    - Permissions == capability checks. Folded into `Security\Capabilities`; there
    is no separate permissions manager.
  - One `Core\ErrorHandler` covers error + exception handling.
  - The "asset helper" IS `Services\AssetService` (manifest reader + enqueue).
- **[D-013] Provider set = 8** (Logging, Core, Settings, Asset, Frontend, Admin,
  REST, Health). The milestone's "Admin/Frontend" providers are real and own
  enqueue POLICY for their context; `AssetService` owns the MECHANISM. Their
  enqueue paths are complete but dormant until bundles exist (not stubs).
  "Compatibility" is handled by the bootstrap guard + `Core\Requirements` + the
  `requirements` health check. The provider system itself is the "future
  modules" seam.
- **[D-014] Uninstall via `uninstall.php`** (not `register_uninstall_hook`). The
  bootstrap skips `Plugin::run()` when `WP_UNINSTALL_PLUGIN` is defined, so
  `uninstall.php` reuses the same constants + autoloader cleanly, then calls
  `Plugin::uninstall()`. Teardown only deletes data when
  `settings.delete_data_on_uninstall` is true.
- **[D-015] Migrator ships in M1** (foundation) with zero migrations. First
  concrete migration + table creation lands in M2 and bumps
  `KMD_DOCS_PRO_DB_VERSION` to `1`.

## Public extension points (stable contract)

Actions: `kmd_docs_pro/booted` (Container), `/activated`, `/deactivated`,
`/uninstall`, `/upgraded` (from, to), `/rest/register_routes` (WP_REST_Server),
`/assets/enqueue_frontend`.
Filters: `kmd_docs_pro/is_reader_context` (bool), `kmd_docs_pro/admin/screens`
(list), `kmd_docs_pro/settings/defaults` (array),
`kmd_docs_pro/settings/schema` (key=>type).

## Container cheat-sheet

- `singleton(id, factory?)`, `bind(id, factory?)`, `instance(id, object)`,
  `alias(from, to)`, `make(id, params)`, `get(id)`, `has(id)`, `forget(id)`.
- Unbound concrete classes autowire via reflection. Scalar constructor args must
  be supplied by an explicit factory (see `CoreProvider`).
- Throws `NotFoundException` (PSR-11 `NotFoundExceptionInterface`) for unknown
  ids and `ContainerException` for unresolvable/circular dependencies.

## Folder tree (M1)

```
kmd-docs-pro/
├── kmd-docs-pro.php          # bootstrap (guards, constants, autoload, handoff)
├── uninstall.php             # WP_UNINSTALL_PLUGIN entry → Plugin::uninstall()
├── composer.json             # psr-4 + files autoload, dev tooling
├── package.json              # Vite/TS/SCSS build tooling (v0.2.0)
├── config/
│   └── app.php               # app config (name, slug, asset entries, rest ns)
├── logs/                     # runtime logs (ships with .gitkeep only)
└── inc/
    ├── Core/
    │   ├── Plugin.php                 # composition root + lifecycle
    │   ├── Container.php              # PSR-11 DI container
    │   ├── Config.php                 # dot-notation config
    │   ├── Environment.php            # env detection
    │   ├── Requirements.php           # PHP/WP/ext checks
    │   ├── Hooks.php                  # action/filter wrapper (event bus)
    │   ├── Logger.php                 # PSR-3-style JSON logger
    │   ├── ErrorHandler.php           # plugin-scoped fatal handler
    │   ├── Contracts/
    │   │   ├── ServiceProvider.php    # register()/boot()
    │   │   └── Bootable.php           # register_hooks()
    │   ├── Providers/
    │   │   ├── AbstractServiceProvider.php
    │   │   ├── LoggingProvider.php    # logger + error handler
    │   │   ├── CoreProvider.php       # core service bindings + i18n + upgrade
    │   │   ├── SettingsProvider.php   # settings option foundation
    │   │   ├── AssetProvider.php      # asset mechanism (manifest, module tag)
    │   │   ├── FrontendProvider.php   # reader enqueue policy
    │   │   ├── AdminProvider.php      # admin enqueue policy
    │   │   ├── RestProvider.php       # REST namespace + route seam
    │   │   └── HealthProvider.php     # diagnostics + Site Health
    │   └── Lifecycle/
    │       ├── Installer.php          # idempotent install
    │       ├── Activator.php          # activation hook
    │       ├── Deactivator.php        # deactivation hook (non-destructive)
    │       ├── Uninstaller.php        # gated data teardown
    │       └── Upgrader.php           # in-place upgrade safety net
    ├── Database/
    │   └── Migrator.php               # migration runner (0 migrations)
    ├── Exceptions/
    │   ├── PluginException.php
    │   ├── ContainerException.php
    │   ├── NotFoundException.php
    │   └── RequirementsException.php
    ├── Interfaces/
    │   ├── LoggerInterface.php        # PSR-3-shaped (no psr/log dep)
    │   └── MigrationInterface.php
    ├── Security/
    │   ├── Capabilities.php           # custom caps + role grants
    │   └── Nonces.php                 # namespaced nonces
    ├── Services/
    │   ├── Options.php                # prefixed options
    │   ├── Cache.php                  # object cache wrapper
    │   ├── Transients.php             # transient wrapper
    │   ├── AssetService.php           # Vite manifest → enqueue
    │   └── Health.php                 # health registry
    ├── Support/
    │   ├── Paths.php                  # filesystem paths (traversal-safe)
    │   ├── Urls.php                   # URL builder
    │   ├── Sanitizer.php              # input sanitization
    │   ├── Request.php                # superglobal access
    │   ├── Response.php               # REST/JSON responses
    │   └── Filesystem.php             # WP_Filesystem wrapper
    └── Helpers/
        └── functions.php             # kmd_docs_pro(), kmd_docs_pro_container()
```

## Gotchas for the next session

- `inc/Helpers/functions.php` loads ONLY via composer's `files` autoload — never
  add logic that assumes it is class-autoloaded.
- The Vite manifest lives at `dist/manifest.json`; `AssetService` returns `null`
  for unknown entries and enqueues nothing when the manifest is absent, so asset
  wiring is safe before the first `npm run build`.
- Verification here was done with hand-written PSR-11 + WordPress stubs because
  Packagist is not reachable in the build sandbox; the real `vendor/` is
  Composer-generated at deploy and is not committed.
