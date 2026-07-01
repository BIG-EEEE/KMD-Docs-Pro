# TESTING_PLAN.md

## Pyramid
- **Unit** (fast, isolated) — services, repositories (mocked WP via Brain Monkey), helpers, ranking logic.
- **Integration** (WP test suite + DB) — CPT registration, migrations, repositories against real `$wpdb`, REST routes.
- **E2E** (browser) — reader navigation, search, theme toggle, block rendering, admin settings save.

## Coverage targets
- Overall line coverage ≥ 80%.
- Services & repositories ≥ 90%.
- Security-relevant paths (permissions, sanitization) — explicit tests required.

## Tooling
- PHPUnit 10 + Yoast polyfills; `tests/unit`, `tests/integration`.
- `bin/install-wp-tests.sh` provisions the WP test library in CI (`tests.yml`).
- E2E in `tests/e2e` (Playwright, added in M11) + axe-core for a11y assertions.

## What every feature PR must include
- Unit tests for new logic.
- Integration test if it touches DB or REST.
- Updated fixtures if schema/behavior changed.

## CI gates
- `build.yml`: PHPCS, PHPStan (level 8), JS/CSS lint, typecheck, asset build.
- `tests.yml`: PHPUnit matrix PHP 8.2/8.3 × WP 6.4/latest.
- Merges to `main`/`develop` blocked on red CI.
