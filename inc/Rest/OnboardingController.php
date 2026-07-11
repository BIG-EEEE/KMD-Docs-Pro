<?php
/**
 * Onboarding REST controller.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Rest;

use KMD\DocsPro\Core\Providers\RestProvider;
use KMD\DocsPro\Security\Capabilities;
use KMD\DocsPro\Templates\TemplateImporter;
use KMD\DocsPro\Templates\TemplateManifest;
use KMD\DocsPro\Templates\TemplateRepository;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * `/kmd-docs-pro/v1/onboarding/import/*` — the Setup Wizard's starter-content
 * import, driven step-by-step over REST rather than one long synchronous
 * request, so the wizard can show live progress with no page reload (M12
 * brief). Administrative only: every route requires
 * `manage_kmd_docs_settings`, same as {@see SearchController}'s `/reindex`.
 */
final class OnboardingController extends AbstractController {

	/**
	 * @var array<string, mixed>
	 */
	protected $schema = array();

	private TemplateRepository $templates;

	private TemplateImporter $importer;

	public function __construct( TemplateRepository $templates, TemplateImporter $importer ) {
		$this->templates = $templates;
		$this->importer  = $importer;
		$this->namespace = RestProvider::NAMESPACE;
		$this->rest_base = 'onboarding/import';
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/start',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'start' ),
				'permission_callback' => array( $this, 'permissions_check' ),
				'args'                => array(
					'template_id' => array(
						'type'     => 'string',
						'required' => true,
					),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/step',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'step' ),
				'permission_callback' => array( $this, 'permissions_check' ),
				'args'                => array(
					'template_id' => array(
						'type'     => 'string',
						'required' => true,
					),
					'run_id'      => array(
						'type'     => 'string',
						'required' => true,
					),
					'phase'       => array(
						'type'     => 'string',
						'required' => true,
					),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/status',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'status' ),
				'permission_callback' => array( $this, 'permissions_check' ),
				'args'                => array(
					'template_id' => array(
						'type'     => 'string',
						'required' => true,
					),
					'run_id'      => array(
						'type'     => 'string',
						'required' => true,
					),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/rollback',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'rollback' ),
				'permission_callback' => array( $this, 'permissions_check' ),
				'args'                => array(
					'run_id' => array(
						'type'     => 'string',
						'required' => true,
					),
				),
			)
		);
	}

	/**
	 * Shared permission check for every onboarding import route.
	 */
	public function permissions_check( WP_REST_Request $request ): bool {
		return $this->check_permission( current_user_can( Capabilities::MANAGE_SETTINGS ), $request, 'onboarding.import' );
	}

	/**
	 * `POST /onboarding/import/start`.
	 */
	public function start( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$manifest = $this->resolve_manifest( $request );

		if ( $manifest instanceof WP_Error ) {
			return $manifest;
		}

		return new WP_REST_Response( $this->importer->start( $manifest ), 201 );
	}

	/**
	 * `POST /onboarding/import/step`.
	 */
	public function step( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$manifest = $this->resolve_manifest( $request );

		if ( $manifest instanceof WP_Error ) {
			return $manifest;
		}

		$result = $this->importer->run_phase(
			(string) $request->get_param( 'run_id' ),
			$manifest,
			(string) $request->get_param( 'phase' )
		);

		if ( $result instanceof WP_Error ) {
			return $result;
		}

		return new WP_REST_Response( $result, 200 );
	}

	/**
	 * `GET /onboarding/import/status`.
	 */
	public function status( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$manifest = $this->resolve_manifest( $request );

		if ( $manifest instanceof WP_Error ) {
			return $manifest;
		}

		$status = $this->importer->status( (string) $request->get_param( 'run_id' ), $manifest );

		if ( null === $status ) {
			return new WP_Error( 'kmd_docs_pro_unknown_run', __( 'This import run has expired or does not exist.', 'kmd-docs-pro' ), array( 'status' => 404 ) );
		}

		return new WP_REST_Response( $status, 200 );
	}

	/**
	 * `POST /onboarding/import/rollback`.
	 */
	public function rollback( WP_REST_Request $request ): WP_REST_Response {
		$this->importer->rollback( (string) $request->get_param( 'run_id' ) );

		return new WP_REST_Response( array( 'rolled_back' => true ), 200 );
	}

	private function resolve_manifest( WP_REST_Request $request ): TemplateManifest|WP_Error {
		$template_id = (string) $request->get_param( 'template_id' );
		$manifest    = $this->templates->find( $template_id );

		if ( null === $manifest ) {
			return new WP_Error( 'kmd_docs_pro_unknown_template', __( 'Unknown starter template.', 'kmd-docs-pro' ), array( 'status' => 404 ) );
		}

		return $manifest;
	}
}
