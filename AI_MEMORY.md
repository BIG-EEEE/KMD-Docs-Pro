# AI Memory

> Durable engineering memory for AI agents working on KMD Docs Pro. Read this
> first. It records decisions, invariants, and the current shape of the code so a
> new session does not re-derive or contradict prior work.
> **Last updated:** 2026-07-02 (end of M3).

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
  bootstrap: `KMD_DOCS_PRO_VERSION` (`0.3.0`), `KMD_DOCS_PRO_DB_VERSION` (`2`),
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
  `KMD_DOCS_PRO_DB_VERSION` to `1`. (Superseded in scope by D-018/D-019 below:
  M2 shipped two migrations and `KMD_DOCS_PRO_DB_VERSION` is `2`, since both
  custom tables in DATABASE.md were created together.)

- **[D-016] Namespaces added in M2**: `Models`, `Repositories`, `Rest`,
  `Admin` — all PascalCase per D-010. `Models` are immutable value objects
  (private properties + getters, a `to_array()`), never touch persistence.
  `Repositories` own all reads/writes for one storage unit (a post type, a
  taxonomy, or a custom table). `Rest` holds `WP_REST_Controller` subclasses
  plus a shared `AbstractController` base (see D-021). `Admin` holds
  list-screen/meta-box hook classes, the first real consumers of the
  `Core\Contracts\Bootable` interface.
- **[D-017] Ordering has one source of truth: the native `menu_order`
  column.** DATABASE.md's early draft mentioned a `_kmd_order` post-meta
  field; M2 does not implement it. `kmd_doc` is hierarchical with
  `page-attributes` support, so `post_parent` + `menu_order` (both native WP
  columns, already exposed via core's Page Attributes box) are hierarchy and
  sort order. Do not add a competing `_kmd_order` meta key — DATABASE.md has
  been updated to match.
- **[D-018] `DatabaseProvider` boots before `CoreProvider`.** Service-provider
  *registration* order never matters (all providers register before any
  boots), but *boot* order does: `DatabaseProvider::boot()` registers the
  concrete migrations (`M0001_CreateVersionsTable`,
  `M0002_CreateSearchIndexTable`) with the `Migrator`, and this must happen
  before `CoreProvider::boot()` triggers
  `Upgrader::maybe_upgrade() → Migrator::migrate()`. `Plugin::PROVIDERS` is
  ordered `Logging, Database, Core, Documentation, Settings, Asset, Frontend,
  Admin, Rest, Health`. If a future provider also registers migrations, it
  must go before `CoreProvider` too.
- **[D-019] Both custom tables are created in M2**, not just the versions
  table. ROADMAP.md's M2 acceptance criteria explicitly requires both
  `wp_kmd_docs_search_index` and `wp_kmd_docs_versions` to exist after
  activation, even though the search *indexer* is M4 scope. The
  `kmd_docs_search_index.field` column is `VARCHAR(10)` rather than the
  `ENUM('title','heading','body')` in an earlier DATABASE.md draft —
  `dbDelta()` has known problems reliably detecting `ENUM` column changes on
  re-runs, so DATABASE.md now specifies `VARCHAR(10)`.
- **[D-020] One capability gates both documentation taxonomies.**
  `kmd_doc_category` and `kmd_doc_tag` both use
  `manage_kmd_docs_categories` for `manage_terms`/`edit_terms`/`delete_terms`
  (and the existing `edit_kmd_docs` for `assign_terms`) rather than defining
  a parallel tag-management capability — there is no product requirement for
  managing tags separately from categories.
- **[D-021] The `kmd_docs_pro/rest/permission/{route}` filter (documented
  since M1's HOOKS_REFERENCE.md but never wired to anything) is now live**,
  via `Rest\AbstractController::check_permission()`. Both `DocumentController`
  and `CategoryController` extend it and run every permission check's boolean
  result through the filter before returning. Route keys are
  `{resource}.{action}`, e.g. `documents.create`, `categories.delete`.
- **[D-022] `DocumentMetaBox::save()` is the only writer for admin-submitted
  metadata, and it never calls `wp_update_post()`.** It hooks
  `save_post_kmd_doc`, so calling anything that re-triggers `wp_update_post()`
  (including `DocumentService::update()`) would recurse back into the same
  hook. Instead it calls `DocumentService::save_meta_from_admin()`, which
  sanitizes through the same private `sanitize_common()` used by
  create/update but persists only via
  `DocumentRepository::save_meta()` (a thin wrapper around the existing
  private `sync_meta()`, made public for this one purpose). `DocumentColumns`'
  Quick Edit box shares field names with the meta box so the one save handler
  covers both surfaces — WordPress's inline-edit AJAX handler updates the
  post and fires the same `save_post_kmd_doc` hook as a full save.

- **[D-023] Milestone M2.5 — Foundation Stabilization.** After M2, `composer
  install` was run for real for the first time (M1's sandbox had no
  Packagist access), which surfaced two categories of problems, both now
  fixed:
  - **`composer lint`/`composer analyse` were silently broken.**
    `.phpcs.xml`'s `<file>` list and `.phpstan.neon`'s `paths` list both
    referenced `admin/`, `frontend/`, `blocks/` — directories that don't
    exist until M3/M5/M6 — and both tools fail outright (not just warn) on a
    nonexistent path/file entry. Both configs now list only `inc` and
    `kmd-docs-pro.php`; re-add the other three paths as each directory is
    created.
  - **13 real PHPStan level-8 findings + a dozen PHPCS `ExceptionNotEscaped`
    false positives in M1 code**, never checked before for the same reason.
    All fixed in M1 files with no behavior change:
    - `Core\Container`: every `throw new *Exception( sprintf(...) )` site
      collapsed to a single line with an inline
      `phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped`
      (these are internal, developer-facing messages only ever logged via
      `Core\ErrorHandler`, never echoed to a browser — WPCS's sniff can't
      tell the difference and flags all `sprintf()` args inside a `throw` as
      if they might be). The standalone-comment-on-preceding-line form of
      `phpcs:ignore` only suppresses errors reported on the *comment's own
      line*, not a wrapped multi-line statement below it — collapse to one
      line, don't rely on a leading comment for a multi-line `throw`.
      `build()`'s `new ReflectionClass( $concrete )` is `@phpstan-ignore-next-line`
      rather than typed `class-string`, because typing it that way made
      PHPStan mark the surrounding try/catch "dead code" (a `class-string` is
      asserted to always be a real class, so the defensive catch looked
      unreachable) — the catch is real defense for callers that can't prove
      `class-string` statically, so keep `string` and the ignore.
    - `Core\ErrorHandler`: `error_get_last()`'s stub return shape guarantees
      `type`/`message`/`file`/`line` always exist when non-null, so the `??`
      fallbacks on those three keys were dead and removed (the `'' === $file`
      *value* check stayed — that's a real check, not a null-coalesce).
    - `Core\Hooks::dispatch()`/`filter()`: `@param non-empty-string $hook` —
      `do_action()`/`apply_filters()` require it; every real call site passes
      a literal.
    - `Core\Lifecycle\Deactivator`: `SCHEDULED_HOOKS` is intentionally empty
      until a future milestone schedules a cron job; the `foreach` is
      `@phpstan-ignore-next-line foreach.emptyArray`, not deleted — it's the
      ready-made teardown for whenever that happens.
    - `Core\Providers\CoreProvider`/`LoggingProvider` ("Constant ... not
      found"): PHPStan can't see `define()`s in `kmd-docs-pro.php` because
      that file can't be a `bootstrapFiles` entry (it `exit`s without
      `ABSPATH`). New `phpstan-bootstrap.php` at the repo root re-declares
      the same 8 `KMD_DOCS_PRO_*` constants for static analysis only, wired
      via `.phpstan.neon`'s `bootstrapFiles`. **Keep it in sync** with the
      `define()` calls in `kmd-docs-pro.php`.
    - `Support\Filesystem::wp_filesystem()`: return type changed from
      `?object` to `?\WP_Filesystem_Base` (fixes "undefined method
      `get_contents()`" at the call site); the second `instanceof
      WP_Filesystem_Base` check (after calling `WP_Filesystem()`) is
      `@phpstan-ignore-next-line instanceof.alwaysFalse` because
      `WP_Filesystem()`'s side effect of setting the global is invisible to
      PHPStan, which otherwise assumes the global is still whatever the
      first `instanceof` check (falsely) narrowed it to.
    - `Support\Sanitizer::bool()`: `rest_sanitize_boolean()`'s stub has an
      unresolvable template type when called with `mixed` — a stub
      precision gap (the real function accepts any scalar), fixed with
      `@phpstan-ignore-next-line argument.templateType`.
  - `.phpstan.neon` also gained a project-wide `reportUnmatchedIgnoredErrors:
    false` because the pre-existing `missingType.generics` ignore matches
    nothing in this codebase at the currently-installed stub/PHPStan
    versions, and an unmatched ignore is itself a hard error by default. This
    trades a little strictness for not breaking the build on stub-version
    drift; reintroduce per-rule matching if PHPStan's config schema adds a
    documented way to do this per ignore entry (the naive
    `reportUnmatchedIgnoredErrors: false` *inside* an `ignoreErrors` item is
    **not** valid in PHPStan 1.12's schema — it must be global).

- **[D-024] Milestone M3 — Premium Reader Frontend.** Key calls made while
  turning the M2 data layer into a real reader experience:
  - **Content components are shortcodes, not Gutenberg blocks.** ROADMAP.md
    places the Blocks/Editor milestone at M5; M3 needed a working authoring
    surface for callouts/tabs/cards/etc. *now*, on the classic editor, without
    building throwaway block scaffolding that M5 would replace wholesale.
    `Services\ShortcodeService` registers 21 tags; each delegates to an
    overridable `templates/partials/components/*.php` partial, so M5's
    blocks can render through the exact same partials rather than
    duplicating markup. The one residual limitation — `wpautop()` inserting
    `<p>`/`<br>` into `[kmd_code]` content — is handled by
    `ShortcodeService::unwrap_code()` and documented in
    KNOWN_LIMITATIONS.md; it disappears entirely once M5's Gutenberg code
    block bypasses `wpautop()` altogether.
  - **Rendering takes over via `template_redirect` + `exit`, not
    `template_include`.** ARCHITECTURE.md §8-9 originally implied a
    `template_include` filter returning a plugin template file for WordPress
    to load normally (which would still run through the active theme's
    `get_header()`/`get_footer()`). The brief was explicit that a documentation
    reader should not look like a themed WordPress page at all — "when
    someone opens the documentation they should forget they are on a
    WordPress website." `Core\Providers\RenderingProvider` instead hooks
    `template_redirect`, and for a `kmd_doc` singular/archive request, echoes
    a complete self-contained `<!DOCTYPE html>` document and calls `exit`,
    short-circuiting the rest of WordPress's template hierarchy entirely.
    `wp_head()`/`wp_body_open()`/`wp_footer()` are still called at the
    correct points inside that document so plugins that hook them (analytics,
    SEO meta, admin bar) keep working — only the *theme's* header/footer
    chrome is bypassed, not core's own action contract.
  - **One `templates/` directory at the plugin root, not the
    `frontend/views` + `frontend/partials` split an earlier draft sketched.**
    `Core\TemplateLoader` resolves `templates/{name}.php` with theme-override
    support at `get_stylesheet_directory()/kmd-docs-pro/{name}.php` — a
    single, flat, well-known override path is simpler for theme authors than
    two parallel directories, and nothing in M1-M2 already depended on the
    two-directory split (it was directory-tree documentation only, never
    implemented code). ARCHITECTURE.md §9 is updated to match; a `templates`
    entry was added to both `.phpcs.xml` and `.phpstan.neon` (the first of
    the M2.5-reserved `admin`/`frontend`/`blocks` paths to actually exist).
  - **Heading anchors + Table of Contents share one `DOMDocument` pass**
    (`Services\HeadingProcessor`) rather than two separate regex/string
    passes over the same content, so a document's headings are walked
    exactly once per render regardless of how many features consume the
    result.
  - **Prism.js, self-hosted via the Vite/npm bundle, is the one new
    frontend dependency this milestone** (`package.json` `dependencies`, not
    `devDependencies` — it ships in the built bundle). WordPress core has no
    syntax-highlighting capability of its own and DEPENDENCIES.md's policy
    is "prefer core APIs, justify anything else" — highlighting is
    explicitly in the M3 brief's component list and there is no core API to
    lean on. See DEPENDENCIES.md.
  - **`RenderingProvider` boots between `DocumentationProvider` and
    `SettingsProvider`** in `Core\Plugin::PROVIDERS` — it must run before
    `SettingsProvider` because it extends the `kmd_docs_pro/settings/defaults`
    and `/settings/schema` filters with a new `brand_color` key, and that
    extension has to be in place before `SettingsProvider::boot()` seeds/
    registers the settings option. This is the same "boot order matters for
    filter-extension timing" pattern as D-018, applied to a filter instead of
    the `Migrator`.
  - **PHPStan/PHPCS gotchas fixed in M3 code, for reference by future
    template/DOM work:**
    - Native `DOMElement`/`DOMNode` properties (`$textContent`, `$nodeName`,
      `$childNodes`, `$ownerDocument`) trip
      `WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase`
      even though they can't be renamed (they're PHP's own DOM API) — a
      targeted trailing `phpcs:ignore` comment on each usage is correct;
      there is no project-wide fix for this since the sniff has no way to
      exempt a specific class's properties.
    - PHPStan's flow analysis treats `continue;` inside alternative-syntax
      (`if: ... endif:`) control structures nested in a `foreach:` loop as
      possibly-unreachable in some template contexts — prefer filtering an
      array with `array_filter()`/`array_values()` *before* the loop over
      `continue`-ing inside it (see `templates/partials/topbar.php`).
    - `phpstan-wordpress` reads an `@param list<array{...}> $x` docblock
      immediately above an `apply_filters()` call and types the filter's
      return value accordingly, which then makes a defensive `isset()` check
      against that same shape look statically redundant
      (`isset.offset` — "offset always exists and is not nullable"). The
      docblock documents the filter's *contract* for callback authors, not a
      runtime guarantee for a filter no code here controls; keep the
      defensive check and add a scoped `@phpstan-ignore-next-line isset.offset`
      immediately above it, with a comment explaining why — don't remove
      either the docblock or the check.

## Public extension points (stable contract)

Actions: `kmd_docs_pro/booted` (Container), `/activated`, `/deactivated`,
`/uninstall`, `/upgraded` (from, to), `/rest/register_routes` (WP_REST_Server),
`/assets/enqueue_frontend`, `/document/registered_cpt`,
`/document/saved` (doc_id, Document|null), `/version/created` (doc_id, DocVersion|null).
Filters: `kmd_docs_pro/is_reader_context` (bool — now true on a `kmd_doc`
singular view AND the archive, since M3), `kmd_docs_pro/admin/screens` (list),
`kmd_docs_pro/settings/defaults` (array, now includes `brand_color` since M3),
`kmd_docs_pro/settings/schema` (key=>type), `kmd_docs_pro/document/tree`
(nested tree array), `kmd_docs_pro/document/breadcrumb` (list<Document>, doc_id),
`kmd_docs_pro/rest/permission/{route}` (bool, WP_REST_Request — route keys are
`{resource}.{action}`, e.g. `documents.create`). **New in M3**:
`kmd_docs_pro/template/locate` (string $path, string $name — `TemplateLoader`),
`kmd_docs_pro/view_model/{name}` (array, before render — `RenderingService`),
`kmd_docs_pro/render/{name}` (string $html, after render — `RenderingService`;
both were documented in HOOKS_REFERENCE.md since M1 but only wired up now),
`kmd_docs_pro/theme/tokens` (array — `ThemeService`), `kmd_docs_pro/header/links`
(list<array{label:string,url:string}> — `templates/partials/topbar.php`),
`kmd_docs_pro/document/popular` (list<Document> — `DocumentViewFactory`, an
analytics-integration seam; the default implementation just filters on the
`featured` flag).

## Container cheat-sheet

- `singleton(id, factory?)`, `bind(id, factory?)`, `instance(id, object)`,
  `alias(from, to)`, `make(id, params)`, `get(id)`, `has(id)`, `forget(id)`.
- Unbound concrete classes autowire via reflection. Scalar constructor args must
  be supplied by an explicit factory (see `CoreProvider`).
- Throws `NotFoundException` (PSR-11 `NotFoundExceptionInterface`) for unknown
  ids and `ContainerException` for unresolvable/circular dependencies.

## Folder tree (M3)

```
kmd-docs-pro/
├── kmd-docs-pro.php          # bootstrap (guards, constants, autoload, handoff)
├── uninstall.php             # WP_UNINSTALL_PLUGIN entry → Plugin::uninstall()
├── phpstan-bootstrap.php     # PHPStan-only: redeclares KMD_DOCS_PRO_* constants (M2.5) — keep in sync with kmd-docs-pro.php
├── composer.json / composer.lock   # psr-4 + files autoload, dev tooling (lock committed since M2)
├── package.json              # Vite/TS/SCSS build tooling (v0.4.0)
├── vite.config.js            # frontend/frontend-style entries only (admin/editor arrive with M5/M6)
├── config/
│   └── app.php               # app config (name, slug, asset entries, rest ns)
├── logs/                     # runtime logs (ships with .gitkeep only)
├── templates/                 # M3 — theme-overridable at get_stylesheet_directory()/kmd-docs-pro/{name}.php
│   ├── single-kmd-doc.php     # full <!DOCTYPE html> document, not get_header()/get_footer()
│   ├── archive-kmd-doc.php    # docs home/archive, real empty state
│   └── partials/
│       ├── sidebar.php, topbar.php, toc-rail.php, breadcrumb.php,
│       │   prev-next.php, search-modal.php
│       └── components/        # 21 partials backing ShortcodeService's 21 shortcode tags
├── assets/
│   ├── icons/sprite.svg       # M3 — self-authored inline SVG icon sprite
│   ├── scss/frontend/         # M3 — tokens, base, layout, sidebar, topbar, prose, components, code, search-modal, home
│   └── ts/frontend/           # M3 — dom, sidebar, theme, toc, search, tabs, copy, tables, video, highlight, main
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
    │   ├── TemplateLoader.php         # M3 — theme-override template resolution
    │   ├── Contracts/
    │   │   ├── ServiceProvider.php    # register()/boot()
    │   │   └── Bootable.php           # register_hooks() — first real users: inc/Admin/*
    │   ├── Providers/
    │   │   ├── AbstractServiceProvider.php
    │   │   ├── LoggingProvider.php    # logger + error handler
    │   │   ├── DatabaseProvider.php   # CPT/taxonomy registration, migrations, repository bindings (M2)
    │   │   ├── CoreProvider.php       # core service bindings + i18n + upgrade
    │   │   ├── DocumentationProvider.php  # service bindings, admin hooks, REST route registration (M2)
    │   │   ├── SettingsProvider.php   # settings option foundation
    │   │   ├── AssetProvider.php      # asset mechanism (manifest, module tag)
    │   │   ├── FrontendProvider.php   # reader enqueue policy + is_reader_context (now live)
    │   │   ├── AdminProvider.php      # admin enqueue policy
    │   │   ├── RestProvider.php       # REST namespace + route seam
    │   │   ├── HealthProvider.php     # diagnostics + Site Health
    │   │   └── RenderingProvider.php  # M3 — binds rendering services, template_redirect takeover, brand_color settings extension
    │   └── Lifecycle/
    │       ├── Installer.php          # idempotent install
    │       ├── Activator.php          # activation hook
    │       ├── Deactivator.php        # deactivation hook (non-destructive)
    │       ├── Uninstaller.php        # gated data teardown
    │       └── Upgrader.php           # in-place upgrade safety net (now also reconciles capabilities)
    ├── Database/
    │   ├── Schema.php                 # CPT/taxonomy/meta/table definitions (M2, data-only)
    │   ├── Migrator.php               # migration runner
    │   └── Migrations/
    │       ├── M0001_CreateVersionsTable.php
    │       └── M0002_CreateSearchIndexTable.php
    ├── Models/                        # M2 — immutable value objects
    │   ├── Document.php
    │   ├── DocCategory.php
    │   └── DocVersion.php
    ├── Repositories/                  # M2 — all persistence for one storage unit
    │   ├── DocumentRepository.php     # WP_Post/WP_Query, no raw SQL
    │   ├── CategoryRepository.php     # term API, no raw SQL
    │   └── DocVersionRepository.php   # the one repository using $wpdb->prepare()
    ├── Rest/                          # M2
    │   ├── AbstractController.php     # shared kmd_docs_pro/rest/permission/{route} filter
    │   ├── DocumentController.php
    │   └── CategoryController.php
    ├── Admin/                         # M2 — first Bootable consumers
    │   ├── DocumentColumns.php        # columns/sort/filter/bulk actions/quick-edit UI
    │   └── DocumentMetaBox.php        # meta box UI + the sole save_post_kmd_doc handler
    ├── Exceptions/
    │   ├── PluginException.php
    │   ├── ContainerException.php
    │   ├── NotFoundException.php
    │   └── RequirementsException.php
    ├── Interfaces/
    │   ├── LoggerInterface.php        # PSR-3-shaped (no psr/log dep)
    │   └── MigrationInterface.php
    ├── Security/
    │   ├── Capabilities.php           # custom caps + role grants (full granular set since M2)
    │   └── Nonces.php                 # namespaced nonces
    ├── Services/
    │   ├── Options.php                # prefixed options
    │   ├── Cache.php                  # object cache wrapper
    │   ├── Transients.php             # transient wrapper
    │   ├── AssetService.php           # Vite manifest → enqueue
    │   ├── Health.php                 # health registry
    │   ├── SlugManager.php            # M2 — unique slugs via WP core collision detection
    │   ├── UrlManager.php             # M2 — permalink/edit/REST links
    │   ├── HierarchyManager.php       # M2 — cached tree, breadcrumbs, prev/next
    │   ├── DocumentService.php        # M2 — sanitized document CRUD orchestration
    │   ├── CategoryService.php        # M2 — sanitized category CRUD orchestration
    │   ├── VersionManager.php         # M2 — snapshot-only version foundation
    │   ├── RenderingService.php       # M3 — view-model/render/output filter pipeline
    │   ├── ThemeService.php           # M3 — brand color, CSS custom property tokens, FOUC-prevention bootstrap script
    │   ├── HeadingProcessor.php       # M3 — single-pass DOMDocument heading-anchor + TOC extraction
    │   ├── DocumentViewFactory.php    # M3 — per-document view-model assembly, cached per doc+modified-time
    │   └── ShortcodeService.php       # M3 — registers 21 content-component shortcode tags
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
- **`composer install` now works** (M2 session had real Packagist access) —
  `vendor/` and `composer.lock` are real. `composer lint`/`composer analyse`
  also now actually run project-wide with zero args (M2.5 fixed both configs
  referencing not-yet-created `admin/`/`frontend`/`blocks` paths — see D-023).
  Before adding a directory to those configs, confirm it exists.
- `phpcs:ignore` as a **standalone comment on the line before** a statement
  only suppresses errors reported on that comment's own line — for a
  multi-line `throw`/statement, either collapse it to one line or put the
  `phpcs:ignore` as a trailing comment on the exact line the error is
  reported against (see D-023's `Core\Container` fixes).
- **Never call anything that triggers `wp_update_post()` from inside a
  `save_post_kmd_doc` handler** — it recurses. `DocumentMetaBox::save()`
  writes metadata via `DocumentRepository::save_meta()` /
  `DocumentService::save_meta_from_admin()` specifically to avoid this; don't
  route admin meta-box/quick-edit saves through `DocumentService::update()`.
- `Database\Schema` is pure data (arrays + SQL strings) — it must never call
  `register_post_type()`/`register_taxonomy()`/`dbDelta()` itself; that's
  `DatabaseProvider`'s job, kept separate so the schema can be unit-tested
  without WordPress bootstrapped once M11 lands.
- WPCS's DB-preparation sniffs only recognize `$wpdb->prepare()` when
  `$wpdb` is a bare local variable, not a `$this->wpdb->prepare()` property
  chain — `DocVersionRepository` assigns `$wpdb = $this->wpdb;` first for
  exactly this reason. Follow the same pattern in any future repository that
  touches a custom table directly.
- Use `$wpdb->prepare( '... %i ...', $table, ... )` (the identifier
  placeholder, WP 6.2+) for dynamic table names, never string
  interpolation — it satisfies phpcs, phpstan, and is actually safe.
- `WP_REST_Controller` does not declare a `$schema` property itself;
  subclasses must, and it must stay covariant with the parent stub's
  (non-nullable) `array` type. Use an empty array as the "not yet built"
  sentinel, not `null`, or level-8 PHPStan flags it. `inc/Rest/*.php`'s two
  documented `.phpstan.neon` ignores cover the remaining
  `php-stubs/wordpress-stubs` precision gaps (non-falsy-string route
  namespaces, permission-callback return types) — extend those existing
  scoped ignores for new controllers rather than adding ad hoc workarounds.
- **Rendering takes over via `template_redirect` + `exit`, not
  `template_include`** — `RenderingProvider` echoes a complete, self-contained
  `<!DOCTYPE html>` document for `kmd_doc` singular/archive requests. Anything
  added later that also wants to hook `template_redirect` for reader requests
  must fire *before* this callback or it will never run.
- `TemplateLoader::evaluate()` is a static method using `extract()` inside its
  own function scope purely to give the included template file local
  variables named after the view-model keys — this is the ONE place in the
  codebase `extract()` is allowed (`WordPress.PHP.DontExtract` is suppressed
  there with a justifying comment). Don't add a second `extract()` call
  anywhere else; route new template-local-variable needs through the same
  loader.
- `templates/*` files are excluded from `.phpcs.xml`'s `PrefixAllGlobals`
  scope (their scratch variables run in `TemplateLoader::evaluate()`'s
  function scope, not real global scope) — this exclusion does NOT apply to
  `inc/Helpers/functions.php`, which is still real global scope and still
  checked.
- See D-024 above for the three recurring PHPStan/PHPCS gotchas found while
  writing DOM-processing and template code this milestone (native DOM
  property names, `continue` inside alternative-syntax loops, and
  `isset()`-vs-documented-filter-shape false positives) — the same patterns
  will recur in any future template or DOM work.
