# KNOWN_LIMITATIONS.md

Honest, living list of constraints and deferred scope. Update as decisions are made.

## Current (end of M2)
- **Quick Edit fields render but are not pre-filled by JavaScript.** `Admin\DocumentColumns` renders the Quick
  Edit box's icon/featured/difficulty inputs and `Admin\DocumentMetaBox::save()` persists whatever is submitted,
  but nothing yet copies a row's current values into those fields when Quick Edit opens (that wiring needs the
  M6 admin JS bundle, which doesn't exist until `npm run build` has something to compile). Editing via the full
  screen's "Documentation Details" meta box is unaffected and fully pre-filled.
- **Search indexing is not implemented.** The `kmd_docs_search_index` table exists (M2, per ROADMAP.md's M2
  acceptance criteria) but nothing writes to or reads from it yet — that is the Search Engine, M4.
- **Version restore/diff is not implemented.** `Services\VersionManager` can snapshot a document's current
  state and list its snapshots, but restoring one or viewing a diff is the full Version Engine, M7.
- **Pre-existing M1 lint/analysis findings**, surfaced when `composer install` and the real `phpcs`/`phpstan`
  toolchain were run for the first time during M2 (M1's build sandbox had no Packagist access): a handful of
  `WordPress.Security.EscapeOutput` false positives on exception-message construction in `Core\Container`, and
  several PHPStan level-8 findings in `Core\Container`, `Core\ErrorHandler`, `Core\Hooks`,
  `Core\Lifecycle\Deactivator`, `Core\Providers\CoreProvider`/`LoggingProvider`, and
  `Support\Filesystem`/`Support\Sanitizer`. None of these are regressions introduced by M2's own code (which is
  clean under both tools); see PROJECT_STATE.md "Known follow-ups" for the full list and triage plan.

## Planned product limitations (v1)
- **Search** is a custom lightweight inverted index, not a full search engine — great for typical doc sets
  (thousands of docs), not tuned for very large corpora or fuzzy multilingual stemming. Pluggable via hooks.
- **Versioning** snapshots content/meta, not media binaries; restoring a version restores text + meta, not re-uploads.
- **No translation management UI** — relies on standard WP i18n + third-party translation plugins.
- **No multisite-network admin UI** in v1 (works per-site; network features deferred).
- **Dark mode** themes plugin UI via tokens; it cannot restyle an arbitrary host theme's chrome outside the docs area.
- **Import/export** covers settings (JSON), not full content migration in v1.

## Technical constraints
- Requires PHP 8.2+ and WP 6.4+; older environments are unsupported (graceful admin notice, no fatal).
- `vendor/` must be present in the shipped artifact (handled by build; not required in the repo).

## Deferred / future
See ROADMAP "future modules" and AI_MEMORY §9. Candidates: analytics, AI search, translation UI, network admin.
