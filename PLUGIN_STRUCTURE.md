# PLUGIN_STRUCTURE.md

Canonical directory tree with the responsibility of each folder. `*` = created at runtime/build, gitignored.

```
kmd-docs-pro/
├── kmd-docs-pro.php          # Bootstrap: guards, constants, autoload, boot (added in M1)
├── uninstall.php             # Data teardown gated by setting (M1)
├── readme.txt                # WordPress.org readme (created early, ahead of M12; kept current every release since M4)
│
├── admin/                    # Admin-only presentation
│   ├── views/                #   Full admin screens (PHP templates)
│   ├── partials/             #   Reusable admin fragments
│   └── assets/               #   Admin-only static assets (if any)
│
├── frontend/                 # Public reader presentation
│   ├── views/                #   Reader page templates
│   └── partials/             #   Reader fragments (sidebar, toc, breadcrumb)
│
├── blocks/                   # Gutenberg blocks (block.json + edit/save/render)
│
├── assets/                   # SOURCE assets (compiled by Vite → dist/)
│   ├── scss/                 #   Styles (tokens, components, layouts)
│   ├── ts/                   #   TypeScript (admin, frontend, editor entry points)
│   ├── css/ js/              #   Hand-authored static (rare; prefer scss/ts)
│   ├── fonts/ icons/         #   Self-hosted fonts, SVG icon sprite
│   └── images/ videos/       #   Static media
│
├── templates/                # Overridable reader templates (theme override path)
├── views/ partials/          # Shared view fragments not tied to admin/frontend
│
├── inc/                      # PHP source (PSR-4: KMD\DocsPro\ → inc/)
│   ├── core/                 #   Plugin, Container, Providers, TemplateLoader, Contracts
│   ├── controllers/          #   Admin/request controllers (thin)
│   ├── rest/                 #   REST controllers (WP_REST_Controller)
│   ├── ajax/                 #   admin-ajax handlers (used sparingly)
│   ├── services/             #   Business logic engines
│   ├── repositories/         #   All DB access
│   ├── models/               #   Typed entities / value objects
│   ├── database/             #   Schema, Migrator, migrations
│   ├── traits/               #   Reusable behavior
│   ├── interfaces/           #   Contracts
│   └── helpers/              #   Prefixed global helper functions
│
├── languages/                # .pot/.po/.mo translation files
├── vendor/                   # Composer deps (in release artifact) *
│
├── tests/                    # unit / integration / e2e
├── docs/                     # Extended developer docs (guides, ADRs)
├── config/                   # Static config (defaults, schemas)
├── resources/                # Design source files, fixtures
│
├── logs/*  storage/*  cache/*  uploads/*   # Runtime dirs (gitignored)
├── build/*  dist/*                          # Build output (dist = compiled assets) *
│
└── .github/                  # CI workflows, issue/PR templates
```

## Notes
- `inc/` is the only PHP autoload root. Anything outside is templates or bootstrap.
- `assets/` is source; `dist/` is compiled and referenced via `dist/manifest.json`.
- Theme overrides resolve from `wp-content/themes/<theme>/kmd-docs-pro/<template>.php`.
