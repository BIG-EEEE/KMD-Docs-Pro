# PACKAGE_CHECKLIST.md

Run before producing `kmd-docs-pro.zip`.

## Versions synced
- [ ] Plugin header version in `kmd-docs-pro.php`
- [ ] `KMD_DOCS_PRO_VERSION` constant
- [ ] `package.json` version
- [ ] `readme.txt` Stable tag
- [ ] `CHANGELOG.md` entry added
- [ ] `KMD_DOCS_PRO_DB_VERSION` bumped if a migration was added

## Quality
- [ ] `composer lint` clean
- [ ] `composer analyse` (PHPStan lvl 8) clean
- [ ] `composer test` green
- [ ] `npm run lint:js` / `lint:css` / `typecheck` clean
- [ ] `npm run build` succeeds; `dist/manifest.json` present
- [ ] SECURITY_GUIDE pre-release checklist signed off
- [ ] ACCESSIBILITY manual pass on reader + admin

## Artifact contents (verify)
- [ ] Plugin PHP (`kmd-docs-pro.php`, `uninstall.php`, `inc/`, `admin/`, `frontend/`, `blocks/`, `templates/`, `partials/`, `views/`)
- [ ] `dist/` compiled assets + manifest
- [ ] `vendor/` (no-dev, optimized autoloader)
- [ ] `languages/` (.pot present)
- [ ] `readme.txt`, `LICENSE`
- [ ] NO: `tests/`, `docs/`, `node_modules/`, source `assets/`, `.github/`, dotfiles

## Install smoke test
- [ ] Uploads & activates on clean WP (6.4 + latest)
- [ ] No fatal on PHP 8.2/8.3
- [ ] No notices at `WP_DEBUG`
- [ ] Uninstall respects "keep data" setting

## Final
- [ ] `kmd-docs-pro.zip` produced by `bin/build-zip.sh`
- [ ] Zip installs cleanly a second time (idempotent activation)
- [ ] Passes WordPress Plugin Check
