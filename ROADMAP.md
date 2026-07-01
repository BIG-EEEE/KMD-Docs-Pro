# ROADMAP.md

Milestone-based plan from scaffold to shippable `kmd-docs-pro.zip`. Estimates are planning aids, not commitments.
Every milestone must satisfy its Acceptance Criteria and update `PROJECT_STATE.md` before the next begins.

---

## M0 — Project Environment  ✅ COMPLETE
- **Objective:** Governance, tooling, CI, and docs that will steer the whole project.
- **Files:** all root docs + config + `.github/*`.
- **Acceptance:** repo initializes; all docs internally consistent; CI config valid.

## M1 — Foundation
- **Objective:** Bootstrap, DI container, service-provider system, plugin lifecycle.
- **Files:** `kmd-docs-pro.php`, `uninstall.php`, `inc/core/{Plugin,Container}.php`, `inc/core/Contracts/ServiceProvider.php`, `inc/core/Providers/CoreProvider.php`, `inc/helpers/functions.php`, `inc/interfaces/*`.
- **Est. classes:** ~8. **Components:** 0 UI.
- **Dependencies:** Composer autoload, `psr/container`.
- **Acceptance:** plugin activates/deactivates cleanly on WP 6.4 & PHP 8.2; container resolves a sample service; PHPCS + PHPStan pass.

## M2 — Data Layer
- **Objective:** CPT + taxonomies, custom tables, migrations, repositories, models.
- **Files:** `inc/core/Providers/DatabaseProvider.php`, `inc/database/{Schema,Migrator}.php`, `inc/database/migrations/*`, `inc/repositories/{DocumentRepository,DocVersionRepository,SearchIndexRepository}.php`, `inc/models/{Document,DocVersion,SearchHit}.php`.
- **Est. classes:** ~12.
- **Acceptance:** activation creates tables `wp_kmd_docs_search_index`, `wp_kmd_docs_versions`; CPT `kmd_doc` registered; repositories CRUD verified by integration tests.

## M3 — Rendering & Templates
- **Objective:** Rendering pipeline, template loader with theme override, core reader views.
- **Files:** `inc/services/RenderingService.php`, `inc/core/TemplateLoader.php`, `templates/*`, `frontend/views/*`, `partials/*`.
- **Est. classes:** ~6. **Components:** article shell, sidebar, breadcrumb, TOC, prev/next.
- **Acceptance:** a `kmd_doc` renders via plugin template; theme override path works; output fully escaped.

## M4 — Search Engine
- **Objective:** Inverted index, indexer on save, query parser, ranking, REST search route.
- **Files:** `inc/services/SearchService.php`, `inc/services/SearchIndexer.php`, `inc/rest/SearchController.php`.
- **Est. classes:** ~5. **Components:** search box + results dropdown.
- **Acceptance:** typing returns ranked results < 100ms on 1k docs (test fixture); index rebuilds via WP-CLI/admin action.

## M5 — Blocks
- **Objective:** Editor blocks for rich docs.
- **Files:** `blocks/{callout,code-group,card,steps,toc}/` (block.json + edit.ts + save/render), `assets/ts/editor/main.ts`.
- **Est. classes/components:** ~5 blocks.
- **Acceptance:** blocks insert, save, and render on frontend; server-rendered where dynamic; a11y roles correct.

## M6 — Admin & Settings
- **Objective:** Settings engine + admin screens + media engine.
- **Files:** `inc/services/SettingsService.php`, `inc/services/MediaService.php`, `inc/controllers/*`, `admin/views/*`, `assets/ts/admin/main.ts`, `assets/scss/admin/*`.
- **Est. classes:** ~8. **Components:** settings panels, media picker.
- **Acceptance:** settings persist with validation; capability-gated; no PHP notices.

## M7 — Theme & Version Engines
- **Objective:** Theme tokens/switcher (light/dark) + doc versioning.
- **Files:** `inc/services/{ThemeService,VersionService}.php`, version UI partials.
- **Est. classes:** ~5. **Components:** theme toggle, version switcher.
- **Acceptance:** dark mode via custom properties; version snapshot + restore works.

## M8 — REST API
- **Objective:** Complete controller set with schema + auth.
- **Files:** `inc/rest/{DocumentController,VersionController,SettingsController}.php`, `inc/core/Providers/RestProvider.php`.
- **Est. classes:** ~6.
- **Acceptance:** all routes documented in REST_API.md exist; permissions enforced; schema validates.

## M9 — Performance & Caching
- **Objective:** Object/transient caching, invalidation, asset optimization.
- **Files:** `inc/services/CacheService.php`, updates to AssetService.
- **Acceptance:** cache hit path verified; Lighthouse reader score ≥ 95 on fixture; no N+1 in doc tree.

## M10 — Security Hardening
- **Objective:** Audit capabilities, nonces, sanitization, escaping.
- **Files:** cross-cutting; `SECURITY_GUIDE.md` checklist executed.
- **Acceptance:** PHPCS security sniffs clean; manual audit checklist signed off.

## M11 — QA & Tests
- **Objective:** Unit + integration + e2e coverage.
- **Files:** `tests/**`, `phpunit.xml`, `bin/install-wp-tests.sh`.
- **Acceptance:** CI green on matrix (PHP 8.2/8.3 × WP 6.4/latest); coverage ≥ target in TESTING_PLAN.md.

## M12 — Packaging & Release
- **Objective:** Produce installable `kmd-docs-pro.zip`.
- **Files:** `bin/build-zip.sh`, `readme.txt`, final `CHANGELOG.md` entry.
- **Acceptance:** zip installs on a clean WP; passes Plugin Check; PACKAGE_CHECKLIST.md all ticked.
