# KMD Docs Pro

A self-hosted **documentation platform for WordPress**. Write structured, versioned docs inside your own
WordPress site and publish them in a fast, searchable, themeable reader. No external service required.

**Status:** `0.12.2`, pre-1.0 and in active development. Verified in the browser on a running WordPress
install (SQLite); see [`KNOWN_LIMITATIONS.md`](KNOWN_LIMITATIONS.md) for what hasn't been exercised yet.

## Features

- **Structured documentation.** A hierarchical `kmd_doc` post type with categories, tags, and per-document
  metadata (icon, difficulty, reading time, last reviewed, related documents, search keywords).
- **A fast reader.** Light and dark themes, sidebar navigation with animated groups, breadcrumbs, an on-page
  table of contents, and previous/next links. Works on mobile with a slide-in navigation drawer.
- **Instant search** across all documents.
- **Versioned docs.** Group documents into versions and switch between them in the reader.
- **Content components.** Callouts, notices, badges, cards, accordions, tabs, steps, timelines, code groups
  with copy buttons, tables, buttons, galleries and more. Available as shortcodes (`[kmd_*]`) and Gutenberg
  blocks.
- **Elementor support (optional).** 20 widgets that render through the same templates as the shortcodes and
  blocks. Sites without Elementor are unaffected.
- **Header Builder.** Reorder and toggle the top-bar items and add custom link buttons, with drag and drop or
  keyboard controls.
- **First-run onboarding wizard** for setting up a new install.
- **Developer friendly.** A REST API under `kmd-docs-pro/v1`, documented actions and filters, and
  theme-overridable templates.

## Requirements

- PHP 8.2 or newer
- WordPress 6.4 or newer

## Tech

PHP 8.2 with a PSR-4 autoloader and a PSR-11 dependency-injection container, following PSR-12 and the
WordPress coding standards. The front end is TypeScript (strict), SCSS and Vite, with no jQuery.

## Getting started

```bash
composer install
npm install
npm run build          # compiles assets to dist/
```

Copy or symlink the folder into `wp-content/plugins/` and activate **KMD Docs Pro**.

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
