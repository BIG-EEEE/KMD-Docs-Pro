# PRODUCT_REQUIREMENTS.md

## Vision
KMD Docs Pro turns any WordPress site into a fast, elegant, self-hosted documentation platform —
the polish of dedicated docs SaaS, but owned by the site operator, with no external dependency.

## Target Users
- **Product teams** publishing developer/user docs on their own domain.
- **Agencies** delivering documentation sites for clients.
- **Educators / knowledge-base owners** wanting structured, searchable content.

## Goals
1. Author docs with a hierarchical structure (sections → pages) inside WordPress.
2. Deliver a fast, accessible, themeable reader experience (light/dark).
3. Instant client-assisted search over all docs.
4. Rich content blocks (callouts, code groups, steps, cards, on-page TOC).
5. Versioned documentation (e.g. v1 / v2 doc sets).
6. Extensible via hooks + REST for integrations.

## Non-Goals (v1)
- Multi-language translation management (rely on existing i18n plugins / hooks).
- Real-time collaborative editing.
- Hosted/SaaS mode; this is self-hosted only.
- AI content generation features.

## Functional Requirements
- FR-1  Custom post type `kmd_doc` with hierarchy + ordering + categories/tags.
- FR-2  Reader layout: sidebar nav, breadcrumb, article, on-page TOC, prev/next.
- FR-3  Search: index all published docs; ranked results; keyboard accessible.
- FR-4  Blocks: Callout, CodeGroup (tabs + copy), Card grid, Steps, TOC.
- FR-5  Settings: brand color, logo, fonts, theme default, homepage doc, search on/off.
- FR-6  Versions: create/switch/restore doc versions; version switcher UI.
- FR-7  REST API for documents, versions, search, settings.
- FR-8  Theme override support for every template.
- FR-9  Import/export of settings (JSON).

## Non-Functional Requirements
- NFR-1  Reader Lighthouse: Perf ≥ 95, A11y ≥ 95, Best-Practices ≥ 95 on fixture.
- NFR-2  Search response < 100ms server-side on 1,000-doc fixture.
- NFR-3  WCAG 2.2 AA (see ACCESSIBILITY.md).
- NFR-4  PHP 8.2+, WP 6.4+; no fatal on unmet requirements.
- NFR-5  Zero PHP notices/warnings at WP_DEBUG level.
- NFR-6  No external network calls at runtime by default.
- NFR-7  Uninstall leaves no orphan tables/options unless "keep data" is off.

## Success Metrics
- Time-to-first-doc-published < 5 minutes after install.
- Search result relevance validated on fixture query set.
- Passes WordPress Plugin Check with no errors.
