# Changelog

All notable changes to KMD Docs Pro are documented here. The format is based on
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and this project adheres
to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

_Nothing yet._

## [0.2.0] — 2026-07-01

**Milestone M1 — Enterprise Core Foundation.** The plugin now boots on a real
dependency-injection architecture. No end-user features ship in this release; it
is the load-bearing foundation every later milestone builds on.

### Added

- **PSR-11 dependency-injection container** (`Core\Container`) with constructor
  autowiring via reflection, singleton/instance/alias bindings, and
  circular-dependency detection.
- **Two-phase service-provider system** (`register` then `boot`) with eight
  providers: Logging, Core, Settings, Asset, Frontend, Admin, REST, Health.
- **Plugin orchestrator** (`Core\Plugin`) as the single composition root, plus a
  logic-free bootstrap (`kmd-docs-pro.php`) that guards PHP/WordPress version
  requirements and shows an admin notice instead of fataling when unmet.
- **Configuration manager** (`Core\Config`) with dot-notation access, loading
  `config/*.php`.
- **Environment detection** (`Core\Environment`) mapped to
  `wp_get_environment_type()`.
- **PSR-3-style logger** (`Core\Logger`) writing JSON-line daily logs to a
  self-hardened `logs/` directory, with a plugin-scoped fatal-error handler
  (`Core\ErrorHandler`).
- **Lifecycle handlers**: install, activate, deactivate, uninstall, and an
  in-place `Upgrader` safety net that reconciles version/schema on load when an
  update bypasses the activation hook.
- **Migration runner** (`Database\Migrator`) against a `MigrationInterface`
  contract — ships with zero migrations (schema begins in M2).
- **Core services**: options, object cache, transients, request, response,
  sanitizer, filesystem wrapper, and a health/self-diagnostics registry wired
  into the WordPress Site Health "Info" screen.
- **Security primitives**: capability manager (custom caps granted to admin and
  editor roles) and a namespaced nonce helper.
- **Asset pipeline** (`Services\AssetService`) that reads the Vite manifest and
  resolves hashed URLs, emitting ES-module script tags. Conditional enqueue
  policy is wired for the reader and admin contexts and stays dormant until the
  corresponding bundles exist.
- **REST foundation**: the `kmd-docs-pro/v1` namespace and a
  `kmd_docs_pro/rest/register_routes` seam (no endpoints yet).
- **Settings foundation**: the `kmd_docs_pro_settings` option with an allowlist
  sanitizer and the `delete_data_on_uninstall` control that gates data teardown.

### Developer

- `composer.json` autoload now includes the global helpers via the `files` entry
  and enables an optimized autoloader.
- `package.json` bumped to `0.2.0` to track the plugin version.

[Unreleased]: https://example.com/kmd-docs-pro/compare/v0.2.0...HEAD
[0.2.0]: https://example.com/kmd-docs-pro/releases/tag/v0.2.0
