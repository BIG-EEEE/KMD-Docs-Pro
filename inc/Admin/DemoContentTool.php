<?php
/**
 * Demo content admin tool.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Admin;

use KMD\DocsPro\Core\Contracts\Bootable;
use KMD\DocsPro\Database\Schema;
use KMD\DocsPro\Security\Capabilities;
use KMD\DocsPro\Security\Nonces;
use KMD\DocsPro\Services\DemoContentGenerator;

/**
 * "KMD Docs Pro → Documentation → Generate Demo Content" (ROADMAP.md M4): a
 * submenu page under the `kmd_doc` list-screen menu with a single button that
 * runs {@see DemoContentGenerator} and reports back how much content was
 * created. Administrator-only (`manage_kmd_docs_settings`) since it writes a
 * large amount of content and triggers a full search reindex.
 *
 * A classic `admin-post.php` form POST, not AJAX/REST — this is a one-shot,
 * infrequent local-testing action, not a UI that benefits from the extra
 * moving parts of a REST round trip (and it needs no admin JS bundle, which
 * doesn't exist until M6 — see KNOWN_LIMITATIONS.md).
 */
final class DemoContentTool implements Bootable {

	private const CAPABILITY = Capabilities::MANAGE_SETTINGS;

	private const NONCE_ACTION = 'generate_demo_content';

	private const NONCE_FIELD = '_kmd_demo_content_nonce';

	private const ACTION = 'kmd_docs_pro_generate_demo_content';

	private const PAGE_SLUG = 'kmd-docs-pro-demo-content';

	private const TRANSIENT_KEY = 'kmd_docs_pro_demo_content_result';

	private DemoContentGenerator $generator;

	private Nonces $nonces;

	public function __construct( DemoContentGenerator $generator, Nonces $nonces ) {
		$this->generator = $generator;
		$this->nonces    = $nonces;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle_generate' ) );
	}

	/**
	 * Register the submenu page under the Documentation CPT menu.
	 *
	 * @internal `admin_menu` callback.
	 */
	public function register_menu(): void {
		add_submenu_page(
			'edit.php?post_type=' . Schema::POST_TYPE,
			__( 'Generate Demo Content', 'kmd-docs-pro' ),
			__( 'Demo Content', 'kmd-docs-pro' ),
			self::CAPABILITY,
			self::PAGE_SLUG,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Render the tool page.
	 *
	 * @internal `add_submenu_page()` render callback.
	 */
	public function render_page(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to access this page.', 'kmd-docs-pro' ), '', array( 'response' => 403 ) );
		}

		$result = get_transient( self::TRANSIENT_KEY );

		if ( false !== $result ) {
			delete_transient( self::TRANSIENT_KEY );
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Generate Demo Content', 'kmd-docs-pro' ); ?></h1>

			<?php if ( is_array( $result ) ) : ?>
				<div class="notice notice-success is-dismissible" role="status">
					<p>
						<?php
						printf(
							/* translators: 1: category count, 2: document count, 3: indexed row count, 4: duration in seconds. */
							esc_html__( 'Created %1$d categories and %2$d documents, and indexed %3$d search terms in %4$s seconds. Search is ready to use.', 'kmd-docs-pro' ),
							(int) ( $result['categories'] ?? 0 ),
							(int) ( $result['documents'] ?? 0 ),
							(int) ( $result['indexed_rows'] ?? 0 ),
							esc_html( (string) ( $result['duration'] ?? '0' ) )
						);
						?>
					</p>
				</div>
			<?php endif; ?>

			<p>
				<?php esc_html_e( 'Generates 10 categories and a realistic, 3-4-level-deep documentation set for local testing — headings, code blocks, callouts, tabs, accordions, lists, tables, and API reference blocks are all included. Running this again is safe: existing categories are reused rather than duplicated.', 'kmd-docs-pro' ); ?>
			</p>
			<p>
				<?php esc_html_e( 'The search index is rebuilt automatically once generation finishes — no separate reindex step is needed.', 'kmd-docs-pro' ); ?>
			</p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>" />
				<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_nonce_field() output is trusted, plugin-generated markup. ?>
				<?php echo $this->nonces->field( self::NONCE_ACTION, self::NONCE_FIELD ); ?>
				<?php submit_button( __( 'Generate Demo Content', 'kmd-docs-pro' ) ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Handle the form submission.
	 *
	 * @internal `admin_post_{action}` callback.
	 */
	public function handle_generate(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to perform this action.', 'kmd-docs-pro' ), '', array( 'response' => 403 ) );
		}

		$this->nonces->check_admin( self::NONCE_ACTION, self::NONCE_FIELD );

		$result = $this->generator->generate();

		set_transient( self::TRANSIENT_KEY, $result, 5 * MINUTE_IN_SECONDS );

		wp_safe_redirect(
			add_query_arg(
				array(
					'post_type' => Schema::POST_TYPE,
					'page'      => self::PAGE_SLUG,
				),
				admin_url( 'edit.php' )
			)
		);
		exit;
	}
}
