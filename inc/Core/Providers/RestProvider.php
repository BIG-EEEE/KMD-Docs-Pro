<?php
/**
 * REST provider.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core\Providers;

use KMD\DocsPro\Core\Container;
use WP_REST_Server;

/**
 * Establishes the plugin's REST API foundation.
 *
 * It fixes the namespace (`kmd-docs-pro/v1`, per REST_API.md / AI_MEMORY) and
 * fires the `kmd_docs_pro/rest/register_routes` action on `rest_api_init`, which
 * is the single seam every controller set (M8 onward) hooks into to register
 * its routes. No controllers exist yet, so this milestone ships the contract
 * and the extension point, not endpoints.
 */
final class RestProvider extends AbstractServiceProvider {

	public const NAMESPACE = 'kmd-docs-pro/v1';

	/**
	 * {@inheritDoc}
	 */
	public function boot( Container $container ): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Fire the plugin's route-registration seam.
	 *
	 * @internal `rest_api_init` callback.
	 */
	public function register_routes(): void {
		/**
		 * Fires when plugin REST routes should be registered.
		 *
		 * @param WP_REST_Server $server The REST server instance.
		 */
		do_action( 'kmd_docs_pro/rest/register_routes', rest_get_server() );
	}
}
