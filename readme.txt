=== KMD Docs Pro ===
Contributors: kmd
Tags: documentation, knowledge base, search, docs, developer tools
Requires at least: 6.4
Tested up to: 6.7
Requires PHP: 8.2
Stable tag: 0.6.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A premium, self-hosted documentation platform for WordPress — a fast, searchable, themeable reader with a full REST API.

== Description ==

KMD Docs Pro turns a WordPress site into a fast, elegant, self-hosted documentation platform — the polish of a
dedicated docs SaaS, but owned entirely by the site operator, with no external service dependency.

This is a pre-1.0, in-development build. Features below reflect what is actually implemented as of the current
milestone (M5); see the Changelog for what shipped in each release.

**Implemented so far:**

* A hierarchical `kmd_doc` custom post type with categories and tags, full metadata (icon, featured, reading
  time, difficulty, last reviewed, related documents, version group, search keywords/aliases), and a granular
  capability set.
* A complete REST API for documents, categories, and search under the `kmd-docs-pro/v1` namespace.
* A premium reader frontend: a three-column layout (sidebar, content, table of contents), rendered as a
  complete, self-contained page rather than a themed WordPress page. Light/dark/system theming, fluid
  typography, and 20 content components (callouts, tabs, code groups with syntax highlighting, accordions,
  steps, timelines, API reference blocks, download cards, video embeds, image galleries, and more), authored as
  shortcodes.
* An intelligent, self-hosted search engine: a weighted inverted index (title/alias/heading/keyword/excerpt/
  category/tag/slug/body), incrementally maintained on every document change, with ranked results, highlighted
  snippets, and an instant search modal (Ctrl/Cmd+K) with full keyboard navigation.
* A one-click demo content generator ("Documentation → Demo Content") that produces a realistic, deeply-nested
  set of categories and documents for local testing.
* A native Gutenberg authoring experience: 12 production-quality blocks (Callout, Badge, Divider, Card, Card
  Grid, Accordion, Accordion Item, Tabs, Tab, Code Block, Code Group, API Endpoint) in a dedicated "KMD Docs
  Pro" inserter category, full inspector controls, dark mode, and 8 ready-to-edit starter patterns (Getting
  Started, Installation Guide, API Reference, FAQ, Tutorial, Release Notes, Troubleshooting, Changelog). A
  one-click "Convert Shortcodes to Blocks" migration tool is available per document; existing shortcodes keep
  working unchanged either way.
* WCAG AA accessibility groundwork throughout: keyboard navigation, focus traps, visible focus states, and
  `prefers-reduced-motion` support.

**Not yet implemented** (see `KNOWN_LIMITATIONS.md` in the repository for the full, current list): blocks for
the remaining 10 content components (Steps, Timeline, Keyboard Shortcut, Download Card, File Attachment,
Button, Link Preview, Responsive Table, Video Embed, Image Gallery — still available as shortcodes), an admin
settings screen, document versioning restore/diff, media management, and true fuzzy/typo-tolerant search
matching.

= Requirements =

* PHP 8.2 or higher
* WordPress 6.4 or higher

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/kmd-docs-pro` directory, or install the zip directly
   through the WordPress admin (Plugins → Add New → Upload Plugin).
2. Activate the plugin through the "Plugins" screen in WordPress.
3. A "Documentation" menu appears in the admin sidebar. Use "Documentation → Demo Content" to generate sample
   content instantly, or start authoring your own documents.

== Frequently Asked Questions ==

= Does this require any external services? =

No. Documentation storage, rendering, and search all run entirely on your own WordPress installation and
database — there is no external API dependency for core functionality.

= Can I theme the reader to match my site? =

The reader renders as a self-contained page (not through your active theme's header/footer), with its own
light/dark/system theme system and a brand-color override. Full theme-override support (copying plugin
templates into your theme) is already wired via `Core\TemplateLoader`.

= How does search work? =

KMD Docs Pro maintains its own inverted search index in the database, updated automatically whenever a
document is created, edited, or deleted. Search is ranked by field (title, headings, keywords, excerpt, body)
and returns results instantly through the Ctrl/Cmd+K search modal.

== Screenshots ==

1. The reader frontend — three-column layout with sidebar navigation, content, and table of contents.
2. The instant search modal with keyboard navigation and highlighted results.

== Changelog ==

= 0.6.0 =
**Milestone M5 — Premium Gutenberg Experience & Native Documentation Blocks.**

* Added a reusable block framework (`inc/Blocks/`) and 12 native, production-quality Gutenberg blocks: Callout
  (6 variants), Badge, Divider, Card, Card Grid, Accordion + Accordion Item, Tabs + Tab, Code Block, Code
  Group, and API Endpoint — in a dedicated "KMD Docs Pro" inserter category with full inspector controls.
  Every block renders through the same server-side partial its shortcode equivalent already uses, so nothing
  about the existing reader changes.
* Added Code Block enhancements (block and shortcode both): line numbers, highlighted-line ranges, and a wrap
  toggle.
* Added a one-click "Convert Shortcodes to Blocks" migration tool, available as a per-document row action on
  the Documents list. Opt-in and one-directional; existing shortcode content keeps working unchanged either
  way.
* Added 8 starter block patterns: Getting Started, Installation Guide, API Reference, FAQ, Tutorial, Release
  Notes, Troubleshooting, Changelog.
* The remaining 10 content components (Steps, Timeline, Keyboard Shortcut, Download Card, File Attachment,
  Button, Link Preview, Responsive Table, Video Embed, Image Gallery) remain shortcode-only for now — a
  deliberate quality-over-quantity scope decision; the new framework makes adding each one a small,
  consistent follow-up.

= 0.5.0 =
**Milestone M4 — Intelligent Search Engine + Demo Content Importer.**

* Added a real search engine: a weighted inverted index (title > alias > heading > keyword > excerpt >
  category/tag > slug > body), incrementally maintained on every document save, trash, or delete, plus a
  batched full-reindex option.
* Added two new document fields, keywords and aliases, letting editors widen search recall beyond what's
  literally in the title or body.
* Added a full search REST API: `GET /search`, `GET /search/suggestions`, `GET /search/recent`,
  `POST /search/reindex`, `GET /search/status`.
* Wired the existing search modal to the real search endpoint: debounced, cancelable requests; full keyboard
  navigation (arrows/enter/escape); results grouped by category with highlighted snippets, reading time,
  last-updated, version, and difficulty badges; loading and empty states; a recent-searches list with a clear
  option.
* Added a "Documentation → Demo Content" admin tool that generates 10 categories and roughly 130 realistic,
  deeply-nested documents (real prose, code samples, callouts, tabs, accordions, tables — not placeholder
  text) and automatically indexes them, so search works immediately with no manual step.

= 0.4.0 =
**Milestone M3 — Premium Reader Frontend.**

* Added the complete reader frontend: a three-column responsive layout rendered as a self-contained page
  (sidebar navigation, content area, on-page table of contents), light/dark/system theming, and 20 content
  components (callouts, cards, tabs, code groups with syntax highlighting, accordions, steps, timelines,
  badges, API reference blocks, download cards, video embeds, image galleries, link previews).
* Added breadcrumbs with structured data, a previous/next document pager, and a search modal foundation
  (Ctrl/Cmd+K shortcut — the search engine itself arrived in 0.5.0).
* Added accessibility and performance groundwork: an SVG icon sprite, native accordion disclosure elements,
  click-to-load video embeds, and scroll-spy table-of-contents highlighting.

= 0.3.1 =
**Milestone M2.5 — Foundation Stabilization.** Tooling and static-analysis fixes; no behavior changes.

= 0.3.0 =
**Milestone M2 — Documentation Engine.**

* Added the `kmd_doc` custom post type with categories, tags, full metadata, and a granular capability set.
* Added the document version-history and search-index database tables.
* Added a complete REST API for documents and categories.
* Added admin list-screen enhancements: custom columns, sorting, filtering, bulk actions, and a full
  "Documentation Details" meta box.

= 0.2.0 =
**Milestone M1 — Enterprise Core Foundation.** Initial dependency-injection architecture, plugin lifecycle
(activation/deactivation/uninstall/upgrade), core services, and the REST/asset/settings foundations. No
end-user features in this release.

== Upgrade Notice ==

= 0.6.0 =
Adds 12 native Gutenberg blocks, a shortcode-to-block migration tool, and 8 starter patterns. No database
schema changes; existing shortcode content is unaffected and safe to update in place.

= 0.5.0 =
Adds a working search engine and a demo content generator. No database schema changes; safe to update
in place.
