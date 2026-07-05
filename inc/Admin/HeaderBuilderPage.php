<?php
/**
 * Header builder admin page.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Admin;

use KMD\DocsPro\Core\Contracts\Bootable;
use KMD\DocsPro\Security\Capabilities;
use KMD\DocsPro\Security\Nonces;
use KMD\DocsPro\Services\HeaderBuilder;
use KMD\DocsPro\Services\HeaderService;
use KMD\DocsPro\Support\Icon;

/**
 * "KMD Docs Pro → Header" (ROADMAP.md M11.5 "Header Builder"): a
 * drag-and-drop editor (`assets/ts/admin/header-builder.ts`) over
 * {@see HeaderBuilder}'s flat top-bar layout override. Editing and saving
 * are entirely optional — with no override configured, the reader keeps
 * rendering the fixed default header ({@see HeaderService::default_items()}).
 */
final class HeaderBuilderPage extends AbstractAdminPage implements Bootable {

	private const CAPABILITY = Capabilities::MANAGE_SETTINGS;

	private const NONCE_ACTION = 'manage_header';

	private const SAVE_ACTION = 'kmd_docs_pro_header_save';

	private const RESET_ACTION = 'kmd_docs_pro_header_reset';

	private const TRANSIENT_KEY = 'kmd_docs_pro_header_result';

	private HeaderBuilder $builder;

	private HeaderService $service;

	private Nonces $nonces;

	public function __construct( HeaderBuilder $builder, HeaderService $service, Nonces $nonces ) {
		$this->builder = $builder;
		$this->service = $service;
		$this->nonces  = $nonces;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		add_action( 'admin_post_' . self::SAVE_ACTION, array( $this, 'handle_save' ) );
		add_action( 'admin_post_' . self::RESET_ACTION, array( $this, 'handle_reset' ) );
		add_action( 'admin_notices', array( $this, 'render_notice' ) );
	}

	/**
	 * {@inheritDoc}
	 */
	protected function render_body(): void {
		$this->render_header( 'layout', __( 'Header', 'kmd-docs-pro' ), __( 'Toggle, reorder, and add custom links to the reader top bar — leave untouched for the default header.', 'kmd-docs-pro' ) );

		$has_override = $this->builder->has_override();
		?>
		<div
			id="kmd-header-builder"
			data-items="<?php echo esc_attr( (string) wp_json_encode( $this->service->items() ) ); ?>"
			data-built-in-catalog="<?php echo esc_attr( (string) wp_json_encode( HeaderService::built_in_catalog() ) ); ?>"
			data-icon-options="<?php echo esc_attr( (string) wp_json_encode( Icon::names() ) ); ?>"
			data-save-url="<?php echo esc_url( $this->action_url( self::SAVE_ACTION ) ); ?>"
			data-nonce-field="_kmd_nonce"
			data-nonce-value="<?php echo esc_attr( $this->nonces->create( self::NONCE_ACTION ) ); ?>"
		>
			<p><?php esc_html_e( 'Loading editor…', 'kmd-docs-pro' ); ?></p>
		</div>

		<?php if ( $has_override ) : ?>
			<p>
				<a href="<?php echo esc_url( $this->action_url( self::RESET_ACTION ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Discard the manual header layout and revert to the default header?', 'kmd-docs-pro' ) ); ?>');">
					<?php esc_html_e( 'Reset to default header', 'kmd-docs-pro' ); ?>
				</a>
			</p>
		<?php endif; ?>
		<?php
	}

	private function action_url( string $action ): string {
		return $this->nonces->url(
			add_query_arg( array( 'action' => $action ), admin_url( 'admin-post.php' ) ),
			self::NONCE_ACTION
		);
	}

	/**
	 * @internal `admin_post_{action}` callback.
	 */
	public function handle_save(): void {
		$this->guard();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above via guard()'s Nonces::check_admin().
		$raw     = (string) ( $_POST['items_json'] ?? '[]' );
		$decoded = json_decode( wp_unslash( $raw ), true );

		$this->builder->save_layout( is_array( $decoded ) ? $decoded : array() );

		$this->finish( __( 'Header saved.', 'kmd-docs-pro' ) );
	}

	/**
	 * @internal `admin_post_{action}` callback.
	 */
	public function handle_reset(): void {
		$this->guard();

		$this->builder->delete_layout();

		$this->finish( __( 'Header reset to default.', 'kmd-docs-pro' ) );
	}

	/**
	 * Render the post-action admin notice.
	 *
	 * @internal `admin_notices` callback.
	 */
	public function render_notice(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen check, not a state change.
		if ( ! isset( $_GET['page'] ) || Screens::HEADER !== $_GET['page'] ) {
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
	 * Store the result message and redirect back to the Header page.
	 */
	private function finish( string $message ): void {
		set_transient( self::TRANSIENT_KEY, $message, MINUTE_IN_SECONDS );

		wp_safe_redirect( Screens::url( Screens::HEADER ) );
		exit;
	}
}
