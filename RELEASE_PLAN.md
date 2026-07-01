# RELEASE_PLAN.md

## Branching
- `main` — always releasable. `develop` — integration. Feature branches merge to `develop`, release branches to `main`.

## Release procedure
1. Ensure `develop` green (build + tests CI).
2. Create `release/vX.Y.Z`; finalize `CHANGELOG.md`; bump versions (see VERSION_PLAN.md).
3. Run PACKAGE_CHECKLIST.md; build artifact locally with `bin/build-zip.sh` and smoke-test on clean WP.
4. Merge to `main`; tag `vX.Y.Z`.
5. `release.yml` builds prod assets, assembles `kmd-docs-pro.zip`, and publishes the GitHub release.
6. (When applicable) deploy to WordPress.org SVN via the documented deploy step (DEPLOYMENT.md).
7. Merge `main` back into `develop`.

## Artifact contents
Only shippable files (see `.gitattributes` export-ignore + `bin/build-zip.sh`): plugin PHP, `dist/`, templates,
`languages/`, `vendor/` (no-dev), `readme.txt`, `LICENSE`. Excludes tests, docs, node_modules, source `assets/`.

## Rollback
Releases are immutable tags. To revert, ship a new patch; never rewrite a published tag.
