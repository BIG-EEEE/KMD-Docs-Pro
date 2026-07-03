# PERFORMANCE_GUIDE.md

## Budgets
- Reader Lighthouse Performance ≥ 95 on the fixture site.
- Server-side search < 100ms on 1,000-doc fixture.
- Frontend JS payload (reader) ≤ 40KB gzip initial; CSS ≤ 25KB gzip.
- No layout shift from web fonts (self-hosted, `font-display: swap`, preloaded).

## Strategies

- **Caching layers (M9 — `Services\Caching`):** `CacheManager` owns nine
  named pools (breadcrumb, TOC, nav tree, search results, related, version
  metadata, settings, icon sprite, full-page render), each backed by the
  object cache (`wp_cache_*`, group `kmd_docs_pro`) with an epoch-stamped
  key so an entire pool invalidates in O(1) without WordPress's API
  supporting "flush by prefix" natively. `RenderCache` caches the complete
  rendered HTML of a document/archive page for anonymous visitors
  (`render_cache_enabled` setting, TTL via `render_cache_ttl`).
  `CacheInvalidator` is the single place every invalidation rule lives —
  document save/trash/delete, taxonomy edits, settings updates,
  navigation-override saves, and version-group changes each flush exactly
  the pools they can affect. **Security rule:** every pool automatically
  bypasses caching for a signed-in user who can see draft/hidden content
  (`current_user_can('edit_kmd_docs')`) — nothing here ever caches
  personalized or security-sensitive output.
- **Background processing (M9 — `Services\Queue`):** a WP-Cron-backed job
  queue (`kmd_docs_jobs` table, a custom 1-minute cron schedule) handles
  work that shouldn't block a request: queued incremental search indexing
  (on by default), self-chaining batched full reindexes, cache warming,
  and database maintenance. Failed jobs retry with exponential backoff up
  to their own `max_attempts` before being marked permanently failed.
- **Query discipline:** no N+1 — batch-load doc trees; select only needed
  columns in repositories; index custom tables; every new M9 orphan/stale
  lookup (`SearchIndexRepository::orphaned_doc_ids()`/`stale_document_ids()`,
  `RedirectRepository::orphaned()`) is a single `LEFT JOIN` query, never
  one lookup per row.
- **Asset pipeline:** Vite code-splits admin/frontend/editor; hashed
  filenames for long-cache; only the reader bundle loads on doc pages;
  scripts enqueue as ES modules (non-render-blocking by the module spec
  itself).
- **Lazy work:** search index updates are queued rather than run inline
  during the save request (M9, `background_indexing_enabled`); a full
  reindex processes one page per cron tick instead of one long request
  (`SearchIndexer::reindex_batch()`); heavy admin actions (Versions'
  clone/compare, Link Audit's scan) remain batched/paginated.
- **Database maintenance (M9 — `Services\Maintenance`):**
  `DatabaseMaintenanceService` removes orphaned search-index rows/
  redirects, expired transients, and old completed job rows — daily via
  cron when `automatic_maintenance_enabled` is on, or on demand from
  System Health. `OptimizationService` turns raw signals (no persistent
  object cache, OPcache disabled, stale search entries, tree caching off
  on a large library) into plain-English recommendations there.
- **Images:** responsive sizes via Media Engine; `loading="lazy"` for below-the-fold.
- **HTML:** on-page TOC and scroll-spy computed client-side from rendered headings (no extra requests).

## DB indexing
- `wp_kmd_docs_search_index`: index on `term`, composite on `(doc_id, field)`.
- `wp_kmd_docs_versions`: index on `doc_id`, `created_at`.
- `wp_kmd_docs_jobs` (M9): composite on `(status, run_after)` (the queue
  claim query's access pattern), index on `type`.

## Measurement

- Query Monitor used in manual profiling; target zero slow queries on
  reader pages. `Services\Maintenance\QueryProfiler` (M9) surfaces
  per-request query count/timing on the System Health page when both
  WordPress's own `SAVEQUERIES` constant and the `debug_profiling_enabled`
  setting are on — opt-in, since query logging has its own overhead.
- The System Health "Cache" panel (M9) reports approximate hit/miss/
  invalidation counts per pool. These only accumulate across requests on
  a persistent object cache backend (Redis/Memcached) — on the default
  per-request-only cache they reset every request (see
  KNOWN_LIMITATIONS.md).
- No automated Lighthouse/CI performance gate exists yet — this remains
  aspirational, tracked as a follow-up rather than claimed as done.
