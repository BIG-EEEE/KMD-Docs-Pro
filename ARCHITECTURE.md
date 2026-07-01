# ARCHITECTURE.md

Authoritative description of how KMD Docs Pro is structured. Code must conform to this document.
Changes here require a matching update to `AI_MEMORY.md` (Decisions Log).

## 1. Guiding Principles
- **Single responsibility** per class; thin controllers, rich services, DB-only repositories.
- **Dependency Injection** everywhere via a PSR-11 container; no `new` for services, no static singletons in business logic.
- **Framework-agnostic core** where practical; WordPress touchpoints isolated behind services.
- **No SQL outside repositories.** No output without escaping. No input without sanitization + capability + nonce.
- **Everything overridable** by themes and via hooks; nothing hard-coded that a site owner may reasonably want to change.

## 2. Plugin Lifecycle
1. **Load** — `kmd-docs-pro.php` runs on plugin load. It:
   - Verifies PHP ≥ 8.2 and WP ≥ 6.4; if not, prints an admin notice and returns (never fatals).
   - Defines constants: `KMD_DOCS_PRO_VERSION`, `KMD_DOCS_PRO_FILE`, `KMD_DOCS_PRO_DIR`, `KMD_DOCS_PRO_URL`, `KMD_DOCS_PRO_MIN_PHP`, `KMD_DOCS_PRO_MIN_WP`.
   - Requires `vendor/autoload.php`.
   - Instantiates `KMD\DocsPro\Core\Plugin` and calls `boot()`.
2. **Activation** (`register_activation_hook`) — runs migrations, registers CPT/taxonomies once, flushes rewrite rules, seeds default settings.
3. **Boot** (`plugins_loaded`) — container built, providers registered & booted, hooks attached.
4. **Runtime** — request handled (admin screen, REST route, block render, or frontend doc view).
5. **Deactivation** — flush rewrite rules, clear scheduled events; no data destruction.
6. **Uninstall** (`uninstall.php`) — optional data removal gated behind a "delete data on uninstall" setting.

## 3. Bootstrap & Autoloading
- **Autoloading:** Composer PSR-4, `KMD\DocsPro\ → inc/`. No manual `require` of class files. `vendor/` is committed only in the release artifact, not necessarily in the repo (see DEPENDENCIES.md).
- **Bootstrap file** contains no business logic — only guards, constants, and handoff to `Core\Plugin`.

## 4. Dependency Injection
- `Core\Container` implements `Psr\Container\ContainerInterface`.
- Registration methods: `singleton($id, $factory)`, `bind($id, $factory)`, `instance($id, $object)`.
- Resolution: `get($id)` returns the resolved service; auto-wires constructor dependencies by type-hint when no explicit factory is registered.
- The container is created once in `Core\Plugin` and exposed via `kmd_docs_pro_container()` helper for edge cases (templates), but injection is always preferred.

## 5. Service Providers
Each provider implements `Core\Contracts\ServiceProvider` with `register(Container $c): void` and `boot(Container $c): void`.
- `register()` binds services only (no side effects).
- `boot()` attaches WordPress hooks and performs wiring.

Providers, current status:
`LoggingProvider`, `DatabaseProvider`, `CoreProvider`, `DocumentationProvider`,
`SettingsProvider`, `AssetProvider`, `FrontendProvider`, `AdminProvider`,
`RestProvider`, `HealthProvider` — all real (M1 + M2). `DatabaseProvider` owns
the `kmd_doc` post type/taxonomies/tables/migrations/repositories;
`DocumentationProvider` owns the document/category service layer, admin
list-screen wiring, and REST controller registration. Still planned:
`RenderingProvider`, `SearchProvider`, `MediaProvider`, `ThemeProvider`,
`VersionProvider` (a full engine beyond the M2 snapshot foundation),
`BlocksProvider`, `I18nProvider`.

Boot order matters for one pair: `DatabaseProvider` boots before
`CoreProvider` so its migrations are registered with the `Migrator` before
`CoreProvider`'s boot triggers the in-place upgrade check (AI_MEMORY D-018).
Registration order never matters (every provider registers before any boots).

## 6. Layered Responsibilities
| Layer | Directory | Responsibility |
|---|---|---|
| Bootstrap | root `kmd-docs-pro.php` | Guards, constants, handoff |
| Core | `inc/Core` | Plugin, Container, Providers, lifecycle, contracts |
| Admin | `inc/Admin` | List-screen columns/sorting/filtering/bulk actions, meta boxes (thin, `Bootable`) |
| REST | `inc/Rest` | `WP_REST_Controller` subclasses (+ shared `AbstractController`), schema, permissions |
| Services | `inc/Services` | Business logic / "engines" |
| Repositories | `inc/Repositories` | All persistence (CPT/taxonomy via WP APIs; custom tables via `$wpdb->prepare()`) |
| Models | `inc/Models` | Typed value objects / entities (`Document`, `DocCategory`, `DocVersion`) |
| Database | `inc/Database` | Schema definitions (`Schema`), migrations, migration runner (`Migrator`) |
| Interfaces | `inc/Interfaces` | Contracts implemented across layers |
| Helpers | `inc/Helpers` | Pure functions, prefixed global helpers |

Note: subdirectories are PascalCase (`inc/Core`, not `inc/core`) — see
AI_MEMORY.md D-010. `inc/controllers`/`inc/ajax`/`inc/traits` from an earlier
draft of this table were never built; admin request handling lives in
`inc/Admin` instead (see AI_MEMORY D-016).

## 7. The Engines (Services)
- **Documentation Engine** (`DocumentationService`) — CRUD orchestration for docs, ordering, hierarchy, breadcrumbs, prev/next.
- **Rendering Pipeline** (`RenderingService` + `TemplateLoader`) — resolves a template (theme override → plugin default), builds a view-model, renders, runs through content filters, returns HTML. Never echoes directly from services; returns strings.
- **Search Engine** (`SearchService` + `SearchIndexRepository`) — maintains an inverted index in a custom table; parses queries; ranks by field weight (title > headings > body) and recency; returns `SearchHit[]`.
- **Settings Engine** (`SettingsService`) — typed settings registry with schema, validation, defaults; single option `kmd_docs_pro_settings`.
- **Media Engine** (`MediaService`) — handles doc images/attachments, responsive sizes, and safe embeds.
- **Theme Engine** (`ThemeService`) — resolves active theme tokens → CSS custom properties; light/dark; per-site overrides.
- **Version Engine** (`VersionService` + `DocVersionRepository`) — snapshots doc revisions, exposes a version switcher, diffs.
- **Asset Pipeline** (`AssetService`) — reads `dist/manifest.json`, enqueues hashed JS/CSS with correct dependencies and `defer`/`type=module`.

## 8. Rendering Pipeline (detail)
`request → route/CPT template → RenderingService::render($template, $viewModel)`
1. Build immutable view-model (arrays/DTOs) — no DB calls inside templates.
2. `TemplateLoader::locate($name)` checks `get_stylesheet_directory()/kmd-docs-pro/{name}.php`, then plugin `templates/{name}.php`.
3. Render in an isolated scope (no access to loader internals).
4. Apply `kmd_docs_pro/render/{name}` filter to the output.
5. Return string to caller (controller echoes with output buffering at the edge).

## 9. Template System
- Overridable path: `wp-content/themes/<theme>/kmd-docs-pro/`.
- Partials in `partials/`, full views in `templates/` and `frontend/views/`.
- All dynamic values escaped at output (`esc_html`, `esc_attr`, `wp_kses_post`).

## 10. REST Architecture
- Namespace `kmd-docs-pro/v1`, registered by `RestProvider` on `rest_api_init`.
- Controllers extend `Rest\AbstractController` (itself a thin `WP_REST_Controller`
  subclass), define `get_item_schema()`, register routes with explicit
  `permission_callback` (never `__return_true` for writes).
- Read routes: public where docs are public, else capability-checked. Write routes: `current_user_can()` + nonce (`X-WP-Nonce`, validated by WordPress core before any `permission_callback` runs).
- Every permission check's result also passes through
  `kmd_docs_pro/rest/permission/{resource}.{action}` (e.g. `documents.create`)
  via `AbstractController::check_permission()`, so integrations can override
  authorization per route without re-registering it.
- Implemented (M2): `DocumentController` (`/documents`, `/documents/tree`,
  `/documents/{id}`), `CategoryController` (`/categories`, `/categories/{id}`).
  Still to come: `VersionController`, `SearchController`, `SettingsController`,
  `FeedbackController` (M4/M6/M8).
- See `REST_API.md` for the full endpoint contract.

## 11. Asset Pipeline
- Vite builds `assets/ts/**` and `assets/scss/**` → `dist/` with a manifest.
- `AssetService` maps logical handles (`admin`, `frontend`, `editor`) → hashed files.
- Scripts enqueued as ES modules; styles enqueued with theme tokens injected inline as `:root` custom properties by `ThemeService`.

## 12. Caching
- Object cache (`wp_cache_*`) for hot reads (doc tree, settings, rendered fragments) with group `kmd_docs_pro`.
  Implemented (M2): `Services\HierarchyManager` caches the nested document tree
  and invalidates it on `save_post_kmd_doc` / `before_delete_post`
  (`Core\Providers\DocumentationProvider`), regardless of whether the write
  went through the service layer or WordPress core's own quick-edit path.
- Transients for expensive aggregates (search index stats). Cache invalidated on `save_post_kmd_doc` and settings updates. See PERFORMANCE_GUIDE.md.

## 13. Security (summary — see SECURITY_GUIDE.md)
Capability-gated actions, nonce-verified writes, sanitized input, escaped output, prepared statements only, least-privilege REST permissions, no untrusted deserialization, signed/validated file handling in Media Engine.

## 14. Testing (summary — see TESTING_PLAN.md)
Unit tests for services/repositories with Brain Monkey; integration tests against the WP test suite; e2e for critical reader flows. CI gates on lint + static analysis + tests.
