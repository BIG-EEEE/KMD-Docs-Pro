# PERFORMANCE_GUIDE.md

## Budgets
- Reader Lighthouse Performance ≥ 95 on the fixture site.
- Server-side search < 100ms on 1,000-doc fixture.
- Frontend JS payload (reader) ≤ 40KB gzip initial; CSS ≤ 25KB gzip.
- No layout shift from web fonts (self-hosted, `font-display: swap`, preloaded).

## Strategies
- **Caching layers:** object cache group `kmd_docs_pro` for doc tree, settings, and rendered fragments;
  transients for search stats. Invalidate on `save_post_kmd_doc`, taxonomy edits, and settings updates.
- **Query discipline:** no N+1 — batch-load doc trees; select only needed columns in repositories; index custom tables.
- **Asset pipeline:** Vite code-splits admin/frontend/editor; hashed filenames for long-cache; only the reader bundle loads on doc pages.
- **Lazy work:** search index updates deferred to `shutdown`/async where possible; heavy admin actions batched.
- **Images:** responsive sizes via Media Engine; `loading="lazy"` for below-the-fold.
- **HTML:** on-page TOC and scroll-spy computed client-side from rendered headings (no extra requests).

## DB indexing
- `wp_kmd_docs_search_index`: index on `term`, composite on `(doc_id, field)`.
- `wp_kmd_docs_versions`: index on `doc_id`, `created_at`.

## Measurement
- CI (advisory) runs Lighthouse on a built fixture in M9.
- Query Monitor used in manual profiling; target zero slow queries on reader pages.
