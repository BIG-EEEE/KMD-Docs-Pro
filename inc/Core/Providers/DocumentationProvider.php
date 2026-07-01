<?php
/**
 * Documentation provider.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core\Providers;

use KMD\DocsPro\Admin\DocumentColumns;
use KMD\DocsPro\Admin\DocumentMetaBox;
use KMD\DocsPro\Core\Container;
use KMD\DocsPro\Database\Schema;
use KMD\DocsPro\Rest\CategoryController;
use KMD\DocsPro\Rest\DocumentController;
use KMD\DocsPro\Services\CategoryService;
use KMD\DocsPro\Services\DocumentService;
use KMD\DocsPro\Services\HierarchyManager;
use KMD\DocsPro\Services\SlugManager;
use KMD\DocsPro\Services\UrlManager;
use KMD\DocsPro\Services\VersionManager;

/**
 * The Documentation Engine: binds the service layer, wires admin list-screen
 * enhancements, and registers the Documents/Categories REST controllers.
 *
 * {@see DatabaseProvider} owns the data model (schema, repositories); this
 * provider owns the behaviour built on top of it (ROADMAP.md M2).
 */
final class DocumentationProvider extends AbstractServiceProvider {

	/**
	 * {@inheritDoc}
	 */
	public function register( Container $container ): void {
		$container->singleton( SlugManager::class );
		$container->singleton( UrlManager::class );
		$container->singleton( HierarchyManager::class );
		$container->singleton( DocumentService::class );
		$container->singleton( CategoryService::class );
		$container->singleton( VersionManager::class );

		$container->singleton( DocumentColumns::class );
		$container->singleton( DocumentMetaBox::class );
		$container->singleton( DocumentController::class );
		$container->singleton( CategoryController::class );
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot( Container $container ): void {
		$this->wire_cache_invalidation( $container );

		if ( is_admin() ) {
			$container->get( DocumentColumns::class )->register_hooks();
			$container->get( DocumentMetaBox::class )->register_hooks();
		}

		add_action(
			'kmd_docs_pro/rest/register_routes',
			static function () use ( $container ): void {
				$container->get( DocumentController::class )->register_routes();
				$container->get( CategoryController::class )->register_routes();
			}
		);
	}

	/**
	 * Keep the cached document tree fresh regardless of write path (our
	 * service layer, WP core quick-edit, or a future importer) — matches
	 * ARCHITECTURE.md §12: invalidate on `save_post_kmd_doc`.
	 */
	private function wire_cache_invalidation( Container $container ): void {
		add_action(
			'save_post_' . Schema::POST_TYPE,
			static function () use ( $container ): void {
				$container->get( HierarchyManager::class )->invalidate();
			}
		);

		add_action(
			'before_delete_post',
			static function ( int $post_id ) use ( $container ): void {
				if ( Schema::POST_TYPE === get_post_type( $post_id ) ) {
					$container->get( HierarchyManager::class )->invalidate();
				}
			}
		);
	}
}
