<?php
/**
 * Frontend provider.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core\Providers;

use KMD\DocsPro\Core\Config;
use KMD\DocsPro\Core\Container;
use KMD\DocsPro\Core\ErrorHandler;
use KMD\DocsPro\Database\Schema;
use KMD\DocsPro\Services\AssetService;
use KMD\DocsPro\Services\SettingsService;
use WP_Admin_Bar;

/**
 * Owns the public (reader) request context.
 *
 * In M1 its concrete job is the front-end asset enqueue *policy*: on
 * `wp_enqueue_scripts` it asks {@see AssetService} to enqueue the reader bundle
 * and its stylesheet. The bundle only loads once the reader templates decide a
 * request is a documentation view — until the manifest and reader entries exist
 * (M3), the guarded enqueue is simply a no-op, never an error. Reader render
 * hooks attach here as later milestones add them.
 */
final class FrontendProvider extends AbstractServiceProvider {

	/**
	 * {@inheritDoc}
	 */
	public function boot( Container $container ): void {
		add_action(
			'wp_enqueue_scripts',
			static function () use ( $container ): void {
				$container->get( ErrorHandler::class )->guard(
					static function () use ( $container ): void {
						if ( ! self::is_reader_context() ) {
							return;
						}

						$assets = $container->get( AssetService::class );
						$config = $container->get( Config::class );

						$assets->enqueue_entry(
							'kmd-docs-pro-frontend',
							(string) $config->get( 'app.assets.entries.frontend', '' )
						);
						$assets->enqueue_style(
							'kmd-docs-pro-frontend-style',
							(string) $config->get( 'app.assets.entries.frontend_style', '' )
						);

						wp_localize_script(
							'kmd-docs-pro-frontend',
							'kmdDocsPro',
							array(
								'restUrl' => esc_url_raw( rest_url( RestProvider::NAMESPACE ) ),
								'nonce'   => wp_create_nonce( 'wp_rest' ),
							)
						);

						/**
						 * Fires when the reader assets are being enqueued.
						 */
						do_action( 'kmd_docs_pro/assets/enqueue_frontend' );
					}
				);
			}
		);

		add_action(
			'admin_bar_menu',
			static function ( WP_Admin_Bar $admin_bar ) use ( $container ): void {
				$container->get( ErrorHandler::class )->guard(
					static function () use ( $container, $admin_bar ): void {
						self::add_admin_bar_link( $container, $admin_bar );
					}
				);
			},
			100
		);
	}

	/**
	 * Add a "View Documentation" admin-bar link (General setting).
	 */
	private static function add_admin_bar_link( Container $container, WP_Admin_Bar $admin_bar ): void {
		$settings = $container->get( SettingsService::class );

		if ( ! (bool) $settings->get( 'admin_bar_link', true ) ) {
			return;
		}

		$link = get_post_type_archive_link( Schema::POST_TYPE );

		if ( ! is_string( $link ) || '' === $link ) {
			return;
		}

		$admin_bar->add_node(
			array(
				'id'    => 'kmd-docs-pro-view',
				'title' => __( 'View Documentation', 'kmd-docs-pro' ),
				'href'  => $link,
			)
		);
	}

	/**
	 * Whether the current request is a documentation reader view.
	 *
	 * The concrete `kmd_doc` query check arrives with the data layer (M2); until
	 * then this is filterable so the reader can opt requests in without loading
	 * assets globally (PERFORMANCE_GUIDE: reader bundle only on doc pages).
	 */
	private static function is_reader_context(): bool {
		/**
		 * Filters whether the current request is a documentation reader view.
		 *
		 * @param bool $is_reader Default false until the CPT exists (M2).
		 */
		return (bool) apply_filters( 'kmd_docs_pro/is_reader_context', false );
	}
}
