# CONTRIBUTING.md

Thanks for contributing to KMD Docs Pro. This is an enterprise-grade project; consistency is the point.

## Before you start
1. Read `AI_MEMORY.md` and `PROJECT_STATE.md` — the source of truth. Never contradict recorded decisions.
2. Skim `ARCHITECTURE.md`, `CODING_STANDARDS.md`, and the relevant reference doc for your area.

## Setup
```bash
composer install
npm install     # installs git hooks via husky
```

## Workflow
- Branch from `develop`: `feat/<scope>`, `fix/<scope>`, `chore/<scope>`.
- Commit with Conventional Commits (`feat(search): add ranking`). commitlint enforces this.
- Keep PRs small and focused; fill in the PR template checklist.
- Update docs (ARCHITECTURE / HOOKS_REFERENCE / REST_API / CHANGELOG) with any behavior change.
- Update `AI_MEMORY.md` + `PROJECT_STATE.md` when architecture or status changes.

## Non-negotiables
No placeholders, no pseudo-code, no stray TODOs in shipped code. No jQuery. No copied third-party source
(inspiration only). Strict types. All input sanitized, all output escaped, all writes capability + nonce checked.

## Every code contribution ends with the Quality Gate block
```
Files Created:
Files Updated:
Architecture Changes:
Remaining Tasks:
Next Recommended Prompt:
```

## Checks that must pass
`composer lint`, `composer analyse`, `composer test`, `npm run lint:js`, `npm run lint:css`, `npm run typecheck`.
