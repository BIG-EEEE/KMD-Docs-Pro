# CODING_STANDARDS.md

Binding rules for all code. Enforced by PHPCS, PHPStan, ESLint, Stylelint, and CI.

## PHP
- `declare(strict_types=1);` is the first statement in every PHP file.
- **PSR-12** formatting; **WPCS** sniffs (file-naming rule excluded for PSR-4).
- Namespaces under `KMD\DocsPro\`; one class per file; file path mirrors namespace.
- Type everything: parameter types, return types, typed properties. Avoid `mixed`; justify when unavoidable.
- No `new` of services in business logic — inject via the container.
- No SQL outside repositories; always `$wpdb->prepare()`; never interpolate untrusted input.
- Escape on output (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`); sanitize on input (`sanitize_*`, `wp_unslash`).
- Nonce + capability checks on every state change (admin-post, AJAX, REST writes).
- No global mutable state; constants for immutable config only.
- Prefix all globals: functions `kmd_docs_pro_`, constants `KMD_DOCS_PRO_`, hooks `kmd_docs_pro/`.
- PHPDoc required on public methods; `@param`/`@return` types must match signatures.
- No suppressed errors (`@`); handle failure explicitly.

## TypeScript / JS
- **TypeScript strict**; `noImplicitAny`, `noUncheckedIndexedAccess` on. No `any` without an inline justification comment.
- ES Modules only; no global script leakage; no jQuery.
- DOM access via typed query helpers; guard null.
- No inline event handler attributes; bind in TS with delegation where sensible.
- Public functions documented with TSDoc.
- No `console.log` in shipped code (`warn`/`error` allowed).

## SCSS / CSS
- Use design tokens (CSS custom properties / SCSS vars) — no hard-coded hex/space values.
- BEM structure per COMPONENT_LIBRARY.md's Conventions section (`kmd-<block>`,
  `kmd-<block>__<element>`, `kmd-<block>--<modifier>`, combinable as
  `kmd-<block>__<element>--<modifier>`); enforced by `.stylelintrc`'s
  `selector-class-pattern`. JS-toggled state uses the separate `is-*`/`has-*`
  convention (e.g. `is-active`, `is-open`) instead of a BEM modifier, since
  state is orthogonal to a component's own variants. Max nesting depth 3.
- Mobile-first media queries; logical properties where practical.
- Respect `prefers-reduced-motion` and `prefers-color-scheme`.

## Git & Commits
- **Conventional Commits** (enforced by commitlint): `type(scope): subject`.
- Branches: `main` (releasable), `develop` (integration), `feat/*`, `fix/*`, `chore/*`.
- Small, focused PRs; green CI required; PR template checklist completed.

## Definition of Done
Code compiles/lints/passes static analysis and tests; docs updated (ARCHITECTURE/HOOKS/REST/CHANGELOG as needed);
`AI_MEMORY.md` + `PROJECT_STATE.md` updated when architecture/status changes; Quality Gate block appended to the response.
