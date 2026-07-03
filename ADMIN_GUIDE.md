# ADMIN_GUIDE.md

A reference for the "KMD Docs Pro" top-level admin experience (ROADMAP.md M6). This is a
different menu from the existing **Documentation** menu (`edit.php?post_type=kmd_doc`), which
still holds your documents, categories, Demo Content, and Convert Shortcodes to Blocks — this
guide only covers the four new pages under **KMD Docs Pro**: Dashboard, Settings, Tools, and
System Health.

## Dashboard

A welcome panel, five quick-action links (New Document, Manage Categories, Settings, Tools,
System Health), and six stat cards:

- **Documentation** — published/draft counts, category/tag counts, recent + recently-updated documents.
- **Search** — indexed document/term counts, an index-freshness badge, and (once a tracking
  integration is wired — see "Analytics" below) searches-today/failed-searches-today.
- **Category Overview** — your five most-populated categories.
- **Version Overview** — total version snapshots and how many documents have at least one.
- **Health Status** — a summary of every System Health check, with a link to the full page.
- **System Information** — plugin/PHP/WordPress version, memory limit, environment, debug mode.

Every number is a live read — there is no sample/placeholder data anywhere on this page.

## Settings

Twelve tabs, each a plain-language description followed by its fields. Every field is validated
and sanitized against its declared type when you save; nothing is written to the database
unsanitized.

### General
- **Documents per page** — default page size for document listings that don't specify one.
- **Show a "View Documentation" link in the admin bar** — adds a quick link for logged-in users.
- **Delete all data on uninstall** — permanently removes all plugin data when the plugin is
  deleted (not deactivated). Off by default.

### Appearance
Live-preview-ready structural tokens: overall layout width, sidebar width, corner radius,
shadows on/off, and spacing density (compact/comfortable/spacious). These affect the entire
reader, not just one component.

### Branding
Logo, dark-mode logo, and favicon (all via the WordPress Media Library — click "Select Image"),
brand color and a secondary accent color, reader content width, typography ("System" skips
requesting the not-yet-self-hosted brand webfont, saving a network request), and the default
theme mode for first-time visitors (system/light/dark). **Every field here takes effect
immediately** — no cache to clear, no rebuild needed.

### Reader
Table of contents on/off, article text size (small/default/large), reading speed in words per
minute (used to estimate reading time), and the "Was this helpful?" feedback widget on/off.

### Search
Debounce delay, whether recent-search history is kept (both the signed-in server-side list and
the visitor-local list), results per search, and whether matched terms are highlighted.

### Editor
Defaults applied to new Code blocks/`[kmd_code]` shortcodes that don't specify their own value:
default language, line numbers on/off, and wrap on/off.

### Media
Lazy-loading for gallery images, the maximum gallery column count, and whether videos autoplay
muted immediately after a visitor clicks play (videos never autoplay before that click).
**M7 additions**: the default image quality (thumbnail/medium/large/full) served by Image Card,
Gallery, and Comparison components; the default gallery layout (grid/masonry/carousel/justified —
an individual `[kmd_gallery]` can still request a different layout explicitly); whether the image
lightbox is enabled; whether SVG uploads are allowed (**off by default** — even when turned on,
every uploaded SVG is still scanned and rejected if it contains a script, an event-handler
attribute, or a reference to an external resource); the image loading placeholder style (blurred
preview, skeleton shimmer, or none); and the Download Card/File Attachment layout (card, list row,
or compact).

### Navigation
Sidebar collapse behavior (collapse every branch except the active one, or leave everything
open by default), sticky vs. static sidebar, table-of-contents scroll-tracking on/off,
breadcrumbs on/off, the previous/next pager on/off, and the reading-progress bar on/off.

### Performance
Search result cache duration, whether the document tree is cached at all (leave this on;
disabling it is a debugging aid, not a normal-use setting), and how many documents are
processed per page during a full search reindex.

### Advanced
Custom CSS, injected into every reader page's `<head>` (HTML tags are stripped at save time —
only CSS is stored), and a debug mode toggle that appends a render-timing HTML comment to every
reader page.

### Developer
An option to list every registered `kmd-docs-pro/v1` REST route on the System Health page, plus
quick links to Tools and System Health.

### Import / Export
See "Import / Export" below — this tab has no settings fields of its own.

## Tools

Four one-click actions, each capability- and nonce-gated:

- **Rebuild Search Index** — truncates and rebuilds the entire search index. Safe to run any time.
- **Regenerate Demo Content** — generates ~10 categories and ~130 realistic demo documents.
  Existing demo categories are reused, not duplicated, so running this again just extends the tree.
- **Clear Caches** — flushes the plugin's object-cache group (document tree, search results).
- **Export Debug Information** — downloads a plain-text report (versions, environment, every
  System Health check) ready to paste into a support request.

Below the actions, a live System Diagnostics summary mirrors the System Health page.

## System Health

The full results of every registered health check, plus an environment table (plugin/PHP/
WordPress version, memory limit, max execution time, environment name, debug mode, minimum
requirements) and — when the Developer setting is on — every registered REST route under
`kmd-docs-pro/v1`.

Checks: environment requirements, compiled asset manifest, log directory writability, database
schema version, both custom database tables' existence, search index coverage, pretty
permalinks, uploads directory writability, WP-Cron status, and REST API reachability (a
loopback request to a plugin route).

## Import / Export

**Export** downloads one JSON file containing your current settings, categories, documents (with
their metadata and taxonomy assignments), and full version history.

**Import** accepts a previously exported file and lets you choose what to restore — settings,
content (categories & documents), and/or version history — independently, via checkboxes.
Categories and documents are matched by slug: an existing category with the same slug is reused
rather than duplicated; documents are always created fresh (WordPress's own slug-collision
handling appends a numeric suffix if needed, the same as any other post creation). Tags are
re-created by name automatically.

To generate a fresh demo set instead of importing a file, use the "Open Demo Content Tool" link,
which takes you to the existing Demo Content tool under the Documentation menu.

## Analytics

The Dashboard's Search card and the (currently absent) "Most Viewed" widget are backed by a real,
hookable seam rather than a bundled tracking system — see `Services\Analytics` and
`kmd_docs_pro/analytics/most_viewed`/`/searches_today`/`/failed_searches_today` in
HOOKS_REFERENCE.md. Until an analytics integration hooks one of those filters, the Dashboard
shows an honest "not tracked yet" message instead of a zero. `popular_categories()` needs no
integration — it's real data from WordPress core's own per-term post counts.

## Extending

- `kmd_docs_pro/settings/register` — add your own `Admin\Settings\Contracts\SettingsSection` to
  appear as a new Settings tab.
- `kmd_docs_pro/admin/screens` — add your own admin screen's hook suffix to load the plugin's
  admin bundle there too.

See ARCHITECTURE.md §7b for the underlying Settings Engine design and AI_MEMORY.md D-027 for the
decisions made building it.
