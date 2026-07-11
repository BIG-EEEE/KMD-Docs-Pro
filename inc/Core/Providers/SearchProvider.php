<?php
/**
 * Search provider.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core\Providers;

use KMD\DocsPro\Admin\DemoContentTool;
use KMD\DocsPro\Core\Container;
use KMD\DocsPro\Database\Schema;
use KMD\DocsPro\Repositories\DocumentRepository;
use KMD\DocsPro\Repositories\SearchIndexRepository;
use KMD\DocsPro\Rest\SearchController;
use KMD\DocsPro\Services\DemoContentGenerator;
use KMD\DocsPro\Services\Options;
use KMD\DocsPro\Services\Queue\QueueService;
use KMD\DocsPro\Services\SearchIndexer;
use KMD\DocsPro\Services\SearchMaintenanceService;
use KMD\DocsPro\Services\SearchService;
use KMD\DocsPro\Services\SettingsService;
use WP_Post;

/**
 * The Search Engine (ROADMAP.md M4): binds the indexer/service/controller,
 * keeps the inverted index in sync with every document write/trash/delete,
 * registers the `/search/*` REST routes, and — in the admin — wires up the
 * demo content generator tool.
 *
 * Mirrors {@see DocumentationProvider}'s shape: this provider owns the
 * Search Engine's behaviour, {@see DatabaseProvider} already owns its
 * storage (the `kmd_docs_search_index` table, created in M2).
 */
final class SearchProvider extends AbstractServiceProvider {

	/**
	 * {@inheritDoc}
	 */
	public function register( Container $container ): void {
		$container->singleton( SearchIndexRepository::class );
		$container->singleton( SearchIndexer::class );
		$container->singleton( SearchMaintenanceService::class );
		$container->singleton( SearchService::class );
		$container->singleton( SearchController::class );
		$container->singleton( DemoContentGenerator::class );
		$container->singleton( DemoContentTool::class );
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot( Container $container ): void {
		$this->wire_indexing( $container );

		if ( is_admin() ) {
			$container->get( DemoContentTool::class )->register_hooks();
		}

		add_action(
			'kmd_docs_pro/rest/register_routes',
			static function () use ( $container ): void {
				// Indexing (wire_indexing(), above) keeps running regardless
				// of this setting, so re-enabling search later needs no
				// index rebuild — only the public routes are gated.
				if ( ! (bool) $container->get( SettingsService::class )->get( 'search_enabled', true ) ) {
					return;
				}

				$container->get( SearchController::class )->register_routes();
			}
		);
	}

	/**
	 * Keep the inverted index in sync with every document write, trash, and
	 * permanent delete, regardless of whether the write went through the
	 * service layer, a REST request, or WordPress core's own quick-edit path
	 * (same principle as {@see DocumentationProvider::wire_cache_invalidation()}).
	 */
	private function wire_indexing( Container $container ): void {
		add_action(
			'save_post_' . Schema::POST_TYPE,
			static function ( int $post_id, WP_Post $post ) use ( $container ): void {
				if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
					return;
				}

				if ( 'trash' === $post->post_status ) {
					return;
				}

				if ( self::background_indexing_enabled( $container ) ) {
					$container->get( QueueService::class )->dispatch( 'search_index_document', array( 'doc_id' => $post_id ) );

					return;
				}

				$document = $container->get( DocumentRepository::class )->find( $post_id );

				if ( null !== $document ) {
					$container->get( SearchIndexer::class )->index_document( $document );
				}
			},
			20, // After DocumentMetaBox::save() (priority 10, the default), so keywords/aliases/meta are already persisted when the document is re-read for indexing.
			2
		);

		add_action(
			'wp_trash_post',
			static function ( int $post_id ) use ( $container ): void {
				if ( Schema::POST_TYPE === get_post_type( $post_id ) ) {
					$container->get( SearchIndexer::class )->delete_document( $post_id );
				}
			}
		);

		add_action(
			'before_delete_post',
			static function ( int $post_id ) use ( $container ): void {
				if ( Schema::POST_TYPE === get_post_type( $post_id ) ) {
					$container->get( SearchIndexer::class )->delete_document( $post_id );
				}
			}
		);
	}

	/**
	 * Whether a document save should queue its (re)indexing rather than run
	 * it inline — reads the raw stored setting directly via {@see Options}
	 * rather than the full `SettingsService`, the same "read one flag
	 * without pulling in the settings engine" pattern
	 * {@see \KMD\DocsPro\Services\HierarchyManager::tree()} already
	 * established (AI_MEMORY.md D-027).
	 */
	private static function background_indexing_enabled( Container $container ): bool {
		$stored = $container->get( Options::class )->get( 'settings', array() );

		return ! is_array( $stored ) || ! array_key_exists( 'background_indexing_enabled', $stored )
			|| (bool) $stored['background_indexing_enabled'];
	}
}
