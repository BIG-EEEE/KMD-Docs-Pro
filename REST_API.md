# REST_API.md

Namespace: `kmd-docs-pro/v1`. Base: `/wp-json/kmd-docs-pro/v1`.
All controllers extend `WP_REST_Controller`, expose `get_item_schema()`, and set explicit `permission_callback`.
Writes require `X-WP-Nonce` + capability. Reads honor doc visibility.

## Conventions
- JSON only. Errors use `WP_Error` → standard REST error envelope with `code`, `message`, `data.status`.
- Pagination via `page`, `per_page` (max 100); totals in `X-WP-Total`/`X-WP-TotalPages` headers.
- Args validated/sanitized per-argument.

## Endpoints

### Documents — `DocumentController`
| Method | Route | Auth | Purpose |
|---|---|---|---|
| GET | `/documents` | read (public if docs public) | List docs (filter: `parent`, `category`, `search`, `version`) |
| GET | `/documents/{id}` | read | Single doc + rendered content |
| GET | `/documents/tree` | read | Full hierarchical nav tree |
| POST | `/documents` | `edit_kmd_docs` | Create |
| PUT/PATCH | `/documents/{id}` | `edit_kmd_docs` | Update |
| DELETE | `/documents/{id}` | `delete_kmd_docs` | Trash/delete |

### Search — `SearchController`
| Method | Route | Auth | Purpose |
|---|---|---|---|
| GET | `/search?q=&limit=` | read | Ranked search hits (title, snippet, url, score) |
| POST | `/search/reindex` | `manage_kmd_docs_settings` | Rebuild index |

### Versions — `VersionController`
| Method | Route | Auth | Purpose |
|---|---|---|---|
| GET | `/documents/{id}/versions` | read | List versions |
| POST | `/documents/{id}/versions` | `edit_kmd_docs` | Snapshot current |
| POST | `/documents/{id}/versions/{vid}/restore` | `edit_kmd_docs` | Restore snapshot |

### Settings — `SettingsController`
| Method | Route | Auth | Purpose |
|---|---|---|---|
| GET | `/settings` | `manage_kmd_docs_settings` | Read settings |
| PUT | `/settings` | `manage_kmd_docs_settings` | Update (schema-validated) |

### Feedback — `FeedbackController`
| Method | Route | Auth | Purpose |
|---|---|---|---|
| POST | `/feedback` | read + nonce | "Was this helpful?" (rate-guarded) |

## Schemas
Each controller's `get_item_schema()` defines the object shape (e.g. Document: `id`, `title`, `slug`, `parent`,
`order`, `content`, `excerpt`, `category`, `tags`, `version_group`, `updated`). Schemas are the source of truth
for validation and are surfaced at the route's `OPTIONS`.
