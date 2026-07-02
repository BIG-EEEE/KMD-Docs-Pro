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
`SearchProvider`, `RenderingProvider`, `SettingsProvider`, `AssetProvider`,
`FrontendProvider`, `AdminProvider`, `RestProvider`, `HealthProvider` — all
real (M1 + M2 + M3 + M4). `DatabaseProvider` owns the `kmd_doc` post
type/taxonomies/tables/migrations/repositories; `DocumentationProvider` owns
the document/category service layer, admin list-screen wiring, and REST
controller registration; `RenderingProvider` (M3) owns the
`template_redirect` reader takeover, the rendering/theme/heading-processing/
view-factory/shortcode services, and extends the settings schema with
`brand_color`; `SearchProvider` (M4) owns the search indexer/service/
controller, keeps the inverted index in sync with every document
save/trash/delete, registers the `/search/*` REST routes, and wires the demo
content admin tool. Still planned: `MediaProvider`, `VersionProvider` (a full
engine beyond the M2 snapshot foundation), `BlocksProvider`, `I18nProvider`.
(`ThemeProvider` from an earlier draft is superseded — theming is
`Services\ThemeService`, bound and booted by `RenderingProvider`, not a
separate provider; there is no product need for the two to be split.)

Boot order matters for two pairs: `DatabaseProvider` boots before
`CoreProvider` so its migrations are registered with the `Migrator` before
`CoreProvider`'s boot triggers the in-place upgrade check (AI_MEMORY D-018);
`RenderingProvider` boots before `SettingsProvider` so its `brand_color`
extension to `kmd_docs_pro/settings/defaults`/`/schema` is in place before
settings are seeded (AI_MEMORY D-024). `SearchProvider` boots after
`DocumentationProvider` (it indexes that layer's data) but this is not a
hard ordering constraint — its `boot()` only registers hooks for later
lifecycle events, so registering it anywhere after `DocumentationProvider`
would work equally well. Registration order never matters (every provider
registers before any boots).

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
| Templates | root `templates/` | Reader views + partials, theme-overridable (M3), resolved by `Core\TemplateLoader` |

Note: subdirectories are PascalCase (`inc/Core`, not `inc/core`) — see
AI_MEMORY.md D-010. `inc/controllers`/`inc/ajax`/`inc/traits` from an earlier
draft of this table were never built; admin request handling lives in
`inc/Admin` instead (see AI_MEMORY D-016).

## 7. The Engines (Services)
- **Documentation Engine** (`DocumentationService`) — CRUD orchestration for docs, ordering, hierarchy, breadcrumbs, prev/next.
- **Rendering Pipeline** (`RenderingService` + `TemplateLoader`, M3 — implemented) — resolves a template (theme override → plugin default), builds a view-model, renders, runs through content filters, returns HTML. Never echoes directly from services; returns strings. `Core\Providers\RenderingProvider` is the only caller that echoes, via its `template_redirect` hook.
- **Content Processing** (`HeadingProcessor`, M3 — implemented) — single-pass `DOMDocument` transform: assigns stable deduplicated `id`s to `h2`-`h6`, injects anchor-link controls, returns a flat outline consumed as both in-content anchors and the on-page Table of Contents.
- **View Assembly** (`DocumentViewFactory`, M3 — implemented) — builds the cached per-document view-model (keyed by post ID + modified time via `Services\Cache`) and the `popular()`/`recently_updated()` navigation lists.
- **Content Components** (`ShortcodeService`, M3 — implemented) — registers 21 shortcode tags backing the 20 named content components in COMPONENT_LIBRARY.md; each delegates to an overridable `templates/partials/components/*.php` partial. Gutenberg blocks (M5) will render through the same partials rather than duplicating markup (AI_MEMORY D-024).
- **Search Engine** (`SearchIndexer` + `SearchService` + `SearchIndexRepository`, M4 — implemented) — write/read split mirroring `DocumentService`/`DocumentRepository`: `SearchIndexer` tokenizes and writes the inverted index (one row per `doc_id`/`term`/`field`, weighted title > alias > heading > keyword > excerpt > category/tag > slug > body), kept in sync incrementally by `SearchProvider` on every document save/trash/delete, with a batched full-reindex path; `SearchService` only ever reads it, returning ranked, visibility-filtered `SearchHit[]` with escaped-and-highlighted snippets, a prefix-expansion partial-match fallback, and 60-second result caching. The M3 search modal (`templates/partials/search-modal.php` + `assets/ts/frontend/search.ts`) now calls the real `GET /search` endpoint.
- **Settings Engine** (`SettingsService`) — typed settings registry with schema, validation, defaults; single option `kmd_docs_pro_settings`. Gained a `brand_color` key in M3, extended by `RenderingProvider` (must boot before `SettingsProvider`, AI_MEMORY D-024).
- **Media Engine** (`MediaService`, planned) — handles doc images/attachments, responsive sizes, and safe embeds. M3's content components (image gallery, video embed) render inline media directly; a dedicated media-management engine is still M7 scope.
- **Theme Engine** (`ThemeService`, M3 — implemented) — resolves brand-color override → CSS custom properties (`kmd_docs_pro/theme/tokens` filter); light/dark/system persisted client-side (`assets/ts/frontend/theme.ts`) with a synchronous FOUC-prevention bootstrap script (`ThemeService::bootstrap_script()`).
- **Version Engine** (`VersionService` + `DocVersionRepository`, M7 — planned beyond the M2 snapshot foundation) — snapshots doc revisions, exposes a version switcher, diffs.
- **Asset Pipeline** (`AssetService`) — reads `dist/manifest.json`, enqueues hashed JS/CSS with correct dependencies and `defer`/`type=module`.

## 8. Rendering Pipeline (detail)

**Reader takeover.** `Core\Providers\RenderingProvider` hooks
`template_redirect` (not `template_include`): for a `kmd_doc` singular or
archive request, it builds the view-model, renders the matching template, and
`echo`s a complete, self-contained `<!DOCTYPE html>` document followed by
`exit` — bypassing the active theme's `get_header()`/`get_footer()` entirely
so the reader never looks like a themed WordPress page (AI_MEMORY D-024).
`wp_head()`, `wp_body_open()`, and `wp_footer()` are still called at the
correct points inside that document, so plugins/themes hooking those actions
(analytics, SEO meta, admin bar) keep working.

`request → template_redirect → RenderingService::render($template, $viewModel)`
1. Build immutable view-model (arrays) — no DB calls inside templates. `DocumentViewFactory` assembles and caches the per-document view-model.
2. `TemplateLoader::locate($name)` checks `get_stylesheet_directory()/kmd-docs-pro/{name}.php`, then plugin `templates/{name}.php`, filterable via `kmd_docs_pro/template/locate`.
3. `kmd_docs_pro/view_model/{name}` filters the view-model immediately before render.
4. `TemplateLoader::evaluate()` renders in an isolated static-method scope (the one sanctioned use of `extract()` in the codebase — see AI_MEMORY "Gotchas").
5. `kmd_docs_pro/render/{name}` filters the rendered HTML string.
6. Return string to caller — `RenderingProvider::render_single()`/`render_archive()` are the only callers that `echo` it, at the very edge, followed by `exit`.

## 9. Template System
- Overridable path: `wp-content/themes/<theme>/kmd-docs-pro/{name}.php` — one flat override directory, mirroring the plugin's own `templates/{name}.php` structure (there is no separate `frontend/views`/`frontend/partials` split; an earlier draft of this document sketched one, but it was never implemented and M3 consolidated on a single `templates/` root — AI_MEMORY D-024).
- Partials in `templates/partials/`, full views (`single-kmd-doc.php`, `archive-kmd-doc.php`) at the `templates/` root. Content-component partials live in `templates/partials/components/` and are rendered via `RenderingService::render_component()`, which prefixes the lookup path.
- All dynamic values escaped at output (`esc_html`, `esc_attr`, `wp_kses_post`) — except previously-sanitized document body HTML being echoed by the shortcode-expansion partials, which is `wp_kses_post()`-sanitized at write time (`DocumentService::sanitize_common()`), matching core's own `the_content()` output policy; each such `echo` carries a scoped, justified `phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped`.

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
- Implemented: `DocumentController` (`/documents`, `/documents/tree`,
  `/documents/{id}`, M2), `CategoryController` (`/categories`,
  `/categories/{id}`, M2), `SearchController` (`/search`,
  `/search/suggestions`, `/search/recent`, `/search/reindex`,
  `/search/status`, M4). Still to come: `VersionController`,
  `SettingsController`, `FeedbackController` (M6/M8).
- See `REST_API.md` for the full endpoint contract.

## 11. Asset Pipeline
- Vite builds `assets/ts/**` and `assets/scss/**` → `dist/` with `dist/manifest.json` (pinned via `vite.config.js`'s `manifest` option — Vite 5 otherwise defaults to `dist/.vite/manifest.json`).
- `AssetService` maps logical handles → hashed files. Only `frontend`/`frontend-style` exist as of M3; `admin`/`editor` entries arrive with M5/M6 and must not be added to `vite.config.js` before those source directories exist (a nonexistent entry point fails the build outright).
- Scripts enqueued as ES modules; styles enqueued with theme tokens injected inline as `:root` custom properties by `ThemeService::inline_style()`.

## 12. Caching
- Object cache (`wp_cache_*`) for hot reads (doc tree, settings, rendered fragments) with group `kmd_docs_pro`.
  Implemented (M2): `Services\HierarchyManager` caches the nested document tree
  and invalidates it on `save_post_kmd_doc` / `before_delete_post`
  (`Core\Providers\DocumentationProvider`), regardless of whether the write
  went through the service layer or WordPress core's own quick-edit path.
- Search results are cached 60 seconds per `(query, limit, can-see-drafts)`
  tuple via `Services\Cache` (M4, `SearchService::search()`) — short enough
  that a fresh document never stays unsearchable for long after a reindex,
  long enough to absorb repeated keystroke-driven queries for the same term.
- The search *index itself* (not a cache — persisted rows in
  `kmd_docs_search_index`) is kept in sync by `SearchProvider` on
  `save_post_kmd_doc`/`wp_trash_post`/`before_delete_post`, the same event set
  `HierarchyManager` invalidates on, so a document edit updates both the
  cached tree and the search index in the same request.
- Transients for expensive aggregates (search index stats — the M4
  `search_index_meta` option records `last_reindexed_at`/document and row
  counts/duration after a full reindex, read by `SearchService::status()`).
  Cache invalidated on `save_post_kmd_doc` and settings updates. See PERFORMANCE_GUIDE.md.

## 13. Security (summary — see SECURITY_GUIDE.md)
Capability-gated actions, nonce-verified writes, sanitized input, escaped output, prepared statements only, least-privilege REST permissions, no untrusted deserialization, signed/validated file handling in Media Engine.

## 14. Testing (summary — see TESTING_PLAN.md)
Unit tests for services/repositories with Brain Monkey; integration tests against the WP test suite; e2e for critical reader flows. CI gates on lint + static analysis + tests.
