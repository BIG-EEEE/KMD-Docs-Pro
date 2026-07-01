<?php
/**
 * Categories REST controller.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Rest;

use KMD\DocsPro\Core\Providers\RestProvider;
use KMD\DocsPro\Models\DocCategory;
use KMD\DocsPro\Security\Capabilities;
use KMD\DocsPro\Services\CategoryService;
use KMD\DocsPro\Services\UrlManager;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * `/kmd-docs-pro/v1/categories` — list/get/create/update/delete
 * (REST_API.md's "CRUD categories").
 *
 * Reads are public; writes require the `manage_kmd_docs_categories`
 * capability via `permission_callback` (SECURITY_GUIDE.md — never
 * `__return_true`). See {@see DocumentController} for the shared nonce note.
 */
final class CategoryController extends AbstractController {

	/**
	 * Cached schema (WP_REST_Controller does not declare this property itself;
	 * declaring it here avoids a PHP 8.2 dynamic-property deprecation notice).
	 * Empty array means "not yet built" — kept as `array` (not nullable) to
	 * stay covariant with the parent stub's `$schema` type.
	 *
	 * @var array<string, mixed>
	 */
	protected $schema = array();

	private CategoryService $categories;

	private UrlManager $urls;

	public function __construct( CategoryService $categories, UrlManager $urls ) {
		$this->categories = $categories;
		$this->urls       = $urls;
		$this->namespace  = RestProvider::NAMESPACE;
		$this->rest_base  = 'categories';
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
					'callback'            => array( $this, 'get_items' ),
					'permission_callback' => '__return_true',
					'args'                => array(
						'parent'     => array(
							'type'              => 'integer',
							'sanitize_callback' => 'absint',
						),
						'search'     => array(
							'type'              => 'string',
							'sanitize_callback' => 'sanitize_text_field',
						),
						'hide_empty' => array(
							'type'              => 'boolean',
							'default'           => false,
							'sanitize_callback' => 'rest_sanitize_boolean',
						),
						'tree'       => array(
							'type'              => 'boolean',
							'default'           => false,
							'sanitize_callback' => 'rest_sanitize_boolean',
						),
					),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_item' ),
					'permission_callback' => array( $this, 'create_item_permissions_check' ),
					'args'                => $this->item_args( false ),
				),
				'schema' => array( $this, 'get_public_item_schema' ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/(?P<id>[\d]+)',
			array(
				'args'   => array(
					'id' => array(
						'description'       => __( 'Unique identifier for the category.', 'kmd-docs-pro' ),
						'type'              => 'integer',
						'required'          => true,
						'validate_callback' => static fn ( $value ): bool => is_numeric( $value ) && (int) $value > 0,
					),
				),
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_item' ),
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_item' ),
					'permission_callback' => array( $this, 'update_item_permissions_check' ),
					'args'                => $this->item_args( true ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_item' ),
					'permission_callback' => array( $this, 'delete_item_permissions_check' ),
				),
				'schema' => array( $this, 'get_public_item_schema' ),
			)
		);
	}

	/**
	 * List categories (optionally as a nested tree via `?tree=1`).
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function get_items( $request ): WP_REST_Response {
		if ( $request->get_param( 'tree' ) ) {
			return new WP_REST_Response( $this->prepare_tree( $this->categories->tree() ), 200 );
		}

		$items = array_map(
			fn ( DocCategory $category ): array => $this->prepare_category( $category ),
			$this->categories->list( $request->get_params() )
		);

		return new WP_REST_Response( $items, 200 );
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_item( $request ) {
		$category = $this->categories->find( (int) $request->get_param( 'id' ) );

		if ( null === $category ) {
			return new WP_Error( 'kmd_docs_pro_not_found', __( 'Category not found.', 'kmd-docs-pro' ), array( 'status' => 404 ) );
		}

		return new WP_REST_Response( $this->prepare_category( $category ), 200 );
	}

	/**
	 * {@inheritDoc}
	 */
	public function create_item_permissions_check( $request ) {
		return $this->check_permission( current_user_can( Capabilities::MANAGE_CATEGORIES ), $request, 'categories.create' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function create_item( $request ) {
		$result = $this->categories->create( $request->get_params() );

		if ( $result instanceof WP_Error ) {
			return $result;
		}

		return new WP_REST_Response( $this->prepare_category( $result ), 201 );
	}

	/**
	 * {@inheritDoc}
	 */
	public function update_item_permissions_check( $request ) {
		return $this->check_permission( current_user_can( Capabilities::MANAGE_CATEGORIES ), $request, 'categories.update' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function update_item( $request ) {
		$result = $this->categories->update( (int) $request->get_param( 'id' ), $request->get_params() );

		if ( $result instanceof WP_Error ) {
			return $result;
		}

		return new WP_REST_Response( $this->prepare_category( $result ), 200 );
	}

	/**
	 * {@inheritDoc}
	 */
	public function delete_item_permissions_check( $request ) {
		return $this->check_permission( current_user_can( Capabilities::MANAGE_CATEGORIES ), $request, 'categories.delete' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function delete_item( $request ) {
		$id = (int) $request->get_param( 'id' );

		if ( null === $this->categories->find( $id ) ) {
			return new WP_Error( 'kmd_docs_pro_not_found', __( 'Category not found.', 'kmd-docs-pro' ), array( 'status' => 404 ) );
		}

		if ( ! $this->categories->delete( $id ) ) {
			return new WP_Error( 'kmd_docs_pro_delete_failed', __( 'The category could not be deleted.', 'kmd-docs-pro' ), array( 'status' => 500 ) );
		}

		return new WP_REST_Response(
			array(
				'deleted' => true,
				'id'      => $id,
			),
			200
		);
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
			'title'      => 'kmd_doc_category',
			'type'       => 'object',
			'properties' => array(
				'id'          => array(
					'type'     => 'integer',
					'readonly' => true,
				),
				'name'        => array(
					'type'     => 'string',
					'required' => true,
				),
				'slug'        => array( 'type' => 'string' ),
				'description' => array( 'type' => 'string' ),
				'parent'      => array( 'type' => 'integer' ),
				'count'       => array(
					'type'     => 'integer',
					'readonly' => true,
				),
				'permalink'   => array(
					'type'     => 'string',
					'readonly' => true,
				),
			),
		);

		return $this->add_additional_fields_schema( $this->schema );
	}

	/**
	 * Validated/sanitized args for create/update.
	 *
	 * @param bool $for_update Whether this is for the update route (name not required).
	 * @return array<string, mixed>
	 */
	private function item_args( bool $for_update ): array {
		return array(
			'name'        => array(
				'type'     => 'string',
				'required' => ! $for_update,
			),
			'slug'        => array( 'type' => 'string' ),
			'description' => array( 'type' => 'string' ),
			'parent'      => array( 'type' => 'integer' ),
		);
	}

	/**
	 * Serialize a DocCategory for the REST response, adding read-only links.
	 *
	 * @return array<string, mixed>
	 */
	private function prepare_category( DocCategory $category ): array {
		return array_merge(
			$category->to_array(),
			array( 'permalink' => $this->urls->category_link( $category->id() ) )
		);
	}

	/**
	 * Recursively serialize the nested category tree.
	 *
	 * @param list<array{category: DocCategory, children: array<mixed>}> $nodes Tree nodes.
	 * @return list<array<string, mixed>>
	 */
	private function prepare_tree( array $nodes ): array {
		return array_map(
			fn ( array $node ): array => array(
				'category' => $this->prepare_category( $node['category'] ),
				'children' => $this->prepare_tree( $node['children'] ),
			),
			$nodes
		);
	}
}
