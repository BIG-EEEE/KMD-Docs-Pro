# SECURITY_GUIDE.md

Security is a gate, not an afterthought. This checklist is executed in M10 and re-checked before every release.

## Threat-model summary
Primary risks: unauthorized doc edits, stored XSS via doc content/blocks, SQLi in search/repositories,
CSRF on admin/REST writes, unsafe file handling in the Media Engine, privilege escalation via REST.

## Rules
- **Authentication/Authorization:** every write path checks `current_user_can()` with a specific capability
  (`edit_kmd_docs`, `manage_kmd_docs_settings`, etc.), mapped from core caps at registration.
- **CSRF:** nonces on all admin-post/AJAX; REST writes require `X-WP-Nonce`; `permission_callback` never `__return_true` for writes.
- **Input:** sanitize with the narrowest `sanitize_*` for the data type; `wp_unslash()` before sanitizing superglobals.
- **Output:** escape at the point of output; block content via `wp_kses_post` with an allowlist; attributes via `esc_attr`.
- **SQL:** only in repositories; always `$wpdb->prepare()`; never concatenate user input; validate ORDER BY against an allowlist.
- **File handling:** validate MIME + extension; use `wp_check_filetype_and_ext`; store in WP uploads; never trust client filename.
- **REST:** explicit schema, `validate_callback`/`sanitize_callback` per arg; rate-sensitive endpoints guarded.
- **Secrets:** none shipped; no hard-coded keys; no external calls by default.
- **Deserialization:** no `unserialize()` on untrusted data; prefer JSON with validation.
- **Errors:** never leak stack traces to users; log to `logs/` (gitignored) via a guarded logger.
- **Dependencies:** minimal; audited; `composer audit` / `npm audit` in CI advisory.

## Disclosure
Security reports go through a private channel (see `.github/ISSUE_TEMPLATE/config.yml`), not public issues.
Coordinated disclosure; fix + advisory + patched release.

## Pre-release security checklist
- [ ] All REST write routes capability + nonce checked.
- [ ] No unescaped output (PHPCS `WordPress.Security.EscapeOutput` clean).
- [ ] No unsanitized input (PHPCS `WordPress.Security.ValidatedSanitizedInput` clean).
- [ ] No dynamic SQL without `prepare()`.
- [ ] Uninstall respects "keep data" setting; no accidental data loss.
- [ ] Media uploads type-validated.
- [ ] No debug output at `WP_DEBUG`.
