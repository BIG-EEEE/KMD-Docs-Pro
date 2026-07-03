<?php
/**
 * Versions admin page.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Admin;

use KMD\DocsPro\Core\Contracts\Bootable;
use KMD\DocsPro\Database\Schema;
use KMD\DocsPro\Security\Capabilities;
use KMD\DocsPro\Security\Nonces;
use KMD\DocsPro\Services\VersionGroupService;
use KMD\DocsPro\Support\IconSprite;
use WP_Error;

/**
 * "KMD Docs Pro → Versions" (ROADMAP.md M8): create, clone, archive,
 * restore, set-default, delete, and compare documentation version groups.
 * Every action is a real, capability-and-nonce-gated `admin_post.php`
 * handler over {@see VersionGroupService} — the same shape every M6 admin
 * page already established.
 */
final class VersionsPage extends AbstractAdminPage implements Bootable {

	private const CAPABILITY = Capabilities::MANAGE_SETTINGS;

	private const NONCE_ACTION = 'manage_version';

	private const CREATE_ACTION = 'kmd_docs_pro_version_create';

	private const CLONE_ACTION = 'kmd_docs_pro_version_clone';

	private const ARCHIVE_ACTION = 'kmd_docs_pro_version_archive';

	private const RESTORE_ACTION = 'kmd_docs_pro_version_restore';

	private const SET_DEFAULT_ACTION = 'kmd_docs_pro_version_set_default';

	private const DELETE_ACTION = 'kmd_docs_pro_version_delete';

	private const TRANSIENT_KEY = 'kmd_docs_pro_versions_result';

	private VersionGroupService $versions;

	private Nonces $nonces;

	public function __construct( IconSprite $sprite, VersionGroupService $versions, Nonces $nonces ) {
		parent::__construct( $sprite );

		$this->versions = $versions;
		$this->nonces   = $nonces;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		add_action( 'admin_post_' . self::CREATE_ACTION, array( $this, 'handle_create' ) );
		add_action( 'admin_post_' . self::CLONE_ACTION, array( $this, 'handle_clone' ) );
		add_action( 'admin_post_' . self::ARCHIVE_ACTION, array( $this, 'handle_archive' ) );
		add_action( 'admin_post_' . self::RESTORE_ACTION, array( $this, 'handle_restore' ) );
		add_action( 'admin_post_' . self::SET_DEFAULT_ACTION, array( $this, 'handle_set_default' ) );
		add_action( 'admin_post_' . self::DELETE_ACTION, array( $this, 'handle_delete' ) );
		add_action( 'admin_notices', array( $this, 'render_notice' ) );
	}

	/**
	 * {@inheritDoc}
	 */
	protected function render_body(): void {
		$this->render_header( 'exchange', __( 'Versions', 'kmd-docs-pro' ), __( 'Manage documentation version streams — stable, latest, beta, archived, or draft.', 'kmd-docs-pro' ) );

		$this->render_list();
		$this->render_create_form();
		$this->render_compare();
	}

	private function render_list(): void {
		$versions = $this->versions->list();
		?>
		<section class="kmd-card">
			<h2><?php esc_html_e( 'Existing Versions', 'kmd-docs-pro' ); ?></h2>
			<?php if ( array() === $versions ) : ?>
				<p class="kmd-empty-state kmd-empty-state--inline"><?php esc_html_e( 'No versions configured yet — every document belongs to one implicit, unversioned default.', 'kmd-docs-pro' ); ?></p>
			<?php else : ?>
				<table class="widefat striped">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Label', 'kmd-docs-pro' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Slug', 'kmd-docs-pro' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Status', 'kmd-docs-pro' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Default', 'kmd-docs-pro' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Actions', 'kmd-docs-pro' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $versions as $version ) : ?>
							<tr>
								<td><strong><?php echo esc_html( $version->label() ); ?></strong></td>
								<td><code><?php echo esc_html( $version->slug() ); ?></code></td>
								<td><span class="kmd-badge"><?php echo esc_html( ucfirst( $version->status() ) ); ?></span></td>
								<td><?php echo $version->is_default() ? esc_html__( 'Yes', 'kmd-docs-pro' ) : esc_html__( 'No', 'kmd-docs-pro' ); ?></td>
								<td>
									<?php if ( ! $version->is_default() ) : ?>
										<a href="<?php echo esc_url( $this->action_url( self::SET_DEFAULT_ACTION, $version->id() ) ); ?>"><?php esc_html_e( 'Set Default', 'kmd-docs-pro' ); ?></a> |
									<?php endif; ?>
									<?php if ( $version->is_archived() ) : ?>
										<a href="<?php echo esc_url( $this->action_url( self::RESTORE_ACTION, $version->id() ) ); ?>"><?php esc_html_e( 'Restore', 'kmd-docs-pro' ); ?></a>
									<?php else : ?>
										<a href="<?php echo esc_url( $this->action_url( self::ARCHIVE_ACTION, $version->id() ) ); ?>"><?php esc_html_e( 'Archive', 'kmd-docs-pro' ); ?></a>
									<?php endif; ?>
									|
									<a href="<?php echo esc_url( Screens::url( Screens::NAVIGATION, array( 'version' => $version->slug() ) ) ); ?>"><?php esc_html_e( 'Edit Navigation', 'kmd-docs-pro' ); ?></a>
									|
									<a href="<?php echo esc_url( $this->clone_url( $version->id() ) ); ?>"><?php esc_html_e( 'Clone', 'kmd-docs-pro' ); ?></a>
									|
									<a href="<?php echo esc_url( $this->action_url( self::DELETE_ACTION, $version->id() ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Delete this version? Documents that still belong to it will not be deleted, only unlinked from it.', 'kmd-docs-pro' ) ); ?>');"><?php esc_html_e( 'Delete', 'kmd-docs-pro' ); ?></a>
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
			<h2><?php esc_html_e( 'Create Version', 'kmd-docs-pro' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="<?php echo esc_attr( self::CREATE_ACTION ); ?>" />
				<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_nonce_field() output is trusted, plugin-generated markup. ?>
				<?php echo $this->nonces->field( self::NONCE_ACTION ); ?>
				<p>
					<label><?php esc_html_e( 'Slug', 'kmd-docs-pro' ); ?><br />
					<input type="text" name="slug" placeholder="v2-0" required /></label>
				</p>
				<p>
					<label><?php esc_html_e( 'Label', 'kmd-docs-pro' ); ?><br />
					<input type="text" name="label" placeholder="v2.0" required /></label>
				</p>
				<p>
					<label><?php esc_html_e( 'Status', 'kmd-docs-pro' ); ?><br />
					<select name="status">
						<?php foreach ( Schema::VERSION_STATUSES as $status ) : ?>
							<option value="<?php echo esc_attr( $status ); ?>"><?php echo esc_html( ucfirst( $status ) ); ?></option>
						<?php endforeach; ?>
					</select></label>
				</p>
				<button type="submit" class="kmd-btn kmd-btn--primary"><?php esc_html_e( 'Create Version', 'kmd-docs-pro' ); ?></button>
			</form>
		</section>
		<?php
	}

	private function render_compare(): void {
		$versions = $this->versions->list();

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only comparison view, gated by the page's own capability check (add_submenu_page), not a state change.
		$from_id = isset( $_GET['from'] ) ? absint( $_GET['from'] ) : 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only comparison view, gated by the page's own capability check (add_submenu_page), not a state change.
		$to_id = isset( $_GET['to'] ) ? absint( $_GET['to'] ) : 0;
		?>
		<section class="kmd-card">
			<h2><?php esc_html_e( 'Compare Versions', 'kmd-docs-pro' ); ?></h2>
			<?php if ( count( $versions ) < 2 ) : ?>
				<p class="kmd-empty-state kmd-empty-state--inline"><?php esc_html_e( 'Create at least two versions to compare them.', 'kmd-docs-pro' ); ?></p>
			<?php else : ?>
				<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
					<input type="hidden" name="page" value="<?php echo esc_attr( Screens::VERSIONS ); ?>" />
					<select name="from">
						<?php foreach ( $versions as $version ) : ?>
							<option value="<?php echo esc_attr( (string) $version->id() ); ?>" <?php selected( $from_id, $version->id() ); ?>><?php echo esc_html( $version->label() ); ?></option>
						<?php endforeach; ?>
					</select>
					<?php esc_html_e( 'vs.', 'kmd-docs-pro' ); ?>
					<select name="to">
						<?php foreach ( $versions as $version ) : ?>
							<option value="<?php echo esc_attr( (string) $version->id() ); ?>" <?php selected( $to_id, $version->id() ); ?>><?php echo esc_html( $version->label() ); ?></option>
						<?php endforeach; ?>
					</select>
					<button type="submit" class="kmd-btn kmd-btn--secondary"><?php esc_html_e( 'Compare', 'kmd-docs-pro' ); ?></button>
				</form>
				<?php if ( $from_id > 0 && $to_id > 0 && $from_id !== $to_id ) : ?>
					<?php $this->render_compare_results( $from_id, $to_id ); ?>
				<?php endif; ?>
			<?php endif; ?>
		</section>
		<?php
	}

	private function render_compare_results( int $from_id, int $to_id ): void {
		$result = $this->versions->compare( $from_id, $to_id );
		?>
		<div class="kmd-compare-results">
			<p>
				<strong><?php echo esc_html( (string) count( $result['added'] ) ); ?></strong> <?php esc_html_e( 'added', 'kmd-docs-pro' ); ?>,
				<strong><?php echo esc_html( (string) count( $result['removed'] ) ); ?></strong> <?php esc_html_e( 'removed', 'kmd-docs-pro' ); ?>,
				<strong><?php echo esc_html( (string) count( $result['changed'] ) ); ?></strong> <?php esc_html_e( 'changed', 'kmd-docs-pro' ); ?>,
				<strong><?php echo esc_html( (string) count( $result['unchanged'] ) ); ?></strong> <?php esc_html_e( 'unchanged', 'kmd-docs-pro' ); ?>
			</p>
			<?php foreach ( array( 'added', 'removed' ) as $bucket ) : ?>
				<?php if ( array() !== $result[ $bucket ] ) : ?>
					<h4><?php echo esc_html( ucfirst( $bucket ) ); ?></h4>
					<ul class="kmd-mini-list">
						<?php foreach ( $result[ $bucket ] as $document ) : ?>
							<li><?php echo esc_html( $document->title() ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			<?php endforeach; ?>
			<?php if ( array() !== $result['changed'] ) : ?>
				<h4><?php esc_html_e( 'Changed', 'kmd-docs-pro' ); ?></h4>
				<ul class="kmd-mini-list">
					<?php foreach ( $result['changed'] as $pair ) : ?>
						<li><?php echo esc_html( $pair['to']->title() ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
		<?php
	}

	private function action_url( string $action, int $id ): string {
		return $this->nonces->url(
			add_query_arg(
				array(
					'action' => $action,
					'id'     => $id,
				),
				admin_url( 'admin-post.php' )
			),
			self::NONCE_ACTION
		);
	}

	private function clone_url( int $id ): string {
		return $this->nonces->url(
			add_query_arg(
				array(
					'action' => self::CLONE_ACTION,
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

		$result = $this->versions->create(
			array(
				// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above via guard()'s Nonces::check_admin().
				'slug'   => sanitize_text_field( wp_unslash( (string) ( $_POST['slug'] ?? '' ) ) ),
				// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above via guard()'s Nonces::check_admin().
				'label'  => sanitize_text_field( wp_unslash( (string) ( $_POST['label'] ?? '' ) ) ),
				// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above via guard()'s Nonces::check_admin().
				'status' => sanitize_text_field( wp_unslash( (string) ( $_POST['status'] ?? 'draft' ) ) ),
			)
		);

		$this->finish( $result instanceof WP_Error ? $result->get_error_message() : __( 'Version created.', 'kmd-docs-pro' ) );
	}

	/**
	 * @internal `admin_post_{action}` callback.
	 */
	public function handle_clone(): void {
		$this->guard();

		$id     = $this->request_id();
		$result = $this->versions->clone_version( $id, array() );

		$this->finish( $result instanceof WP_Error ? $result->get_error_message() : __( 'Version cloned.', 'kmd-docs-pro' ) );
	}

	/**
	 * @internal `admin_post_{action}` callback.
	 */
	public function handle_archive(): void {
		$this->guard();

		$this->versions->archive( $this->request_id() );

		$this->finish( __( 'Version archived.', 'kmd-docs-pro' ) );
	}

	/**
	 * @internal `admin_post_{action}` callback.
	 */
	public function handle_restore(): void {
		$this->guard();

		$this->versions->restore( $this->request_id() );

		$this->finish( __( 'Version restored.', 'kmd-docs-pro' ) );
	}

	/**
	 * @internal `admin_post_{action}` callback.
	 */
	public function handle_set_default(): void {
		$this->guard();

		$this->versions->set_default( $this->request_id() );

		$this->finish( __( 'Default version updated.', 'kmd-docs-pro' ) );
	}

	/**
	 * @internal `admin_post_{action}` callback.
	 */
	public function handle_delete(): void {
		$this->guard();

		$deleted = $this->versions->delete( $this->request_id() );

		$this->finish(
			$deleted
				? __( 'Version deleted.', 'kmd-docs-pro' )
				: __( 'That version still has documents assigned to it and was not deleted.', 'kmd-docs-pro' )
		);
	}

	/**
	 * Render the post-action admin notice.
	 *
	 * @internal `admin_notices` callback.
	 */
	public function render_notice(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen check, not a state change.
		if ( ! isset( $_GET['page'] ) || Screens::VERSIONS !== $_GET['page'] ) {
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
	 * The `id` query/post arg for the current request.
	 */
	private function request_id(): int {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.NonceVerification.Missing -- Verified by guard()'s Nonces::check_admin() before this is ever called.
		return isset( $_REQUEST['id'] ) ? absint( $_REQUEST['id'] ) : 0;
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
	 * Store the result message and redirect back to the Versions page.
	 */
	private function finish( string $message ): void {
		set_transient( self::TRANSIENT_KEY, $message, MINUTE_IN_SECONDS );

		wp_safe_redirect( Screens::url( Screens::VERSIONS ) );
		exit;
	}
}
