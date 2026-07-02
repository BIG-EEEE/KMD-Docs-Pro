# KMD Docs Pro

> A premium, self-hosted **documentation platform for WordPress** — the polish of dedicated docs tools,
> owned entirely by you. Original code, inspired by the best, copied from none.

**Status:** `0.1.0` — project environment initialized. Plugin runtime not yet built (by design).

## What it will do
- Author structured, hierarchical documentation inside WordPress (`kmd_doc` post type).
- A fast, accessible, themeable reader (light/dark) with sidebar nav, breadcrumb, on-page TOC, prev/next.
- Instant search across all docs.
- Rich content blocks: callouts, code groups (tabs + copy), cards, steps, TOC.
- Versioned documentation and a version switcher.
- Full REST API and an extensive hooks system for developers.

## Tech
PHP 8.2+ · WordPress 6.4+ · PSR-12 + WPCS · Composer + PSR-4 · PSR-11 DI container · Vite · SCSS · TypeScript (strict) · ES Modules. No jQuery.

## Repository layout
See `PLUGIN_STRUCTURE.md`. Governance/architecture lives in the root `*.md` files; start with `AI_MEMORY.md`.

## Development
```bash
composer install
npm install
npm run dev        # asset dev server
composer test      # PHP tests (once runtime exists)
npm run build      # compile assets → dist/
```

## Documentation index
| Area | File |
|---|---|
| Source of truth | `AI_MEMORY.md` |
| Live status | `PROJECT_STATE.md` |
| Architecture | `ARCHITECTURE.md` |
| Roadmap | `ROADMAP.md` |
| Requirements | `PRODUCT_REQUIREMENTS.md` |
| Design system | `UI_DESIGN_SYSTEM.md` |
| Components | `COMPONENT_LIBRARY.md` |
| Admin guide | `ADMIN_GUIDE.md` |
| Standards | `CODING_STANDARDS.md` |
| Security | `SECURITY_GUIDE.md` |
| Performance | `PERFORMANCE_GUIDE.md` |
| Accessibility | `ACCESSIBILITY.md` |
| Database | `DATABASE.md` |
| Hooks | `HOOKS_REFERENCE.md` |
| REST API | `REST_API.md` |
| Structure | `PLUGIN_STRUCTURE.md` |
| Dependencies | `DEPENDENCIES.md` |
| Testing | `TESTING_PLAN.md` |
| Build | `BUILD_PIPELINE.md` |
| Deploy | `DEPLOYMENT.md` |
| Packaging | `PACKAGE_CHECKLIST.md` |
| Versioning | `VERSION_PLAN.md` / `RELEASE_PLAN.md` |
| Limitations | `KNOWN_LIMITATIONS.md` |
| Contributing | `CONTRIBUTING.md` |
| Changelog | `CHANGELOG.md` |

## License
GPL-2.0-or-later. See `LICENSE.md`.
