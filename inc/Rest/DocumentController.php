<?php
/**
 * Documents REST controller.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Rest;

use KMD\DocsPro\Core\Providers\RestProvider;
use KMD\DocsPro\Models\Document;
use KMD\DocsPro\Security\Capabilities;
use KMD\DocsPro\Services\DocumentService;
use KMD\DocsPro\Services\UrlManager;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * `/kmd-docs-pro/v1/documents` — list/get/create/update/delete plus the
 * `/documents/tree` navigation route (REST_API.md).
 *
 * Every write route requires the `edit_kmd_docs`/`delete_kmd_docs` capability
 * via its `permission_callback` (never `__return_true`); WordPress core
 * already validates the `X-WP-Nonce` header for cookie-authenticated
 * requests before any `permission_callback` runs (SECURITY_GUIDE.md), so no
 * additional nonce check is needed here. Reads are public for published
 * documents and capability-gated otherwise. Every check also runs through the
 * `kmd_docs_pro/rest/permission/{route}` filter (HOOKS_REFERENCE.md).
 */
final class DocumentController extends AbstractController {

	/**
	 * Cached schema (WP_REST_Controller does not declare this property itself;
	 * declaring it here avoids a PHP 8.2 dynamic-property deprecation notice).
	 * Empty array means "not yet built" — kept as `array` (not nullable) to
	 * stay covariant with the parent stub's `$schema` type.
	 *
	 * @var array<string, mixed>
	 */
	protected $schema = array();

	private DocumentService $documents;

	private UrlManager $urls;

	public function __construct( DocumentService $documents, UrlManager $urls ) {
		$this->documents = $documents;
		$this->urls      = $urls;
		$this->namespace = RestProvider::NAMESPACE;
		$this->rest_base = 'documents';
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
					'permission_callback' => array( $this, 'get_items_permissions_check' ),
					'args'                => $this->collection_params(),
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
			'/' . $this->rest_base . '/tree',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_tree' ),
				'permission_callback' => array( $this, 'get_items_permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/(?P<id>[\d]+)',
			array(
				'args'   => array(
					'id' => array(
						'description'       => __( 'Unique identifier for the document.', 'kmd-docs-pro' ),
						'type'              => 'integer',
						'required'          => true,
						'validate_callback' => static fn ( $value ): bool => is_numeric( $value ) && (int) $value > 0,
					),
				),
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_item' ),
					'permission_callback' => array( $this, 'get_item_permissions_check' ),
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
					'args'                => array(
						'force' => array(
							'type'              => 'boolean',
							'default'           => false,
							'sanitize_callback' => 'rest_sanitize_boolean',
						),
					),
				),
				'schema' => array( $this, 'get_public_item_schema' ),
			)
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_items_permissions_check( $request ) {
		$status  = (string) $request->get_param( 'status' );
		$allowed = ( '' === $status || 'publish' === $status ) || current_user_can( Capabilities::EDIT_DOCS );

		return $this->check_permission( $allowed, $request, 'documents.list' );
	}

	/**
	 * List documents.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function get_items( $request ): WP_REST_Response {
		$result   = $this->documents->list( $request->get_params() );
		$per_page = (int) $request->get_param( 'per_page' );
		$per_page = $per_page > 0 ? $per_page : 20;

		$items = array_map( fn ( Document $document ): array => $this->prepare_document( $document ), $result['items'] );

		$response = new WP_REST_Response( $items, 200 );
		$response->header( 'X-WP-Total', (string) $result['total'] );
		$response->header( 'X-WP-TotalPages', (string) max( 1, (int) ceil( $result['total'] / $per_page ) ) );

		return $response;
	}

	/**
	 * The full hierarchical navigation tree.
	 */
	public function get_tree(): WP_REST_Response {
		return new WP_REST_Response( $this->prepare_tree( $this->documents->tree() ), 200 );
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_item_permissions_check( $request ) {
		$document = $this->documents->find( (int) $request->get_param( 'id' ) );

		if ( null === $document ) {
			return new WP_Error( 'kmd_docs_pro_not_found', __( 'Document not found.', 'kmd-docs-pro' ), array( 'status' => 404 ) );
		}

		$allowed = ( 'publish' === $document->status() && ! $document->is_hidden() ) || current_user_can( Capabilities::EDIT_DOCS );

		return $this->check_permission( $allowed, $request, 'documents.get' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_item( $request ) {
		$document = $this->documents->find( (int) $request->get_param( 'id' ) );

		if ( null === $document ) {
			return new WP_Error( 'kmd_docs_pro_not_found', __( 'Document not found.', 'kmd-docs-pro' ), array( 'status' => 404 ) );
		}

		return new WP_REST_Response( $this->prepare_document( $document ), 200 );
	}

	/**
	 * {@inheritDoc}
	 */
	public function create_item_permissions_check( $request ) {
		return $this->check_permission( current_user_can( Capabilities::EDIT_DOCS ), $request, 'documents.create' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function create_item( $request ) {
		$result = $this->documents->create( $request->get_params() );

		if ( $result instanceof WP_Error ) {
			return $result;
		}

		return new WP_REST_Response( $this->prepare_document( $result ), 201 );
	}

	/**
	 * {@inheritDoc}
	 */
	public function update_item_permissions_check( $request ) {
		return $this->check_permission( current_user_can( Capabilities::EDIT_DOCS ), $request, 'documents.update' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function update_item( $request ) {
		$result = $this->documents->update( (int) $request->get_param( 'id' ), $request->get_params() );

		if ( $result instanceof WP_Error ) {
			return $result;
		}

		return new WP_REST_Response( $this->prepare_document( $result ), 200 );
	}

	/**
	 * {@inheritDoc}
	 */
	public function delete_item_permissions_check( $request ) {
		return $this->check_permission( current_user_can( Capabilities::DELETE_DOCS ), $request, 'documents.delete' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function delete_item( $request ) {
		$id = (int) $request->get_param( 'id' );

		if ( null === $this->documents->find( $id ) ) {
			return new WP_Error( 'kmd_docs_pro_not_found', __( 'Document not found.', 'kmd-docs-pro' ), array( 'status' => 404 ) );
		}

		$deleted = $this->documents->delete( $id, (bool) $request->get_param( 'force' ) );

		if ( ! $deleted ) {
			return new WP_Error( 'kmd_docs_pro_delete_failed', __( 'The document could not be deleted.', 'kmd-docs-pro' ), array( 'status' => 500 ) );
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
			'title'      => 'kmd_doc',
			'type'       => 'object',
			'properties' => array(
				'id'                => array(
					'type'     => 'integer',
					'readonly' => true,
				),
				'title'             => array(
					'type'     => 'string',
					'required' => true,
				),
				'slug'              => array( 'type' => 'string' ),
				'excerpt'           => array( 'type' => 'string' ),
				'content'           => array( 'type' => 'string' ),
				'status'            => array(
					'type' => 'string',
					'enum' => array( 'publish', 'draft', 'pending', 'private' ),
				),
				'parent'            => array( 'type' => 'integer' ),
				'order'             => array( 'type' => 'integer' ),
				'author'            => array( 'type' => 'integer' ),
				'date_created'      => array(
					'type'     => 'string',
					'readonly' => true,
				),
				'date_modified'     => array(
					'type'     => 'string',
					'readonly' => true,
				),
				'category'          => array(
					'type'  => 'array',
					'items' => array( 'type' => 'integer' ),
				),
				'tags'              => array(
					'type'  => 'array',
					'items' => array( 'type' => 'integer' ),
				),
				'icon'              => array( 'type' => 'string' ),
				'featured'          => array( 'type' => 'boolean' ),
				'reading_time'      => array( 'type' => 'integer' ),
				'difficulty'        => array(
					'type' => 'string',
					'enum' => array( '', 'beginner', 'intermediate', 'advanced' ),
				),
				'last_reviewed'     => array( 'type' => 'string' ),
				'related_documents' => array(
					'type'  => 'array',
					'items' => array( 'type' => 'integer' ),
				),
				'version_group'     => array( 'type' => 'string' ),
				'hidden'            => array( 'type' => 'boolean' ),
				'keywords'          => array( 'type' => 'string' ),
				'aliases'           => array( 'type' => 'string' ),
				'permalink'         => array(
					'type'     => 'string',
					'readonly' => true,
				),
			),
		);

		return $this->add_additional_fields_schema( $this->schema );
	}

	/**
	 * Shared, validated/sanitized args for the collection route.
	 *
	 * @return array<string, mixed>
	 */
	private function collection_params(): array {
		return array(
			'page'     => array(
				'type'              => 'integer',
				'default'           => 1,
				'sanitize_callback' => 'absint',
			),
			'per_page' => array(
				'type'              => 'integer',
				'default'           => 20,
				'sanitize_callback' => 'absint',
			),
			'parent'   => array(
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
			),
			'category' => array(
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
			),
			'tag'      => array(
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
			),
			'search'   => array(
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
			),
			'version'  => array(
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
			),
			'status'   => array(
				'type'              => 'string',
				'enum'              => array( 'publish', 'draft', 'pending', 'private' ),
				'sanitize_callback' => 'sanitize_key',
			),
			'orderby'  => array(
				'type' => 'string',
				'enum' => array( 'menu_order', 'title', 'date', 'modified' ),
			),
			'order'    => array(
				'type' => 'string',
				'enum' => array( 'ASC', 'DESC' ),
			),
		);
	}

	/**
	 * Validated/sanitized args for create/update.
	 *
	 * @param bool $for_update Whether this is for the update route (title not required).
	 * @return array<string, mixed>
	 */
	private function item_args( bool $for_update ): array {
		return array(
			'title'             => array(
				'type'     => 'string',
				'required' => ! $for_update,
			),
			'slug'              => array( 'type' => 'string' ),
			'content'           => array( 'type' => 'string' ),
			'excerpt'           => array( 'type' => 'string' ),
			'status'            => array(
				'type' => 'string',
				'enum' => array( 'publish', 'draft', 'pending', 'private' ),
			),
			'parent'            => array( 'type' => 'integer' ),
			'order'             => array( 'type' => 'integer' ),
			'category_ids'      => array(
				'type'  => 'array',
				'items' => array( 'type' => 'integer' ),
			),
			'tag_ids'           => array(
				'type'  => 'array',
				'items' => array( 'type' => 'integer' ),
			),
			'icon'              => array( 'type' => 'string' ),
			'featured'          => array( 'type' => 'boolean' ),
			'reading_time'      => array( 'type' => 'integer' ),
			'difficulty'        => array(
				'type' => 'string',
				'enum' => array( '', 'beginner', 'intermediate', 'advanced' ),
			),
			'last_reviewed'     => array( 'type' => 'string' ),
			'related_documents' => array(
				'type'  => 'array',
				'items' => array( 'type' => 'integer' ),
			),
			'version_group'     => array( 'type' => 'string' ),
			'hidden'            => array( 'type' => 'boolean' ),
			'keywords'          => array( 'type' => 'string' ),
			'aliases'           => array( 'type' => 'string' ),
		);
	}

	/**
	 * Serialize a Document for the REST response, adding read-only links.
	 *
	 * @return array<string, mixed>
	 */
	private function prepare_document( Document $document ): array {
		return array_merge(
			$document->to_array(),
			array( 'permalink' => $this->urls->document_link( $document->id() ) )
		);
	}

	/**
	 * Recursively serialize the nested document tree.
	 *
	 * @param list<array{document: Document, children: array<mixed>}> $nodes Tree nodes.
	 * @return list<array<string, mixed>>
	 */
	private function prepare_tree( array $nodes ): array {
		return array_map(
			fn ( array $node ): array => array(
				'document' => $this->prepare_document( $node['document'] ),
				'children' => $this->prepare_tree( $node['children'] ),
			),
			$nodes
		);
	}
}
