# VERSION_PLAN.md

Semantic Versioning `MAJOR.MINOR.PATCH`. Pre-1.0 is unstable; MINOR may break.

| Version | Scope | Milestones | Status | Released |
|---|---|---|---|---|
| 0.1.0 | Project environment (this scaffold) | M0 | ✅ Shipped | 2026-07-01 |
| 0.2.0 | Foundation runtime | M1 | ✅ Shipped | 2026-07-01 |
| 0.3.0 | Data layer | M2 | ✅ Shipped | 2026-07-01 |
| 0.3.1 | Foundation stabilization (tooling/static-analysis fixes) | M2.5 | ✅ Shipped | 2026-07-01 |
| 0.4.0 | Rendering & templates | M3 | ✅ Shipped | 2026-07-02 |
| 0.5.0 | Search + demo content importer | M4 | ✅ Shipped | 2026-07-02 |
| 0.6.0 | Blocks | M5 | ✅ Shipped | 2026-07-02 |
| 0.7.0 | Admin & settings | M6 | ⏭️ Next | — |
| 0.8.0 | Theme & version engines | M7 | ⬜ Planned | — |
| 0.9.0 | REST API complete | M8 | ⬜ Planned | — |
| 0.10.0 | Performance & caching | M9 | ⬜ Planned | — |
| 0.11.0 | Security hardening | M10 | ⬜ Planned | — |
| 0.12.0 | QA & tests green | M11 | ⬜ Planned | — |
| 1.0.0 | First stable, packaged `kmd-docs-pro.zip` | M12 | ⬜ Planned | — |

## 0.6.0 (M5) release notes

Milestone M5 — Premium Gutenberg Experience & Native Documentation Blocks. Full detail in `CHANGELOG.md` and
`readme.txt`; summary:

- A reusable block framework (`inc/Blocks/`: `Contracts\Block`, `AbstractBlock`, `BlockRegistry`,
  `PatternRegistry`, `BlockCommentBuilder`) where adding a block is three steps.
- 12 native blocks in a "KMD Docs Pro" inserter category — Callout, Badge, Divider, Card, Card Grid, Accordion
  + Accordion Item, Tabs + Tab, Code Block, Code Group, API Endpoint — every one dynamic, rendering through the
  exact same partial its shortcode equivalent uses. A deliberate 12-of-20 scope call (quality over quantity);
  the remaining 10 stay shortcode-only.
- A shortcode-to-block migration tool (`Admin\ShortcodeMigrationTool` + `Services\ShortcodeMigrator`), opt-in
  and per document.
- 8 starter block patterns (`Blocks\DocumentationPatterns`).
- A new `editor`/`editor-style` Vite entry pair; `@wordpress/*` packages externalized against WordPress core's
  own runtime globals rather than bundled (~8.4KB editor bundle).
- No `KMD_DOCS_PRO_DB_VERSION` bump — blocks are a `post_content` authoring concern, no schema involvement.

## 0.5.0 (M4) release notes

Milestone M4 — Intelligent Search Engine + Demo Content Importer. Full detail in `CHANGELOG.md` and
`readme.txt`; summary:

- A weighted inverted search index (`SearchIndexer`/`SearchIndexRepository`), incrementally maintained on
  every document write/trash/delete, with a batched full-reindex path.
- `SearchService`: ranked, visibility-filtered queries, highlighted snippets, a prefix-expansion partial-match
  fallback, and per-user recent-search history.
- New REST endpoints: `GET /search`, `GET /search/suggestions`, `GET /search/recent`, `POST /search/reindex`,
  `GET /search/status`.
- The M3 search modal now calls the real endpoint (debounced, keyboard-navigable, grouped/highlighted
  results).
- A "Documentation → Demo Content" admin tool generating ~130 realistic, nested documents across 10
  categories, with automatic reindexing.
- Two new document meta fields (`keywords`, `aliases`) for widening search recall.
- No `KMD_DOCS_PRO_DB_VERSION` bump — the `kmd_docs_search_index` table's schema has been final since M2;
  this milestone only added the code that reads and writes it.

## Rules
- Version bumped in `kmd-docs-pro.php` header, `KMD_DOCS_PRO_VERSION`, `package.json`, `readme.txt` **together**.
- `KMD_DOCS_PRO_DB_VERSION` bumped only when a migration is added.
- Every bump gets a `CHANGELOG.md` entry and a git tag `vX.Y.Z`.
