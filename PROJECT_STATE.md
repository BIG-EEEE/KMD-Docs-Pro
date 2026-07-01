# Project State

> Living status board for KMD Docs Pro. Updated at the end of every milestone.
> **Last updated:** 2026-07-01 (end of M1).

## Snapshot

| Field | Value |
| --- | --- |
| Current version | `0.2.0` |
| Current milestone | **M1 — Enterprise Core Foundation** ✅ complete |
| Next milestone | M2 — Data Layer (custom tables, `kmd_doc` CPT, first migrations) |
| DB schema version | `0` (no custom tables yet) |
| Min PHP / WP | 8.2 / 6.4 |
| Runtime deps | `psr/container` |

## Milestone status

| ID | Milestone | Status |
| --- | --- | --- |
| M1 | Enterprise Core Foundation | ✅ Complete |
| M2 | Data Layer & Content Model | ⏭️ Next |
| M3 | Reader Frontend | ⬜ Planned |
| M4 | Search | ⬜ Planned |
| M5 | Blocks / Editor | ⬜ Planned |
| M6 | Admin UI & Settings Engine | ⬜ Planned |
| M7 | Media & Attachments | ⬜ Planned |
| M8 | REST API surface | ⬜ Planned |
| M9+ | See ROADMAP.md | ⬜ Planned |

## What exists now (M1)

The plugin boots through a dependency-injection container and a two-phase
service-provider system. In place and verified:

- Composition root + logic-free bootstrap with requirement guards.
- PSR-11 container with autowiring and circular-dependency detection.
- Config, Environment, Logger, ErrorHandler.
- Full activation / deactivation / uninstall / in-place-upgrade lifecycle.
- Migration runner (zero migrations registered).
- Core services: options, cache, transients, request, response, sanitizer,
  filesystem, health registry.
- Security: capabilities + nonces.
- Asset pipeline (Vite manifest reader) with dormant conditional enqueue.
- REST namespace + route-registration seam.
- Settings option foundation gating uninstall data deletion.
- Health checks surfaced in WordPress Site Health.

## What does NOT exist yet

No custom tables, no `kmd_doc` CPT, no reader frontend, no search, no blocks, no
admin screens/settings UI, no media handling, no REST endpoints. These arrive in
later milestones.

## Verification

- All 48 PHP source files pass `php -l`.
- DI/bootstrap/activation and container-edge behavior verified by two harnesses
  (31 assertions, all passing) exercising boot, autowiring, singleton identity,
  config, cache, options, sanitizer, migrator, health, activation, NotFound,
  PSR-11 compliance, circular detection, and manifest resolution.
- `phpcs` (WPCS + PSR-12) and `phpstan` are configured in `composer.json`; run
  them in CI once `composer install` provisions the dev toolchain.

## Known follow-ups

- Provide `phpcs.xml.dist` / `phpstan.neon.dist` if not already present, and wire
  CI to run lint + analyse + test on push.
- `.htaccess`/`index.html` hardening for `logs/` is created at runtime by the
  Logger; the shipped `logs/` contains only `.gitkeep`.
