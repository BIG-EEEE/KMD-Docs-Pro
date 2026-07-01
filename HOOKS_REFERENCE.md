# HOOKS_REFERENCE.md

All hooks are namespaced `kmd_docs_pro/...`. This is the contract; adding/removing a hook requires updating this file.
Types: **A** = action, **F** = filter.

## Lifecycle
| Hook | Type | Args | Fires |
|---|---|---|---|
| `kmd_docs_pro/booted` | A | `Container $c` | After providers boot |
| `kmd_docs_pro/activated` | A | — | On activation, post-migration |
| `kmd_docs_pro/deactivated` | A | — | On deactivation |

## Documents
| Hook | Type | Args |
|---|---|---|
| `kmd_docs_pro/document/registered_cpt` | A | — |
| `kmd_docs_pro/document/saved` | A | `int $doc_id, Document $doc` |
| `kmd_docs_pro/document/tree` | F | `array $tree` |
| `kmd_docs_pro/document/breadcrumb` | F | `array $items, int $doc_id` |

## Rendering
| Hook | Type | Args |
|---|---|---|
| `kmd_docs_pro/render/{template}` | F | `string $html, array $viewModel` |
| `kmd_docs_pro/template/locate` | F | `string $path, string $name` |
| `kmd_docs_pro/view_model/{template}` | F | `array $viewModel` |

## Search
| Hook | Type | Args |
|---|---|---|
| `kmd_docs_pro/search/index_document` | F | `array $tokens, int $doc_id` |
| `kmd_docs_pro/search/results` | F | `SearchHit[] $hits, string $query` |
| `kmd_docs_pro/search/rank` | F | `float $score, SearchHit $hit` |

## Settings / Theme / Version
| Hook | Type | Args |
|---|---|---|
| `kmd_docs_pro/settings/schema` | F | `array $schema` |
| `kmd_docs_pro/settings/updated` | A | `array $new, array $old` |
| `kmd_docs_pro/theme/tokens` | F | `array $tokens, string $mode` |
| `kmd_docs_pro/version/created` | A | `int $doc_id, DocVersion $v` |

## Assets / REST
| Hook | Type | Args |
|---|---|---|
| `kmd_docs_pro/assets/enqueue_frontend` | A | — |
| `kmd_docs_pro/rest/register_routes` | A | `WP_REST_Server $server` |
| `kmd_docs_pro/rest/permission/{route}` | F | `bool $allowed, WP_REST_Request $req` |
