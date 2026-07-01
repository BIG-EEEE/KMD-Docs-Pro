# DEPLOYMENT.md

## Targets
1. **GitHub Release** (primary) — tag `vX.Y.Z` triggers `release.yml`, which attaches `kmd-docs-pro.zip`.
2. **Manual install** — user uploads the zip via Plugins → Add New → Upload.
3. **WordPress.org SVN** (optional, when published) — mirror the tag to `/tags/X.Y.Z` and `/trunk`.

## Release trigger
```bash
git tag vX.Y.Z && git push origin vX.Y.Z
```
CI builds prod assets (no-dev composer + `npm run build`), runs `bin/build-zip.sh`, and publishes the release.

## Environment matrix (supported)
- PHP: 8.2, 8.3.
- WordPress: 6.4 → latest.
- MySQL 5.7+/MariaDB 10.4+.

## Post-deploy verification
- Install on a clean WP; activate; confirm no PHP notices at `WP_DEBUG`.
- Create a sample doc; verify reader render, search, theme toggle.
- Run WordPress Plugin Check; expect zero errors.

## Secrets (only if WP.org deploy is enabled)
- `SVN_USERNAME`, `SVN_PASSWORD` stored as GitHub Actions secrets — never committed.
