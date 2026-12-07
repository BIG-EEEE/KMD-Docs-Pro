# KMD Docs Pro

**Beautiful documentation. Running on your own WordPress. Owned entirely by you.**

KMD Docs Pro turns a WordPress site into a fast, searchable, versioned documentation platform. No external
service, no per-seat pricing, no one else's servers. Write in the editor you already know, publish to a reader
people actually enjoy using.

![KMD Docs Pro reader showing an API reference page](docs/screenshots/reader-api.png)

> ### v2.0 is coming
> A modern design and drastic improvements across the board. This is the foundation it is being built on.
> Watch the repo to follow along.

**Status:** `0.12.2`, pre-1.0 and in active development. Verified in the browser on a running WordPress
install (SQLite); see [`KNOWN_LIMITATIONS.md`](KNOWN_LIMITATIONS.md) for what hasn't been exercised yet.

## Why you'll want it

- **Docs that read like a product.** Sidebar navigation with animated groups, breadcrumbs, an on-page table
  of contents, previous and next links, and light and dark themes that follow the visitor's system.
- **Search that keeps up.** Instant search across every document, opened with `Ctrl K`.
- **Versioned documentation.** Group documents into versions and let readers switch between them.
- **Rich content, no code required.** Callouts, notices, badges, cards, accordions, tabs, steps, timelines,
  code groups with copy buttons, API endpoint cards, tables, buttons and galleries, as shortcodes and
  Gutenberg blocks.
- **Elementor ready (optional).** 20 widgets that render through the same templates as the shortcodes and
  blocks. Sites without Elementor aren't affected.
- **Header Builder.** Reorder the top bar, switch items on and off, and add your own link buttons, by drag and
  drop or from the keyboard.
- **A guided first run.** An onboarding wizard gets a new install set up in minutes.
- **Built for developers too.** A REST API under `kmd-docs-pro/v1`, documented actions and filters, and
  templates you can override from your theme.

![A step-by-step guide page with numbered steps and a table of contents](docs/screenshots/reader-guide.png)

## Requirements

- PHP 8.2 or newer
- WordPress 6.4 or newer

## Under the hood

Modern PHP 8.2 with a PSR-4 autoloader and a PSR-11 dependency-injection container, written to PSR-12 and the
WordPress coding standards. The front end is strict TypeScript, SCSS and Vite, with no jQuery.

## Get started

```bash
composer install
npm install
npm run build          # compiles assets to dist/
```

Copy or symlink the folder into `wp-content/plugins/` and activate **KMD Docs Pro**. The onboarding wizard
takes it from there.

### Development

```bash
npm run dev            # Vite dev server
composer lint          # PHP code style (PHPCS, WordPress standards)
composer analyse       # PHPStan static analysis
npm run lint:js        # ESLint
npm run lint:css       # Stylelint
npm run typecheck      # TypeScript
```

## Documentation

| Area | File |
|---|---|
| Architecture | [`ARCHITECTURE.md`](ARCHITECTURE.md) |
| Admin guide | [`ADMIN_GUIDE.md`](ADMIN_GUIDE.md) |
| Hooks (actions and filters) | [`HOOKS_REFERENCE.md`](HOOKS_REFERENCE.md) |
| REST API | [`REST_API.md`](REST_API.md) |
| Components | [`COMPONENT_LIBRARY.md`](COMPONENT_LIBRARY.md) |
| Design system | [`UI_DESIGN_SYSTEM.md`](UI_DESIGN_SYSTEM.md) |
| Security | [`SECURITY_GUIDE.md`](SECURITY_GUIDE.md) |
| Performance | [`PERFORMANCE_GUIDE.md`](PERFORMANCE_GUIDE.md) |
| Accessibility | [`ACCESSIBILITY.md`](ACCESSIBILITY.md) |
| Database | [`DATABASE.md`](DATABASE.md) |
| Coding standards | [`CODING_STANDARDS.md`](CODING_STANDARDS.md) |
| Build and deployment | [`BUILD_PIPELINE.md`](BUILD_PIPELINE.md), [`DEPLOYMENT.md`](DEPLOYMENT.md) |
| Known limitations | [`KNOWN_LIMITATIONS.md`](KNOWN_LIMITATIONS.md) |
| Roadmap | [`ROADMAP.md`](ROADMAP.md) |
| Contributing | [`CONTRIBUTING.md`](CONTRIBUTING.md) |
| Changelog | [`CHANGELOG.md`](CHANGELOG.md) |

## License

GPL-2.0-or-later. See [`LICENSE.md`](LICENSE.md).
