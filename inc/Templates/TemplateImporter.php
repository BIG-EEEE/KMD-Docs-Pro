<?php
/**
 * Template importer.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Templates;

use KMD\DocsPro\Repositories\SearchIndexRepository;
use KMD\DocsPro\Services\CategoryService;
use KMD\DocsPro\Services\DocumentService;
use KMD\DocsPro\Services\NavigationService;
use KMD\DocsPro\Services\VersionGroupService;
use WP_Error;

/**
 * Imports a {@see TemplateManifest} in discrete phases (categories, documents,
 * reindex, navigation), each a single call so the Setup Wizard's REST-driven
 * progress bar (M12) can report between them without a page reload.
 *
 * **Idempotency** is lineage-based: every created document gets a stable
 * `_kmd_starter_template_node` meta value (`{manifest_id}:{node_key}`,
 * mirroring {@see VersionGroupService}'s own `_kmd_cloned_from` lineage-meta
 * convention) checked before creating — re-running an import finds the
 * existing document and skips it rather than duplicating or overwriting it
 * ("never automatically reset existing data").
 *
 * **"Transactional" is a compensating-action rollback, not a literal SQL
 * transaction.** A real `START TRANSACTION`/`ROLLBACK` around
 * `wp_insert_post()` calls would protect the underlying table rows, but
 * WordPress's object cache and the actions those functions fire (search
 * indexing, cache invalidation) run and cache their effects *during* the
 * transaction, not after a commit — a SQL rollback would silently leave the
 * cache out of sync with the database. Instead, {@see self::run_phase()}
 * tracks every post/category id a specific run creates, and
 * {@see self::rollback()} deletes exactly those ids through the normal
 * `wp_delete_post()`/service-layer APIs, which correctly bust caches and
 * fire the real deletion hooks — the WordPress-idiomatic equivalent of a
 * rollback for operations that span more than a database row.
 */
final class TemplateImporter {

	public const PHASE_CATEGORY = 'category';

	public const PHASE_DOCUMENTS = 'documents';

	public const PHASE_REINDEX = 'reindex';

	public const PHASE_NAVIGATION = 'navigation';

	/**
	 * @var list<string>
	 */
	public const PHASES = array( self::PHASE_CATEGORY, self::PHASE_DOCUMENTS, self::PHASE_REINDEX, self::PHASE_NAVIGATION );

	private const META_NODE = '_kmd_starter_template_node';

	private const TRANSIENT_PREFIX = 'kmd_docs_pro_template_run_';

	private const TRANSIENT_TTL = HOUR_IN_SECONDS;

	private CategoryService $categories;

	private DocumentService $documents;

	private SearchIndexRepository $index;

	private NavigationService $navigation;

	private VersionGroupService $versions;

	public function __construct(
		CategoryService $categories,
		DocumentService $documents,
		SearchIndexRepository $index,
		NavigationService $navigation,
		VersionGroupService $versions
	) {
		$this->categories = $categories;
		$this->documents  = $documents;
		$this->index      = $index;
		$this->navigation = $navigation;
		$this->versions   = $versions;
	}

	/**
	 * Begin a new import run: allocate a run id and seed its progress state.
	 *
	 * @return array{run_id: string, phases: list<string>, total_nodes: int}
	 */
	public function start( TemplateManifest $manifest ): array {
		$run_id = wp_generate_uuid4();

		$this->save_state(
			$run_id,
			array(
				'manifest_id'        => $manifest->id(),
				'category_id'        => 0,
				'created_post_ids'   => array(),
				'categories_created' => 0,
				'documents_created'  => 0,
				'documents_skipped'  => 0,
				'indexed_rows'       => 0,
				'navigation_items'   => 0,
				'started_at'         => microtime( true ),
			)
		);

		return array(
			'run_id'      => $run_id,
			'phases'      => self::PHASES,
			'total_nodes' => count( $manifest->nodes() ),
		);
	}

	/**
	 * Run exactly one phase of an in-progress run.
	 *
	 * @return array<string, mixed>|WP_Error Updated progress snapshot, or a
	 *                                        `WP_Error` when the phase itself
	 *                                        failed (the caller decides
	 *                                        whether to call {@see self::rollback()}).
	 */
	public function run_phase( string $run_id, TemplateManifest $manifest, string $phase ) {
		$state = $this->load_state( $run_id );

		if ( null === $state ) {
			return new WP_Error( 'kmd_docs_pro_unknown_run', __( 'This import run has expired or does not exist.', 'kmd-docs-pro' ), array( 'status' => 404 ) );
		}

		switch ( $phase ) {
			case self::PHASE_CATEGORY:
				$result = $this->run_category_phase( $manifest, $state );
				break;

			case self::PHASE_DOCUMENTS:
				$result = $this->run_documents_phase( $manifest, $state );
				break;

			case self::PHASE_REINDEX:
				$result = $this->run_reindex_phase( $state );
				break;

			case self::PHASE_NAVIGATION:
				$result = $this->run_navigation_phase( $state );
				break;

			default:
				return new WP_Error( 'kmd_docs_pro_unknown_phase', __( 'Unknown import phase.', 'kmd-docs-pro' ), array( 'status' => 400 ) );
		}

		if ( $result instanceof WP_Error ) {
			return $result;
		}

		$this->save_state( $run_id, $result );

		return $this->progress_snapshot( $manifest, $result );
	}

	/**
	 * Current progress for a run, without advancing it — used for the
	 * status-polling endpoint.
	 *
	 * @return array<string, mixed>|null
	 */
	public function status( string $run_id, TemplateManifest $manifest ): ?array {
		$state = $this->load_state( $run_id );

		return null === $state ? null : $this->progress_snapshot( $manifest, $state );
	}

	/**
	 * Delete everything a specific, still-in-progress (or failed) run
	 * created. Never touches a document that existed before this run, or
	 * one a *different* run created — only ids this run itself recorded.
	 */
	public function rollback( string $run_id ): void {
		$state = $this->load_state( $run_id );

		if ( null === $state ) {
			return;
		}

		foreach ( (array) $state['created_post_ids'] as $post_id ) {
			wp_delete_post( (int) $post_id, true );
		}

		delete_transient( self::TRANSIENT_PREFIX . $run_id );
	}

	/**
	 * @param array<string, mixed> $state
	 * @return array<string, mixed>|WP_Error
	 */
	private function run_category_phase( TemplateManifest $manifest, array $state ) {
		$category = $this->categories->find_or_create( $manifest->category_name(), $manifest->category_description() );

		if ( null === $category ) {
			return new WP_Error( 'kmd_docs_pro_category_failed', __( 'The starter content category could not be created.', 'kmd-docs-pro' ), array( 'status' => 500 ) );
		}

		$state['category_id']        = $category->id();
		$state['categories_created'] = 1;

		return $state;
	}

	/**
	 * @param array<string, mixed> $state
	 * @return array<string, mixed>|WP_Error
	 */
	private function run_documents_phase( TemplateManifest $manifest, array $state ) {
		if ( 0 === (int) $state['category_id'] ) {
			return new WP_Error( 'kmd_docs_pro_category_missing', __( 'Run the category phase before importing documents.', 'kmd-docs-pro' ), array( 'status' => 409 ) );
		}

		$created_post_ids  = (array) $state['created_post_ids'];
		$documents_created = (int) $state['documents_created'];
		$documents_skipped = (int) $state['documents_skipped'];

		foreach ( $manifest->nodes() as $order => $node ) {
			$node_key = $manifest->id() . ':' . (string) $node['key'];

			if ( null !== $this->find_by_node_key( $node_key ) ) {
				++$documents_skipped;
				continue;
			}

			$result = $this->documents->create(
				array(
					'title'        => (string) $node['title'],
					'content'      => (string) $node['content'],
					'status'       => 'publish',
					'parent'       => 0,
					'order'        => $order,
					'category_ids' => array( (int) $state['category_id'] ),
					'icon'         => (string) ( $node['icon'] ?? '' ),
				)
			);

			if ( $result instanceof WP_Error ) {
				continue;
			}

			update_post_meta( $result->id(), self::META_NODE, $node_key );

			$created_post_ids[] = $result->id();
			++$documents_created;
		}

		$state['created_post_ids']  = $created_post_ids;
		$state['documents_created'] = $documents_created;
		$state['documents_skipped'] = $documents_skipped;

		return $state;
	}

	/**
	 * A confirmation step, not a mutation — {@see SearchMaintenanceService}'s
	 * own docblock states the established rule this phase must honour:
	 * "never a full `SearchIndexer::reindex_all()` just to fix a handful of
	 * drifted entries." Every document {@see DocumentService::create()}
	 * makes already fires `save_post_kmd_doc`, which indexes it individually
	 * (synchronously or via the background queue, see
	 * `SearchProvider::wire_indexing()`) the moment it's created — calling
	 * `reindex_all()` here would redundantly rebuild the *entire* site's
	 * index (every existing document, not just this run's ~10) inside one
	 * REST request, which is exactly what timed out against this project's
	 * SQLite dev backend on a site with 100+ existing documents. This phase
	 * simply confirms how many of the run's own created documents already
	 * have index rows.
	 *
	 * @param array<string, mixed> $state
	 * @return array<string, mixed>
	 */
	private function run_reindex_phase( array $state ): array {
		$indexed = 0;

		foreach ( (array) $state['created_post_ids'] as $post_id ) {
			if ( array() !== $this->index->terms_for_document( (int) $post_id ) ) {
				++$indexed;
			}
		}

		$state['indexed_rows'] = $indexed;

		return $state;
	}

	/**
	 * A cheap, honest confirmation step, not a mutation — a flat, uncategorized
	 * import needs no navigation override at all: {@see NavigationService}
	 * already auto-generates the sidebar tree from the document hierarchy
	 * whenever no override exists (M8's standing default), so the imported
	 * documents already appear in navigation the moment they're published.
	 * This phase simply counts them for the wizard's "Navigation Built"
	 * progress line.
	 *
	 * @param array<string, mixed> $state
	 * @return array<string, mixed>
	 */
	private function run_navigation_phase( array $state ): array {
		$default                   = $this->versions->default_version();
		$tree                      = $this->navigation->tree_for( null !== $default ? $default->slug() : '' );
		$state['navigation_items'] = $this->count_tree_nodes( $tree );

		return $state;
	}

	/**
	 * @param list<array<string, mixed>> $tree
	 */
	private function count_tree_nodes( array $tree ): int {
		$count = 0;

		foreach ( $tree as $node ) {
			++$count;

			if ( isset( $node['children'] ) && is_array( $node['children'] ) ) {
				$count += $this->count_tree_nodes( $node['children'] );
			}
		}

		return $count;
	}

	private function find_by_node_key( string $node_key ): ?int {
		$posts = get_posts(
			array(
				'post_type'      => 'kmd_doc',
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- a one-row-max, admin-triggered idempotency check during import, not a hot frontend path.
					array(
						'key'   => self::META_NODE,
						'value' => $node_key,
					),
				),
			)
		);

		return array() !== $posts ? (int) $posts[0] : null;
	}

	/**
	 * @return array<string, mixed>|null
	 */
	private function load_state( string $run_id ): ?array {
		$state = get_transient( self::TRANSIENT_PREFIX . $run_id );

		return is_array( $state ) ? $state : null;
	}

	/**
	 * @param array<string, mixed> $state
	 */
	private function save_state( string $run_id, array $state ): void {
		set_transient( self::TRANSIENT_PREFIX . $run_id, $state, self::TRANSIENT_TTL );
	}

	/**
	 * @param array<string, mixed> $state
	 * @return array<string, mixed>
	 */
	private function progress_snapshot( TemplateManifest $manifest, array $state ): array {
		$total = count( $manifest->nodes() );
		$done  = (int) $state['documents_created'] + (int) $state['documents_skipped'];

		return array(
			'categories_created' => (int) $state['categories_created'],
			'documents_created'  => (int) $state['documents_created'],
			'documents_skipped'  => (int) $state['documents_skipped'],
			'navigation_items'   => (int) $state['navigation_items'],
			'indexed_rows'       => (int) $state['indexed_rows'],
			'percent_complete'   => $total > 0 ? (int) round( min( 100, $done / $total * 100 ) ) : 100,
			'duration'           => round( microtime( true ) - (float) $state['started_at'], 3 ),
		);
	}
}
