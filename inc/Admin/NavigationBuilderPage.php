<?php
/**
 * Navigation builder admin page.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Admin;

use KMD\DocsPro\Core\Contracts\Bootable;
use KMD\DocsPro\Repositories\CategoryRepository;
use KMD\DocsPro\Repositories\DocumentRepository;
use KMD\DocsPro\Security\Capabilities;
use KMD\DocsPro\Security\Nonces;
use KMD\DocsPro\Services\NavigationBuilder;
use KMD\DocsPro\Services\VersionGroupService;
use KMD\DocsPro\Support\IconSprite;

/**
 * "KMD Docs Pro → Navigation" (ROADMAP.md M8 "Sidebar Builder"): a
 * drag-and-drop tree editor (`assets/ts/admin/navigation-builder.ts`) over
 * {@see NavigationBuilder}'s per-version override tree. Editing and saving
 * are entirely optional — a version with no override configured keeps using
 * fully automatic navigation ({@see \KMD\DocsPro\Services\NavigationService}).
 */
final class NavigationBuilderPage extends AbstractAdminPage implements Bootable {

	private const CAPABILITY = Capabilities::MANAGE_SETTINGS;

	private const NONCE_ACTION = 'manage_navigation';

	private const SAVE_ACTION = 'kmd_docs_pro_navigation_save';

	private const RESET_ACTION = 'kmd_docs_pro_navigation_reset';

	private const TRANSIENT_KEY = 'kmd_docs_pro_navigation_result';

	/**
	 * Bounds how many documents/categories are offered in the "add node"
	 * pickers — a hard cap, not pagination, since this is a convenience
	 * picker for a manual editing session, not the site's own navigation.
	 */
	private const PICKER_LIMIT = 500;

	private NavigationBuilder $builder;

	private VersionGroupService $versions;

	private DocumentRepository $documents;

	private CategoryRepository $categories;

	private Nonces $nonces;

	public function __construct(
		IconSprite $sprite,
		NavigationBuilder $builder,
		VersionGroupService $versions,
		DocumentRepository $documents,
		CategoryRepository $categories,
		Nonces $nonces
	) {
		parent::__construct( $sprite );

		$this->builder    = $builder;
		$this->versions   = $versions;
		$this->documents  = $documents;
		$this->categories = $categories;
		$this->nonces     = $nonces;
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
		$this->render_header( 'layout', __( 'Navigation', 'kmd-docs-pro' ), __( 'Drag to reorder, indent to nest, or leave untouched for fully automatic navigation.', 'kmd-docs-pro' ) );

		$version_slug = $this->current_version_slug();
		$has_override = $this->builder->has_override( $version_slug );

		$this->render_version_selector( $version_slug );
		?>
		<div
			id="kmd-nav-builder"
			data-version="<?php echo esc_attr( $version_slug ); ?>"
			data-tree="<?php echo esc_attr( (string) wp_json_encode( $this->builder->get_tree( $version_slug ) ) ); ?>"
			data-documents="<?php echo esc_attr( (string) wp_json_encode( $this->document_options() ) ); ?>"
			data-categories="<?php echo esc_attr( (string) wp_json_encode( $this->category_options() ) ); ?>"
			data-save-url="<?php echo esc_url( $this->action_url( self::SAVE_ACTION ) ); ?>"
			data-nonce-field="_kmd_nonce"
			data-nonce-value="<?php echo esc_attr( $this->nonces->create( self::NONCE_ACTION ) ); ?>"
		>
			<p><?php esc_html_e( 'Loading editor…', 'kmd-docs-pro' ); ?></p>
		</div>

		<?php if ( $has_override ) : ?>
			<p>
				<a href="<?php echo esc_url( $this->action_url( self::RESET_ACTION ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Discard the manual override and revert to fully automatic navigation for this version?', 'kmd-docs-pro' ) ); ?>');">
					<?php esc_html_e( 'Reset to automatic navigation', 'kmd-docs-pro' ); ?>
				</a>
			</p>
		<?php endif; ?>
		<?php
	}

	private function render_version_selector( string $current ): void {
		$versions = $this->versions->list();

		if ( array() === $versions ) {
			return;
		}
		?>
		<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="kmd-nav-builder__version-select">
			<input type="hidden" name="page" value="<?php echo esc_attr( Screens::NAVIGATION ); ?>" />
			<label>
				<?php esc_html_e( 'Editing navigation for:', 'kmd-docs-pro' ); ?>
				<select name="version" onchange="this.form.submit()">
					<option value="" <?php selected( '', $current ); ?>><?php esc_html_e( 'Default / unversioned', 'kmd-docs-pro' ); ?></option>
					<?php foreach ( $versions as $version ) : ?>
						<option value="<?php echo esc_attr( $version->slug() ); ?>" <?php selected( $version->slug(), $current ); ?>><?php echo esc_html( $version->label() ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
		</form>
		<?php
	}

	private function current_version_slug(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only view selection, not a state change.
		return isset( $_GET['version'] ) ? sanitize_key( wp_unslash( (string) $_GET['version'] ) ) : '';
	}

	/**
	 * @return list<array{id: int, label: string}>
	 */
	private function document_options(): array {
		$result  = $this->documents->query(
			array(
				'status'   => 'publish',
				'per_page' => self::PICKER_LIMIT,
				'orderby'  => 'title',
				'order'    => 'ASC',
			)
		);
		$options = array();

		foreach ( $result['items'] as $document ) {
			$options[] = array(
				'id'    => $document->id(),
				'label' => $document->title(),
			);
		}

		return $options;
	}

	/**
	 * @return list<array{id: int, label: string}>
	 */
	private function category_options(): array {
		$options = array();

		foreach ( $this->categories->all( array( 'hide_empty' => false ) ) as $category ) {
			$options[] = array(
				'id'    => $category->id(),
				'label' => $category->name(),
			);
		}

		return array_slice( $options, 0, self::PICKER_LIMIT );
	}

	private function action_url( string $action ): string {
		return $this->nonces->url(
			add_query_arg(
				array(
					'action'  => $action,
					'version' => $this->current_version_slug(),
				),
				admin_url( 'admin-post.php' )
			),
			self::NONCE_ACTION
		);
	}

	/**
	 * @internal `admin_post_{action}` callback.
	 */
	public function handle_save(): void {
		$this->guard();

		$version_slug = $this->request_version_slug();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above via guard()'s Nonces::check_admin().
		$raw     = (string) ( $_POST['tree_json'] ?? '[]' );
		$decoded = json_decode( wp_unslash( $raw ), true );

		$this->builder->save_tree( $version_slug, is_array( $decoded ) ? $decoded : array() );

		$this->finish( __( 'Navigation saved.', 'kmd-docs-pro' ), $version_slug );
	}

	/**
	 * @internal `admin_post_{action}` callback.
	 */
	public function handle_reset(): void {
		$this->guard();

		$version_slug = $this->request_version_slug();

		$this->builder->delete_tree( $version_slug );

		$this->finish( __( 'Navigation reset to automatic.', 'kmd-docs-pro' ), $version_slug );
	}

	/**
	 * Render the post-action admin notice.
	 *
	 * @internal `admin_notices` callback.
	 */
	public function render_notice(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen check, not a state change.
		if ( ! isset( $_GET['page'] ) || Screens::NAVIGATION !== $_GET['page'] ) {
			return;
		}

		$message = get_transient( self::TRANSIENT_KEY );

		if ( ! is_string( $message ) || '' === $message ) {
			return;
		}

		delete_transient( self::TRANSIENT_KEY );

		echo '<div class="notice notice-success is-dismissible" role="status"><p>' . esc_html( $message ) . '</p></div>';
	}

	private function request_version_slug(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.NonceVerification.Missing -- Verified by guard()'s Nonces::check_admin() before this is ever called.
		return isset( $_REQUEST['version'] ) ? sanitize_key( wp_unslash( (string) $_REQUEST['version'] ) ) : '';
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
	 * Store the result message and redirect back to the Navigation page.
	 */
	private function finish( string $message, string $version_slug ): void {
		set_transient( self::TRANSIENT_KEY, $message, MINUTE_IN_SECONDS );

		wp_safe_redirect( Screens::url( Screens::NAVIGATION, '' !== $version_slug ? array( 'version' => $version_slug ) : array() ) );
		exit;
	}
}
