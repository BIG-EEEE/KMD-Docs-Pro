<?php
/**
 * Search REST controller.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Rest;

use KMD\DocsPro\Core\Providers\RestProvider;
use KMD\DocsPro\Models\SearchHit;
use KMD\DocsPro\Security\Capabilities;
use KMD\DocsPro\Services\SearchIndexer;
use KMD\DocsPro\Services\SearchService;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * `/kmd-docs-pro/v1/search` — ranked search, suggestions, recent-search
 * history, index status, and a capability-gated reindex trigger
 * (REST_API.md).
 *
 * Reads are public — {@see SearchService} applies its own per-document
 * visibility check internally (published-and-not-hidden, or `edit_kmd_docs`),
 * the same rule {@see DocumentController} enforces — so results already
 * exclude anything the current visitor should not see; there is nothing left
 * for a route-level permission check to additionally restrict on the search
 * routes themselves. `/reindex` and `/status` are administrative and require
 * `manage_kmd_docs_settings`, matching REST_API.md's original M4 sketch.
 * Every check also runs through `kmd_docs_pro/rest/permission/{route}`
 * (HOOKS_REFERENCE.md), same as every other controller.
 */
final class SearchController extends AbstractController {

	/**
	 * @var array<string, mixed>
	 */
	protected $schema = array();

	private SearchService $search;

	private SearchIndexer $indexer;

	public function __construct( SearchService $search, SearchIndexer $indexer ) {
		$this->search    = $search;
		$this->indexer   = $indexer;
		$this->namespace = RestProvider::NAMESPACE;
		$this->rest_base = 'search';
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base,
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_search' ),
					'permission_callback' => array( $this, 'get_search_permissions_check' ),
					'args'                => $this->query_args(),
				),
				'schema' => array( $this, 'get_public_item_schema' ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/suggestions',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_suggestions' ),
				'permission_callback' => array( $this, 'get_search_permissions_check' ),
				'args'                => $this->query_args(),
			)
		);

		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/recent',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_recent' ),
				'permission_callback' => array( $this, 'get_recent_permissions_check' ),
				'args'                => array(
					'clear' => array(
						'type'              => 'boolean',
						'default'           => false,
						'sanitize_callback' => 'rest_sanitize_boolean',
					),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/reindex',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'reindex' ),
				'permission_callback' => array( $this, 'reindex_permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/status',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_status' ),
				'permission_callback' => array( $this, 'status_permissions_check' ),
			)
		);
	}

	/**
	 * `GET /search` permission check — public; see class docblock.
	 */
	public function get_search_permissions_check( WP_REST_Request $request ): bool {
		return $this->check_permission( true, $request, 'search.query' );
	}

	/**
	 * `GET /search`.
	 */
	public function get_search( WP_REST_Request $request ): WP_REST_Response {
		$result = $this->search->search( $request->get_params() );

		$items = array_map( fn ( SearchHit $hit ): array => $hit->to_array(), $result['items'] );

		$response = new WP_REST_Response(
			array(
				'query'   => $result['query'],
				'total'   => $result['total'],
				'results' => $items,
			),
			200
		);
		$response->header( 'X-WP-Total', (string) $result['total'] );

		return $response;
	}

	/**
	 * `GET /search/suggestions`.
	 */
	public function get_suggestions( WP_REST_Request $request ): WP_REST_Response {
		$query = (string) $request->get_param( 'q' );
		$limit = max( 1, min( 20, (int) $request->get_param( 'limit' ) ) );

		return new WP_REST_Response( array( 'suggestions' => $this->search->suggestions( $query, $limit ) ), 200 );
	}

	/**
	 * `GET /search/recent` permission check — the endpoint itself resolves to
	 * an empty list for a logged-out visitor, so no capability is required.
	 */
	public function get_recent_permissions_check( WP_REST_Request $request ): bool {
		return $this->check_permission( true, $request, 'search.recent' );
	}

	/**
	 * `GET /search/recent` (optionally `?clear=1` to clear then return empty).
	 */
	public function get_recent( WP_REST_Request $request ): WP_REST_Response {
		if ( (bool) $request->get_param( 'clear' ) ) {
			$this->search->clear_recent_searches();

			return new WP_REST_Response( array( 'recent' => array() ), 200 );
		}

		return new WP_REST_Response( array( 'recent' => $this->search->recent_searches() ), 200 );
	}

	/**
	 * `POST /search/reindex` permission check.
	 */
	public function reindex_permissions_check( WP_REST_Request $request ): bool {
		return $this->check_permission( current_user_can( Capabilities::MANAGE_SETTINGS ), $request, 'search.reindex' );
	}

	/**
	 * `POST /search/reindex`.
	 */
	public function reindex(): WP_REST_Response {
		return new WP_REST_Response( $this->indexer->reindex_all(), 200 );
	}

	/**
	 * `GET /search/status` permission check.
	 */
	public function status_permissions_check( WP_REST_Request $request ): bool {
		return $this->check_permission( current_user_can( Capabilities::MANAGE_SETTINGS ), $request, 'search.status' );
	}

	/**
	 * `GET /search/status`.
	 */
	public function get_status(): WP_REST_Response {
		return new WP_REST_Response( $this->search->status(), 200 );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @return array<string, mixed>
	 */
	public function get_item_schema(): array {
		if ( array() !== $this->schema ) {
			return $this->add_additional_fields_schema( $this->schema );
		}

		$this->schema = array(
			'$schema'    => 'http://json-schema.org/draft-04/schema#',
			'title'      => 'kmd_search_hit',
			'type'       => 'object',
			'properties' => array(
				'id'            => array(
					'type'     => 'integer',
					'readonly' => true,
				),
				'title'         => array( 'type' => 'string' ),
				'url'           => array( 'type' => 'string' ),
				'snippet'       => array( 'type' => 'string' ),
				'score'         => array( 'type' => 'number' ),
				'breadcrumb'    => array(
					'type'  => 'array',
					'items' => array( 'type' => 'string' ),
				),
				'category'      => array( 'type' => 'string' ),
				'reading_time'  => array( 'type' => 'integer' ),
				'date_modified' => array( 'type' => 'string' ),
				'version_group' => array( 'type' => 'string' ),
				'difficulty'    => array( 'type' => 'string' ),
			),
		);

		return $this->add_additional_fields_schema( $this->schema );
	}

	/**
	 * Shared, validated/sanitized args for `/search` and `/search/suggestions`.
	 *
	 * @return array<string, mixed>
	 */
	private function query_args(): array {
		return array(
			'q'     => array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
			),
			'limit' => array(
				'type'              => 'integer',
				'default'           => 10,
				'sanitize_callback' => 'absint',
			),
		);
	}
}
