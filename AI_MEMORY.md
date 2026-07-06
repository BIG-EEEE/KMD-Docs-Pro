# AI Memory

> Durable engineering memory for AI agents working on KMD Docs Pro. Read this
> first. It records decisions, invariants, and the current shape of the code so a
> new session does not re-derive or contradict prior work.
> **Last updated:** 2026-07-09 (end of M11.6b — archive search modal + mobile header overflow fixes).

## Hard rules (never violate)

1. Strict types in every PHP file (`declare(strict_types=1);`).
2. No placeholder code, no `TODO`, no stubbed method bodies. Ship complete units
   or don't add them.
3. No duplicated logic — one responsibility, one home (DRY/SOLID/KISS).
4. WPCS + PSR-12. Everything namespaced under `KMD\DocsPro\`. Prefix all globals.
5. Dependency injection only. The container is the sole global surface, reachable
   from edge/template code via `kmd_docs_pro_container()`; business logic uses
   constructor injection.
6. Nothing runs in the bootstrap except guards, constants, autoload, and handoff.
7. Sanitize on input, escape on output, capability + nonce checks on every state
   change.

## Architecture invariants

- **Two-phase boot.** Providers implement `register(Container)` (bindings only,
  no side effects) then `boot(Container)` (hooks/side effects). All providers
  register before any boots, so cross-provider resolution in `boot()` is safe.
- **Boot timing.** Bootstrap calls `Plugin::run()` immediately (registers
  activation/deactivation hooks, schedules boot). `Plugin::boot()` runs on
  `plugins_loaded` priority 5 and is idempotent.
- **Container built once.** `Plugin::container()` builds the container and runs
  the register phase. Lifecycle callbacks (activate/uninstall) use it WITHOUT
  booting, so they never attach runtime hooks.
- **Constants are the source of truth** for version/paths, defined in the
  bootstrap: `KMD_DOCS_PRO_VERSION` (`0.9.0`), `KMD_DOCS_PRO_DB_VERSION` (`3`),
  `KMD_DOCS_PRO_MIN_PHP` (`8.2`), `KMD_DOCS_PRO_MIN_WP` (`6.4`),
  `KMD_DOCS_PRO_FILE|DIR|URL|BASENAME`. Providers read these directly.

## Key decisions

- **[D-010] PSR-4 subdirectories are PascalCase.** `inc/Core`, `inc/Services`,
  `inc/Support`, `inc/Security`, `inc/Database`, `inc/Exceptions`,
  `inc/Interfaces`, `inc/Helpers`. This is REQUIRED for PSR-4 autoloading on
  case-sensitive filesystems (Linux production). Earlier lowercase paths in
  PLUGIN_STRUCTURE.md were illustrative only — the PascalCase layout is
  authoritative.
- **[D-011] Namespaces `Support` and `Security` added.** Minor extension of the
  namespace map for cross-cutting helpers (`Support`: Paths, Urls, Sanitizer,
  Request, Response, Filesystem) and security primitives (`Security`:
  Capabilities, Nonces). Reflected in ARCHITECTURE.md.
- **[D-012] DRY consolidations** (avoid parallel/placeholder subsystems):
  - The event bus IS WordPress actions/filters. `Core\Hooks` wraps them; there is
    no separate event dispatcher.
    - Permissions == capability checks. Folded into `Security\Capabilities`; there
    is no separate permissions manager.
  - One `Core\ErrorHandler` covers error + exception handling.
  - The "asset helper" IS `Services\AssetService` (manifest reader + enqueue).
- **[D-013] Provider set = 8** (Logging, Core, Settings, Asset, Frontend, Admin,
  REST, Health). The milestone's "Admin/Frontend" providers are real and own
  enqueue POLICY for their context; `AssetService` owns the MECHANISM. Their
  enqueue paths are complete but dormant until bundles exist (not stubs).
  "Compatibility" is handled by the bootstrap guard + `Core\Requirements` + the
  `requirements` health check. The provider system itself is the "future
  modules" seam.
- **[D-014] Uninstall via `uninstall.php`** (not `register_uninstall_hook`). The
  bootstrap skips `Plugin::run()` when `WP_UNINSTALL_PLUGIN` is defined, so
  `uninstall.php` reuses the same constants + autoloader cleanly, then calls
  `Plugin::uninstall()`. Teardown only deletes data when
  `settings.delete_data_on_uninstall` is true.
- **[D-015] Migrator ships in M1** (foundation) with zero migrations. First
  concrete migration + table creation lands in M2 and bumps
  `KMD_DOCS_PRO_DB_VERSION` to `1`. (Superseded in scope by D-018/D-019 below:
  M2 shipped two migrations and `KMD_DOCS_PRO_DB_VERSION` is `2`, since both
  custom tables in DATABASE.md were created together.)

- **[D-016] Namespaces added in M2**: `Models`, `Repositories`, `Rest`,
  `Admin` — all PascalCase per D-010. `Models` are immutable value objects
  (private properties + getters, a `to_array()`), never touch persistence.
  `Repositories` own all reads/writes for one storage unit (a post type, a
  taxonomy, or a custom table). `Rest` holds `WP_REST_Controller` subclasses
  plus a shared `AbstractController` base (see D-021). `Admin` holds
  list-screen/meta-box hook classes, the first real consumers of the
  `Core\Contracts\Bootable` interface.
- **[D-017] Ordering has one source of truth: the native `menu_order`
  column.** DATABASE.md's early draft mentioned a `_kmd_order` post-meta
  field; M2 does not implement it. `kmd_doc` is hierarchical with
  `page-attributes` support, so `post_parent` + `menu_order` (both native WP
  columns, already exposed via core's Page Attributes box) are hierarchy and
  sort order. Do not add a competing `_kmd_order` meta key — DATABASE.md has
  been updated to match.
- **[D-018] `DatabaseProvider` boots before `CoreProvider`.** Service-provider
  *registration* order never matters (all providers register before any
  boots), but *boot* order does: `DatabaseProvider::boot()` registers the
  concrete migrations (`M0001_CreateVersionsTable`,
  `M0002_CreateSearchIndexTable`) with the `Migrator`, and this must happen
  before `CoreProvider::boot()` triggers
  `Upgrader::maybe_upgrade() → Migrator::migrate()`. `Plugin::PROVIDERS` is
  ordered `Logging, Database, Core, Documentation, Settings, Asset, Frontend,
  Admin, Rest, Health`. If a future provider also registers migrations, it
  must go before `CoreProvider` too.
- **[D-019] Both custom tables are created in M2**, not just the versions
  table. ROADMAP.md's M2 acceptance criteria explicitly requires both
  `wp_kmd_docs_search_index` and `wp_kmd_docs_versions` to exist after
  activation, even though the search *indexer* is M4 scope. The
  `kmd_docs_search_index.field` column is `VARCHAR(10)` rather than the
  `ENUM('title','heading','body')` in an earlier DATABASE.md draft —
  `dbDelta()` has known problems reliably detecting `ENUM` column changes on
  re-runs, so DATABASE.md now specifies `VARCHAR(10)`.
- **[D-020] One capability gates both documentation taxonomies.**
  `kmd_doc_category` and `kmd_doc_tag` both use
  `manage_kmd_docs_categories` for `manage_terms`/`edit_terms`/`delete_terms`
  (and the existing `edit_kmd_docs` for `assign_terms`) rather than defining
  a parallel tag-management capability — there is no product requirement for
  managing tags separately from categories.
- **[D-021] The `kmd_docs_pro/rest/permission/{route}` filter (documented
  since M1's HOOKS_REFERENCE.md but never wired to anything) is now live**,
  via `Rest\AbstractController::check_permission()`. Both `DocumentController`
  and `CategoryController` extend it and run every permission check's boolean
  result through the filter before returning. Route keys are
  `{resource}.{action}`, e.g. `documents.create`, `categories.delete`.
- **[D-022] `DocumentMetaBox::save()` is the only writer for admin-submitted
  metadata, and it never calls `wp_update_post()`.** It hooks
  `save_post_kmd_doc`, so calling anything that re-triggers `wp_update_post()`
  (including `DocumentService::update()`) would recurse back into the same
  hook. Instead it calls `DocumentService::save_meta_from_admin()`, which
  sanitizes through the same private `sanitize_common()` used by
  create/update but persists only via
  `DocumentRepository::save_meta()` (a thin wrapper around the existing
  private `sync_meta()`, made public for this one purpose). `DocumentColumns`'
  Quick Edit box shares field names with the meta box so the one save handler
  covers both surfaces — WordPress's inline-edit AJAX handler updates the
  post and fires the same `save_post_kmd_doc` hook as a full save.

- **[D-023] Milestone M2.5 — Foundation Stabilization.** After M2, `composer
  install` was run for real for the first time (M1's sandbox had no
  Packagist access), which surfaced two categories of problems, both now
  fixed:
  - **`composer lint`/`composer analyse` were silently broken.**
    `.phpcs.xml`'s `<file>` list and `.phpstan.neon`'s `paths` list both
    referenced `admin/`, `frontend/`, `blocks/` — directories that don't
    exist until M3/M5/M6 — and both tools fail outright (not just warn) on a
    nonexistent path/file entry. Both configs now list only `inc` and
    `kmd-docs-pro.php`; re-add the other three paths as each directory is
    created.
  - **13 real PHPStan level-8 findings + a dozen PHPCS `ExceptionNotEscaped`
    false positives in M1 code**, never checked before for the same reason.
    All fixed in M1 files with no behavior change:
    - `Core\Container`: every `throw new *Exception( sprintf(...) )` site
      collapsed to a single line with an inline
      `phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped`
      (these are internal, developer-facing messages only ever logged via
      `Core\ErrorHandler`, never echoed to a browser — WPCS's sniff can't
      tell the difference and flags all `sprintf()` args inside a `throw` as
      if they might be). The standalone-comment-on-preceding-line form of
      `phpcs:ignore` only suppresses errors reported on the *comment's own
      line*, not a wrapped multi-line statement below it — collapse to one
      line, don't rely on a leading comment for a multi-line `throw`.
      `build()`'s `new ReflectionClass( $concrete )` is `@phpstan-ignore-next-line`
      rather than typed `class-string`, because typing it that way made
      PHPStan mark the surrounding try/catch "dead code" (a `class-string` is
      asserted to always be a real class, so the defensive catch looked
      unreachable) — the catch is real defense for callers that can't prove
      `class-string` statically, so keep `string` and the ignore.
    - `Core\ErrorHandler`: `error_get_last()`'s stub return shape guarantees
      `type`/`message`/`file`/`line` always exist when non-null, so the `??`
      fallbacks on those three keys were dead and removed (the `'' === $file`
      *value* check stayed — that's a real check, not a null-coalesce).
    - `Core\Hooks::dispatch()`/`filter()`: `@param non-empty-string $hook` —
      `do_action()`/`apply_filters()` require it; every real call site passes
      a literal.
    - `Core\Lifecycle\Deactivator`: `SCHEDULED_HOOKS` is intentionally empty
      until a future milestone schedules a cron job; the `foreach` is
      `@phpstan-ignore-next-line foreach.emptyArray`, not deleted — it's the
      ready-made teardown for whenever that happens.
    - `Core\Providers\CoreProvider`/`LoggingProvider` ("Constant ... not
      found"): PHPStan can't see `define()`s in `kmd-docs-pro.php` because
      that file can't be a `bootstrapFiles` entry (it `exit`s without
      `ABSPATH`). New `phpstan-bootstrap.php` at the repo root re-declares
      the same 8 `KMD_DOCS_PRO_*` constants for static analysis only, wired
      via `.phpstan.neon`'s `bootstrapFiles`. **Keep it in sync** with the
      `define()` calls in `kmd-docs-pro.php`.
    - `Support\Filesystem::wp_filesystem()`: return type changed from
      `?object` to `?\WP_Filesystem_Base` (fixes "undefined method
      `get_contents()`" at the call site); the second `instanceof
      WP_Filesystem_Base` check (after calling `WP_Filesystem()`) is
      `@phpstan-ignore-next-line instanceof.alwaysFalse` because
      `WP_Filesystem()`'s side effect of setting the global is invisible to
      PHPStan, which otherwise assumes the global is still whatever the
      first `instanceof` check (falsely) narrowed it to.
    - `Support\Sanitizer::bool()`: `rest_sanitize_boolean()`'s stub has an
      unresolvable template type when called with `mixed` — a stub
      precision gap (the real function accepts any scalar), fixed with
      `@phpstan-ignore-next-line argument.templateType`.
  - `.phpstan.neon` also gained a project-wide `reportUnmatchedIgnoredErrors:
    false` because the pre-existing `missingType.generics` ignore matches
    nothing in this codebase at the currently-installed stub/PHPStan
    versions, and an unmatched ignore is itself a hard error by default. This
    trades a little strictness for not breaking the build on stub-version
    drift; reintroduce per-rule matching if PHPStan's config schema adds a
    documented way to do this per ignore entry (the naive
    `reportUnmatchedIgnoredErrors: false` *inside* an `ignoreErrors` item is
    **not** valid in PHPStan 1.12's schema — it must be global).

- **[D-024] Milestone M3 — Premium Reader Frontend.** Key calls made while
  turning the M2 data layer into a real reader experience:
  - **Content components are shortcodes, not Gutenberg blocks.** ROADMAP.md
    places the Blocks/Editor milestone at M5; M3 needed a working authoring
    surface for callouts/tabs/cards/etc. *now*, on the classic editor, without
    building throwaway block scaffolding that M5 would replace wholesale.
    `Services\ShortcodeService` registers 21 tags; each delegates to an
    overridable `templates/partials/components/*.php` partial, so M5's
    blocks can render through the exact same partials rather than
    duplicating markup. The one residual limitation — `wpautop()` inserting
    `<p>`/`<br>` into `[kmd_code]` content — is handled by
    `ShortcodeService::unwrap_code()` and documented in
    KNOWN_LIMITATIONS.md; it disappears entirely once M5's Gutenberg code
    block bypasses `wpautop()` altogether.
  - **Rendering takes over via `template_redirect` + `exit`, not
    `template_include`.** ARCHITECTURE.md §8-9 originally implied a
    `template_include` filter returning a plugin template file for WordPress
    to load normally (which would still run through the active theme's
    `get_header()`/`get_footer()`). The brief was explicit that a documentation
    reader should not look like a themed WordPress page at all — "when
    someone opens the documentation they should forget they are on a
    WordPress website." `Core\Providers\RenderingProvider` instead hooks
    `template_redirect`, and for a `kmd_doc` singular/archive request, echoes
    a complete self-contained `<!DOCTYPE html>` document and calls `exit`,
    short-circuiting the rest of WordPress's template hierarchy entirely.
    `wp_head()`/`wp_body_open()`/`wp_footer()` are still called at the
    correct points inside that document so plugins that hook them (analytics,
    SEO meta, admin bar) keep working — only the *theme's* header/footer
    chrome is bypassed, not core's own action contract.
  - **One `templates/` directory at the plugin root, not the
    `frontend/views` + `frontend/partials` split an earlier draft sketched.**
    `Core\TemplateLoader` resolves `templates/{name}.php` with theme-override
    support at `get_stylesheet_directory()/kmd-docs-pro/{name}.php` — a
    single, flat, well-known override path is simpler for theme authors than
    two parallel directories, and nothing in M1-M2 already depended on the
    two-directory split (it was directory-tree documentation only, never
    implemented code). ARCHITECTURE.md §9 is updated to match; a `templates`
    entry was added to both `.phpcs.xml` and `.phpstan.neon` (the first of
    the M2.5-reserved `admin`/`frontend`/`blocks` paths to actually exist).
  - **Heading anchors + Table of Contents share one `DOMDocument` pass**
    (`Services\HeadingProcessor`) rather than two separate regex/string
    passes over the same content, so a document's headings are walked
    exactly once per render regardless of how many features consume the
    result.
  - **Prism.js, self-hosted via the Vite/npm bundle, is the one new
    frontend dependency this milestone** (`package.json` `dependencies`, not
    `devDependencies` — it ships in the built bundle). WordPress core has no
    syntax-highlighting capability of its own and DEPENDENCIES.md's policy
    is "prefer core APIs, justify anything else" — highlighting is
    explicitly in the M3 brief's component list and there is no core API to
    lean on. See DEPENDENCIES.md.
  - **`RenderingProvider` boots between `DocumentationProvider` and
    `SettingsProvider`** in `Core\Plugin::PROVIDERS` — it must run before
    `SettingsProvider` because it extends the `kmd_docs_pro/settings/defaults`
    and `/settings/schema` filters with a new `brand_color` key, and that
    extension has to be in place before `SettingsProvider::boot()` seeds/
    registers the settings option. This is the same "boot order matters for
    filter-extension timing" pattern as D-018, applied to a filter instead of
    the `Migrator`.
  - **PHPStan/PHPCS gotchas fixed in M3 code, for reference by future
    template/DOM work:**
    - Native `DOMElement`/`DOMNode` properties (`$textContent`, `$nodeName`,
      `$childNodes`, `$ownerDocument`) trip
      `WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase`
      even though they can't be renamed (they're PHP's own DOM API) — a
      targeted trailing `phpcs:ignore` comment on each usage is correct;
      there is no project-wide fix for this since the sniff has no way to
      exempt a specific class's properties.
    - PHPStan's flow analysis treats `continue;` inside alternative-syntax
      (`if: ... endif:`) control structures nested in a `foreach:` loop as
      possibly-unreachable in some template contexts — prefer filtering an
      array with `array_filter()`/`array_values()` *before* the loop over
      `continue`-ing inside it (see `templates/partials/topbar.php`).
    - `phpstan-wordpress` reads an `@param list<array{...}> $x` docblock
      immediately above an `apply_filters()` call and types the filter's
      return value accordingly, which then makes a defensive `isset()` check
      against that same shape look statically redundant
      (`isset.offset` — "offset always exists and is not nullable"). The
      docblock documents the filter's *contract* for callback authors, not a
      runtime guarantee for a filter no code here controls; keep the
      defensive check and add a scoped `@phpstan-ignore-next-line isset.offset`
      immediately above it, with a comment explaining why — don't remove
      either the docblock or the check.

- **[D-025] Milestone M4 — Intelligent Search Engine + Demo Content
  Importer.** Key calls made while turning the M2 `kmd_docs_search_index`
  schema and the M3 UI-only search modal into a working engine, plus a demo
  content generator to exercise it:
  - **Write/read split, mirroring the Documents pattern.**
    `Services\SearchIndexer` owns writing the inverted index (tokenize →
    weight → `SearchIndexRepository::replace_document()`);
    `Services\SearchService` only ever reads it. This is the exact same
    division of labor as `DocumentService`/`DocumentRepository` — one class
    per storage unit's writes, a separate class for reads/business logic —
    applied to the search table instead of the `kmd_doc` post type.
  - **One row per `(doc_id, term, field)`, not one row per document.** A
    multi-term query becomes a single `WHERE term IN (...) GROUP BY doc_id,
    SUM(weight)` query against an indexed column, never a `LIKE '%term%'`
    scan — directly satisfying the explicit brief requirement "avoid relying
    on `WP_Query` LIKE searches". `SearchIndexer::FIELD_WEIGHTS` is the single
    source of truth for ranking (title=10 > alias=9 > heading=7 > keyword=6 >
    excerpt=4 > category/tag=3 > slug=2 > body=1); `SearchService` never
    re-implements weighting, it only sums what's already stored.
  - **Query terms are normalized with the exact same tokenizer that built the
    index** (`SearchIndexer::extract_terms()`, called by both
    `SearchIndexer::build_rows()` internally and `SearchService` externally)
    — a second, hand-rolled query-side normalizer would risk drifting out of
    sync with the index-side one and silently missing matches.
  - **Two new document meta fields, `_kmd_keywords`/`_kmd_aliases`**
    (`Database\Schema::META_KEYWORDS`/`META_ALIASES`), added to `Document`,
    `DocumentRepository`, `DocumentService::sanitize_common()`,
    `DocumentController`'s schema, and `DocumentMetaBox` — plain
    comma-separated free text an editor can use to widen recall beyond
    what's literally in the title/body (e.g. "SSO" as an alias of "Single
    Sign-On"), indexed at high weight but never displayed in the reader UI.
    This follows the exact same "extend Document, don't create a parallel
    metadata system" pattern every other M2 meta field used.
  - **"Foundation for fuzzy matching, typo tolerance, partial matching"
    (ROADMAP.md M4) is implemented as prefix expansion, not true
    edit-distance fuzzy matching.** When an exact-term search returns fewer
    hits than requested, `SearchService::execute()` additionally queries
    `SearchIndexRepository::terms_starting_with()` (a `LIKE 'prefix%'`
    left-anchored, index-friendly range scan — unlike a leading-wildcard scan)
    for each query term and merges in those results without displacing
    already-scored exact matches. A real Levenshtein/trigram fuzzy matcher is
    explicitly out of scope for this milestone (see KNOWN_LIMITATIONS.md) —
    the brief asked for a "foundation," not a complete implementation.
  - **Reindexing is synchronous, batched via `WP_Query`, not a background
    job.** `SearchIndexer::reindex_all()` truncates the table and re-walks
    every non-trashed `kmd_doc` in pages of 100. This is the right tradeoff
    at the scale this plugin targets today (hundreds of documents, including
    the M4 demo importer's ~130) — a WP-Cron/Action Scheduler batched job is
    the correct design once a site approaches 10k+ documents, tracked as a
    known follow-up rather than solved speculatively now (YAGNI).
  - **`/search` and `/search/suggestions` have no capability check beyond the
    shared permission filter.** `SearchService` already excludes anything
    the requester shouldn't see (published-and-not-hidden, or
    `edit_kmd_docs` — identical to `DocumentController`'s own visibility
    rule) before a hit is ever constructed, so there is nothing left for a
    route-level `permission_callback` to additionally restrict; requiring a
    capability there would just be redundant, not more secure.
    `/search/reindex` and `/search/status` ARE capability-gated
    (`manage_kmd_docs_settings`) since they're administrative, matching
    REST_API.md's original M4 sketch.
  - **Demo content is generated through the same sanitized service layer as
    every other write path** (`CategoryService::create()`/
    `DocumentService::create()`), never a repository directly — so demo
    documents get the exact same slug generation, sanitization, and
    `kmd_docs_pro/document/saved` hook firing as a real editor-authored
    document, and nothing about the demo importer needs a parallel code
    path. `DemoContentGenerator::generate()` calls
    `SearchIndexer::reindex_all()` itself at the end, satisfying the brief's
    "search must work immediately without manual steps" requirement without
    the caller (`Admin\DemoContentTool`) needing to know indexing exists.
  - **The demo content tool is a classic `admin-post.php` form, not
    AJAX/REST.** It's a one-shot, infrequent, local-testing-only action —
    the extra complexity of a REST round trip or admin JS bundle (which
    doesn't exist until M6 anyway) buys nothing here. Result is reported via
    a short-lived transient + redirect (the standard WordPress admin-notice
    pattern), not a live progress bar.
  - **Demo category creation is idempotent by name**
    (`DemoContentGenerator::find_or_create_category()`) so running the
    generator twice extends the existing tree instead of erroring on a
    duplicate-term conflict or creating visually-duplicate categories.
  - **`sidebar.ts`'s focus-trap implementation was extracted into
    `dom.ts`'s new `trapFocus()` export**, shared by both the mobile sidebar
    drawer and the new search-modal keyboard handling — the M3 sidebar
    already had one, and duplicating it into `search.ts` would have
    violated the "no duplicated logic" hard rule.
  - **PHPCS/PHPStan gotchas found this milestone:**
    - `WordPress.DB.PreparedSQL.NotPrepared` is reported on whichever line
      *uses* an intermediate variable holding the result of
      `$wpdb->prepare()` — not necessarily the `prepare()` call itself — when
      the SQL string was itself built in a separate `$sql = "..."` variable
      first (needed here to conditionally append an `AND field IN (...)`
      clause). Both the `prepare()` call line and every line consuming its
      result needed their own trailing `phpcs:ignore` comment; a single
      ignore on one line was not sufficient. See
      `SearchIndexRepository::score_documents()`.
    - `WP_Query::$posts` is stubbed as `list<int|WP_Post>` (its shape
      depends on the runtime `fields` query arg), so iterating it and
      accessing `->ID` needs an explicit `instanceof WP_Post` guard even
      when the query never sets `fields` and therefore always returns full
      post objects — PHPStan can't see that runtime guarantee. See
      `SearchIndexer::reindex_all()`.
    - A REST controller method that does NOT override an actual
      `WP_REST_Controller` parent method (e.g. a custom `permission_callback`
      name like `get_search_permissions_check`, as opposed to overriding the
      inherited `get_items_permissions_check`) needs an explicit `: bool`
      (or whatever) return type — PHPStan's `missingType.return` only stays
      silent when a method's return type can be inferred from a stub-typed
      parent it overrides. `DocumentController`'s permission-check methods
      escape this because they genuinely override
      `WP_REST_Controller`'s own methods; a controller's custom-named routes
      do not get that inference for free.

- **[D-026] Milestone M5 — Premium Gutenberg Experience & Native
  Documentation Blocks.** Key calls made building a reusable block framework
  and 12 native blocks on top of the M3 shortcode-rendered content
  components:
  - **Scope: 12 of 20 blocks, built to full production quality, not 20
    superficially.** The brief itself asked for this tradeoff ("quality over
    quantity... implement fewer blocks exceptionally well"). The 12 chosen
    cover every architectural pattern the framework needs to prove out: a
    static leaf block (Badge, Divider), `RichText`/`PlainText` inline
    editing (Callout's title, Code's textarea), `InnerBlocks` parent/child
    composition with restricted nesting (Accordion/Accordion Item,
    Tabs/Tab), unrestricted-but-composable `InnerBlocks` (Card, Card Grid,
    Code Group, API Endpoint), and reuse of the M3 Prism syntax
    highlighting (Code Block). Steps, Timeline, Keyboard Shortcut, Download
    Card, File Attachment, Button, Link Preview, Responsive Table, Video
    Embed, and Image Gallery remain shortcode-only, tracked in
    KNOWN_LIMITATIONS.md — the framework makes each a three-step addition
    whenever picked up.
  - **Every block is dynamic (no stored `save()` markup) and renders through
    the exact same `templates/partials/components/*.php` partial its
    shortcode equivalent already uses.** `register_block_type()` is called
    with `render_callback` only. This is the single decision that makes the
    "don't regress the M3 reader frontend" requirement trivially true: a
    block is just a second `post_content` syntax that produces the same PHP
    output, not a parallel rendering path that could drift out of sync.
  - **`Blocks\Contracts\Block` + `AbstractBlock`** reduce "add a block" to
    three steps: a `blocks/{slug}/block.json`, a `{Name}Block extends
    AbstractBlock` class (only `render()` and a `protected const SLUG` are
    block-specific — `name()`/`metadata_path()` are inherited), and one line
    in `BlocksProvider::BLOCKS`. `BlockRegistry`/`PatternRegistry` hold
    "what's registered" as plain domain objects, mirroring the
    `Database\Migrator` split of "what exists" vs. "when it runs"
    (`BlocksProvider`).
  - **`block.json`'s `"parent"` field vs. `useInnerBlocksProps()`'s
    `allowedBlocks` option solve two different restriction problems.**
    `"parent"` (used only on Accordion Item and Tab) restricts a block's
    *global* insertability — it only ever makes sense nested inside its
    specific container. `allowedBlocks` (JS-side, passed to the *parent*
    block's `useInnerBlocksProps()` call) restricts what a specific
    InnerBlocks *area* accepts, without restricting the child block's own
    global insertability. Card and Code deliberately have neither kind of
    restriction — both are meaningful standalone as well as nested inside
    Card Grid / Code Group.
  - **The Code block's `code` attribute is never sanitized with
    `sanitize_text_field()`/`sanitize_textarea_field()`.** Both strip HTML
    tags, which would corrupt real code samples containing `<`/`>`. It's
    stored and passed through as-is, escaped only at output
    (`esc_html()`) — exactly matching the shortcode path's existing
    `ShortcodeService::unwrap_code()` behavior. A block attribute is
    editor-authored content behind `edit_post`, not untrusted user input, so
    this is the correct trust boundary, not a gap.
  - **`@wordpress/*` packages are externalized against WordPress core's own
    `window.wp.*` runtime globals, never bundled.** `vite.config.js`'s
    `wordpressExternals()` Rollup plugin intercepts each bare `@wordpress/*`
    specifier and returns a virtual module reading the matching global
    property. **Must be registered with `enforce: 'pre'`** — without it,
    Vite's own built-in resolver wins the resolution race first and bundles
    the real ~10,000-module packages (confirmed empirically: dropping
    `enforce: 'pre'` produced a 1.7MB `editor.js`; adding it back produced
    8.39KB). `BlocksProvider::register_assets()` declares the matching
    `wp-*` handles as the editor bundle's script dependencies so WordPress
    enqueues the real packages first.
  - **Two `@wordpress/*` packages ship no bundled TypeScript types**
    (`@wordpress/blocks`, `@wordpress/block-editor`, verified by inspecting
    their `package.json`s directly — no `types`/`.d.ts` field). Fixed with a
    self-authored, usage-scoped ambient declaration file
    (`assets/ts/editor/shared/wordpress-shims.d.ts`) rather than an
    unverified `@types/wordpress__*` package. **A `.d.ts` file must contain
    NO top-level `import`/`export` statement**, or its `declare module '...'`
    blocks stop being recognized as fresh ambient declarations and TS7016
    ("could not find a declaration file") comes back — use inline
    `import('module').Type` references instead of a top-level type import.
  - **No JSX/TSX — every block's `edit()`/`save()` is written with
    `@wordpress/element`'s `createElement()` directly.** Avoids adding a JSX
    toolchain to a Vite setup that isn't `@wordpress/scripts`-based.
    `createElement` is literally React's own `createElement` re-exported
    (confirmed by reading `@wordpress/element`'s own type declarations), so
    `edit()`/`save()` functions must return `ReactNode`, not `unknown`.
  - **`Blocks\BlockCommentBuilder`** (self-closing/paired block-comment
    serialization, i.e. producing `<!-- wp:name {attrs} -->content<!--
    /wp:name -->`) is shared by `Services\ShortcodeMigrator` (shortcode →
    block conversion) and `Blocks\DocumentationPatterns` (patterns built
    from scratch) — extracted rather than duplicated a third time (hard
    rule #3).
  - **The migration tool is opt-in, one-directional, and per document.** A
    row action on the Documents list, not an automatic bulk conversion or a
    block→shortcode reverse path — existing shortcode content keeps working
    unchanged unless an editor explicitly requests conversion for that one
    document. `ShortcodeMigrator::TAG_MAP` (11 tags) is the single source of
    truth for what's convertible; an unlisted tag (e.g. `kmd_steps`) is
    never even matched by the conversion regex (`get_shortcode_regex()` is
    scoped to exactly `TAG_MAP`'s keys), so it round-trips untouched with no
    special-casing needed.
  - **The 8 documentation patterns are built entirely from the 12 new blocks
    plus WordPress core blocks** (heading, paragraph, list, list-item,
    table) — no bespoke pattern-only markup. `DocumentationPatterns`'s
    private `heading()`/`paragraph()`/`list_block()`/`table()` helpers
    reproduce core blocks' own save-time HTML shape (e.g. `core/list`'s
    `<ul class="wp-block-list">` wrapping its `core/list-item` children's
    block comments) closely enough for the block parser, which only tracks
    comment boundaries, not HTML tag balance, so exact core-markup fidelity
    beyond that isn't required.
  - **PHPCS/PHPStan/tooling gotchas found this milestone:**
    - `scss/comment-no-empty` (stylelint) still flags a bare `//` separator
      comment line on its own — same class of gotcha as M3/D-024; merge
      adjacent comment lines into one continuous paragraph instead.
    - ESLint's `import/order` sorts `@wordpress/block-editor` before
      `@wordpress/blocks` alphabetically and disallows blank lines within an
      import group — `npm run lint:js:fix` auto-fixes both.
    - `@typescript-eslint/no-unused-vars` flags underscore-prefixed unused
      parameters (e.g. `_props` in an attribute-less block's `edit()`) unless
      `argsIgnorePattern: "^_"` is explicitly configured — it wasn't set
      before this milestone, so add it once any code intentionally uses the
      `_name` convention for an unused parameter.
    - PHPStan's default memory limit is no longer sufficient for a clean
      project-wide run now that `inc/Blocks` adds 12 more classes —
      `composer.json`'s `analyse` script now passes `--memory-limit=1G`.

- **[D-027] Milestone M6 — Premium Admin Experience & Settings Engine.** Key
  calls made building a reusable Settings Engine and a full "KMD Docs Pro"
  top-level admin experience (Dashboard, Settings, Tools, System Health):
  - **A `SettingsSection` is a pure field-schema declaration — no bespoke
    sanitize/render code per section.** Each of the 12 built-in sections
    (`inc/Admin/Settings/Sections/`) returns a declarative
    `array<string, array{type, label, description?, default, choices?,
    min?, max?}>` from `fields()`; `Services\SettingsService` derives the
    full schema, defaults, and sanitizer generically from every registered
    section by iterating that shape once. Adding a setting anywhere in the
    plugin is a two-step change (declare the field, read
    `SettingsService::get()` wherever it's needed) — never a new admin-page
    template, mirroring the M5 block framework's "declare, don't hand-roll"
    philosophy.
  - **One `<form>`, not one form per tab.** All 12 sections' fields render
    into the DOM at once (`Admin\SettingsPage`); JavaScript
    (`assets/ts/admin/settings-tabs.ts`) only toggles which panel is
    visible. This is why `SettingsService::sanitize()` can treat a `bool`
    field's absence from the submitted payload as a real "unchecked" rather
    than "a different tab was active" — every field is always present in
    the POST body, checkbox semantics included, matching the same
    long-standing pattern WordPress's own Settings API relies on for
    `options.php` submissions.
  - **Discovered and fixed a genuine circular-dependency risk**: `Admin\
    ImportExportTool` needs `SettingsService` (to export/import the full
    settings blob); `SettingsService` needs `SettingsRegistry`;
    `SettingsRegistry` must eagerly build all 12 registered sections,
    including `ImportExportSection`. Constructor-injecting
    `ImportExportTool` directly into `ImportExportSection` would have made
    building the registry depend on the tool depending on the registry — a
    cycle the container's own guard would reject at resolution time. Fixed
    by having `ImportExportSection` accept the `Container` itself and
    resolve `ImportExportTool` lazily inside `custom_html()` (called only
    after the registry has already finished building and been cached as a
    singleton) rather than at construction time. Verified two ways since no
    WordPress runtime exists in this sandbox to actually instantiate the
    container: a Reflection-based standalone script walked every
    constructor in the affected dependency graph and confirmed no cycle
    exists, and a second functional harness exercised the real
    `SettingsRegistry`/`SettingsService` classes end-to-end. The same
    reasoning applies to `Services\HierarchyManager` (needed by
    `DocumentService`, needed by `ImportExportTool`) and
    `Services\DocumentService` itself, both of which read their one needed
    setting (`hierarchy_cache_enabled`, `documents_per_page`/
    `reading_speed_wpm`) directly via `Services\Options` — a dependency-free
    leaf — rather than the full `SettingsService`, exactly the pattern
    `ThemeService::brand_color()` already established in M3 for the same
    reason (reading one flag shouldn't require pulling in an entire engine).
  - **`brand_color` now belongs to `Admin\Settings\Sections\BrandingSection`**,
    not `Core\Providers\RenderingProvider`'s inline
    `kmd_docs_pro/settings/defaults`/`/schema` filter extension from M3 —
    that extension was removed. The stored option key and consumer
    (`ThemeService::brand_color()`) are unchanged, so this is a pure
    ownership move, not a behavior change.
  - **Branding/Appearance settings reuse `ThemeService::tokens()`** (the
    exact mechanism `brand_color` already used) rather than inventing a
    second settings-to-CSS pipeline: layout width, sidebar width, reader
    content width, corner radius, shadows on/off, and the new secondary
    accent color all become `--kmd-*` custom-property overrides emitted
    through the same `kmd_docs_pro/theme/tokens` filter. Spacing density,
    article text size, and typography ("system font" opt-out) don't map to
    a single token override, so they instead set `data-kmd-density`/
    `data-kmd-font-scale`/`data-kmd-typography` attributes on `<html>`,
    consumed by new attribute-selector rules in
    `assets/scss/frontend/_tokens.scss` — the same attribute-selector
    pattern `data-kmd-theme` already used for light/dark mode.
  - **A `Services\Analytics` seam, not a tracking backend.** The brief
    explicitly sanctioned "placeholder architecture where real tracking is
    not yet implemented" for Most Viewed/Searches Today/Failed Searches
    Today. Each is a real method returning `null`/an empty list until an
    integration hooks `kmd_docs_pro/analytics/most_viewed`,
    `/analytics/searches_today`, or `/analytics/failed_searches_today` —
    the Dashboard checks `has_view_tracking()`/`has_search_tracking()` to
    render an honest empty state instead of a misleading zero.
    `popular_categories()` is the one real (non-placeholder) method — it
    just sorts by WordPress core's own per-term post counts, no tracking
    needed.
  - **Import/Export resolves categories/documents by slug, not ID**, since
    post/term IDs are never portable across WordPress installs. Export
    walks the category and document trees in parent-before-child order
    (the same shape `tree()` already returns); import replays that order,
    building a slug → new-ID map as it goes and resolving each new
    document's `parent`/`category` references through it — the identical
    technique `Services\DemoContentGenerator` (M4) already used for its own
    category tree. Tags (non-hierarchical) are set by name directly via
    `wp_set_object_terms()`, which auto-creates missing terms, so no
    separate tag-resolution pass is needed. "Import: Demo content" (the
    brief's own wording) is satisfied by linking to the existing M4
    `Admin\DemoContentTool` page rather than duplicating its
    capability/nonce-checked generation flow inside the importer.
  - **The Settings page's `attachment` field type (logo/dark logo/favicon)
    wraps WordPress core's own `wp.media()` frame** — `wp_enqueue_media()`
    is called only on the Settings screen
    (`Core\Providers\AdminProvider::boot()`), and `assets/ts/admin/
    media-picker.ts` declares a minimal ambient `Window.wp.media` shape
    (the same "usage-scoped ambient declaration for a package with no
    bundled types" approach M5 used for `@wordpress/blocks`/
    `@wordpress/block-editor`) rather than adding a third-party media
    picker dependency.
  - **`IconSprite` extracted from `RenderingProvider`'s inline
    `Filesystem::read()` call**, now a small `Support\IconSprite` service
    (bound as a singleton in `Core\Providers\AssetProvider`) reused by both
    the M3 reader templates and every M6 admin page — one read-and-cache
    implementation instead of two copies (hard rule #3).
  - **A dedicated top-level "KMD Docs Pro" admin menu, entirely separate
    from the existing `edit.php?post_type=kmd_doc` Documents menu.** The M2
    Documents menu (with its M4 Demo Content and M5 Convert Shortcodes
    submenus) is untouched; Dashboard/Settings/Tools/System Health are new
    top-level pages under their own branded menu
    (`dashicons-book-alt` — the one Dashicon this milestone's "no Dashicons
    except the single admin menu icon" instruction allows), each extending
    a shared `Admin\AbstractAdminPage` (icon sprite inlined once, a
    consistent header) so a future admin page needs only to implement
    `render_body()`.
  - **The M6 admin bundle uses no third-party admin UI framework** — tab
    switching, the color-field sync, and the media picker are ~150 lines of
    hand-written, dependency-free TypeScript total (~2.1KB minified),
    consistent with the M3 frontend bundle's own no-framework approach.
  - **No "custom JS" settings field was added**, unlike the brief's
    implied parity between CSS and JS injection — an arbitrary
    script-injection setting is a real XSS-adjacent risk surface the brief
    never explicitly asked for, so it wasn't invented speculatively
    (SECURITY_GUIDE.md: sanitize every option; hard rule #7).

- **[D-028] Milestone M7 — Media & Asset Experience Platform.** Key calls
  made building the Media Framework (image/gallery/video/download/file
  management on top of the WordPress Media Library):
  - **Every Media service is a thin, typed wrapper over a WordPress core
    attachment/upload API — never a re-implementation.** `MediaService`
    wraps `wp_get_attachment_image_src()`/`_srcset()`/`_sizes()`/
    `wp_get_attachment_caption()`; `ImageService`'s blur-placeholder
    generator wraps `wp_get_image_editor()` (works with whichever of
    GD/Imagick the host has, no bundled image library); `AssetManager`'s
    MIME check wraps `wp_check_filetype_and_ext()`. This directly satisfies
    the brief's own "integrate fully with the Media Library... avoid
    duplicating WordPress functionality, extend it" instruction and keeps
    every new dependency-free (DEPENDENCIES.md policy unchanged this
    milestone — no new runtime deps).
  - **Gallery layouts are pure CSS, keyed off one `data-kmd-gallery-layout`
    attribute — no JS packing/masonry engine.** `grid` (CSS Grid),
    `masonry` (CSS `columns`), `carousel` (flex + `scroll-snap`, native
    swipe/trackpad-scrollable without JS), `justified` (flex-grow via
    fixed row height). `slider` from the brief is accepted as an alias of
    `carousel` — normalized in `GalleryService::resolve_layout()` rather
    than shipping two near-identical layouts (hard rule #3). "Comparison"/
    "Before-After" is a **separate component** (`[kmd_compare]`), not a
    gallery layout, since it operates on exactly two images with different
    (drag-handle) interaction semantics.
  - **Video chapters are scoped to self-hosted (`file` provider) video
    only.** Seeking a native `<video>` element to a timestamp is a one-line
    browser API (`video.currentTime = n`); seeking a YouTube/Vimeo
    `<iframe>` needs that provider's own JS SDK (`postMessage` protocol) —
    depending on a third-party embed API just for chapter markers is out of
    scope for what the brief itself calls a "foundation." Transcript
    support is a plain pre-rendered `<details>` content slot, not a
    synchronized/auto-scroll transcript.
  - **`ShortcodeService::video_provider()` was moved into
    `Services\Media\VideoService::detect_provider()`, not duplicated** —
    once the Media Framework needed the same provider-sniffing logic
    `ShortcodeService` had inlined since M3, `ShortcodeService` now injects
    `VideoService` and delegates (hard rule #3: one responsibility, one
    home).
  - **Download count and PDF page count are hookable seams with no bundled
    tracking/rendering backend** (`kmd_docs_pro/media/download_count`,
    `kmd_docs_pro/media/pdf_page_count`, both `?int`, null until an
    integration hooks them) — the identical "honest empty state over a
    bundled tracker" pattern `Services\Analytics` established in M6,
    reused rather than re-invented.
  - **SVG uploads are opt-in (`svg_upload_enabled`, default `false`) and
    real-validated even when enabled**, not a decorative toggle.
    `AssetManager::validate_svg()` does actual `DOMDocument`-based
    validation: rejects `<script>`/`<foreignObject>` via a raw string
    check before parsing (belt-and-braces against a parser that might
    tolerate malformed markup), rejects any `on*=` event-handler attribute
    via regex, then walks every parsed element confirming it's on a
    hard-coded safe-tag allowlist and that every `href`/`xlink:href` is a
    same-document `#fragment` reference, not an external URL. Wired into
    WordPress's own upload pipeline via `upload_mimes` (adds/removes the
    `svg` MIME per the setting) and `wp_handle_upload_prefilter`
    (`Core\Providers\MediaProvider::boot()`), so validation runs on every
    upload, not just ones that go through a plugin-specific form.
  - **The File Manager (`AssetManager`) stores document-attachment
    relationships, category, and version history as post meta on the
    attachment post itself** (`_kmd_attached_documents`,
    `_kmd_asset_category`, `_kmd_asset_versions`) — the attachment stays a
    normal WordPress attachment post uploaded through the normal Media
    Library; nothing new is added to the schema (DB version stays `2`).
    Mirrors how `Models\Document`'s `related_documents` field already
    relates one `kmd_doc` to others.
  - **The existing `MediaSection` gained 6 fields (`image_quality`,
    `gallery_style`, `lightbox_enabled`, `svg_upload_enabled`,
    `placeholder_style`, `download_layout`) rather than a new settings
    section** — the Settings Engine's own "adding a setting is a two-step
    change" design (D-027) means there was never a reason to invent a
    second Media-adjacent section.
  - **`Core\Providers\MediaProvider` has no ordering constraint in
    `Plugin::PROVIDERS`** — every `Services\Media\*` service is resolved
    lazily (at shortcode-render or upload-filter time), long after every
    provider has both registered and booted, the same reasoning D-026
    already established for `BlocksProvider`. Placed after
    `SettingsProvider` purely for readability (Media settings are declared
    there), not because boot order requires it.
  - **`[kmd_download]`/`[kmd_video]`/`[kmd_gallery]`/`[kmd_gallery_item]`
    were extended in place, not duplicated into new tags.** All four
    gained optional attachment-ID awareness and new attributes
    (version/description for downloads; poster/captions/chapters for
    video; layout for galleries) while their original free-text/URL
    attribute contract keeps working unchanged — existing M3 content using
    these shortcodes renders identically to before.

- **[D-029] Milestone M8 — Navigation Intelligence & Version Management.**
  Key calls made building the Sidebar Builder, version-group management,
  redirects, related content, link auditing, and reading history:
  - **"Version" is two genuinely different concepts, and M8 introduced a
    new one rather than overloading the old one.** `Models\DocVersion`/
    `Services\VersionManager` (M2) is a single document's immutable content
    *snapshot* history (like post revisions). M8's "Stable/Latest/Archived/
    Draft/Beta" version streams are a different concept — a named
    collection of many documents (e.g. "v1.0") — so it got its own model/
    repository/service (`Models\VersionGroup`/`Repositories\VersionGroupRepository`/
    `Services\VersionGroupService`) and its own table
    (`kmd_docs_version_groups`), rather than bolting a `status`/`is_default`
    column onto the append-only `kmd_docs_versions` table and blurring what
    that table means.
  - **A cloned document's slug can never match its source's slug, so
    version-group `compare()` cannot match documents by slug.** `kmd_doc`
    is one flat slug namespace (`docs/%kmd_doc%`) — `wp_unique_post_slug()`
    always renames a same-titled duplicate. Discovered while designing
    `VersionGroupService::clone_version()`: the fix is an internal-only
    `_kmd_cloned_from` post meta (not registered via `Schema::meta_fields()`,
    same "plugin-internal bookkeeping meta" pattern
    `Services\Media\AssetManager` used in M7 for its own attachment
    relationships) written on every cloned document, which `compare()`
    then uses as the actual cross-version identity key. Two version groups
    with no clone relationship between them compare as fully disjoint sets
    — an honest result, not a false match.
  - **`clone_version()` reuses `DocumentService::create()` for every
    duplicated document rather than writing a second creation path**, with
    a parent-before-child topological loop building an old-ID → new-ID map
    as it goes (the identical technique `Admin\ImportExportTool`/
    `Services\DemoContentGenerator` already use for portable tree import,
    M6). `related_documents` references are remapped through that same map
    when the related target was also cloned, dropped otherwise (no
    dangling cross-version links).
  - **An untagged document (`version_group() === ''`) is treated as
    belonging to whichever version is currently default** —
    `Services\NavigationService::belongs_to_version()`'s explicit rule.
    Without this, configuring and defaulting a real version group would
    have made every pre-M8 document vanish from the sidebar (nothing
    tags existing content with a version_group). This was caught and fixed
    before it became a real regression, not after.
  - **The Sidebar Builder's manual override tree is optional, per-version,
    and additive over automatic navigation, never a replacement path a
    site must configure.** `Services\NavigationBuilder` stores nothing
    until an admin actually saves a tree for a given version;
    `Services\NavigationService::tree_for()` only reads the override when
    `NavigationBuilder::has_override()` is true, otherwise it auto-generates
    from the same `HierarchyManager::tree()` the sidebar always used —
    so the M3 sidebar keeps working completely unchanged for every site
    that never opens the Navigation Builder page.
  - **Redirect resolution runs on a second, later `template_redirect`
    callback gated on `is_404()`, not inside `RenderingProvider`'s
    existing takeover.** `RenderingProvider`'s callback only ever acts on
    `is_singular( kmd_doc )`/`is_post_type_archive( kmd_doc )`, both
    mutually exclusive with `is_404()` — so `Core\Providers\NavigationProvider`
    needed no coordination with `RenderingProvider`'s boot order at all
    (see the `Plugin::PROVIDERS` docblock). A redirect's `post`-type target
    is resolved to a live URL via `get_permalink()` **on every hit**, not
    cached at creation time, so it keeps working even if that document's
    slug changes again after the redirect was created.
  - **`DocumentService::update()` gained a `RedirectService` dependency**
    to auto-record a redirect when a document's live permalink actually
    changes (captured via `get_permalink()` before and after the write,
    compared as full URLs so it also catches hierarchy-move-driven
    permalink changes, not just explicit slug edits) — verified safe via
    the same Reflection-based DI-cycle harness D-027 introduced:
    `RedirectService`'s own dependencies (`RedirectRepository`, `Sanitizer`)
    are leaves with no path back to `SettingsService`/`ImportExportTool`.
  - **Related Content ranks by real signals (shared categories/tags/
    indexed heading/keyword terms), reusing the M4 search index rather
    than re-tokenizing content** — `Services\RelatedContentService`
    depends on `Repositories\SearchIndexRepository`, which gained one new
    method (`terms_for_document()`) rather than a parallel indexing path.
    "Frequently Read Together" is a real, hookable seam
    (`kmd_docs_pro/related/frequently_read_together`) with no bundled
    co-view tracking, same "honest empty state" pattern as M6 Analytics.
    "Popular"/"Recently Updated" were NOT rebuilt — `DocumentViewFactory`'s
    existing M3 methods are reused as-is (hard rule #3).
  - **The Broken Link Detector never makes a network request.** It checks
    internal `<a href>` targets via `url_to_postid()` and Media Framework
    shortcode `id=` references via `get_post_status()` — both local DB
    lookups. External link rot (a dead third-party URL) is explicitly out
    of scope: one HTTP request per link across a scan spanning potentially
    thousands of documents doesn't fit in a single admin-triggered request.
  - **Breadcrumb assembly moved out of the template and into
    `Services\BreadcrumbService::items_for()`.** The template
    (`templates/partials/breadcrumb.php`) previously built the Home +
    ancestors + current-document list inline; now it only renders a list
    the service hands it, which is what let a version crumb and a category
    crumb slot in without duplicating the ancestor-walking or JSON-LD logic
    that already existed.
  - **Reading History / Continue Reading is entirely client-side, with no
    matching server-side storage layer** — `Services\ReadingHistoryService`
    is a two-method settings gate, not a repository. WordPress has no
    concept of an anonymous visitor's identity to key server-side history
    against; the M4 recent-searches feature already established the
    "`localStorage`, client-side, for anonymous visitors" pattern this
    reuses verbatim (`assets/ts/frontend/reading-history.ts`).
  - **The Navigation Builder's drag-and-drop uses the native HTML5 Drag
    and Drop API, not a third-party sortable library** (consistent with
    every other admin bundle module since M6 — "no third-party admin UI
    framework"). Cross-level moves (re-nesting) are drag-only; same-level
    reordering also has a keyboard-operable move-up/move-down button pair,
    so only re-nesting requires a pointer.

- **[D-030] Milestone M9 — Enterprise Performance, Scalability & Production
  Optimization.** Key calls made turning M1–M8's working implementation
  into an enterprise-scale (10,000–100,000+ document) production system:
  - **New subnamespace is `Services\Caching`, not `Services\Cache`.**
    The obvious name collided with the pre-existing `Services\Cache`
    object-cache wrapper class — a class in namespace `KMD\DocsPro\Services\Cache`
    can't cleanly `use KMD\DocsPro\Services\Cache;` (the bare `Cache` type
    hint would resolve relative to the *current* namespace,
    `KMD\DocsPro\Services\Cache\Cache`, which doesn't exist). Caught during
    initial implementation, before any file was wired into a provider —
    renamed the whole subtree to `Services\Caching` rather than aliasing
    every reference to the old `Cache` class across four new files.
  - **Cache pool invalidation uses a per-pool "epoch" counter, not literal
    key deletion.** WordPress's `wp_cache_*()` API has no "delete every
    key matching a prefix" primitive. `CacheManager` stamps every key with
    the pool's current epoch (stored in one option,
    `cache_pool_epochs`); `flush_pool()` just increments it, orphaning
    every previously-built key in O(1) — the standard technique for
    prefix-style invalidation against a backend that can't enumerate its
    own keys. There is deliberately no `sidebar` pool — the sidebar
    partial is a pure function of `nav_tree` plus view-only parameters,
    so caching it separately would duplicate the same data at two layers.
  - **One rule enforces "never cache personalized or security-sensitive
    data" for the entire caching layer at once, instead of per call
    site.** `CacheManager::remember()` bypasses the cache completely
    (always recomputes, never reads or writes) whenever the current user
    can `edit_kmd_docs` (i.e. can see drafts/hidden documents). Simpler
    and safer than asking every one of the ~6 call sites (navigation,
    breadcrumbs, related content, TOC, full-page render, icon sprite) to
    make its own judgment call about what's safe to cache for whom.
  - **`RenderCache` caches the complete page HTML, and nothing else does
    HTML-level caching.** By the time a full-page render would run, every
    expensive input (heading/TOC processing, nav tree, breadcrumbs,
    related content) has already gone through its own `CacheManager` data
    cache — caching the final assembled string *again* at a second layer
    (e.g. a separate sidebar-fragment cache) would just be the same data
    cached twice. Only the full page is cached as HTML; everything
    upstream of it is cached as data.
  - **The job queue is built on WP-Cron + a new `kmd_docs_jobs` table, not
    Action Scheduler.** Action Scheduler is the de facto standard for this
    exact problem in the WordPress plugin ecosystem, but it is a
    third-party dependency and DEPENDENCIES.md's policy is "minimal
    runtime deps, prefer WordPress core APIs, justify anything else" — a
    custom table + a 1-minute custom cron schedule (core's shortest
    built-in is hourly) satisfies every brief requirement (retries,
    progress tracking, batching, cron execution, cancellation) without
    adding a dependency. Documented tradeoff: no true distributed lock
    (`JobRepository::claim_batch()` is claim-then-verify, not
    `SELECT ... FOR UPDATE SKIP LOCKED`, since MySQL/MariaDB versions
    still in support don't reliably have that), and jobs only run on the
    next cron tick, never immediately — both in KNOWN_LIMITATIONS.md.
  - **A job handler returning `done: false` + `next_payload` causes
    `BackgroundProcessor` to enqueue one more job of the same type, rather
    than the queue itself understanding pagination.** This is how
    `SearchIndexer::reindex_batch()` (extracted from what used to be
    `reindex_all()`'s inline loop) becomes both the synchronous "Rebuild
    Index Now" path (`reindex_all()` just drives it to completion in a
    `do...while`) and the queued, self-chaining `search_reindex_batch` job
    type — one method, two callers, no duplicated batching logic.
  - **`SearchIndexRepository::META_INDEXED_AT` is the single source of
    truth for the "when was this document last indexed" bookkeeping meta
    key** — moved there (a public const) from what was originally a
    private const on `SearchIndexer`, because `SearchMaintenanceService`'s
    `find_stale()` query (in the repository, comparing `post_modified_gmt`
    against this meta via one `LEFT JOIN`) needs the same literal string
    the indexer writes; duplicating the string in two files would risk
    drift (hard rule #3).
  - **PHPStan's `literal-string` requirement for `$wpdb->prepare()`'s
    first argument breaks under raw property interpolation, even for a
    WordPress core table-name property.** Writing
    `"SELECT ... FROM {$wpdb->posts} p ..."` (interpolating a property
    access) is NOT a `literal-string` to PHPStan, because the interpolated
    part isn't a compile-time literal — even though `$wpdb->posts` is
    just `"wp_posts"` at runtime. Fixed by using another `%i` placeholder
    for the table name (passed as a normal `prepare()` argument) instead
    of interpolating it directly — the same fix applied everywhere this
    session touched a raw SQL join against `wp_posts`/`wp_postmeta`/
    `wp_options` (`SearchIndexRepository::orphaned_doc_ids()`/
    `stale_document_ids()`, `RedirectRepository::orphaned()`,
    `MaintenanceRepository::expired_transient_keys()`).
  - **A real, pre-shipped bug was caught again in the exact same class as
    M8's Uninstaller gap: `Uninstaller.php` needed manual updating for the
    new M0004 migration.** Because migrations are injected directly into
    `Uninstaller` (never routed through the `Migrator` during an uninstall
    request — see D-014), adding a migration is not automatically picked
    up; every future migration must be added to `Uninstaller`'s
    constructor and `uninstall()` body by hand. Fixed this session before
    it shipped; flagged here so it's checked proactively for M10+ rather
    than caught after the fact a third time.
  - **`ToolsPage`'s "Clear Caches" action now calls
    `CacheManager::flush_all()` instead of `Cache::flush_group()`
    directly** — the one existing call site this milestone's new caching
    layer needed to touch, so "clear caches" actually clears every M9 pool
    (including the new full-page render cache), not just the raw object
    cache group it flushed before pools existed.

- **[D-031] Milestone M10 — Accessibility, Internationalization &
  Enterprise Readiness.** A hardening pass, not a feature milestone —
  audited via 4 parallel research-only agents (accessibility; i18n/RTL/
  browser-compat; security/multisite/PHP-compat; dead code), then fixes
  applied directly. Key decisions:
  - **A real multisite bug shipped since M1 and was only now caught:**
    `Plugin::activate()`/`Activator::activate()` never accepted or acted on
    WordPress's own `$network_wide` activation-hook argument, so a
    network-activated install only ever ran `Installer::install()`
    (migrations + `Capabilities::install()`'s role grants) against whichever
    single site the hook fired in. Fixed by giving `Activator`/`Deactivator`
    a `bool $network_wide` parameter that loops `get_sites()` +
    `switch_to_blog()` when true, and adding a `wp_initialize_site` hook
    (gated on `is_plugin_active_for_network()`) so a site created *after*
    network activation is provisioned automatically too. `uninstall.php`
    needed no equivalent fix — WordPress core's own `uninstall_plugin()`
    already loops every site a plugin was active on for an `uninstall.php`-based
    uninstall.
  - **Every user-facing TS string is now translatable via two
    `wp_localize_script()` payloads, not a build-time i18n tool.** A `.ts`
    file has no PHP `__()` pipeline; `dom.ts` gained `t()`/`ta()` (frontend/
    admin respectively), each reading `window.kmdDocsPro.i18n`/
    `window.kmdDocsProAdmin.i18n` with the call site's own English string as
    the fallback (so a stale build or missing key still renders correct
    English). `FrontendProvider::frontend_i18n_strings()`/
    `AdminProvider::admin_i18n_strings()` are the two single sources of
    truth for what's in each payload — add a key there, not inline in the
    localize call.
  - **`CacheKeys::POOL_VERSION_META`/`POOL_SETTINGS` were removed, not
    wired up.** Both were reserved-but-never-populated M9 seams (flushed by
    `CacheInvalidator` but nothing ever called `remember()` under either
    pool) — dead capacity, not a bug, but the exact class of thing hard rule
    #2 says not to leave lying around. `SearchService`'s own pre-M9
    hand-rolled cache (a locally-built key, no invalidation hook, pure TTL)
    was migrated onto `CacheManager`'s `search_results` pool in the same
    pass — this was a genuine drift risk the cleanup audit caught, now
    fixed rather than two of the same problem.
  - **Navigation Builder re-nesting is now keyboard-operable** (Indent/
    Outdent buttons alongside the existing Move Up/Down pair) — the one
    Critical accessibility gap the drag-and-drop-only design left, per
    WCAG 2.1.1. Cross-level moves no longer require a pointer; same-level
    reordering already didn't (M8).
  - **RTL support added via logical CSS properties where the browser
    handles it for free, `[dir="rtl"]` overrides only where it can't**
    (`transform: translateX()` and directional icon glyphs have no logical
    equivalent yet). Scoped to the highest-impact, structurally-significant
    spots (sidebar drawer, TOC rail, breadcrumb/pager icons, timeline,
    callout accent border, nav-tree indentation) rather than an exhaustive
    project-wide sweep — see PROJECT_STATE.md's Known follow-ups.

- **[D-032] Milestone M11 — Premium UI, UX & Visual Design System.** A
  visual-polish pass across the reader and admin — explicitly no
  architecture changes, no new subsystems. Key decisions:
  - **`documentation_title` is a real setting now; `config/app.php`'s
    `app.name` no longer leaks into the reader.** `RenderingProvider::
    chrome_view_model()`'s `$site_name` (sidebar header + browser-tab
    title, both templates) was sourced from the plugin's own internal
    brand string ("KMD Docs Pro") with no way for a site owner to
    customize it — a real gap since M3. Fixed with a new `'text'`-typed
    `documentation_title` field on `GeneralSection` (default "Documentation"),
    read via `SettingsService` instead of `Config`. No Settings Engine
    changes needed — `'text'` is already the schema/sanitizer/render-field
    default for an unrecognized/unset field type (see D-027).
  - **Footer branding has no opt-out, by design.** `templates/partials/
    footer.php` ("Powered by KMD Docs Pro" → `kwesimooredigital.com/
    kmd-docs-pro`) renders unconditionally in both `single-kmd-doc.php` and
    `archive-kmd-doc.php` via a new `footer_html` chrome key. There is
    deliberately no setting to hide it in this version — don't add one
    without an explicit product decision to reverse this.
  - **Frontend Dashicons are gone; `Support\IconHelper::render()` is the
    one place icon slugs become sprite markup.** The document/nav-item
    `icon` meta field previously rendered `<span class="dashicons
    {slug}">` on the frontend — a silent no-op for anonymous readers, since
    no provider ever enqueues the `dashicons` stylesheet outside wp-admin
    (it only ever painted for a logged-in user whose admin bar happened to
    pull it in). `IconHelper::render()` strips a legacy `dashicons-` prefix
    (so pre-M11 stored values keep resolving wherever their base name is
    also a sprite symbol) and emits an `<svg><use href="#kmd-icon-{slug}">`
    reference instead; an unknown slug is a silent no-op in the browser,
    same graceful-degradation behavior as before. `DocumentMetaBox`'s and
    the Card block's icon-field labels/descriptions were reworded from
    "dashicon slug" to "sprite icon name" accordingly. Dashicons in
    wp-admin itself (`DocumentColumns`, `AdminMenu`) are untouched — out of
    this milestone's scope by the brief's own instruction.
  - **`--kmd-color-success/-warning/-danger` stay fixed across themes; a
    new `-text` suffixed set carries the dark-mode-brightened values.**
    These tokens serve two conflicting roles: opaque *background* color for
    API-method badges (white text on top, needs to stay mid-saturation in
    both themes) and *text/tint* color for callout icons, badge text, and
    copy-success feedback (needs to brighten in dark mode for 4.5:1
    contrast against the dark bg — the same problem D-031/M10 solved for
    light mode, in reverse). Splitting into `--kmd-color-success-text` (etc.)
    for the text-usage call sites, while leaving the base tokens theme-
    invariant, resolves both without a data model or component change.
    `--kmd-color-surface-raised` and `--kmd-color-overlay` are new
    additive tokens (elevation tier above `--kmd-color-surface`; a fixed,
    theme-invariant modal/drawer backdrop tint) — applied to `.kmd-feedback`,
    `.kmd-tabs__tablist`/`.kmd-codegroup__tablist`, and the search-modal/
    mobile-sidebar-drawer backdrops.
  - **Ultrawide gets a content/TOC ceiling, not a sidebar ceiling.** Above
    1600px, `.kmd-shell__content` (the content+TOC-rail grid) gets
    `max-width: calc(var(--kmd-container-max-width) + var(--kmd-toc-width))`
    and `margin-inline: auto` — the sidebar stays full-bleed left, but the
    reading column no longer drifts arbitrarily far from the TOC rail it
    annotates on a very wide monitor.
  - **No mixins were introduced.** This codebase's SCSS has never used
    `@mixin`/`@include` (`@use` only, for partial imports) — repeating the
    ~5-line thin-scrollbar ruleset across `.kmd-sidebar__nav`/`.kmd-code__
    scroll` rather than introducing the first mixin in the project keeps
    this milestone's footprint to "polish," not a build-tooling change.
  - **wp-admin RTL and `_media.scss`'s remaining physical CSS properties
    were explicitly left alone** — see PROJECT_STATE.md's Known follow-ups
    for why (same "polish, don't redesign" reasoning both times).

- **[D-033] Milestone M11.1 — Critical Bug Fix Sprint (Production
  Readiness).** A live WordPress test surfaced production issues; this
  milestone is fixes only, no new features. Audited via 4 parallel
  research-only agents (Navigation Builder; Settings; Versions/Redirects/
  Link Audit; Dashboard/Search/Media/Gutenberg), each finding verified
  against the actual source before any fix. Key decisions:
  - **Root cause of "every SVG icon is blank": the icon sprite's root
    `<svg style="display:none">` wrapper, a well-documented WebKit/Safari
    bug.** Symbols are only ever referenced via same-document `<use
    href="#kmd-icon-x">` (no cross-document sharing, per `IconSprite`'s
    own docblock) — that part was always correct. The bug is that Safari
    (unlike Chrome/Firefox) refuses to render `<use>` content when the
    *source* element — or, critically, any of its DOM ancestors, even one
    that has nothing to do with the specific `<symbol>` being
    referenced — has `display:none`. Every icon on the page therefore
    rendered blank in Safari specifically, while working in Chrome/
    Firefox, which is exactly why this wasn't caught by this project's
    own build/lint pipeline (no real browser in the sandbox) or a Windows-
    Chrome-only spot check. Verified there was no ID mismatch between
    every `#kmd-icon-*` reference across `templates`/`inc`/`assets/ts` and
    every `<symbol id>` actually defined in the sprite (there wasn't
    one — this ruled out the "typo'd icon name" theory before landing on
    the real one). Fixed by swapping the wrapper's `display:none` for
    `position:absolute;width:0;height:0;overflow:hidden` — the standard
    technique that keeps the sprite invisible/non-interactive without
    triggering the WebKit reference bug. `xlink:href` was considered (the
    milestone brief asked) and deliberately NOT added alongside every
    `href` — bare `href` on `<use>` has been supported in all four target
    browsers (Chrome/Firefox/Safari/Edge) since ~2016; adding it to ~26
    files' worth of `<use>` elements would have been a large, purely
    mechanical, zero-benefit change for browsers actually in scope.
  - **A single shared-helper bug (`Security\Nonces::url()`) silently broke
    every GET/link-triggered admin action in the plugin.** `url()` calls
    `wp_nonce_url($url, $action)` with no explicit `$name`, so WordPress
    appends the nonce under its own default query-arg name, `_wpnonce` —
    but `check_admin()` (and `field()`) default their own `$field`
    parameter to `_kmd_nonce`, and the two were never reconciled. Every
    link built via `url()` therefore carried a nonce under a key its own
    matching `check_admin()` call never looked at, so `wp_verify_nonce()`
    always failed and every such action died on "The link you followed
    has expired." Proof this wasn't a one-off, isolated bug: one call
    site (`ShortcodeMigrationTool::handle_migrate()`) had already
    independently hit this exact problem and silently worked around it by
    passing `'_wpnonce'` explicitly to its own `check_admin()` call — a
    strong, pre-existing tell that the shared helper itself was wrong, not
    any individual page. Fixed the helper (`url()` now passes
    `'_kmd_nonce'` explicitly, matching `check_admin()`'s/`field()`'s
    shared default) and removed the now-redundant/now-incorrect
    `'_wpnonce'` override at the one compensating call site. This one
    fix cascades to every page that builds a nonce'd link via
    `Nonces::url()`: Navigation Builder's Reset link, every Version
    Manager row action, Redirect Manager's Delete, Link Audit's Run
    Scan, Tools Page, Health Page, and Import/Export's Export link — none
    of these individual pages had a bug of their own; they were all
    victims of the one shared helper.
  - **Navigation Builder's Save button had a second, independent nonce
    bug on top of the shared one above**: its nonce value was minted via
    a raw `wp_create_nonce( self::NONCE_ACTION )` (bare action string
    `'manage_navigation'`) instead of the shared `Nonces::create()`
    helper (which produces the plugin-namespaced `'kmd_docs_pro/
    manage_navigation'` that `guard()`'s `Nonces::check_admin()` actually
    verifies against). A nonce minted for the wrong action string never
    validates regardless of the field-name fix above — this needed its
    own separate one-line fix (`$this->nonces->create(...)` instead of
    the raw WP function).
  - **Settings with a literal backslash (Advanced → Custom CSS being the
    most concrete real-world case) silently lost it on save — a double
    `wp_unslash()`.** `SettingsPage::handle_save()` called
    `wp_unslash($_POST)` on the *whole* array before handing it to
    `SettingsService::update()` → `sanitize()` → `sanitize_field()`,
    which routes every string-typed field (`text`/`textarea`/`css`/`url`)
    through a `Support\Sanitizer` method that *already* calls
    `wp_unslash()` internally on that single value. `stripslashes()`
    (what `wp_unslash()` wraps) is not idempotent — running it twice on
    an already-correct string treats a literal `\<char>` sequence as an
    escape and drops the backslash, silently corrupting anything with a
    backslash in it (CSS unicode escapes like `\f101`, `\2014`, a Windows
    path pasted into a text field, etc.). The established convention
    elsewhere in the codebase (`Support\Request::query()`/`post()`)
    already passes the *raw, still-slashed* superglobal value straight
    into `Sanitizer` and lets it unslash exactly once —
    `SettingsPage::handle_save()` was the one call site that didn't
    follow that convention. Fixed by removing the outer `wp_unslash()`
    call; `int`/`bool`/`attachment`/`color` field types are unaffected
    either way (they don't call `wp_unslash()` internally and can't
    meaningfully contain an escaped backslash: `int`/`bool`/`attachment`
    cast away any string content, and a valid hex color never contains
    one).
  - **A version upgrade didn't invalidate the M9 Enterprise Caching
    Layer.** `Core\Lifecycle\Upgrader::maybe_upgrade()` (the safety net
    that runs schema migrations on `plugins_loaded` when an in-place file
    update bypassed the activation hook, D-015/D-018) never touched
    `CacheManager` at all. In practice the M9 render-page pool's 300s
    default TTL means this self-heals quickly on the plugin's own
    per-request object cache, but a persistent external cache
    (Redis/Memcached — a realistic production configuration) could keep
    serving pre-upgrade output (including, in this specific incident, a
    page rendered with the pre-fix broken icon sprite baked into cached
    HTML) for up to 24 hours (the icon-sprite pool's TTL) after deploying
    a fix. `Upgrader` now takes `CacheManager` as a constructor
    dependency (autowires cleanly — `register()` binds every provider's
    services before any `boot()` runs, and `Upgrader::maybe_upgrade()` is
    only ever invoked from `CoreProvider`'s `boot()`, never from the raw
    activation-hook path where an object cache might not yet be
    available) and calls `flush_all()` whenever a version change is
    detected, alongside the existing capability-reconciliation step.
  - **A broad code-path audit of Settings (schema/sanitize coverage,
    save/reset, every settings-key call site), Dashboard (every
    widget's data source), Search (indexing/REST/highlighting/keyboard
    nav/empty states), Media components (gallery/lightbox/compare/video
    attribute agreement), and all 12 Gutenberg blocks (render callback +
    attribute round-trip) found zero further defects** — every value
    traced to a real repository/service call or a real, correctly-wired
    DOM listener, no stubs/TODOs/placeholder data found. Recorded here so
    a future session doesn't re-audit the same ground from scratch.

- **[D-034] Milestone M11.4 — Remove the SVG Sprite System Entirely.** The
  sprite's WebKit `display:none`-ancestor bug (D-033) was one real defect;
  the user judged the whole `<symbol>`/`<use>`/sprite-file architecture too
  fragile for a commercial plugin running across arbitrary shared hosting,
  CDNs, and caching layers, and asked for it removed completely rather than
  patched again. Replaced with self-contained inline `<svg>` markup — no
  cross-document reference, so no equivalent failure mode is possible.
  - **New `Support\Icon` (PHP) and `assets/ts/shared/icons.ts` (TypeScript)
    are now the only two places icon markup is produced.** `Icon::render(
    $name, ['class' => '', 'size' => 20, 'aria_hidden' => true] )` returns a
    complete `<svg>...</svg>` string built from a `private const PATHS`
    lookup (same path data the sprite shipped, carried over verbatim — zero
    visual change from the delivery-mechanism swap itself); unknown names
    return `''` (same silent-no-op contract a missing sprite symbol had).
    The TS module mirrors this for the handful of icons built client-side
    (`iconMarkup()` for innerHTML strings, `createIconElement()` for DOM-API
    call sites) — kept deliberately small (11 names: clock, file-text, grip,
    chevron-left/right, trash, zoom-in, expand, x, check-circle, x-circle),
    not a full mirror of the PHP library, since only those are ever built in
    JS rather than rendered server-side.
  - **Icon library scope: existing 59 glyphs + a few trivially-derived
    aliases, not the full ~150-name category list the milestone brief
    enumerated.** Names with zero real call site in the plugin today
    (shopping-cart, license, git-merge, tag, timeline, steps, etc.) were
    deliberately not hand-authored — "no placeholder code, ship complete
    units or don't add them" (CODING_STANDARDS.md) applies to icon artwork
    the same as any other code. A handful of the brief's requested names
    that map cleanly onto an existing glyph were aliased (`document`→
    file-text's path, `gear`/`tools`/`wrench`→tool's path, `compare`→
    split's path, `database`→server's path, etc.) rather than duplicated.
  - **`IconSprite` (the sprite-file-reading/caching service), its
    `CacheKeys::POOL_ICON_SPRITE` cache pool, and `assets/icons/sprite.svg`
    itself are all deleted**, not deprecated. Every consumer was rewired:
    `AbstractAdminPage`'s `icon()` helper and every admin page's
    constructor lost the `IconSprite` dependency entirely (it was injected
    only to call `->inline()` once per page load); `RenderingProvider::
    chrome_view_model()` no longer builds an `icon_sprite` view-model key;
    `single-kmd-doc.php`/`archive-kmd-doc.php` no longer echo it near
    `<body>`. `IconHelper` (D-032's document/nav-item icon-slug resolver)
    now calls `Icon::render()` instead of building `<use href>` markup —
    its own public contract (`render(string $slug, int $size): string`)
    is unchanged, so nothing calling `IconHelper::render()` needed to
    change.
  - **Topbar brand lockup is now two lines**: a bold `get_bloginfo('name')`
    (WordPress's own site name, zero new settings) over a small, uppercase,
    muted subtitle using the *existing* `documentation_title` setting
    value — which previously was the only brand string shown. No new
    settings field was added; the existing one just moved from "the whole
    brand label" to "the subtitle under it," matching a stricter
    "true copy" pass against the reference screenshot.

- **[D-035] Milestone M11.5 — Reader Re-skin + First-Ever Live WordPress
  Verification.** Every milestone through M11.4 was verified only by static
  analysis (`phpcs`/`phpstan`/`tsc`) and hand-built PHP harnesses simulating
  WordPress functions — no session ever had a real WordPress+MySQL/SQLite
  runtime to click through. This milestone finally did (a local WP+SQLite
  instance served by PHP's built-in server), triggered by a visual re-skin
  request. The re-skin itself was straightforward; the live environment
  surfaced **four independent, previously-undiscoverable runtime bugs that
  had been silently broken since the features were first built** — none of
  them visible to any static tool, all four found only by actually clicking
  through the site. Recorded in detail here because the *category* of bug
  matters more than the specific fix: every one of these is a
  string/attribute-name mismatch between two halves of the same mechanism
  that "look" correct in isolation and only fail when WordPress's actual
  runtime behavior is exercised.
  - **Bug 1 — shortcodes and Gutenberg blocks never rendered on the live
    frontend, at all, ever.** `Services\DocumentViewFactory::for_document()`,
    `Services\SearchIndexer`, and `templates/single-kmd-doc.php`'s meta-
    description fallback all read `Document::content()` — raw, unfiltered
    `post_content` — and handed it straight to `HeadingProcessor::process()`
    or `wp_strip_all_tags()` with no `do_blocks()`/`do_shortcode()`/
    `apply_filters('the_content', ...)` step anywhere in between. Every
    `[kmd_callout]`-style shortcode rendered as literal bracket text; every
    M5 Gutenberg block (all dynamic, no `save()` markup persisted — D-026)
    rendered as nothing at all, since a dynamic block's markup only exists
    via its `render_callback()`, which only WordPress's own `do_blocks()`
    invokes. This means the entire M3 shortcode system and M5 block system
    have never actually worked on a real site since the day they were
    built — every prior milestone's "search/render works" verification was
    necessarily checking the *plumbing*, not the *content pipeline*, since
    no harness renders real `post_content` through real WordPress filters.
    Fixed by routing through `apply_filters('the_content', $document->content())`
    in `DocumentViewFactory` (the same full pipeline any theme's
    `the_content()` call runs — correct parity with a live WordPress site,
    intentionally broader than a narrow `do_blocks()`+`do_shortcode()` pair,
    since narrowing would also drop legitimate third-party `the_content`
    behavior like oEmbed processing) and `do_shortcode(do_blocks(...))` in
    `SearchIndexer` (narrower is correct there — indexing wants clean text
    extraction, not full render-quality HTML with injected third-party
    markup baked into the search index).
  - **Bug 2 — the search modal 404'd on every query, on any plain-permalink
    site.** `rest_url()` on a plain-permalink install returns a query-string
    form (`.../index.php?rest_route=/kmd-docs-pro/v1`), not a path form
    (`.../wp-json/kmd-docs-pro/v1`). `assets/ts/frontend/search.ts` built its
    request URL via naive string concatenation
    (`` `${restUrl}/search?q=...&limit=20` ``), which — only in the
    query-string case — produces a second, invalid `?` in the URL. Every
    query parameter after that point gets swallowed into the `rest_route`
    value instead of parsed separately, and WordPress 404s with
    `rest_no_route`. Fixed with a new `buildRestUrl()` helper
    (`assets/ts/frontend/dom.ts`) that uses `URL`/`URLSearchParams` to
    correctly branch on which permalink form `restUrl` is in, rather than
    string-splicing. **Any future REST-calling TS module must use this
    helper, never raw template-literal concatenation onto `restUrl`.**
  - **Bug 3 — the admin JS/CSS bundle never loaded on any of the 7
    "KMD Docs Pro" submenu pages (Settings, Tools, Health, Versions,
    Navigation, Redirects, Link Audit) — only the top-level Dashboard page
    ever got it.** `Core\Providers\AdminProvider`'s screen allowlist assumed
    a submenu's `admin_enqueue_scripts` hook suffix is prefixed with the
    menu *slug* (`Admin\Screens::DASHBOARD`, `'kmd-docs-pro-dashboard'`).
    WordPress core actually derives it from `sanitize_title()` of the menu
    *title* string passed to `add_menu_page()` (`'KMD Docs Pro'` →
    `'kmd-docs-pro'`) — a completely different string, tracked internally by
    WordPress in `$admin_page_hooks` and only exposed via
    `get_plugin_page_hookname()`. Every submenu page rendered with zero
    interactivity: Settings tabs didn't switch, the color/media pickers were
    inert, the Navigation Builder was permanently stuck on "Loading editor…".
    The first fix hardcoded the *correct current value* of that
    `sanitize_title()` computation as a new `SUBMENU_HOOK_PREFIX` constant —
    itself flagged in code review as fragile (the menu title is a
    translatable string that could change), so the real fix instead captures
    WordPress's own return value: `add_menu_page()`/`add_submenu_page()`
    both return the real hook suffix directly. `Admin\AdminMenu` now records
    every page's real hook suffix as it registers each one
    (`hook_suffix( $screen_slug )`/`hook_suffixes()`), and
    `AdminProvider` reads those instead of reconstructing anything.
    **Never hand-derive a WordPress-internal hook-suffix/slug computation —
    capture the real return value or read it back from a WordPress API.**
  - **Bug 4 — the Settings page's Save button did nothing, on every single
    tab, silently.** `Admin\Settings\Sections\ImportExportSection`'s
    `custom_html()` renders its own `<form>` (for the JSON-import file
    upload) as one of the 12 tab panels inside `SettingsPage::render_body()`'s
    single shared `<form>` (the M6 "one form, not one form per tab" design,
    D-027). HTML forms cannot nest. A browser encountering a second `<form>`
    while one is already open ignores the inner form's *opening* tag but
    still consumes its *closing* tag as if it belonged to whichever form the
    parser's form-element pointer currently references — the outer one. The
    outer settings form therefore closed at the Import form's `</form>`,
    silently orphaning the "Save Settings" button (rendered afterward in
    source order) outside any form in the real parsed DOM. `type="submit"`
    on an element with no owning form does nothing when clicked — no error,
    no network request, nothing. This is invisible to any static tool since
    the PHP source and the intended DOM structure both "look" correct; only
    a real browser's HTML5 parser reveals the divergence. Fixed by rendering
    any section with an **empty `fields()` array** (nothing for the shared
    form to submit — currently only Import/Export) as a standalone sibling
    panel *after* `</form>` instead of inside it; `assets/ts/admin/
    settings-tabs.ts` already scopes `[data-kmd-panel]` lookups to the
    shared `.kmd-settings` root, not specifically inside the form, so tab
    switching needed no change. **This heuristic (`fields() === []` as a
    proxy for "renders its own form") is correct today because no section
    combines real fields with a form-bearing `custom_html()`, but is not
    itself enforced — a future section doing both would reproduce this
    exact bug on just that one tab.** If that combination is ever needed,
    give `SettingsSection` an explicit `renders_own_form(): bool` method
    instead of inferring it from `fields()`.
  - **Reader re-skin scope** (the actual triggering request): ported a
    separate, already-built static documentation site's visual design
    (colors/spacing/shadows/motion, not its literal markup — KMD's own
    `kmd-`-prefixed BEM template structure was already close enough to the
    reference's component grammar that only `_tokens.scss`'s values plus a
    handful of structural details needed changing) onto the existing reader
    frontend: full token palette swap (light+dark), an animated left accent
    bar replacing a static border on the active sidebar item, the sidebar's
    collapse/expand generalized from an instant `hidden`-attribute toggle to
    an animated `grid-template-rows` transition that works at unlimited
    nesting depth (state lives on each node's own children container, not a
    shared ancestor class — this is *why* it generalizes to N levels for
    free), tabs/code-groups restyled from an underline-tab-in-a-box to a
    floating pill tablist, card icons gained a tinted background badge, and
    the code block's Prism syntax-highlighting palette was retuned to match.
    Two new Settings fields (`github_url`/`profile_url`, `GeneralSection`,
    both `'type' => 'url'`) back two new optional topbar icon buttons — empty
    by default, matching the existing "empty setting = hidden" convention
    already used for Branding's logo/favicon fields. The previously-inert
    "Was this helpful?" widget (`toc-rail.php` already rendered complete
    markup with zero JS behind it) got a new `assets/ts/frontend/feedback.ts`
    module — purely client-side class-toggling, no backend, matching the
    honest "no bundled tracking" pattern every prior milestone's
    analytics-adjacent seam already established.
  - **Two new content components, closing the last documented content-
    component gap** (`PROJECT_STATE.md`/`KNOWN_LIMITATIONS.md` had long
    flagged Button and Responsive Table as the only two components with no
    shortcode, no block, and no partial at all): `[kmd_table]`/
    `[kmd_table_row]`/`[kmd_table_cell]` and `[kmd_button]`, each with a
    matching Gutenberg block (`inc/Blocks/{Table,TableRow,TableCell,Button}Block.php`),
    following the exact three-step "add a block" pattern the M5 framework
    already established (a `blocks/{slug}/block.json`, a `{Name}Block`
    class, one line in `BlocksProvider::BLOCKS`) — no framework change
    needed. Table reuses every existing `.kmd-prose table`/`.kmd-table-wrap`
    CSS rule verbatim (a bare `<table>` inside `.kmd-prose` already matched
    them); only the opt-in `--sticky`/`--flat` modifiers and the caption
    element are new. Button is a new `.kmd-button`/`--primary`/`--secondary`/
    `--ghost`/`--sm` rule set in `_components.scss`, styled directly off the
    re-skin's ported token values.
  - **Code-review-driven correctness fixes**, found by a 10-angle automated
    review of the whole session's diff and verified live before being
    applied: the sidebar's animated collapse (see above) initially stripped
    the `hidden` attribute permanently and never reapplied anything on
    collapse, so a collapsed nav subtree stayed keyboard-focusable and
    screen-reader-reachable while invisible — fixed with the `inert`
    attribute (toggled in sync with the open/closed CSS class), which
    excludes a subtree from the tab order/accessibility tree without
    touching `display` the way `hidden` would (and would have broken the
    collapse animation, since you can't animate to `display:none`).
    `[kmd_table headers="Name|0|Description"]`'s pipe-split ran
    `array_filter()` with no callback, which drops the literal string `"0"`
    as falsy (classic PHP gotcha) — a header named `"0"` silently vanished,
    misaligning the table by one column; fixed in both the shortcode path
    and `TableBlock`'s equivalent with an explicit `'' !== $label` callback.
    The `do_blocks()`+`do_shortcode()` expansion (Bug 1's fix) was originally
    computed independently at three separate call sites (twice in
    `SearchIndexer`, once in `single-kmd-doc.php`) instead of once and
    reused — consolidated to compute it once per call path.
    `SearchIndexer`'s reindex loop also ran `do_blocks()` with no
    `setup_postdata()`, unlike a live single-page render where WordPress's
    own query resolution already points global `$post` at the right
    document — any core block reading `get_the_ID()`/global `$post` (Post
    Title, Featured Image, embeds) during a bulk reindex would have seen
    whatever `$post` was left over from a previous document in the batch;
    fixed by bracketing the expansion with `setup_postdata()`/
    `wp_reset_postdata()`.

- **[D-036] Milestone M11.6 — Two more live-found topbar bugs + the Header
  Builder.** A follow-up live-browser session (the second time this project
  has ever clicked through a running site, after D-035) found two more
  real, previously-undetectable bugs in the M11.5 re-skin, then added an
  admin-configurable header layout system.
    **Bug A — the mobile hamburger button showed on desktop and did nothing
    when clicked there.** Root cause was a CSS cascade ordering bug, not a
    JS bug: `_layout.scss` declared `@media (width >= 960px) {
    .kmd-topbar__menu { display: none; } }`, but `index.scss`'s `@use`
    order loads `layout` *before* `topbar`, so `_topbar.scss`'s own
    unconditional `.kmd-topbar__menu { display: flex; ... }` compiled
    *after* it in the final stylesheet. A plain rule and a media-queried
    rule for the same selector have equal specificity, so whichever comes
    later in source order wins regardless of which media query currently
    matches — the unconditional `flex` rule always won, at every viewport.
    The button was therefore visible on desktop, and clicking it did
    toggle `.kmd-sidebar-is-open` on `.kmd-shell` correctly (confirmed via
    Playwright), but that class's only visual effect lives inside
    `_layout.scss`'s `≤959px` drawer block — so on desktop, toggling it had
    zero visible effect, exactly matching the user's "does nothing" report.
    Fixed by moving the `≥960px` hide rule out of `_layout.scss` into
    `_topbar.scss`, physically after `.kmd-topbar__menu`'s base
    declaration — keeping both rules for one selector in the same file, in
    the right order, makes the fix immune to any future reordering of
    `index.scss`'s `@use` list.
    **Bug B — the topbar's bold brand text showed the raw WordPress site
    title instead of the configured "Documentation title" setting.**
    `topbar.php` rendered `get_bloginfo('name')` as the primary
    `.kmd-topbar__brand-name` line and the actual `documentation_title`
    setting (`$site_name`) as a small subtitle underneath — backwards from
    that setting's own description ("shown in the sidebar header and
    browser tab of the reader") and from every other template's usage
    (the `<title>` tag, meta description, etc. all already used
    `$site_name`, never `bloginfo('name')`). On the test install, whose WP
    site title was left at a literal "KMD Docs Pro Dev" placeholder from
    setup, this read as an unintended, unbranded string dominating the
    header. Fixed by dropping `bloginfo('name')` from the topbar entirely
    and rendering `$site_name` as the sole brand line; the now-unused
    `.kmd-topbar__brand-subtitle` SCSS rule was removed rather than left
    dead.
    **New: "Contact Support" sidebar-footer link.** Two new optional
    General settings, `support_label` (default "Contact Support") and
    `support_url` (empty = hidden, same convention as `github_url`/
    `profile_url`), render an admin-configurable link — a `mailto:`
    address, a help-desk URL, anything `esc_url_raw()` accepts — just above
    the permanent, non-removable "Powered by KMD Docs Pro" credit
    (`templates/partials/footer.php`). A new `help-circle` icon was added
    to `Support\Icon`'s registry for it.
    **New: Header Builder** (`KMD Docs Pro → Header`), mirroring the M8
    Sidebar Builder's "optional manual override, falls back to fully
    automatic otherwise" shape one level simpler (a flat list, no nesting,
    no per-version variation): `Services\HeaderBuilder` stores a single
    `kmd_docs_pro_header_layout` option — a list of
    `{type, enabled, label, url, icon, target}` items — validated the same
    way `NavigationBuilder` validates its tree (unknown types dropped,
    duplicate built-in types deduped to their first occurrence, `MAX_ITEMS`
    cap against adversarial payloads). `Services\HeaderService::items()`
    returns that override when one exists, otherwise a fixed default list
    of the 7 built-in slots (`brand`, `version`, `search`,
    `integration_links`, `theme_toggle`, `github`, `profile`) in the exact
    order the topbar has always rendered them — the builder is entirely
    optional, same guarantee the Sidebar Builder gives navigation. The
    mobile hamburger toggle is deliberately *not* one of the 7 slots — it's
    structural navigation chrome, not a content item, and always renders
    first, unconditionally, so a misconfigured layout can never make the
    mobile drawer unreachable. Built-in items carry no content of their own
    in the stored layout (only `enabled` + position) — their real data
    (URLs, version list, logo, etc.) is still resolved from its existing
    source at render time regardless of override state, so the builder
    can never drift out of sync with Settings. Only `type: 'custom'` items
    (added via "Add Custom Link" in the admin UI) carry their own
    label/url/icon/target, since they have no other source of truth; they
    are also the only items that can be deleted — a built-in slot can only
    be toggled off, never removed from the list, which keeps the editor's
    invariant simple ("all 7 built-ins are always present") and avoids
    needing a separate "add a built-in back" picker.
    `templates/partials/topbar.php` was restructured from a fixed sequence
    of inline blocks into a lookup table of per-type render closures
    (`$kmd_item_renderers`), each producing the exact same markup/escaping
    the partial always used, plus a loop over `Services\HeaderService::items()`
    that calls whichever closure matches each item's `type` in whatever
    order the resolved list specifies — reusing 100% of the existing
    per-type markup instead of rewriting it, while making item order a
    runtime property instead of a source-code property.
    `assets/ts/admin/header-builder.ts` is a deliberately simpler sibling
    of `navigation-builder.ts`: since there's no tree nesting, reordering
    supports both drag-and-drop *and* keyboard-operable move-up/move-down
    buttons from day one (the Sidebar Builder's known drag-only limitation,
    KNOWN_LIMITATIONS.md, doesn't apply here — there was never a
    re-nesting case to make keyboard-inaccessible in a flat list).
    `HeaderBuilder::save_layout()`/`delete_layout()` fire a new
    `kmd_docs_pro/header/layout_saved` action, wired into
    `CacheInvalidator` (same M9 dependency-based invalidation
    `NavigationBuilder`'s own `.../overrides_saved` action already uses) to
    flush `CacheKeys::POOL_RENDER` — the topbar is part of the cached
    full-page HTML, not a pool of its own, so without this a saved layout
    change wouldn't appear until the cache expired on its own.

- **[D-037] Milestone M11.6b — Archive search modal + mobile header
  overflow.** Two more issues found immediately after D-036 shipped, both
  in the same live-browser session's follow-up round.
    **The search modal never opened from the documentation home/archive
    page**, only from inside a single document. Root cause: `RenderingProvider::
    build_archive_html()` already merges `chrome_view_model()` (which
    includes `search_modal_html`) into the archive's view-model — the data
    was always there — but `archive-kmd-doc.php` itself never echoed it
    anywhere, unlike `single-kmd-doc.php`, which does. This predates M11.5
    entirely (the search modal was introduced in M4; the archive template
    apparently never got the same wiring `single-kmd-doc.php` did) — not a
    regression from this session's other work, just never caught until now
    because every prior "verified" claim for the archive page was static
    analysis, and static analysis can't notice a view-model key that's
    computed but never consumed. Fixed with the same
    `echo $search_modal_html;` line, copied verbatim.
    **Header Builder custom links, GitHub/profile buttons, integration
    links, and the version selector had no mobile equivalent.**
    `_topbar.scss`'s `@media (width <= 767px)` block hides
    `.kmd-topbar__version-wrap`/`.kmd-topbar__version`/`.kmd-topbar__link`/
    `.kmd-topbar__icon-btn` to keep the top bar from overflowing on a phone
    — brand (icon-only) and search stay visible there, but everything else
    simply vanished with nowhere else to go. Fixed by adding a new partial,
    `templates/partials/header-actions.php`, rendering the same items
    (version/integration_links/github/profile/custom, sourced from the same
    `Services\HeaderService::items()` list `topbar.php` renders from — a
    Header Builder override affects both consistently) as a vertical list,
    injected into `sidebar.php` as `$mobile_actions_html` and shown via a
    new `.kmd-sidebar__actions` block that is CSS-hidden everywhere *except*
    that same `≤767px` breakpoint — so exactly one copy of each item is
    visible at any given width, never both, never neither. This intentionally
    duplicates a small, stable slice of `topbar.php`'s per-item markup (a
    horizontal icon-only button in the topbar vs. an icon+label row in the
    drawer are legitimately different presentations for their different
    contexts, not just copy-paste) rather than inventing a shared
    per-item-partial architecture neither template previously needed.
    Because the version `<select>` can now exist in two places in the DOM
    at once, `assets/ts/frontend/version-selector.ts` was changed from
    wiring up only the first match (`qs`) to wiring up every match (`qsa`)
    — harmless on a page with only one instance, required once a second
    (mobile-only) instance exists.
- **[D-038] Milestone M11.7 — Dark-mode core palette + a critical
  cascade-order bug that silently defeated every Branding/Appearance color
  override since M3.** Two changes, found and fixed together.
    **Critical bug: `wp_head()` was echoed *after* the theme override
    `<style>` block in both `single-kmd-doc.php` and `archive-kmd-doc.php`.**
    The compiled frontend stylesheet (with its own `:root { --kmd-color-accent:
    ...; }` etc.) is enqueued during `wp_head()`, so it printed *after* the
    override block. Both selectors are `:root`, i.e. identical specificity,
    so per CSS's tie-break rule the *last* rule in document order wins — the
    stylesheet's own default silently beat the per-site override every time.
    This meant `brand_color`/`accent_color`/`layout_width`/`enable_shadows`
    (M3–M6) never visibly took effect on either template, and nothing in
    static analysis could catch it (both sides are valid, escaped, correctly
    generated CSS — the bug is purely about print order). Fixed by moving
    `wp_head()` to print immediately after the FOUC-prevention bootstrap
    `<script>`, before `$theme_inline_style`/`$custom_css`.
    **`ThemeService::tokens()`/`inline_style()` only ever emitted a light-mode
    override.** A site that configured `brand_color` got the same accent in
    both themes; there was no way to make dark mode use a different core
    palette. Extended `BrandingSection` with 5 more light-mode color fields
    (`bg_color`, `card_color`, `border_color`, `text_color`,
    `text_muted_color` — background/card/border/text/muted-text, mirroring
    `_tokens.scss`'s existing `--kmd-color-bg/-card/-border/-text/-text-muted`
    defaults) plus a `_dark` sibling for all 6 core-palette fields including
    `brand_color` itself (`brand_color_dark`, `bg_color_dark`, etc. — 11 new
    keys total, all `type => 'color'`, auto-picked-up by
    `SettingsService::schema()`/`sanitize()` with no separate registry edit
    needed, same as every other Settings field). `ThemeService::tokens( string
    $mode )` now reads the `_dark`-suffixed setting for `$mode === 'dark'` via
    a new `CORE_PALETTE` key=>token-name map and a shared `color_setting()`
    helper; `inline_style()` emits `:root {...}` for light plus
    `[data-kmd-theme="dark"] {...}` for dark (not a second `:root` — that
    selector is what actually lets the dark override win against
    `_tokens.scss`'s own `[data-kmd-theme="dark"]` block, given the identical
    print-order/specificity mechanics this same bug fix depends on). No
    schema/REST/SCSS-default changes needed elsewhere — verified via a
    dedicated Explore pass that nothing else enumerates Branding field keys
    by name. Not yet re-verified against a live WordPress install (no browser
    session run this session, unlike D-035/D-036/D-037) — passes
    `composer lint`/`composer analyse` (PHPStan level 8) clean, but the
    cascade-order fix in particular should get a real-browser check before
    being treated as done the way D-035 through D-037 were.
- **[D-039] Milestones M11.8/M11.9 — Elementor as a content-only authoring
  layer, plus two real bugs found during live verification.** Elementor may
  now replace what renders inside a document's article body; the
  surrounding shell (sidebar, header, footer, TOC, search, navigation,
  versioning) stays entirely owned by KMD Docs Pro, and the integration is a
  true soft dependency — zero effect on any install without Elementor.
    **Architecture** (`inc/Integrations/Elementor/`): `ElementorSupport`
    (`is_active()` via `did_action('elementor/loaded')`, verified against
    Elementor 4.1.4's actual source to fire synchronously at plugin-file-load
    time — before `plugins_loaded`, so it's always safe by the time this
    plugin's own `plugins_loaded` priority 5 boot runs, regardless of the two
    plugins' relative file-load order; `document_is_built_with_elementor()`
    checks `_elementor_edit_mode` postmeta) and `ElementorContentResolver`
    (`content_html_for( Document ): ?string`, calling Elementor's own
    documented `Frontend::get_builder_content_for_display( $post_id )` —
    chosen over Elementor's `the_content` filter hook because that hook's
    callback checks `is_main_query()`/`in_the_loop()`, both false in this
    plugin's loop-less reader templates). This one resolver is injected into
    both `DocumentViewFactory::for_document()` and
    `SearchIndexer::build_rows()`, each with an identical two-line branch
    (resolver result first, existing `apply_filters('the_content', ...)` /
    `do_shortcode(do_blocks(...))` pipeline as fallback) — one content
    pipeline, never a parallel one. `HeadingProcessor` needed zero changes:
    it's pure DOMDocument/XPath over whatever HTML it's given, confirmed to
    extract headings from Elementor's `<div class="elementor">`-wrapped
    output identically to Gutenberg output. Asset loading needed zero new
    code at all — verified directly against Elementor's own
    `includes/frontend.php::enqueue_styles()` source: it hooks
    `wp_enqueue_scripts` (itself fired by WP core from inside `wp_head()`,
    which both reader templates already call) and independently detects a
    built-with-Elementor post via `is_singular()`/`get_the_ID()`, so
    Elementor polices its own per-post asset loading with no help needed —
    live-verified: an Elementor-built document's page includes Elementor's
    CSS/JS, every other document's page includes zero of it.
    **Widgets** (`inc/Integrations/Elementor/Widgets/`, 20 classes + shared
    `AbstractKmdWidget` base, registered by `Core\Providers\ElementorProvider`
    under a new "KMD Docs" panel category): every widget gathers Elementor
    control settings into the exact view-model shape the matching
    `*Block::render()`/`ShortcodeService::render_*()` method already builds,
    then calls the same `RenderingService::render_component()` partial — so
    output is identical across all three authoring surfaces by construction,
    not by convention. List-shaped components (Accordion, Tabs, Steps,
    Timeline, Card Grid, Code Group, Gallery) use a single self-contained
    widget with an Elementor Repeater control rather than mirroring
    Gutenberg's parent/child InnerBlocks split — the idiomatic, better-UX
    Elementor pattern (matches Elementor's own built-in Accordion widget).
    Table is the one deliberate simplification: Elementor's Repeater control
    cannot contain another Repeater, so each row is authored as one
    pipe-separated text field (same convention `[kmd_table headers="..."]`
    already uses) rather than a row-of-cells UI; per-cell alignment isn't
    exposed there. Existing `[kmd_*]` shortcodes remain usable inside
    Elementor content via `Widget_Base::parse_text_editor()` (Elementor
    core's own WYSIWYG-control shortcode-expansion helper, not a
    reimplementation) — live-verified: a `[kmd_badge]` typed into a Callout
    widget's content field rendered as a real badge.
    **Bug found #1 (architectural, caught by live verification, not
    static analysis): widgets cannot receive constructor-injected
    services.** Every other class in this codebase uses constructor
    injection. Elementor widgets can't: Elementor renders an actually-placed
    element by calling `new get_class($registered_instance)( $element_data,
    $element_args )` itself (`Elements_Manager::create_element_instance()`),
    positionally, with zero knowledge of this plugin's container — a widget
    constructor declaring `(RenderingService $renderer, ...)` gets `$element_data`
    (a raw array) shifted into that parameter and fatals with a `TypeError`.
    Confirmed live: the very first hand-built test render fataled exactly
    this way. Fixed by having `AbstractKmdWidget` (and the 4 widgets with
    extra service dependencies — Code/CodeGroup, Download/FileAttachment,
    Gallery, Image Comparison) resolve every service lazily via
    `kmd_docs_pro_container()` from within `render()`/`register_controls()`
    instead — the exact "templates and other edge contexts where constructor
    injection is not possible" case that helper's own docblock names as its
    reason to exist (`inc/Helpers/functions.php`).
    **Bug found #2 (real, in shipped code, not a test artifact): cloning an
    Elementor-built document's version group produced a blank clone twice
    over.** First, `VersionGroupService::clone_version()` never copied
    `_elementor_data`/`_elementor_edit_mode`/etc. postmeta at all (only
    `Document::content()`/raw `post_content`, which Elementor leaves empty) —
    fixed with a new `copy_elementor_data()` step. Second, once that copy was
    added, the clone *still* rendered blank: `get_post_meta( $id, $key, true )`
    returns the clean, unslashed value, but `update_post_meta()` always
    unslashes whatever it's given (matching `$_POST`'s convention) — writing
    the clean value straight back stripped a level of backslash-escaping
    from every embedded `"` in `_elementor_data`'s JSON, corrupting it
    silently (`json_decode()` returned `null`, `get_builder_content_for_display()`
    returned `''`). Fixed by wrapping the read value in `wp_slash()` before
    the write, matching how Elementor's own save handlers persist this same
    key. Both bugs only surfaced because this milestone was actually
    live-verified against a real Elementor install (`elementor/elementor.php`
    4.1.4, downloaded from wordpress.org into the same
    `C:\wp-kmd\wordpress` instance D-035 established) rather than trusting
    static analysis alone — consistent with every M11.5+ decision's own
    "static analysis can't catch this category of bug" finding.
    **`elementor_enabled`** (Advanced settings, default `true`) is the
    admin escape hatch to disable the integration without deactivating the
    Elementor plugin itself. **Known limitation, documented not coded**:
    `VersionManager::snapshot()`'s append-only content log doesn't capture
    `_elementor_data` — deliberately out of scope, since (per that class's
    own docblock) no restore functionality exists anywhere in the codebase
    to consume the log at all; adding Elementor-awareness to an unused
    read path would be speculative code for a feature that was never built.
    A PHPStan `scanFiles` stub (`phpstan-stubs/elementor.php`, registered in
    `.phpstan.neon`) declares the slice of Elementor's API this integration
    references, since Elementor is never a Composer dependency — note this
    is `scanFiles`, not `stubFiles`: the latter only refines signatures of
    classes PHPStan can already resolve, it cannot declare a wholly new
    class from nothing (confirmed by a failing minimal repro before landing
    on the right config key).
    **Bug found #3 (reported by the user after this milestone shipped: a
    `_load_textdomain_just_in_time` "too early" notice on both frontend and
    admin).** Traced with a temporary `doing_it_wrong_run` backtrace hook
    (mu-plugin) rather than guessed at: `ElementorProvider::boot()` read
    `SettingsService::get( 'elementor_enabled', ... )` directly in its own
    body — which runs at `plugins_loaded` priority 5, before `init` —
    and `SettingsService::get()`'s first call triggers `defaults()`, which
    walks every Settings section's `fields()`, several of which call
    `__( ..., 'kmd-docs-pro' )` for labels/descriptions (`GeneralSection`
    was the one the backtrace actually caught). WordPress 6.7+ flags any
    translation-function call for a domain before `init` as "too early".
    Fixed by moving the `elementor_enabled` check out of `boot()`'s own
    body and into each of the three hook callbacks it registers instead
    (`self::is_enabled()`), all of which already only fire at/after `init`
    in real usage — the same "never read a setting outside a hook
    callback" discipline every other provider's `SettingsService` read
    already follows (confirmed by auditing all of them; `ElementorProvider`
    was the one exception). `SettingsProvider::boot()`'s own eager
    `$settings->defaults()` fresh-install seed (same underlying hazard, not
    yet observed live but reachable on a truly fresh install with no
    `kmd_docs_pro_settings` option row yet) was hardened the same way while
    investigating, moved inside its existing `add_action( 'init', ... )`
    closure rather than running at `boot()` time.

## Public extension points (stable contract)

Actions: `kmd_docs_pro/booted` (Container), `/activated`, `/deactivated`,
`/uninstall`, `/upgraded` (from, to), `/rest/register_routes` (WP_REST_Server),
`/assets/enqueue_frontend`, `/document/registered_cpt`,
`/document/saved` (doc_id, Document|null), `/version/created` (doc_id, DocVersion|null).
Filters: `kmd_docs_pro/is_reader_context` (bool — now true on a `kmd_doc`
singular view AND the archive, since M3), `kmd_docs_pro/admin/screens` (list),
`kmd_docs_pro/settings/defaults` (array, now includes `brand_color` since M3),
`kmd_docs_pro/settings/schema` (key=>type), `kmd_docs_pro/document/tree`
(nested tree array), `kmd_docs_pro/document/breadcrumb` (list<Document>, doc_id),
`kmd_docs_pro/rest/permission/{route}` (bool, WP_REST_Request — route keys are
`{resource}.{action}`, e.g. `documents.create`). **New in M3**:
`kmd_docs_pro/template/locate` (string $path, string $name — `TemplateLoader`),
`kmd_docs_pro/view_model/{name}` (array, before render — `RenderingService`),
`kmd_docs_pro/render/{name}` (string $html, after render — `RenderingService`;
both were documented in HOOKS_REFERENCE.md since M1 but only wired up now),
`kmd_docs_pro/theme/tokens` (array — `ThemeService`), `kmd_docs_pro/header/links`
(list<array{label:string,url:string}> — `templates/partials/topbar.php`),
`kmd_docs_pro/document/popular` (list<Document> — `DocumentViewFactory`, an
analytics-integration seam; the default implementation just filters on the
`featured` flag). **New in M4**: `kmd_docs_pro/search/index_document`
(list<array{term,field,weight,positions}>, doc_id — `SearchIndexer`, lets an
integration add/remove indexed terms for a document), `kmd_docs_pro/search/rank`
(float $score, SearchHit $hit — per-hit score adjustment seam),
`kmd_docs_pro/search/results` (list<SearchHit>, string $query — final ranked
list before truncation to the requested limit; all three were documented in
HOOKS_REFERENCE.md since M1 but only wired up now, same pattern as M3's
rendering filters). Action: `kmd_docs_pro/search/reindexed` (int $indexed,
int $rows, float $duration — fires after `SearchIndexer::reindex_all()`
completes, not previously documented since reindexing itself didn't exist
before M4). **New in M5**: `kmd_docs_pro/blocks/register` (filters
`Blocks\BlockRegistry` after every built-in block is added — call `->add()`
to register more), `kmd_docs_pro/blocks/register_patterns` (filters
`Blocks\PatternRegistry` after every built-in pattern is added). **New in
M6**: `kmd_docs_pro/settings/register` (filters
`Admin\Settings\SettingsRegistry` after every built-in section is added —
call `->add()` to register a custom `SettingsSection`),
`kmd_docs_pro/settings/updated` (array $new, array $old — documented in
HOOKS_REFERENCE.md since M1 but only wired up now, fired by
`SettingsService::update()`), `kmd_docs_pro/analytics/most_viewed` (list,
int $limit), `kmd_docs_pro/analytics/searches_today` (int|null),
`kmd_docs_pro/analytics/failed_searches_today` (int|null — all three are
`Services\Analytics`'s tracking-backend integration seam, empty/null by
default). `kmd_docs_pro/admin/screens` (list — existed since M1, dormant
until this milestone actually populated it with the new top-level menu's
hook suffixes). **New in M7**: `kmd_docs_pro/media/download_count`
(int|null $count, int $attachment_id — `Services\Media\DownloadService`'s
tracking-backend integration seam, null by default),
`kmd_docs_pro/media/pdf_page_count` (int|null $count, int $attachment_id —
same pattern, for a PDF's page count). **New in M8**:
`kmd_docs_pro/version_group/created` (VersionGroup|null — fires after
`VersionGroupService::create()`), `kmd_docs_pro/breadcrumb/items`
(list<array{label,url}>, Document — filters the fully assembled trail
`BreadcrumbService::items_for()` returns, richer than the pre-existing
`kmd_docs_pro/document/breadcrumb` ancestor-only filter),
`kmd_docs_pro/related/frequently_read_together` (list<Document>, Document
$document, int $limit — `Services\RelatedContentService`'s co-view-tracking
integration seam, empty by default). **New in M9**:
`kmd_docs_pro/cache/hit`/`/cache/miss` (string $pool, string $key —
`CacheManager` developer instrumentation), `kmd_docs_pro/cache/invalidated`
(string $pool — after `flush_pool()`), `kmd_docs_pro/queue/job_dispatched`
(int $id, string $type), `kmd_docs_pro/queue/job_completed` (int $id,
string $type), `kmd_docs_pro/queue/job_failed` (int $id, string $type,
string $message), `kmd_docs_pro/maintenance/cleanup_completed` (array
$result — after `DatabaseMaintenanceService::run_cleanup()`),
`kmd_docs_pro/render/timing` (string $label, float $elapsed_ms — only
fires when `debug_profiling_enabled` is on), `kmd_docs_pro/version_group/changed`
(no args — fires after any version-group mutation, consumed by
`CacheInvalidator`), `kmd_docs_pro/navigation/overrides_saved` (string
$version_slug — fires after `NavigationBuilder::save_tree()`/`delete_tree()`,
consumed by `CacheInvalidator`). **New in M11.6**: `kmd_docs_pro/header/layout_saved`
(no args — fires after `HeaderBuilder::save_layout()`/`delete_layout()`,
consumed by `CacheInvalidator` to flush `POOL_RENDER`). **New in M11.8**:
`kmd_docs_pro/elementor/register_widgets` (filters
`Integrations\Elementor\ElementorWidgetRegistry` after every built-in KMD
widget is added — call `->add()` to register a custom Elementor widget; only
ever fires when Elementor is active, mirroring `kmd_docs_pro/blocks/register`'s
shape for Gutenberg).

## Media Framework cheat-sheet (M7)

- `inc/Services/Media/`: `MediaService` (attachment→responsive-image-data/
  file-metadata, the foundation every other Media service builds on),
  `ImageService` (size presets, alignment/radius/shadow modifier classes,
  blur-placeholder generation+caching), `GalleryService` (layout
  resolution, column-count clamping), `VideoService` (provider detection,
  chapter parsing/formatting), `DownloadService` (unified download/file
  view-model from either an attachment ID or free-text fields, download
  count), `AssetManager` (document-attachment relationships, category,
  version history, MIME/SVG upload validation), `LightboxService`
  (enabled-check + `data-kmd-lightbox-*` attribute builder). All seven are
  singletons bound in `Core\Providers\MediaProvider`.
- `ShortcodeService` now depends on all seven and delegates to them —
  `Services\Media\*` classes never render HTML themselves (that stays in
  `templates/partials/components/*.php`), only compute the view-model a
  partial needs.
- 27 shortcode tags total as of M7 (see `ShortcodeService::register_hooks()`
  for the full list) — `[kmd_image]`, `[kmd_file]`, `[kmd_assets]`/
  `[kmd_asset]`, `[kmd_compare]` are new; `[kmd_download]`, `[kmd_video]`,
  `[kmd_gallery]`/`[kmd_gallery_item]` were extended, not replaced.
- New frontend TS modules (`assets/ts/frontend/`): `lightbox.ts`,
  `gallery.ts` (carousel prev/next buttons only — other layouts are pure
  CSS), `compare.ts` (drag-handle). `video.ts` gained chapter-seek wiring
  and a captions `<track>`. New SCSS: `assets/scss/frontend/_media.scss`
  (gallery layout variants, Image Card, Lightbox, video chapters/
  transcript, Download Card layout variants, File Attachment, Asset Grid,
  Image Comparison) — base Download Card/Gallery/Video rules stay in
  `_components.scss` (M3), only restructured where the markup itself
  changed (Download Card's anchor became a wrapping `<div>` to fit an
  optional second "open PDF" link; Video's aspect-ratio-clipped box was
  renamed `.kmd-video__player` so the transcript, which must NOT be
  clipped, could move outside it).

## Navigation & Version cheat-sheet (M8)

- `inc/Models/{VersionGroup,Redirect}.php`, `inc/Repositories/{VersionGroupRepository,RedirectRepository}.php` —
  the two new tables (`kmd_docs_version_groups`, `kmd_docs_redirects`,
  migration `M0003_CreateNavigationTables`, DB version 3).
- `Services\VersionGroupService` — create/update/archive/restore/
  set_default/delete/clone_version/compare over version groups. Distinct
  from `Services\VersionManager` (per-document content snapshots, M2,
  unchanged) — see D-029 for why these are two different concepts.
- `Services\RedirectService` — create/update/delete/find_for_path/
  resolve_target_url/record_hit/record_slug_change. The last is called by
  `DocumentService::update()` automatically; everything else backs the
  Redirects admin page.
- `Services\NavigationBuilder` — the manual override tree store (one
  `Options` key, `navigation_overrides`, keyed by version slug). Never
  read directly by the sidebar — `Services\NavigationService::tree_for()`
  is the read path every renderer should call.
- `Services\NavigationService::tree_for( string $version_slug )` — returns
  the normalized `{type, document, label, url, icon, children}` node list
  `templates/partials/sidebar.php` renders. Prefers a `NavigationBuilder`
  override, falls back to `HierarchyManager::tree()` filtered by version.
- `Services\RelatedContentService::related()`/`frequently_read_together()` —
  the Related Articles engine. `Services\LinkAuditService::scan()`/
  `cached_results()` — the Broken Link Detector, transient-cached 24h.
  `Services\BreadcrumbService::items_for()` — the full breadcrumb
  assembly (Home/version/category/ancestors/current).
- `Services\ReadingHistoryService` — a two-method settings gate only
  (`is_enabled()`/`continue_reading_enabled()`); the actual history lives
  in `localStorage` via `assets/ts/frontend/reading-history.ts`, never on
  the server.
- `Core\Providers\NavigationProvider` — binds all of the above, registers
  the `kmd_version` query var, and resolves redirects on `template_redirect`
  gated by `is_404()`.
- 4 new admin pages (`inc/Admin/{VersionsPage,NavigationBuilderPage,RedirectManagerPage,LinkAuditPage}.php`),
  wired into the existing `AdminMenu`/`Screens`/`AdminProvider` (M6) —
  no new provider needed for the admin-page layer itself.
- New frontend TS: `version-selector.ts`, `reading-history.ts`. New admin
  TS: `navigation-builder.ts` (native HTML5 Drag and Drop, no library).
  New SCSS: `assets/scss/frontend/_navigation.scss` (version selector,
  sidebar heading nodes, related articles, continue-reading, reading-
  complete badge), `assets/scss/admin/_navigation-builder.scss`.

## Performance & Scalability cheat-sheet (M9)

- `inc/Services/Caching/{CacheKeys,CacheManager,CacheInvalidator,RenderCache}.php` —
  namespace `Services\Caching` (NOT `Services\Cache` — collides with the
  existing `Services\Cache` class, see D-030). `CacheManager::remember(pool,
  suffix, callback, ?ttl)` is the one method almost everything calls;
  `flush_pool(pool)`/`flush_all()` invalidate via an epoch bump, not literal
  key deletion. Nine pools, all as `CacheKeys::POOL_*` constants — no
  `sidebar` pool (covered by `nav_tree`, see D-030).
- `CacheInvalidator::register_hooks()` (called from `CacheProvider::boot()`)
  is the ONLY place that maps "what changed" to "which pools flush" — add a
  new invalidation rule there, never inline in the service that changed.
- `RenderCache::remember_page(suffix, callback)` — full-page HTML cache,
  gated by the `render_cache_enabled` setting; `CacheManager`'s own
  "never cache for an editor" rule still applies underneath.
- `inc/Models/Job.php`, `inc/Repositories/JobRepository.php` — the
  `kmd_docs_jobs` table (migration `M0004_CreateJobsQueueTable`, DB version
  4). `claim_batch()`/`mark_completed()`/`mark_failed()`/`cancel()`/`retry()`.
- `inc/Services/Queue/{QueueService,JobHandlerRegistry,BackgroundProcessor}.php` —
  `QueueService::dispatch(type, payload, opts)` is the only enqueue API
  other code should call. Built-in handler types registered by
  `Core\Providers\QueueProvider`: `search_reindex_batch`,
  `search_index_document`, `cache_warm`, `db_maintenance`. A handler
  returning `['done' => false, 'next_payload' => [...]]` self-chains.
- `Services\SearchIndexer::reindex_batch( int $offset, ?int $batch_size )` —
  one page of a reindex; `reindex_all()` loops it synchronously,
  `search_reindex_batch` loops it across cron ticks. `SearchIndexRepository::META_INDEXED_AT`
  is the shared bookkeeping-meta key constant (writer: `SearchIndexer::index_document()`;
  reader: `SearchMaintenanceService::find_stale()` via `SearchIndexRepository::stale_document_ids()`).
- `inc/Services/Maintenance/{DatabaseMaintenanceService,OptimizationService,QueryProfiler}.php` +
  `inc/Repositories/MaintenanceRepository.php` — `run_cleanup()`/`preview()`/
  `table_stats()`, `recommendations()`, `summary()` (query timing, needs
  `SAVEQUERIES` + `debug_profiling_enabled` both true).
- 3 new providers, no ordering constraint (lazy resolution, see D-030):
  `CacheProvider`, `QueueProvider` (owns the `kmd_docs_pro_minutely` cron
  schedule + `QueueProvider::CRON_HOOK`), `MaintenanceProvider` (owns the
  daily cron + `MaintenanceProvider::CRON_HOOK`) — both cron hooks are in
  `Deactivator::SCHEDULED_HOOKS`.
- `Admin\HealthPage` gained Recommendations/Cache/Search/Database/
  Rendering/Background Jobs sections and 3 new `admin_post` actions (job
  cancel/retry, run-maintenance-now) — same capability+nonce guard pattern
  every other admin page uses.
- `Support\Timer::measure(callback)` — generic timing utility, used by
  `RenderingProvider::timed_render()` to fire `kmd_docs_pro/render/timing`
  only when `debug_profiling_enabled` is on.

## Container cheat-sheet

- `singleton(id, factory?)`, `bind(id, factory?)`, `instance(id, object)`,
  `alias(from, to)`, `make(id, params)`, `get(id)`, `has(id)`, `forget(id)`.
- Unbound concrete classes autowire via reflection. Scalar constructor args must
  be supplied by an explicit factory (see `CoreProvider`).
- Throws `NotFoundException` (PSR-11 `NotFoundExceptionInterface`) for unknown
  ids and `ContainerException` for unresolvable/circular dependencies.

## Folder tree (M9)

```
kmd-docs-pro/
├── kmd-docs-pro.php          # bootstrap (guards, constants, autoload, handoff)
├── uninstall.php             # WP_UNINSTALL_PLUGIN entry → Plugin::uninstall()
├── phpstan-bootstrap.php     # PHPStan-only: redeclares KMD_DOCS_PRO_* constants (M2.5) — keep in sync with kmd-docs-pro.php
├── composer.json / composer.lock   # psr-4 + files autoload, dev tooling (lock committed since M2; M5: analyse script passes --memory-limit=1G)
├── package.json              # Vite/TS/SCSS build tooling (v0.10.0)
├── vite.config.js            # M6: +admin/admin-style entries; wordpressExternals() Rollup plugin (M5, unrelated to the admin bundle) externalizes @wordpress/* against window.wp.*
├── .phpcs.xml / .phpstan.neon      # unchanged this milestone — inc/Core/Providers/NavigationProvider.php and every new M8 class are already covered by the existing `inc` path in both
├── config/
│   └── app.php               # app config (name, slug, asset entries incl. M6 admin/admin_style, rest ns)
├── logs/                     # runtime logs (ships with .gitkeep only)
├── blocks/                   # M5 — one subdir per block, block.json only (apiVersion 3, category "kmd-docs-pro")
│   ├── callout/, badge/, divider/, card/, card-grid/,
│   ├── accordion/, accordion-item/, tabs/, tab/,
│   └── code/, code-group/, api-endpoint/
├── templates/                 # M3 — theme-overridable at get_stylesheet_directory()/kmd-docs-pro/{name}.php
│   ├── single-kmd-doc.php     # full <!DOCTYPE html> document — M6: +favicon link, +custom_css style block, +debug comment, +density/font-scale/typography attrs, +show_reading_progress gate — M11: +footer_html
│   ├── archive-kmd-doc.php    # docs home/archive, real empty state — same M6 additions as single-kmd-doc.php — M11: +footer_html, icon rendering via IconHelper (D-032)
│   └── partials/
│       ├── sidebar.php        # M6: +logo/dark-logo image swap, +sticky/static class, +collapsed_default — M8: rewritten to render NavigationService's normalized {type,document,label,url,icon,children} nodes (document/category/link/heading) instead of raw {document,children} tuples; real version-selector <select> — M11: nav-item icon rendered via IconHelper::render() instead of raw dashicons span (D-032)
│       ├── toc-rail.php       # M6: +toc_behavior data attr, +show_feedback_widget gate
│       ├── search-modal.php   # M6: +debounce_ms/history_enabled data attrs
│       ├── breadcrumb.php     # M8: no longer assembles the item list itself — only renders what BreadcrumbService::items_for() returns
│       ├── related-articles.php # M8 — new: Related Articles section, reuses the Card Grid/Card visual language — M11: icon via IconHelper
│       ├── footer.php         # M11 — new: permanent "Powered by KMD Docs Pro" credit, no opt-out (D-032) — M11.6: +optional "Contact Support" link above it (support_label/support_url settings, D-036)
│       ├── topbar.php         # M11: two-line brand lockup (D-032) — M11.4: bold bloginfo('name') + small uppercase documentation_title subtitle (D-034) — M11.5: dropped subtitle line, github_url/profile_url icon buttons — M11.6: bloginfo('name') removed entirely (site_name is now the sole brand line); rebuilt as a lookup table of per-type render closures + a loop over Services\HeaderService::items(), so item order/visibility is a runtime property (Header Builder override or fixed default) instead of fixed source order (D-036)
│       ├── prev-next.php
│       └── components/        # 27 partials — card.php icon rendering moved to IconHelper (M11, D-032); every `<svg><use>` call site converted to Icon::render() (M11.4, D-034)
├── assets/
│   ├── (no icons/ dir — sprite.svg deleted M11.4, D-034; icon paths now live in inc/Support/Icon.php + assets/ts/shared/icons.ts)
│   ├── scss/
│   │   ├── frontend/           # tokens (M6: +accent-secondary, +density/font-scale/typography attribute rules; M11: +shadow-xs/-xl, +radius-xl, +surface-raised, +overlay, +ease-out, +ls-tight/-wide, +success/warning/danger-text dark-mode-safe variants, D-032), base, layout (M6: +sidebar--static; M11: +ultrawide content/TOC ceiling, +footer), sidebar (M6: +logo-image swap; M11: active-item border indicator, thin scrollbar, toggle/header polish), topbar (M11: hover transitions), prose (M11: RTL logical-property fixes, blockquote tint, letter-spacing tokens), components (M6: badge--new uses accent-secondary; M7: download-card/video restructured for the new markup; M11: callout tinted backgrounds, API-method colors token-based, empty-state icon accent), media.scss (M7), navigation.scss (M8 — new: version selector, sidebar section headings, related articles, continue-reading, reading-complete badge), code (M11: copy-success tint, thin scrollbar, mobile padding), search-modal (M11: backdrop blur, active-result indicator), home
│   │   ├── editor/              # M5 — editor-canvas-only chrome; unchanged this milestone
│   │   └── admin/                # M6 — `.kmd-admin`-scoped admin bundle: tokens (fresh light-only token set, not imported from frontend — separate builds), layout, cards, tables, forms, tabs, buttons, empty-states, navigation-builder.scss (M8 — new: Sidebar Builder drag-and-drop tree editor), header-builder.scss (M11.6 — new: Header Builder flat-list editor, D-036)
│   └── ts/
│       ├── frontend/            # dom, sidebar, theme, toc (M6: +toc_behavior gate), search (M6: +debounce/history from data attrs), tabs, copy, tables, video (M6: +autoplay_muted; M7: +chapter-seek, captions track, __player-scoped queries), highlight, main (M7: +3 new inits, M8: +2 more), lightbox.ts, gallery.ts, compare.ts (M7), version-selector.ts (M8 — new: version <select> → ?kmd_version= navigation), reading-history.ts (M8 — new: localStorage recently-viewed/completion/continue-reading)
│       ├── editor/               # M5 — no-JSX (createElement), one folder per block; unchanged this milestone
│       └── admin/                # M6 — main.ts (entry, M8: +1 init, M11.6: +1 init), settings-tabs.ts (panel switching + ?tab= sync), media-picker.ts (wraps wp.media(), ambient Window.wp.media shim), color-picker.ts (native color input <-> hidden value sync), navigation-builder.ts (M8 — new: native HTML5 Drag and Drop tree editor + keyboard move-up/down buttons), header-builder.ts (M11.6 — new: flat-list editor, drag-and-drop + keyboard move-up/down from day one since there's no nesting to make keyboard-inaccessible, D-036)
└── inc/
    ├── Core/
    │   ├── Plugin.php                 # composition root + lifecycle
    │   ├── Container.php              # PSR-11 DI container
    │   ├── Config.php                 # dot-notation config
    │   ├── Environment.php            # env detection
    │   ├── Requirements.php           # PHP/WP/ext checks
    │   ├── Hooks.php                  # action/filter wrapper (event bus)
    │   ├── Logger.php                 # PSR-3-style JSON logger
    │   ├── ErrorHandler.php           # plugin-scoped fatal handler
    │   ├── TemplateLoader.php         # M3 — theme-override template resolution
    │   ├── Contracts/
    │   │   ├── ServiceProvider.php    # register()/boot()
    │   │   └── Bootable.php           # register_hooks() — first real users: inc/Admin/*
    │   ├── Providers/
    │   │   ├── AbstractServiceProvider.php
    │   │   ├── LoggingProvider.php    # logger + error handler
    │   │   ├── DatabaseProvider.php   # CPT/taxonomy registration, migrations, repository bindings (M2)
    │   │   ├── CoreProvider.php       # core service bindings + i18n + upgrade
    │   │   ├── DocumentationProvider.php  # service bindings, admin hooks, REST route registration (M2)
    │   │   ├── SettingsProvider.php   # M6 — rewritten: binds SettingsRegistry (12 sections) + SettingsService, registers the option with WP's Settings API delegating to SettingsService
    │   │   ├── AssetProvider.php      # asset mechanism (manifest, module tag) — M6: +IconSprite singleton — M11.4: IconSprite binding removed (D-034)
    │   │   ├── FrontendProvider.php   # reader enqueue policy + is_reader_context — M6: +admin_bar_menu "View Documentation" link
    │   │   ├── AdminProvider.php      # M6 — rewritten: registers AdminMenu/SettingsPage/ToolsPage hooks, admin bundle enqueue policy, wp_enqueue_media() on the Settings screen — M11.6: +HeaderBuilderPage registration/hooks, +header-builder.ts i18n strings (D-036)
    │   │   ├── RestProvider.php       # REST namespace + route seam
    │   │   ├── HealthProvider.php     # M6: +6 checks (database_tables, search_index, permalinks, uploads_writable, scheduled_events, rest_api)
    │   │   ├── RenderingProvider.php  # M3 — rendering pipeline + template_redirect takeover — M6: navigation-setting gating, custom_css/favicon/debug-comment wiring, IconSprite (brand_color filter extension removed, D-027) — M9: full page HTML wrapped in RenderCache::remember_page(), timed_render() fires kmd_docs_pro/render/timing — M11: $site_name sourced from documentation_title setting (not config/app.php's app.name), +footer_html chrome key (D-032) — M11.4: icon_sprite chrome key + IconSprite dependency removed (D-034)
    │   │   ├── SearchProvider.php     # M4 — binds search services, indexing hooks, /search/* REST routes, demo content tool wiring
    │   │   ├── BlocksProvider.php     # M5 — binds/registers the 12 blocks + 8 patterns, "KMD Docs Pro" inserter category, editor/editor-style asset handles, shortcode migration tool wiring
    │   │   ├── ElementorProvider.php  # M11.8 — soft dependency, no-ops entirely unless Elementor is active (D-039): binds ElementorSupport/ElementorContentResolver/20 widgets, adds 'elementor' CPT support, registers the "KMD Docs" panel category + all widgets
    │   │   ├── MediaProvider.php      # M7 — binds the 7 Services\Media\* singletons; hooks upload_mimes + wp_handle_upload_prefilter for MIME/SVG upload validation
    │   │   ├── NavigationProvider.php # M8 — binds all 8 Navigation/Version services, registers the kmd_version query var, resolves redirects on template_redirect (gated on is_404())
    │   │   ├── CacheProvider.php      # M9 — new: binds CacheManager/RenderCache/CacheInvalidator, registers CacheInvalidator's hooks
    │   │   ├── QueueProvider.php      # M9 — new: binds queue services, registers the kmd_docs_pro_minutely cron schedule + every built-in job handler
    │   │   └── MaintenanceProvider.php # M9 — new: binds maintenance services, registers the daily cleanup/repair cron
    │   └── Lifecycle/
    │       ├── Installer.php          # idempotent install
    │       ├── Activator.php          # activation hook
    │       ├── Deactivator.php        # deactivation hook (non-destructive)
    │       ├── Uninstaller.php        # gated data teardown
    │       └── Upgrader.php           # in-place upgrade safety net (now also reconciles capabilities)
    ├── Database/
    │   ├── Schema.php                 # CPT/taxonomy/meta/table definitions (M2, data-only)
    │   ├── Migrator.php               # migration runner
    │   └── Migrations/
    │       ├── M0001_CreateVersionsTable.php
    │       ├── M0002_CreateSearchIndexTable.php   # schema since M2; SearchIndexer (M4) is the first code to actually write to it
    │       ├── M0003_CreateNavigationTables.php   # M8 — kmd_docs_version_groups + kmd_docs_redirects (DB version 3)
    │       └── M0004_CreateJobsQueueTable.php     # M9 — kmd_docs_jobs (DB version 4)
    ├── Models/                        # M2 — immutable value objects
    │   ├── Document.php                # M4: +keywords()/aliases()
    │   ├── DocCategory.php
    │   ├── DocVersion.php              # per-document content snapshot (M2) — distinct from VersionGroup (M8), see D-029
    │   ├── SearchHit.php               # M4 — ranked search result value object
    │   ├── VersionGroup.php            # M8 — a named documentation stream (slug/label/status/is_default/sort_order)
    │   ├── Redirect.php                # M8 — source_path → post|url target, status_code, hit_count
    │   └── Job.php                     # M9 — a queued unit of background work (type/status/payload/result/progress/attempts)
    ├── Repositories/                  # M2 — all persistence for one storage unit
    │   ├── DocumentRepository.php     # WP_Post/WP_Query, no raw SQL — M4: +keywords/aliases meta sync
    │   ├── CategoryRepository.php     # term API, no raw SQL
    │   ├── DocVersionRepository.php   # $wpdb->prepare() against kmd_docs_versions — M6: +count_all()/count_versioned_documents() (Dashboard version overview)
    │   ├── SearchIndexRepository.php  # M4 — $wpdb->prepare() against kmd_docs_search_index — M8: +terms_for_document(); M9: +orphaned_doc_ids()/stale_document_ids(), META_INDEXED_AT const
    │   ├── VersionGroupRepository.php # M8 — $wpdb->prepare() against kmd_docs_version_groups
    │   ├── RedirectRepository.php     # M8 — $wpdb->prepare() against kmd_docs_redirects — M9: +orphaned()
    │   ├── JobRepository.php          # M9 — new: $wpdb->prepare() against kmd_docs_jobs, claim_batch()'s claim-then-verify pattern
    │   └── MaintenanceRepository.php  # M9 — new: expired-transient discovery, custom-table row counts (wp_options/wp_posts/wp_postmeta reads)
    ├── Rest/                          # M2
    │   ├── AbstractController.php     # shared kmd_docs_pro/rest/permission/{route} filter
    │   ├── DocumentController.php     # M4: +keywords/aliases schema fields
    │   ├── CategoryController.php
    │   └── SearchController.php       # M4 — /search, /search/suggestions, /search/recent, /search/reindex, /search/status
    ├── Admin/                         # M2 — first Bootable consumers
    │   ├── DocumentColumns.php        # columns/sort/filter/bulk actions/quick-edit UI
    │   ├── DocumentMetaBox.php        # meta box UI + the sole save_post_kmd_doc handler — M4: +keywords/aliases fields
    │   ├── DemoContentTool.php        # M4 — "Documentation → Demo Content" admin-post.php tool
    │   ├── ShortcodeMigrationTool.php # M5 — per-document "Convert Shortcodes to Blocks" row action, admin-post.php handler
    │   ├── Screens.php                # M6 — page-slug constants + url() helper, the one place a slug is a literal string — M8: +VERSIONS/NAVIGATION/REDIRECTS/LINK_AUDIT — M11.6: +HEADER (D-036)
    │   ├── AbstractAdminPage.php       # M6 — shared page shell: icon sprite inlined once, render_header(), icon() helper — M11.4: sprite dependency removed, icon() now calls Support\Icon::render() (D-034)
    │   ├── AdminMenu.php               # M6 — registers the top-level "KMD Docs Pro" menu — M8: +4 submenus (Versions/Navigation/Redirects/Link Audit, 8 total) — M11.6: +Header submenu (9 total, D-036)
    │   ├── DashboardPage.php           # M6 — welcome panel, quick actions, 6 real-data widgets
    │   ├── SettingsPage.php            # M6 — generic tabbed settings form, one <form> for all 12 sections, field-type renderer
    │   ├── ToolsPage.php               # M6 — rebuild index / regenerate demo / clear caches / debug export
    │   ├── HealthPage.php              # M6 — full Health registry table + environment info + optional REST route list — M9: +Recommendations/Cache/Search/Database/Rendering/Background Jobs sections, job cancel/retry + run-maintenance admin_post actions
    │   ├── ImportExportTool.php        # M6 — real JSON export/import of settings/categories/documents/versions
    │   ├── VersionsPage.php            # M8 — new: create/clone/archive/restore/set-default/delete/compare version groups
    │   ├── NavigationBuilderPage.php   # M8 — new: renders #kmd-nav-builder (drag-drop tree editor), save/reset admin-post handlers
    │   ├── HeaderBuilderPage.php       # M11.6 — new: renders #kmd-header-builder (flat-list editor), save/reset admin-post handlers (D-036)
    │   ├── RedirectManagerPage.php     # M8 — new: list/create/delete redirects
    │   ├── LinkAuditPage.php           # M8 — new: run scan / show cached LinkAuditService results
    │   └── Settings/                   # M6 — the Settings Engine
    │       ├── Contracts/SettingsSection.php   # slug()/label()/icon()/description()/fields()/custom_html()
    │       ├── AbstractSettingsSection.php      # default description()/custom_html() ('')
    │       ├── SettingsRegistry.php             # holds registered sections, field() cross-section lookup
    │       └── Sections/                        # 12 built-in sections — General, Appearance, Branding, Reader, Search, Editor, Media (M7: +6 fields, 9 total), Navigation (M8: +6 fields, 12 total), Performance (M9: +6 fields, 9 total), Advanced, Developer, ImportExport
    ├── Blocks/                        # M5 — Gutenberg block framework (ARCHITECTURE.md §7a)
    │   ├── Contracts/Block.php        # name()/metadata_path()/render()
    │   ├── AbstractBlock.php          # base class — protected const SLUG is the only per-block override needed for name()/metadata_path()
    │   ├── BlockRegistry.php          # holds registered blocks, calls register_block_type() on init
    │   ├── PatternRegistry.php        # holds registered pattern categories + patterns, calls register_block_pattern[_category]() on init
    │   ├── BlockCommentBuilder.php    # self_closing()/paired() block-comment serialization — shared by ShortcodeMigrator and DocumentationPatterns
    │   ├── DocumentationPatterns.php  # builds the 8 starter patterns from the 12 blocks below + WP core blocks
    │   └── {Callout,Badge,Divider,Card,CardGrid,Accordion,AccordionItem,Tabs,Tab,Code,CodeGroup,ApiEndpoint}Block.php
    ├── Integrations/
    │   └── Elementor/                 # M11.8 — soft-dependency content-authoring integration (D-039)
    │       ├── ElementorSupport.php           # is_active()/document_is_built_with_elementor() — the one detection surface
    │       ├── ElementorContentResolver.php   # content_html_for(Document): ?string via Frontend::get_builder_content_for_display()
    │       ├── ElementorWidgetRegistry.php    # holds registered widgets, calls Widgets_Manager::register() on elementor/widgets/register
    │       └── Widgets/
    │           ├── AbstractKmdWidget.php      # lazy kmd_docs_pro_container() service resolution (not constructor injection — see D-039), render_via(), expand_shortcodes()
    │           └── {Callout,Notice,Badge,Divider,Card,CardGrid,Accordion,Tabs,Steps,Timeline,Code,CodeGroup,ApiEndpoint,Table,Button,DownloadCard,FileAttachment,Gallery,ImageComparison,LinkPreview}Widget.php
    ├── Exceptions/
    │   ├── PluginException.php
    │   ├── ContainerException.php
    │   ├── NotFoundException.php
    │   └── RequirementsException.php
    ├── Interfaces/
    │   ├── LoggerInterface.php        # PSR-3-shaped (no psr/log dep)
    │   └── MigrationInterface.php
    ├── Security/
    │   ├── Capabilities.php           # custom caps + role grants (full granular set since M2)
    │   └── Nonces.php                 # namespaced nonces — M5: +url() (wp_nonce_url() wrapper, used by ShortcodeMigrationTool's/ImportExportTool's row/link actions)
    ├── Services/
    │   ├── Options.php                # prefixed options — M6: the safe leaf-dependency read path for HierarchyManager/DocumentService (see D-027)
    │   ├── Cache.php                  # object cache wrapper — the low-level primitive CacheManager (M9) builds on, unchanged itself
    │   ├── Transients.php             # transient wrapper
    │   ├── Caching/                   # M9 — new: the Enterprise Caching Layer (namespace Services\Caching, not Services\Cache — see D-030)
    │   │   ├── CacheKeys.php          # pool name constants + per-concern key-suffix builders
    │   │   ├── CacheManager.php       # remember()/warm()/forget()/flush_pool()/flush_all(), epoch-stamped keys, "never cache for an editor" rule
    │   │   ├── CacheInvalidator.php   # the ONE place every pool-invalidation rule lives (hook-driven)
    │   │   └── RenderCache.php        # full-page HTML cache built on CacheManager (pool `render`)
    │   ├── AssetService.php           # Vite manifest → enqueue — M5: +register_entry()/register_style()
    │   ├── Health.php                 # health registry
    │   ├── SlugManager.php            # M2 — unique slugs via WP core collision detection
    │   ├── UrlManager.php             # M2 — permalink/edit/REST links
    │   ├── HierarchyManager.php       # M2 — cached tree, breadcrumbs, prev/next — M6: hierarchy_cache_enabled gate via Options (not SettingsService, see D-027) — still caches via Cache directly, not migrated to CacheManager (M9)
    │   ├── DocumentService.php        # M2 — sanitized document CRUD orchestration — M6: documents_per_page/reading_speed_wpm via Options — M8: +RedirectService dep, auto-records a redirect on permalink change
    │   ├── CategoryService.php        # M2 — sanitized category CRUD orchestration
    │   ├── VersionManager.php         # M2 — snapshot-only per-document version foundation — unchanged M8 (distinct from VersionGroupService, see D-029)
    │   ├── RenderingService.php       # M3 — view-model/render/output filter pipeline
    │   ├── ThemeService.php           # M3 — brand color, CSS custom property tokens, FOUC-prevention bootstrap script — M6: +9 Appearance/Branding token overrides, logo/favicon URLs, density/font-scale/typography, default_theme_mode
    │   ├── HeadingProcessor.php       # M3 — single-pass DOMDocument heading-anchor + TOC extraction
    │   ├── DocumentViewFactory.php    # M3 — per-document view-model assembly — M9: heading/TOC cache moved from raw Cache to CacheManager pool `toc` — popular()/recently_updated() reused as-is by M8's Related Content Engine — M11.8: ElementorContentResolver checked first, `the_content` fallback unchanged (D-039)
    │   ├── ShortcodeService.php       # M3 — registers 27 shortcode tags (M7: +5) — M6: SettingsService-backed defaults for code language/numbers/wrap, gallery columns/lazy-load, video autoplay-muted; M7: injects all 7 Media services, delegates video-provider detection to VideoService
    │   ├── SearchIndexer.php          # M4 — tokenizer + weighted index writer — M6: reindex_batch_size via SettingsService — M9: reindex_batch() extracted (one page at a time, self-chaining via the queue), stamps SearchIndexRepository::META_INDEXED_AT — M11.8: ElementorContentResolver checked first, do_blocks/do_shortcode fallback unchanged (D-039)
    │   ├── SearchMaintenanceService.php # M9 — new: find_stale()/find_orphaned()/repair()/stats() — the "stale index detection"/"automatic repair" layer
    │   ├── SearchService.php          # M4 — ranked/visibility-filtered reads — M6: result-count/cache-ttl/history/highlighting via SettingsService
    │   ├── DemoContentGenerator.php   # M4 — 10-category, ~130-document realistic demo tree + auto-reindex
    │   ├── ShortcodeMigrator.php      # M5 — converts the 11 TAG_MAP shortcode tags to block-comment form, recursively; unlisted tags round-trip untouched
    │   ├── SettingsService.php        # M6 — the Settings Engine: defaults()/schema()/sanitize()/update()/get(), derived generically from every registered SettingsSection
    │   ├── Analytics.php              # M6 — most_viewed()/searches_today()/failed_searches_today() (real hookable seam, empty until a tracker is wired), popular_categories() (real data)
    │   ├── Media/                     # M7 — the Media Framework, every method a typed wrapper over a WP core attachment/upload API
    │   │   ├── MediaService.php       # attachment→responsive-image-data (wp_get_attachment_image_src/_srcset/_sizes) + file metadata (size/mime/type-label)
    │   │   ├── ImageService.php       # size presets, alignment/radius/shadow modifier classes, blur-placeholder generation+caching (wp_get_image_editor)
    │   │   ├── GalleryService.php     # layout resolution (grid/masonry/carousel incl. "slider" alias/justified), column-count clamping
    │   │   ├── VideoService.php       # provider detection (moved from ShortcodeService), chapter parsing/formatting (self-hosted video only)
    │   │   ├── DownloadService.php    # unified download/file view-model (attachment ID or free-text), download_count()/pdf_page_count() hookable seams
    │   │   ├── AssetManager.php       # document-attachment relationships/category/version history (post meta), MIME + real DOMDocument-based SVG validation
    │   │   └── LightboxService.php    # enabled-check + data-kmd-lightbox-* attribute builder
    │   ├── VersionGroupService.php    # M8 — new: version-group CRUD, clone_version() (topological document duplication), compare() (clone-lineage-matched structural diff) — M11.8: clone_version() also copies _elementor_data/etc. postmeta via wp_slash() (D-039 — two real bugs found here during live verification)
    │   ├── RedirectService.php        # M8 — new: redirect CRUD, find_for_path()/resolve_target_url() (fresh get_permalink() every hit), record_slug_change()
    │   ├── NavigationBuilder.php      # M8 — new: validated per-version override tree store (one Options key, navigation_overrides)
    │   ├── HeaderBuilder.php          # M11.6 — new: validated flat topbar layout override store (one Options key, header_layout, D-036)
    │   ├── HeaderService.php          # M11.6 — new: resolves HeaderBuilder override or the fixed default 7-item order (D-036)
    │   ├── NavigationService.php      # M8 — new: tree_for() — the sidebar's actual read path (override, else auto-generated + version-filtered) — M9: tree_for() result cached via CacheManager pool nav_tree
    │   ├── RelatedContentService.php  # M8 — new: related() (shared category/tag/indexed-term ranking), frequently_read_together() (hookable seam) — M9: related() cached via CacheManager pool related
    │   ├── LinkAuditService.php       # M8 — new: scan() (internal links + Media Framework attachment refs), cached_results() (24h transient)
    │   ├── BreadcrumbService.php      # M8 — new: items_for() — full trail assembly (Home/version/category/ancestors/current), breadcrumb.php now only renders it — M9: items_for()'s assembly step cached via CacheManager pool breadcrumb
    │   ├── ReadingHistoryService.php  # M8 — new: a 2-method settings gate only; the real history lives client-side (reading-history.ts)
    │   ├── Queue/                     # M9 — new: the Background Processing Engine (WP-Cron-backed, no third-party queue dependency)
    │   │   ├── QueueService.php       # dispatch()/cancel()/retry()/list()/counts() — the only enqueue API other code should call
    │   │   ├── JobHandlerRegistry.php # maps a job `type` string to its handler callable
    │   │   └── BackgroundProcessor.php # the cron-hooked consumer: claims a batch, runs handlers, retries with backoff
    │   └── Maintenance/               # M9 — new: Database Optimization
    │       ├── DatabaseMaintenanceService.php # run_cleanup()/preview()/table_stats()
    │       ├── OptimizationService.php # recommendations() — turns raw signals into plain-English advice
    │       └── QueryProfiler.php      # summary() — SAVEQUERIES + debug_profiling_enabled gated
    ├── Support/
    │   ├── Paths.php                  # filesystem paths (traversal-safe) — M5: +blocks() for block.json lookup
    │   ├── Urls.php                   # URL builder
    │   ├── Sanitizer.php              # input sanitization — M5: +line_range() — M6: +select()/attachment_id()/css()
    │   ├── Request.php                # superglobal access
    │   ├── Response.php               # REST/JSON responses
    │   ├── Filesystem.php             # WP_Filesystem wrapper
    │   ├── Icon.php                    # M11.4 — new: self-contained inline SVG icon library, `render($name, $args)`, replaces IconSprite entirely (D-034)
    │   ├── IconHelper.php             # M11 — new: render(slug) builds <svg><use> sprite markup from a document/nav-item icon slug, replacing frontend <span class="dashicons ...">, see D-032 — M11.4: rewired to call Icon::render() instead of building <use href> markup, public contract unchanged (D-034)
    │   └── Timer.php                  # M9 — new: measure(callback) — generic timing utility, used by RenderingProvider's render-timing hook
    └── Helpers/
        └── functions.php             # kmd_docs_pro(), kmd_docs_pro_container()
```

## Gotchas for the next session

- `inc/Helpers/functions.php` loads ONLY via composer's `files` autoload — never
  add logic that assumes it is class-autoloaded.
- The Vite manifest lives at `dist/manifest.json`; `AssetService` returns `null`
  for unknown entries and enqueues nothing when the manifest is absent, so asset
  wiring is safe before the first `npm run build`.
- **`composer install` now works** (M2 session had real Packagist access) —
  `vendor/` and `composer.lock` are real. `composer lint`/`composer analyse`
  also now actually run project-wide with zero args (M2.5 fixed both configs
  referencing not-yet-created `admin/`/`frontend`/`blocks` paths — see D-023).
  Before adding a directory to those configs, confirm it exists.
- `phpcs:ignore` as a **standalone comment on the line before** a statement
  only suppresses errors reported on that comment's own line — for a
  multi-line `throw`/statement, either collapse it to one line or put the
  `phpcs:ignore` as a trailing comment on the exact line the error is
  reported against (see D-023's `Core\Container` fixes).
- **Never call anything that triggers `wp_update_post()` from inside a
  `save_post_kmd_doc` handler** — it recurses. `DocumentMetaBox::save()`
  writes metadata via `DocumentRepository::save_meta()` /
  `DocumentService::save_meta_from_admin()` specifically to avoid this; don't
  route admin meta-box/quick-edit saves through `DocumentService::update()`.
- `Database\Schema` is pure data (arrays + SQL strings) — it must never call
  `register_post_type()`/`register_taxonomy()`/`dbDelta()` itself; that's
  `DatabaseProvider`'s job, kept separate so the schema can be unit-tested
  without WordPress bootstrapped once M11 lands.
- WPCS's DB-preparation sniffs only recognize `$wpdb->prepare()` when
  `$wpdb` is a bare local variable, not a `$this->wpdb->prepare()` property
  chain — `DocVersionRepository` assigns `$wpdb = $this->wpdb;` first for
  exactly this reason. Follow the same pattern in any future repository that
  touches a custom table directly.
- Use `$wpdb->prepare( '... %i ...', $table, ... )` (the identifier
  placeholder, WP 6.2+) for dynamic table names, never string
  interpolation — it satisfies phpcs, phpstan, and is actually safe.
- `WP_REST_Controller` does not declare a `$schema` property itself;
  subclasses must, and it must stay covariant with the parent stub's
  (non-nullable) `array` type. Use an empty array as the "not yet built"
  sentinel, not `null`, or level-8 PHPStan flags it. `inc/Rest/*.php`'s two
  documented `.phpstan.neon` ignores cover the remaining
  `php-stubs/wordpress-stubs` precision gaps (non-falsy-string route
  namespaces, permission-callback return types) — extend those existing
  scoped ignores for new controllers rather than adding ad hoc workarounds.
- **Rendering takes over via `template_redirect` + `exit`, not
  `template_include`** — `RenderingProvider` echoes a complete, self-contained
  `<!DOCTYPE html>` document for `kmd_doc` singular/archive requests. Anything
  added later that also wants to hook `template_redirect` for reader requests
  must fire *before* this callback or it will never run.
- `TemplateLoader::evaluate()` is a static method using `extract()` inside its
  own function scope purely to give the included template file local
  variables named after the view-model keys — this is the ONE place in the
  codebase `extract()` is allowed (`WordPress.PHP.DontExtract` is suppressed
  there with a justifying comment). Don't add a second `extract()` call
  anywhere else; route new template-local-variable needs through the same
  loader.
- `templates/*` files are excluded from `.phpcs.xml`'s `PrefixAllGlobals`
  scope (their scratch variables run in `TemplateLoader::evaluate()`'s
  function scope, not real global scope) — this exclusion does NOT apply to
  `inc/Helpers/functions.php`, which is still real global scope and still
  checked.
- See D-024 above for the three recurring PHPStan/PHPCS gotchas found while
  writing DOM-processing and template code this milestone (native DOM
  property names, `continue` inside alternative-syntax loops, and
  `isset()`-vs-documented-filter-shape false positives) — the same patterns
  will recur in any future template or DOM work.
- **`SearchIndexer` is the only writer of `kmd_docs_search_index`** — same
  invariant as "`DocumentRepository` is the only reader/writer of `kmd_doc`
  posts." Never call `SearchIndexRepository` directly from anywhere except
  `SearchIndexer`; if a future feature needs to read the index differently,
  add a method to `SearchService`, don't bypass the write-owner.
- **Query terms MUST be normalized via `SearchIndexer::extract_terms()`**,
  never a second hand-rolled tokenizer — `SearchService` calls it internally
  for exactly this reason. A query-side normalizer that drifts from the
  index-side one silently breaks matching (see D-025).
- See D-025 above for the three recurring PHPStan/PHPCS gotchas found while
  writing the search engine this milestone (multi-line `phpcs:ignore` for
  variable-held prepared SQL, `WP_Query::$posts`'s `int|WP_Post` stub type,
  and REST permission-check methods needing explicit return types when they
  don't override a real `WP_REST_Controller` parent method) — the same
  patterns will recur in any future custom-table-repository or REST-route
  work.
- **Before adding `Services\SettingsService` as a new dependency anywhere,
  check whether that class is reachable from `Admin\ImportExportTool`'s own
  dependency chain** (`DocumentService`/`CategoryService`/`HierarchyManager`/
  `CategoryRepository`/`DocumentRepository`/`DocVersionRepository`/`Nonces`)
  — if it is, depend on `Services\Options` directly instead (read the one
  key you need with a `stored[$key] ?? $default` pattern) to avoid
  recreating the circular dependency D-027 found and fixed. Any *other*
  class is safe to inject `SettingsService` into directly.
- **A new `SettingsSection` must never require a constructor dependency
  that itself (transitively) needs `SettingsService`/`SettingsRegistry`** —
  `SettingsRegistry`'s factory closure builds every registered section
  eagerly, so such a dependency is instantiated *while the registry is
  still being built*, before it's cached. If a section genuinely needs a
  heavy service, follow `ImportExportSection`'s pattern: accept
  `Core\Container` instead and resolve the heavy dependency lazily inside
  `custom_html()`/wherever it's actually used, never in the constructor.
- **The Settings page renders every section's fields into one `<form>`**
  (`Admin\SettingsPage`) — a new field type's renderer must not assume it's
  the only thing on the page, and `SettingsService::sanitize()`'s "absent
  bool key means unchecked, not a different tab" rule (see D-027) depends on
  this staying true. Don't split the settings form into multiple per-tab
  `<form>` elements without re-deriving that rule.
- **`DOMElement`/`DOMAttr::$localName` trips
  `WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase`**
  even though it's PHP's own native DOM extension property, not ours to
  rename — `AssetManager::validate_svg()` has two narrowly-scoped
  `phpcs:ignore` comments for exactly this. The same false positive will
  recur in any future DOM-walking code that reads `->localName` (a sibling
  gotcha to D-024's DOM-processing list, since `HeadingProcessor` didn't
  happen to touch this specific property).
- **Stylelint's `no-descending-specificity` rule fires across the whole
  file, not just within one selector block** — a shared "skeleton shimmer"
  rule written once for two different components (Gallery item + Image
  Card) couldn't be one grouped selector, because each component's own
  base rule needed to sit at a different specificity relative to it. Fixed
  by extracting the shared declarations into a `%placeholder` (`@extend`ed
  from each component's own correctly-ordered position) rather than one
  combined selector — the same fix shape applies to the Lightbox's
  `&:hover` state, which had to move out of the grouped base-style block
  and become its own combined selector placed *after* every individual
  positional rule (lower-specificity rules must appear first in the file).
- **`Services\Media\DownloadService`/`ImageService` both need
  `Services\SettingsService`, and neither sits anywhere near
  `Admin\ImportExportTool`'s dependency chain** — confirmed via the same
  Reflection-based DI-cycle harness used for D-027, re-run with all seven
  Media services and `ShortcodeService`'s new constructor params added to
  its checked-class list. Safe today; if a future Media service ever needs
  to depend on something `ImportExportTool`-adjacent
  (`DocumentService`/`CategoryService`/`HierarchyManager`/repositories),
  re-run that harness before assuming it's still safe.
- **`.kmd-video`'s aspect-ratio-clipped box is `.kmd-video__player`, not
  `.kmd-video` itself** (renamed in M7) — the outer `.kmd-video` is now an
  unclipped wrapper so the optional transcript `<details>` (a sibling of
  `__player`, not a child) never gets cut off by `overflow: hidden`. Any
  future addition to the video component that needs the full aspect-ratio
  box should target `__player`; anything that should sit below the video
  (not overlay it) should be a sibling of `__player`, not a child.
- **`kmd_doc` is one flat slug namespace — never assume a cloned/duplicated
  document can keep its source's slug.** `wp_unique_post_slug()` always
  renames a same-titled duplicate. Any future feature that needs to
  recognize "this document is a copy of that one" must use an explicit
  lineage marker (post meta, like `VersionGroupService`'s
  `_kmd_cloned_from`), never slug matching — see D-029's full trace of why
  this was discovered (while designing version-group `compare()`) and how
  it was fixed.
- **`Services\NavigationService::belongs_to_version()`'s "untagged
  document = default version" rule is load-bearing for backward
  compatibility.** Any future change to how a document's version is
  resolved for sidebar filtering must preserve this rule, or every
  pre-M8 document (all of which have `version_group() === ''`) will
  silently disappear from the sidebar the moment a site configures and
  defaults its first real version group.
- **`RenderingProvider`'s two `template_redirect` callbacks (the M3
  singular/archive takeover and M8's `NavigationProvider` 404-redirect
  check) are safe *only* because their trigger conditions
  (`is_singular`/`is_post_type_archive` vs. `is_404()`) are mutually
  exclusive.** If a future feature ever needs another `template_redirect`
  hook, check it doesn't overlap with either existing condition before
  assuming registration order doesn't matter.
- **A version group's `compare()` and `clone_version()` both call
  `DocumentService::list()`/`create()` — never `DocumentRepository`
  directly** — this was deliberate (reuse the already-sanitized service
  layer, hard rule #3), not an oversight. Any future version-group
  operation that needs to read/write documents should do the same, not
  drop down to the repository "for efficiency."
- **`SearchIndexRepository::terms_for_document()` was added specifically
  for `RelatedContentService`'s overlap scoring** — it queries by
  `doc_id`/`field`, the inverse of `score_documents()`'s by-`term` query.
  If a future feature needs "what terms does this specific document have
  indexed," reuse this method rather than writing a third query shape
  against the same table.
- **A new subnamespace that shares a name with an existing class in its
  parent namespace will not autoload the way you expect.** `Services\Cache`
  is a real class; a new subnamespace literally named `Services\Cache`
  (for a set of cache-related classes) makes every bare `Cache` type-hint
  *inside* those new files resolve relative to their own namespace
  (`Services\Cache\Cache`, which doesn't exist) instead of the sibling
  class one level up. Caught before it shipped this session — the fix was
  renaming the subnamespace (`Services\Caching`), not aliasing every
  reference. Check for this collision before naming any new subnamespace
  after an existing class.
- **PHPStan's `literal-string` requirement for `$wpdb->prepare()`'s query
  argument breaks under string interpolation of a `$wpdb` property, even
  though the property (e.g. `$wpdb->posts`) is always just a plain string
  like `"wp_posts"` at runtime.** `"... FROM {$wpdb->posts} p ..."` is not
  a `literal-string` to PHPStan. When joining against a WordPress core
  table (`wp_posts`/`wp_postmeta`/`wp_options`) from inside a repository,
  pass it as another `%i` `prepare()` argument instead of interpolating —
  never `{$wpdb->posts}`/`. $wpdb->postmeta .` inline in the SQL string
  itself, even though phpcs alone wouldn't catch it.
- **`WordPress.NamingConventions.ValidHookName.UseUnderscores` fires on
  every slash-named `kmd_docs_pro/...` hook in this codebase — this is
  expected and has been true since M1, not a regression to fix.** The
  `kmd_docs_pro/...` slash convention is the documented public hook
  contract (HOOKS_REFERENCE.md); `composer lint`'s pass/fail bar is 0
  errors, and this sniff only ever produces warnings. Don't rename an
  existing hook or add underscore-only names to work around this warning
  class — that would be a breaking change to the public contract for a
  purely cosmetic linter preference.
