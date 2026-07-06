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
| `kmd_docs_pro/search/index_document` | F | `array $rows, int $doc_id` — term rows (`{term, field, weight, positions}`) about to be written for a document; add/remove entries before they're persisted |
| `kmd_docs_pro/search/results` | F | `SearchHit[] $hits, string $query` — the final ranked hit list, before truncation to the requested limit |
| `kmd_docs_pro/search/rank` | F | `float $score, SearchHit $hit` — adjusts one hit's score before final sorting |
| `kmd_docs_pro/search/reindexed` | A | `int $indexed, int $rows, float $duration` — fires after `SearchIndexer::reindex_all()` completes |

## Settings / Theme / Version
| Hook | Type | Args |
|---|---|---|
| `kmd_docs_pro/settings/defaults` | F | `array $defaults` — derived from every registered `SettingsSection`'s fields (M6) |
| `kmd_docs_pro/settings/schema` | F | `array $schema` — likewise derived (M6) |
| `kmd_docs_pro/settings/updated` | A | `array $new, array $old` — fired by `SettingsService::update()` (M6) |
| `kmd_docs_pro/theme/tokens` | F | `array $tokens, string $mode` |
| `kmd_docs_pro/version/created` | A | `int $doc_id, DocVersion $v` |

## Assets / REST / Admin
| Hook | Type | Args |
|---|---|---|
| `kmd_docs_pro/assets/enqueue_frontend` | A | — |
| `kmd_docs_pro/rest/register_routes` | A | `WP_REST_Server $server` |
| `kmd_docs_pro/rest/permission/{route}` | F | `bool $allowed, WP_REST_Request $req` |
| `kmd_docs_pro/admin/screens` | F | `list<string> $screens` — admin-screen hook suffixes that load the plugin's admin bundle |

## Blocks (M5)
| Hook | Type | Args |
|---|---|---|
| `kmd_docs_pro/blocks/register` | F | `Blocks\BlockRegistry $registry` — runs after every built-in block has been added; call `$registry->add()` to register additional {@see Blocks\Contracts\Block} instances |
| `kmd_docs_pro/blocks/register_patterns` | F | `Blocks\PatternRegistry $registry` — runs after every built-in pattern has been added; call `$registry->add_category()`/`$registry->add()` to register additional patterns |

## Settings Engine / Analytics (M6)
| Hook | Type | Args |
|---|---|---|
| `kmd_docs_pro/settings/register` | F | `Admin\Settings\SettingsRegistry $registry` — runs after every built-in section has been added; call `$registry->add()` to register a custom {@see Admin\Settings\Contracts\SettingsSection} |
| `kmd_docs_pro/analytics/most_viewed` | F | `list<array{id:int,title:string,views:int,url:string}> $items, int $limit` — empty until an analytics integration supplies data |
| `kmd_docs_pro/analytics/searches_today` | F | `int|null $count` — null until an analytics integration supplies data |
| `kmd_docs_pro/analytics/failed_searches_today` | F | `int|null $count` — null until an analytics integration supplies data |

## Media Framework (M7)
| Hook | Type | Args |
|---|---|---|
| `kmd_docs_pro/media/download_count` | F | `int|null $count, int $attachment_id` — null until a download-tracking integration supplies data |
| `kmd_docs_pro/media/pdf_page_count` | F | `int|null $count, int $attachment_id` — null until an integration supplies a PDF's page count |

## Navigation & Version Management (M8)
| Hook | Type | Args |
|---|---|---|
| `kmd_docs_pro/version_group/created` | A | `VersionGroup|null $version` — fires after `VersionGroupService::create()` |
| `kmd_docs_pro/version_group/changed` | A | — fires after a version group is created, updated, archived, restored, made default, or deleted (M9, consumed by `Services\Caching\CacheInvalidator`) |
| `kmd_docs_pro/navigation/overrides_saved` | A | `string $version_slug` — fires after `NavigationBuilder::save_tree()`/`delete_tree()` (M9, consumed by `CacheInvalidator`) |
| `kmd_docs_pro/header/layout_saved` | A | — fires after `HeaderBuilder::save_layout()`/`delete_layout()` (M11.6, consumed by `CacheInvalidator`, flushes `POOL_RENDER`) |
| `kmd_docs_pro/breadcrumb/items` | F | `list<array{label:string,url:string}> $items, Document $document` — the fully assembled trail `BreadcrumbService::items_for()` returns (Home → version → category → ancestors → current); richer than the pre-existing ancestor-only `kmd_docs_pro/document/breadcrumb` |
| `kmd_docs_pro/related/frequently_read_together` | F | `list<Document> $documents, Document $document, int $limit` — empty until a co-view-tracking integration supplies data |

## Caching / Background Jobs / Rendering (M9)
| Hook | Type | Args |
|---|---|---|
| `kmd_docs_pro/cache/hit` | A | `string $pool, string $key` — fires on a `CacheManager` pool hit; developer instrumentation only |
| `kmd_docs_pro/cache/miss` | A | `string $pool, string $key` — fires when a `CacheManager` pool entry is computed after a miss |
| `kmd_docs_pro/cache/invalidated` | A | `string $pool` — fires after `CacheManager::flush_pool()` |
| `kmd_docs_pro/queue/job_dispatched` | A | `int $id, string $type` — fires after `QueueService::dispatch()`/`retry()` enqueues a job |
| `kmd_docs_pro/queue/job_completed` | A | `int $id, string $type` — fires after `BackgroundProcessor` runs a job's handler successfully |
| `kmd_docs_pro/queue/job_failed` | A | `int $id, string $type, string $message` — fires on any failed attempt, whether re-queued for retry or permanently failed |
| `kmd_docs_pro/maintenance/cleanup_completed` | A | `array{orphaned_search_rows:int,orphaned_redirects:int,expired_transients:int,completed_jobs_purged:int} $result` — fires after `DatabaseMaintenanceService::run_cleanup()` |
| `kmd_docs_pro/render/timing` | A | `string $label, float $elapsed_ms` — fires after a full page render, only when the `debug_profiling_enabled` Performance setting is on |

The existing `kmd_docs_pro/search/index_document` filter (M4) is unchanged and still fires for
every `SearchIndexer::index_document()` call, whether it runs inline or from the
`search_index_document` queued job.

## Elementor Integration (M11.8)
| Hook | Type | Args |
|---|---|---|
| `kmd_docs_pro/elementor/register_widgets` | F | `Integrations\Elementor\ElementorWidgetRegistry $registry` — runs after every built-in KMD widget has been added; call `$registry->add()` to register additional {@see Integrations\Elementor\Widgets\AbstractKmdWidget} instances. Only ever fires when Elementor is active. |
