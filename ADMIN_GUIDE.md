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
**M8 additions**: Related Articles on/off and how many to show; the version selector on/off
(only ever appears once more than one version exists under Versions); whether a document's
slug/hierarchy change automatically creates a 301 redirect; and recently-viewed tracking /
"Continue reading" on/off (both entirely client-side — see Versions/Navigation/Redirects/
Link Audit below).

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

## Versions (M8)

Manage documentation version streams — separate from a single document's revision history (that
remains a plain WordPress post-revision-style snapshot, unaffected by this page). A version has a
slug, a label, and a status (Draft/Beta/Stable/Latest/Archived).

- **Create** a new, empty version — documents are assigned to it individually via their own
  "Version" field, the same field that has existed since M2.
- **Clone** duplicates every document currently in a version into a brand-new version, preserving
  parent/child structure. The clone starts as Draft so you can review it before publishing.
- **Archive** hides a version from the frontend version selector without deleting anything;
  **Restore** reverses this.
- **Set Default** marks which version untagged/unversioned documents (including everything created
  before you started using versions) are treated as belonging to — so turning on versioning never
  makes existing content disappear from the sidebar.
- **Delete** is refused if any document is still assigned to that version, to prevent silently
  orphaning content.
- **Compare** picks two versions and shows which documents were added, removed, or changed between
  them — matched by tracking which document a clone came from, not by name or slug (two versions
  that were never cloned from one another can't be meaningfully compared this way, and will show
  as entirely different document sets).

## Navigation (M8)

The Sidebar Builder — a drag-and-drop editor for the left sidebar's navigation tree, per version.
By default, every version's sidebar is generated automatically from your document hierarchy; you
never have to open this page for navigation to work.

If you do want manual control: pick a version at the top, then drag items to reorder them, drag
onto another item to nest it as a child, or use the up/down arrow buttons for keyboard-only
reordering (nesting under a different parent currently requires a mouse/touch drag). Add
documents, categories, external links, or plain section headings via the controls below the tree;
hide an item without deleting it via its checkbox. **Save** stores your changes; **Reset to
automatic navigation** discards them and reverts that version to the default, hierarchy-based tree.

## Redirects (M8)

A list of "old address → new address" redirects. Most of these are created automatically:
whenever you change a document's slug (or move it to a different parent, changing its URL), the
old address starts 301-redirecting to the new one so existing links and bookmarks keep working —
you can turn this off under Settings → Navigation if you'd rather manage redirects entirely by
hand. You can also add a redirect manually (e.g. for a page that used to exist outside this
plugin), pointing either at a specific document or an arbitrary external URL, and delete any
redirect you no longer need.

## Link Audit (M8)

Click "Run Scan" to check every published document for two things: internal links that no longer
point anywhere (a link to a document that was deleted or moved without a redirect), and
`[kmd_download]`/`[kmd_file]`/`[kmd_image]`/`[kmd_gallery_item]`/`[kmd_asset]` shortcodes
referencing a Media Library attachment that no longer exists. Results are cached for a day, so
re-opening this page shows your last scan instead of re-scanning automatically. External links (to
other websites) are not checked — verifying those would mean a network request per link, which
doesn't fit in a single scan across potentially thousands of documents.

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
