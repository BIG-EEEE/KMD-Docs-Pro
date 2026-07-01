# VERSION_PLAN.md

Semantic Versioning `MAJOR.MINOR.PATCH`. Pre-1.0 is unstable; MINOR may break.

| Version | Scope | Milestones |
|---|---|---|
| 0.1.0 | Project environment (this scaffold) | M0 |
| 0.2.0 | Foundation runtime | M1 |
| 0.3.0 | Data layer | M2 |
| 0.4.0 | Rendering & templates | M3 |
| 0.5.0 | Search | M4 |
| 0.6.0 | Blocks | M5 |
| 0.7.0 | Admin & settings | M6 |
| 0.8.0 | Theme & version engines | M7 |
| 0.9.0 | REST API complete | M8 |
| 0.10.0 | Performance & caching | M9 |
| 0.11.0 | Security hardening | M10 |
| 0.12.0 | QA & tests green | M11 |
| 1.0.0 | First stable, packaged `kmd-docs-pro.zip` | M12 |

## Rules
- Version bumped in `kmd-docs-pro.php` header, `KMD_DOCS_PRO_VERSION`, `package.json`, `readme.txt` **together**.
- `KMD_DOCS_PRO_DB_VERSION` bumped only when a migration is added.
- Every bump gets a `CHANGELOG.md` entry and a git tag `vX.Y.Z`.
