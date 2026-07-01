# REST_API.md

Namespace: `kmd-docs-pro/v1`. Base: `/wp-json/kmd-docs-pro/v1`.
All controllers extend `Rest\AbstractController` (a thin `WP_REST_Controller` subclass), expose `get_item_schema()`, and set explicit `permission_callback`.
Writes require `X-WP-Nonce` + capability (the nonce is validated by WordPress core before any `permission_callback` runs — no controller re-checks it). Reads honor doc visibility.
Every permission check's boolean result also passes through the `kmd_docs_pro/rest/permission/{resource}.{action}` filter (e.g. `documents.create`, `categories.delete` — see HOOKS_REFERENCE.md), so integrations can override authorization per route.

## Conventions
- JSON only. Errors use `WP_Error` → standard REST error envelope with `code`, `message`, `data.status`.
- Pagination via `page`, `per_page` (max 100); totals in `X-WP-Total`/`X-WP-TotalPages` headers.
- Args validated/sanitized per-argument.

## Endpoints

### Documents — `DocumentController` ✅ implemented (M2)
| Method | Route | Auth | Purpose |
|---|---|---|---|
| GET | `/documents` | read (public unless `status` filter requests non-published) | List docs (filter: `parent`, `category`, `tag`, `search`, `version`, `status`, `orderby`, `order`, `page`, `per_page`) |
| GET | `/documents/{id}` | read (public if published & not hidden, else `edit_kmd_docs`) | Single document |
| GET | `/documents/tree` | read | Full hierarchical nav tree, nested `{document, children}` |
| POST | `/documents` | `edit_kmd_docs` | Create |
| PUT/PATCH | `/documents/{id}` | `edit_kmd_docs` | Update (partial — only submitted fields change) |
| DELETE | `/documents/{id}?force=` | `delete_kmd_docs` | Trash (default) or permanently delete (`force=true`) |

### Categories — `CategoryController` ✅ implemented (M2)
| Method | Route | Auth | Purpose |
|---|---|---|---|
| GET | `/categories` | read | List (filter: `parent`, `search`, `hide_empty`; `?tree=1` for nested output) |
| GET | `/categories/{id}` | read | Single category |
| POST | `/categories` | `manage_kmd_docs_categories` | Create |
| PUT/PATCH | `/categories/{id}` | `manage_kmd_docs_categories` | Update (partial) |
| DELETE | `/categories/{id}` | `manage_kmd_docs_categories` | Delete |

### Search — `SearchController` (planned, M4)
| Method | Route | Auth | Purpose |
|---|---|---|---|
| GET | `/search?q=&limit=` | read | Ranked search hits (title, snippet, url, score) |
| POST | `/search/reindex` | `manage_kmd_docs_settings` | Rebuild index |

The `kmd_docs_search_index` table exists as of M2 (schema only); the indexer
and this controller are M4 scope.

### Versions — `VersionController` (planned, M7)
| Method | Route | Auth | Purpose |
|---|---|---|---|
| GET | `/documents/{id}/versions` | read | List versions |
| POST | `/documents/{id}/versions` | `edit_kmd_docs` | Snapshot current |
| POST | `/documents/{id}/versions/{vid}/restore` | `edit_kmd_docs` | Restore snapshot |

`Services\VersionManager` (M2) already implements snapshot + list against
`kmd_docs_versions`; this controller (and restore) is not built yet.

### Settings — `SettingsController` (planned, M6)
| Method | Route | Auth | Purpose |
|---|---|---|---|
| GET | `/settings` | `manage_kmd_docs_settings` | Read settings |
| PUT | `/settings` | `manage_kmd_docs_settings` | Update (schema-validated) |

### Feedback — `FeedbackController` (planned, M6+)
| Method | Route | Auth | Purpose |
|---|---|---|---|
| POST | `/feedback` | read + nonce | "Was this helpful?" (rate-guarded) |

## Schemas
Each controller's `get_item_schema()` defines the object shape.

**Document**: `id`, `title`, `slug`, `excerpt`, `content`, `status`, `parent`,
`order`, `author`, `date_created`, `date_modified`, `category` (term IDs),
`tags` (term IDs), `icon`, `featured`, `reading_time`, `difficulty`
(`beginner`/`intermediate`/`advanced`/empty), `last_reviewed`,
`related_documents` (post IDs), `version_group`, `hidden`, `permalink`.

**Category**: `id`, `name`, `slug`, `description`, `parent`, `count`, `permalink`.

Schemas are the source of truth for validation and are surfaced at the route's `OPTIONS`.
