<?php
/**
 * Shortcode-to-block migration tool.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Admin;

use KMD\DocsPro\Core\Contracts\Bootable;
use KMD\DocsPro\Database\Schema;
use KMD\DocsPro\Repositories\DocumentRepository;
use KMD\DocsPro\Security\Nonces;
use KMD\DocsPro\Services\DocumentService;
use KMD\DocsPro\Services\ShortcodeMigrator;
use WP_Error;
use WP_Post;

/**
 * A per-document "Convert Shortcodes to Blocks" row action on the
 * Documents list screen (ROADMAP.md M5 "Shortcode Migration"). Only appears
 * for documents that actually contain a convertible shortcode
 * ({@see ShortcodeMigrator::has_convertible_shortcodes()}) — documents with
 * none, or only shortcodes without a block equivalent yet, show no action
 * at all, since there would be nothing to convert.
 *
 * A single GET-triggered `admin-post.php` action, the same shape as
 * {@see DemoContentTool}: nonce-verified, capability-checked, result
 * reported via a redirect + `admin_notices`, no AJAX/REST round trip needed
 * for a one-shot, infrequent, per-document action.
 */
final class ShortcodeMigrationTool implements Bootable {

	private const NONCE_ACTION = 'migrate_shortcodes';

	private const ACTION = 'kmd_docs_pro_migrate_shortcodes';

	private const NOTICE_QUERY_ARG = 'kmd_docs_pro_migrated';

	private DocumentRepository $repository;

	private DocumentService $documents;

	private ShortcodeMigrator $migrator;

	private Nonces $nonces;

	public function __construct(
		DocumentRepository $repository,
		DocumentService $documents,
		ShortcodeMigrator $migrator,
		Nonces $nonces
	) {
		$this->repository = $repository;
		$this->documents  = $documents;
		$this->migrator   = $migrator;
		$this->nonces     = $nonces;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		add_filter( 'post_row_actions', array( $this, 'add_row_action' ), 10, 2 );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle_migrate' ) );
		add_action( 'admin_notices', array( $this, 'render_notice' ) );
	}

	/**
	 * Add the row action link when the document actually has something to convert.
	 *
	 * @param array<string, string> $actions Existing row actions.
	 * @return array<string, string>
	 */
	public function add_row_action( array $actions, WP_Post $post ): array {
		if ( Schema::POST_TYPE !== $post->post_type || ! current_user_can( 'edit_post', $post->ID ) ) {
			return $actions;
		}

		$document = $this->repository->find( $post->ID );

		if ( null === $document || ! $this->migrator->has_convertible_shortcodes( $document->content() ) ) {
			return $actions;
		}

		$url = $this->nonces->url(
			add_query_arg(
				array(
					'action' => self::ACTION,
					'post'   => $post->ID,
				),
				admin_url( 'admin-post.php' )
			),
			self::NONCE_ACTION . '_' . $post->ID
		);

		$actions['kmd_migrate_shortcodes'] = sprintf(
			'<a href="%s">%s</a>',
			esc_url( $url ),
			esc_html__( 'Convert Shortcodes to Blocks', 'kmd-docs-pro' )
		);

		return $actions;
	}

	/**
	 * Handle the row action click.
	 *
	 * @internal `admin_post_{action}` callback.
	 */
	public function handle_migrate(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Verified explicitly below via Nonces::check_admin(), which needs the post ID first to build the namespaced action.
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;

		if ( 0 === $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_die( esc_html__( 'You are not allowed to perform this action.', 'kmd-docs-pro' ), '', array( 'response' => 403 ) );
		}

		$this->nonces->check_admin( self::NONCE_ACTION . '_' . $post_id, '_wpnonce' );

		$document = $this->repository->find( $post_id );

		if ( null === $document ) {
			wp_die( esc_html__( 'Document not found.', 'kmd-docs-pro' ), '', array( 'response' => 404 ) );
		}

		$converted = $this->migrator->convert( $document->content() );
		$result    = $this->documents->update( $post_id, array( 'content' => $converted ) );

		wp_safe_redirect(
			add_query_arg(
				array(
					'post_type'            => Schema::POST_TYPE,
					self::NOTICE_QUERY_ARG => $result instanceof WP_Error ? 'error' : 'success',
				),
				admin_url( 'edit.php' )
			)
		);
		exit;
	}

	/**
	 * Render the post-migration admin notice.
	 *
	 * @internal `admin_notices` callback.
	 */
	public function render_notice(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice display, not a state change; the state change itself was already nonce-verified in handle_migrate().
		$status = isset( $_GET[ self::NOTICE_QUERY_ARG ] ) ? sanitize_key( wp_unslash( $_GET[ self::NOTICE_QUERY_ARG ] ) ) : '';

		if ( '' === $status ) {
			return;
		}

		if ( 'success' === $status ) {
			echo '<div class="notice notice-success is-dismissible" role="status"><p>' .
				esc_html__( 'Shortcodes were converted to native blocks.', 'kmd-docs-pro' ) .
				'</p></div>';

			return;
		}

		echo '<div class="notice notice-error is-dismissible" role="alert"><p>' .
			esc_html__( 'The document could not be updated. Please try again.', 'kmd-docs-pro' ) .
			'</p></div>';
	}
}
