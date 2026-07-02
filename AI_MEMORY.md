# AI Memory

> Durable engineering memory for AI agents working on KMD Docs Pro. Read this
> first. It records decisions, invariants, and the current shape of the code so a
> new session does not re-derive or contradict prior work.
> **Last updated:** 2026-07-02 (end of M6).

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
  bootstrap: `KMD_DOCS_PRO_VERSION` (`0.7.0`), `KMD_DOCS_PRO_DB_VERSION` (`2`),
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
hook suffixes).

## Container cheat-sheet

- `singleton(id, factory?)`, `bind(id, factory?)`, `instance(id, object)`,
  `alias(from, to)`, `make(id, params)`, `get(id)`, `has(id)`, `forget(id)`.
- Unbound concrete classes autowire via reflection. Scalar constructor args must
  be supplied by an explicit factory (see `CoreProvider`).
- Throws `NotFoundException` (PSR-11 `NotFoundExceptionInterface`) for unknown
  ids and `ContainerException` for unresolvable/circular dependencies.

## Folder tree (M6)

```
kmd-docs-pro/
├── kmd-docs-pro.php          # bootstrap (guards, constants, autoload, handoff)
├── uninstall.php             # WP_UNINSTALL_PLUGIN entry → Plugin::uninstall()
├── phpstan-bootstrap.php     # PHPStan-only: redeclares KMD_DOCS_PRO_* constants (M2.5) — keep in sync with kmd-docs-pro.php
├── composer.json / composer.lock   # psr-4 + files autoload, dev tooling (lock committed since M2; M5: analyse script passes --memory-limit=1G)
├── package.json              # Vite/TS/SCSS build tooling (v0.7.0)
├── vite.config.js            # M6: +admin/admin-style entries; wordpressExternals() Rollup plugin (M5, unrelated to the admin bundle) externalizes @wordpress/* against window.wp.*
├── .phpcs.xml / .phpstan.neon      # unchanged this milestone — inc/Admin/Settings (M6) is already covered by the existing `inc` path in both
├── config/
│   └── app.php               # app config (name, slug, asset entries incl. M6 admin/admin_style, rest ns)
├── logs/                     # runtime logs (ships with .gitkeep only)
├── blocks/                   # M5 — one subdir per block, block.json only (apiVersion 3, category "kmd-docs-pro")
│   ├── callout/, badge/, divider/, card/, card-grid/,
│   ├── accordion/, accordion-item/, tabs/, tab/,
│   └── code/, code-group/, api-endpoint/
├── templates/                 # M3 — theme-overridable at get_stylesheet_directory()/kmd-docs-pro/{name}.php
│   ├── single-kmd-doc.php     # full <!DOCTYPE html> document — M6: +favicon link, +custom_css style block, +debug comment, +density/font-scale/typography attrs, +show_reading_progress gate
│   ├── archive-kmd-doc.php    # docs home/archive, real empty state — same M6 additions as single-kmd-doc.php
│   └── partials/
│       ├── sidebar.php        # M6: +logo/dark-logo image swap, +sticky/static class, +collapsed_default
│       ├── toc-rail.php       # M6: +toc_behavior data attr, +show_feedback_widget gate
│       ├── search-modal.php   # M6: +debounce_ms/history_enabled data attrs
│       ├── topbar.php, breadcrumb.php, prev-next.php
│       └── components/        # 22 partials — M6: gallery.php (+max_columns var), gallery-item.php (+lazy), video.php (+autoplay_muted)
├── assets/
│   ├── icons/sprite.svg       # M3 — self-authored inline SVG icon sprite; M6: +18 admin-chrome icons (dashboard, settings, palette, droplet, layout, code, image, compass, gauge, tool, terminal, exchange, refresh, trash, server, activity, shield, upload) — 50 symbols total
│   ├── scss/
│   │   ├── frontend/           # tokens (M6: +accent-secondary, +density/font-scale/typography attribute rules), base, layout (M6: +sidebar--static), sidebar (M6: +logo-image swap), topbar, prose, components (M6: badge--new uses accent-secondary), code, search-modal, home
│   │   ├── editor/              # M5 — editor-canvas-only chrome; unchanged this milestone
│   │   └── admin/                # M6 — `.kmd-admin`-scoped admin bundle: tokens (fresh light-only token set, not imported from frontend — separate builds), layout, cards, tables, forms, tabs, buttons, empty-states
│   └── ts/
│       ├── frontend/            # dom, sidebar, theme, toc (M6: +toc_behavior gate), search (M6: +debounce/history from data attrs), tabs, copy, tables, video (M6: +autoplay_muted), highlight, main
│       ├── editor/               # M5 — no-JSX (createElement), one folder per block; unchanged this milestone
│       └── admin/                # M6 — main.ts (entry), settings-tabs.ts (panel switching + ?tab= sync), media-picker.ts (wraps wp.media(), ambient Window.wp.media shim), color-picker.ts (native color input <-> hidden value sync)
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
    │   │   ├── AssetProvider.php      # asset mechanism (manifest, module tag) — M6: +IconSprite singleton
    │   │   ├── FrontendProvider.php   # reader enqueue policy + is_reader_context — M6: +admin_bar_menu "View Documentation" link
    │   │   ├── AdminProvider.php      # M6 — rewritten: registers AdminMenu/SettingsPage/ToolsPage hooks, admin bundle enqueue policy, wp_enqueue_media() on the Settings screen
    │   │   ├── RestProvider.php       # REST namespace + route seam
    │   │   ├── HealthProvider.php     # M6: +6 checks (database_tables, search_index, permalinks, uploads_writable, scheduled_events, rest_api)
    │   │   ├── RenderingProvider.php  # M3 — rendering pipeline + template_redirect takeover — M6: navigation-setting gating, custom_css/favicon/debug-comment wiring, IconSprite (brand_color filter extension removed, D-027)
    │   │   ├── SearchProvider.php     # M4 — binds search services, indexing hooks, /search/* REST routes, demo content tool wiring
    │   │   └── BlocksProvider.php     # M5 — binds/registers the 12 blocks + 8 patterns, "KMD Docs Pro" inserter category, editor/editor-style asset handles, shortcode migration tool wiring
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
    │       └── M0002_CreateSearchIndexTable.php   # schema since M2; SearchIndexer (M4) is the first code to actually write to it
    ├── Models/                        # M2 — immutable value objects
    │   ├── Document.php                # M4: +keywords()/aliases()
    │   ├── DocCategory.php
    │   ├── DocVersion.php
    │   └── SearchHit.php               # M4 — ranked search result value object
    ├── Repositories/                  # M2 — all persistence for one storage unit
    │   ├── DocumentRepository.php     # WP_Post/WP_Query, no raw SQL — M4: +keywords/aliases meta sync
    │   ├── CategoryRepository.php     # term API, no raw SQL
    │   ├── DocVersionRepository.php   # $wpdb->prepare() against kmd_docs_versions — M6: +count_all()/count_versioned_documents() (Dashboard version overview)
    │   └── SearchIndexRepository.php  # M4 — $wpdb->prepare() against kmd_docs_search_index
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
    │   ├── Screens.php                # M6 — page-slug constants + url() helper, the one place a slug is a literal string
    │   ├── AbstractAdminPage.php       # M6 — shared page shell: icon sprite inlined once, render_header(), icon() helper
    │   ├── AdminMenu.php               # M6 — registers the top-level "KMD Docs Pro" menu + 4 submenus (Dashboard/Settings/Tools/Health)
    │   ├── DashboardPage.php           # M6 — welcome panel, quick actions, 6 real-data widgets
    │   ├── SettingsPage.php            # M6 — generic tabbed settings form, one <form> for all 12 sections, field-type renderer
    │   ├── ToolsPage.php               # M6 — rebuild index / regenerate demo / clear caches / debug export
    │   ├── HealthPage.php              # M6 — full Health registry table + environment info + optional REST route list
    │   ├── ImportExportTool.php        # M6 — real JSON export/import of settings/categories/documents/versions
    │   └── Settings/                   # M6 — the Settings Engine
    │       ├── Contracts/SettingsSection.php   # slug()/label()/icon()/description()/fields()/custom_html()
    │       ├── AbstractSettingsSection.php      # default description()/custom_html() ('')
    │       ├── SettingsRegistry.php             # holds registered sections, field() cross-section lookup
    │       └── Sections/                        # 12 built-in sections — General, Appearance, Branding, Reader, Search, Editor, Media, Navigation, Performance, Advanced, Developer, ImportExport
    ├── Blocks/                        # M5 — Gutenberg block framework (ARCHITECTURE.md §7a)
    │   ├── Contracts/Block.php        # name()/metadata_path()/render()
    │   ├── AbstractBlock.php          # base class — protected const SLUG is the only per-block override needed for name()/metadata_path()
    │   ├── BlockRegistry.php          # holds registered blocks, calls register_block_type() on init
    │   ├── PatternRegistry.php        # holds registered pattern categories + patterns, calls register_block_pattern[_category]() on init
    │   ├── BlockCommentBuilder.php    # self_closing()/paired() block-comment serialization — shared by ShortcodeMigrator and DocumentationPatterns
    │   ├── DocumentationPatterns.php  # builds the 8 starter patterns from the 12 blocks below + WP core blocks
    │   └── {Callout,Badge,Divider,Card,CardGrid,Accordion,AccordionItem,Tabs,Tab,Code,CodeGroup,ApiEndpoint}Block.php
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
    │   ├── Cache.php                  # object cache wrapper
    │   ├── Transients.php             # transient wrapper
    │   ├── AssetService.php           # Vite manifest → enqueue — M5: +register_entry()/register_style()
    │   ├── Health.php                 # health registry
    │   ├── SlugManager.php            # M2 — unique slugs via WP core collision detection
    │   ├── UrlManager.php             # M2 — permalink/edit/REST links
    │   ├── HierarchyManager.php       # M2 — cached tree, breadcrumbs, prev/next — M6: hierarchy_cache_enabled gate via Options (not SettingsService, see D-027)
    │   ├── DocumentService.php        # M2 — sanitized document CRUD orchestration — M6: documents_per_page/reading_speed_wpm via Options
    │   ├── CategoryService.php        # M2 — sanitized category CRUD orchestration
    │   ├── VersionManager.php         # M2 — snapshot-only version foundation
    │   ├── RenderingService.php       # M3 — view-model/render/output filter pipeline
    │   ├── ThemeService.php           # M3 — brand color, CSS custom property tokens, FOUC-prevention bootstrap script — M6: +9 Appearance/Branding token overrides, logo/favicon URLs, density/font-scale/typography, default_theme_mode
    │   ├── HeadingProcessor.php       # M3 — single-pass DOMDocument heading-anchor + TOC extraction
    │   ├── DocumentViewFactory.php    # M3 — per-document view-model assembly, cached per doc+modified-time
    │   ├── ShortcodeService.php       # M3 — registers 21 shortcode tags — M6: SettingsService-backed defaults for code language/numbers/wrap, gallery columns/lazy-load, video autoplay-muted
    │   ├── SearchIndexer.php          # M4 — tokenizer + weighted index writer — M6: reindex_batch_size via SettingsService
    │   ├── SearchService.php          # M4 — ranked/visibility-filtered reads — M6: result-count/cache-ttl/history/highlighting via SettingsService
    │   ├── DemoContentGenerator.php   # M4 — 10-category, ~130-document realistic demo tree + auto-reindex
    │   ├── ShortcodeMigrator.php      # M5 — converts the 11 TAG_MAP shortcode tags to block-comment form, recursively; unlisted tags round-trip untouched
    │   ├── SettingsService.php        # M6 — the Settings Engine: defaults()/schema()/sanitize()/update()/get(), derived generically from every registered SettingsSection
    │   └── Analytics.php              # M6 — most_viewed()/searches_today()/failed_searches_today() (real hookable seam, empty until a tracker is wired), popular_categories() (real data)
    ├── Support/
    │   ├── Paths.php                  # filesystem paths (traversal-safe) — M5: +blocks() for block.json lookup
    │   ├── Urls.php                   # URL builder
    │   ├── Sanitizer.php              # input sanitization — M5: +line_range() — M6: +select()/attachment_id()/css()
    │   ├── Request.php                # superglobal access
    │   ├── Response.php               # REST/JSON responses
    │   ├── Filesystem.php             # WP_Filesystem wrapper
    │   └── IconSprite.php             # M6 — extracted from RenderingProvider's inline read; reused by every admin page + the reader templates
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
