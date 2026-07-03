<?php
/**
 * Redirect manager admin page.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Admin;

use KMD\DocsPro\Core\Contracts\Bootable;
use KMD\DocsPro\Security\Capabilities;
use KMD\DocsPro\Security\Nonces;
use KMD\DocsPro\Services\RedirectService;
use KMD\DocsPro\Support\IconSprite;
use WP_Error;

/**
 * "KMD Docs Pro → Redirects" (ROADMAP.md M8): lists every redirect
 * (automatic slug-change ones and manually created ones alike) and lets an
 * admin add/delete redirects by hand for moved documents, renamed
 * versions, or any other path that should no longer 404.
 */
final class RedirectManagerPage extends AbstractAdminPage implements Bootable {

	private const CAPABILITY = Capabilities::MANAGE_SETTINGS;

	private const NONCE_ACTION = 'manage_redirect';

	private const CREATE_ACTION = 'kmd_docs_pro_redirect_create';

	private const DELETE_ACTION = 'kmd_docs_pro_redirect_delete';

	private const TRANSIENT_KEY = 'kmd_docs_pro_redirects_result';

	private const PER_PAGE = 50;

	private RedirectService $redirects;

	private Nonces $nonces;

	public function __construct( IconSprite $sprite, RedirectService $redirects, Nonces $nonces ) {
		parent::__construct( $sprite );

		$this->redirects = $redirects;
		$this->nonces    = $nonces;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		add_action( 'admin_post_' . self::CREATE_ACTION, array( $this, 'handle_create' ) );
		add_action( 'admin_post_' . self::DELETE_ACTION, array( $this, 'handle_delete' ) );
		add_action( 'admin_notices', array( $this, 'render_notice' ) );
	}

	/**
	 * {@inheritDoc}
	 */
	protected function render_body(): void {
		$this->render_header( 'exchange', __( 'Redirects', 'kmd-docs-pro' ), __( 'Prevent broken links when documents move, rename, or a version is retired.', 'kmd-docs-pro' ) );

		$this->render_list();
		$this->render_create_form();
	}

	private function render_list(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only pagination, not a state change.
		$page  = max( 1, (int) ( $_GET['paged'] ?? 1 ) );
		$batch = $this->redirects->list( self::PER_PAGE, $page );
		?>
		<section class="kmd-card">
			<h2><?php esc_html_e( 'Existing Redirects', 'kmd-docs-pro' ); ?></h2>
			<?php if ( array() === $batch['items'] ) : ?>
				<p class="kmd-empty-state kmd-empty-state--inline"><?php esc_html_e( 'No redirects yet.', 'kmd-docs-pro' ); ?></p>
			<?php else : ?>
				<table class="widefat striped">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'From', 'kmd-docs-pro' ); ?></th>
							<th scope="col"><?php esc_html_e( 'To', 'kmd-docs-pro' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Status', 'kmd-docs-pro' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Hits', 'kmd-docs-pro' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Actions', 'kmd-docs-pro' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $batch['items'] as $redirect ) : ?>
							<tr>
								<td><code><?php echo esc_html( $redirect->source_path() ); ?></code></td>
								<td>
									<?php if ( 'post' === $redirect->target_type() ) : ?>
										<?php $target_url = $this->redirects->resolve_target_url( $redirect ); ?>
										<?php if ( '' !== $target_url ) : ?>
											<?php $target_path = wp_parse_url( $target_url, PHP_URL_PATH ); ?>
											<a href="<?php echo esc_url( $target_url ); ?>"><?php echo esc_html( is_string( $target_path ) && '' !== $target_path ? $target_path : $target_url ); ?></a>
										<?php else : ?>
											<em><?php esc_html_e( 'Target no longer exists', 'kmd-docs-pro' ); ?></em>
										<?php endif; ?>
									<?php else : ?>
										<a href="<?php echo esc_url( $redirect->target_value() ); ?>"><?php echo esc_html( $redirect->target_value() ); ?></a>
									<?php endif; ?>
								</td>
								<td><?php echo esc_html( (string) $redirect->status_code() ); ?></td>
								<td><?php echo esc_html( (string) $redirect->hit_count() ); ?></td>
								<td>
									<a href="<?php echo esc_url( $this->delete_url( $redirect->id() ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Delete this redirect?', 'kmd-docs-pro' ) ); ?>');"><?php esc_html_e( 'Delete', 'kmd-docs-pro' ); ?></a>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</section>
		<?php
	}

	private function render_create_form(): void {
		?>
		<section class="kmd-card">
			<h2><?php esc_html_e( 'Add Redirect', 'kmd-docs-pro' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="<?php echo esc_attr( self::CREATE_ACTION ); ?>" />
				<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_nonce_field() output is trusted, plugin-generated markup. ?>
				<?php echo $this->nonces->field( self::NONCE_ACTION ); ?>
				<p>
					<label><?php esc_html_e( 'From path', 'kmd-docs-pro' ); ?><br />
					<input type="text" name="source_path" placeholder="/docs/old-page-name" required /></label>
				</p>
				<p>
					<label><input type="radio" name="target_type" value="post" checked /> <?php esc_html_e( 'Document ID', 'kmd-docs-pro' ); ?></label>
					<input type="number" name="target_post_id" min="1" />
				</p>
				<p>
					<label><input type="radio" name="target_type" value="url" /> <?php esc_html_e( 'External URL', 'kmd-docs-pro' ); ?></label>
					<input type="url" name="target_url" placeholder="https://example.com/" />
				</p>
				<p>
					<label><?php esc_html_e( 'Status code', 'kmd-docs-pro' ); ?><br />
					<select name="status_code">
						<option value="301"><?php esc_html_e( '301 (Permanent)', 'kmd-docs-pro' ); ?></option>
						<option value="302"><?php esc_html_e( '302 (Temporary)', 'kmd-docs-pro' ); ?></option>
					</select></label>
				</p>
				<button type="submit" class="kmd-btn kmd-btn--primary"><?php esc_html_e( 'Add Redirect', 'kmd-docs-pro' ); ?></button>
			</form>
		</section>
		<?php
	}

	private function delete_url( int $id ): string {
		return $this->nonces->url(
			add_query_arg(
				array(
					'action' => self::DELETE_ACTION,
					'id'     => $id,
				),
				admin_url( 'admin-post.php' )
			),
			self::NONCE_ACTION
		);
	}

	/**
	 * @internal `admin_post_{action}` callback.
	 */
	public function handle_create(): void {
		$this->guard();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above via guard()'s Nonces::check_admin().
		$target_type = 'url' === ( $_POST['target_type'] ?? 'post' ) ? 'url' : 'post';

		$result = $this->redirects->create(
			array(
				// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above via guard()'s Nonces::check_admin().
				'source_path'  => sanitize_text_field( wp_unslash( (string) ( $_POST['source_path'] ?? '' ) ) ),
				'target_type'  => $target_type,
				'target_value' => 'url' === $target_type
					// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above via guard()'s Nonces::check_admin().
					? sanitize_text_field( wp_unslash( (string) ( $_POST['target_url'] ?? '' ) ) )
					// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above via guard()'s Nonces::check_admin().
					: sanitize_text_field( wp_unslash( (string) ( $_POST['target_post_id'] ?? '' ) ) ),
				// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above via guard()'s Nonces::check_admin().
				'status_code'  => (int) ( $_POST['status_code'] ?? 301 ),
			)
		);

		$this->finish( $result instanceof WP_Error ? $result->get_error_message() : __( 'Redirect created.', 'kmd-docs-pro' ) );
	}

	/**
	 * @internal `admin_post_{action}` callback.
	 */
	public function handle_delete(): void {
		$this->guard();

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.NonceVerification.Missing -- Verified above via guard()'s Nonces::check_admin().
		$id = isset( $_REQUEST['id'] ) ? absint( $_REQUEST['id'] ) : 0;

		$this->redirects->delete( $id );

		$this->finish( __( 'Redirect deleted.', 'kmd-docs-pro' ) );
	}

	/**
	 * Render the post-action admin notice.
	 *
	 * @internal `admin_notices` callback.
	 */
	public function render_notice(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen check, not a state change.
		if ( ! isset( $_GET['page'] ) || Screens::REDIRECTS !== $_GET['page'] ) {
			return;
		}

		$message = get_transient( self::TRANSIENT_KEY );

		if ( ! is_string( $message ) || '' === $message ) {
			return;
		}

		delete_transient( self::TRANSIENT_KEY );

		echo '<div class="notice notice-success is-dismissible" role="status"><p>' . esc_html( $message ) . '</p></div>';
	}

	/**
	 * Shared capability/nonce guard.
	 */
	private function guard(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to perform this action.', 'kmd-docs-pro' ), '', array( 'response' => 403 ) );
		}

		$this->nonces->check_admin( self::NONCE_ACTION );
	}

	/**
	 * Store the result message and redirect back to the Redirects page.
	 */
	private function finish( string $message ): void {
		set_transient( self::TRANSIENT_KEY, $message, MINUTE_IN_SECONDS );

		wp_safe_redirect( Screens::url( Screens::REDIRECTS ) );
		exit;
	}
}
