<?php
/**
 * Shared REST controller base.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Rest;

use WP_Error;
use WP_REST_Controller;
use WP_REST_Request;

/**
 * Adds the `kmd_docs_pro/rest/permission/{route}` filter seam
 * (HOOKS_REFERENCE.md) shared by every controller in this namespace, so
 * integrators can override any route's authorization decision without
 * re-registering the route.
 */
abstract class AbstractController extends WP_REST_Controller {

	/**
	 * Run a capability check through the public permission filter.
	 *
	 * @param bool             $allowed The capability check's own result.
	 * @param WP_REST_Request  $request The current request.
	 * @param string            $route   Route key, e.g. `documents.create`.
	 */
	protected function check_permission( bool $allowed, WP_REST_Request $request, string $route ): bool {
		/**
		 * Filters whether a REST request is authorized for a given route.
		 *
		 * @param bool            $allowed The capability check's own result.
		 * @param WP_REST_Request $request The current request.
		 */
		return (bool) apply_filters( "kmd_docs_pro/rest/permission/{$route}", $allowed, $request );
	}
}
