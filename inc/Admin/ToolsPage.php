<?php
/**
 * Tools admin page.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Admin;

use KMD\DocsPro\Core\Contracts\Bootable;
use KMD\DocsPro\Core\Environment;
use KMD\DocsPro\Core\Requirements;
use KMD\DocsPro\Security\Capabilities;
use KMD\DocsPro\Security\Nonces;
use KMD\DocsPro\Services\Caching\CacheManager;
use KMD\DocsPro\Services\DemoContentGenerator;
use KMD\DocsPro\Services\Health;
use KMD\DocsPro\Services\SearchIndexer;
use KMD\DocsPro\Support\IconSprite;

/**
 * "Rebuild search index / regenerate demo content / clear caches / export
 * debug information" (ROADMAP.md M6). Every action is a real,
 * capability-and-nonce-gated `admin_post.php` handler calling an existing
 * M4/M1 service — nothing here is a new subsystem, only a UI surface for
 * operations that previously required WP-CLI or direct code.
 */
final class ToolsPage extends AbstractAdminPage implements Bootable {

	private const CAPABILITY = Capabilities::MANAGE_SETTINGS;

	private const NONCE_ACTION = 'run_tool';

	private const REINDEX_ACTION = 'kmd_docs_pro_tool_reindex';

	private const DEMO_ACTION = 'kmd_docs_pro_tool_demo_content';

	private const CLEAR_CACHE_ACTION = 'kmd_docs_pro_tool_clear_cache';

	private const DEBUG_EXPORT_ACTION = 'kmd_docs_pro_tool_debug_export';

	private const TRANSIENT_KEY = 'kmd_docs_pro_tools_result';

	private SearchIndexer $indexer;

	private DemoContentGenerator $demo;

	private CacheManager $cache;

	private Health $health;

	private Requirements $requirements;

	private Environment $environment;

	private Nonces $nonces;

	public function __construct(
		IconSprite $sprite,
		SearchIndexer $indexer,
		DemoContentGenerator $demo,
		CacheManager $cache,
		Health $health,
		Requirements $requirements,
		Environment $environment,
		Nonces $nonces
	) {
		parent::__construct( $sprite );

		$this->indexer      = $indexer;
		$this->demo         = $demo;
		$this->cache        = $cache;
		$this->health       = $health;
		$this->requirements = $requirements;
		$this->environment  = $environment;
		$this->nonces       = $nonces;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		add_action( 'admin_post_' . self::REINDEX_ACTION, array( $this, 'handle_reindex' ) );
		add_action( 'admin_post_' . self::DEMO_ACTION, array( $this, 'handle_demo_content' ) );
		add_action( 'admin_post_' . self::CLEAR_CACHE_ACTION, array( $this, 'handle_clear_cache' ) );
		add_action( 'admin_post_' . self::DEBUG_EXPORT_ACTION, array( $this, 'handle_debug_export' ) );
		add_action( 'admin_notices', array( $this, 'render_notice' ) );
	}

	/**
	 * {@inheritDoc}
	 */
	protected function render_body(): void {
		$this->render_header( 'tool', __( 'Tools', 'kmd-docs-pro' ), __( 'Maintenance actions and diagnostics.', 'kmd-docs-pro' ) );

		echo '<div class="kmd-grid kmd-grid--tools">';
		$this->render_action_card(
			'refresh',
			__( 'Rebuild Search Index', 'kmd-docs-pro' ),
			__( 'Truncates and rebuilds the entire search index from scratch. Safe to run any time.', 'kmd-docs-pro' ),
			self::REINDEX_ACTION,
			__( 'Rebuild Index', 'kmd-docs-pro' )
		);
		$this->render_action_card(
			'plus',
			__( 'Regenerate Demo Content', 'kmd-docs-pro' ),
			__( 'Generates 10 categories and ~130 realistic demo documents. Existing demo categories are reused, not duplicated.', 'kmd-docs-pro' ),
			self::DEMO_ACTION,
			__( 'Generate Demo Content', 'kmd-docs-pro' )
		);
		$this->render_action_card(
			'trash',
			__( 'Clear Caches', 'kmd-docs-pro' ),
			__( 'Flushes every cache pool (document tree, sidebars, breadcrumbs, related articles, search results, rendered pages). Safe to run any time.', 'kmd-docs-pro' ),
			self::CLEAR_CACHE_ACTION,
			__( 'Clear Caches', 'kmd-docs-pro' )
		);
		$this->render_action_card(
			'download',
			__( 'Export Debug Information', 'kmd-docs-pro' ),
			__( 'Downloads a text file with environment info and health check results, ready to paste into a support request.', 'kmd-docs-pro' ),
			self::DEBUG_EXPORT_ACTION,
			__( 'Download Report', 'kmd-docs-pro' )
		);
		echo '</div>';

		$this->render_diagnostics();
	}

	private function render_action_card( string $icon, string $title, string $description, string $action, string $button_label ): void {
		$url = $this->nonces->url( add_query_arg( 'action', $action, admin_url( 'admin-post.php' ) ), self::NONCE_ACTION );
		?>
		<div class="kmd-card kmd-card--tool">
			<h3><?php echo $this->icon( $icon, 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- self::icon() escapes its own attribute. ?> <?php echo esc_html( $title ); ?></h3>
			<p><?php echo esc_html( $description ); ?></p>
			<a class="kmd-btn kmd-btn--secondary" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $button_label ); ?></a>
		</div>
		<?php
	}

	private function render_diagnostics(): void {
		?>
		<section class="kmd-card">
			<h2><?php esc_html_e( 'System Diagnostics', 'kmd-docs-pro' ); ?></h2>
			<ul class="kmd-mini-list">
				<?php foreach ( $this->health->run() as $result ) : ?>
					<li>
						<span class="kmd-badge kmd-badge--<?php echo esc_attr( Health::GOOD === $result['status'] ? 'success' : ( Health::CRITICAL === $result['status'] ? 'danger' : 'warning' ) ); ?>"><?php echo esc_html( ucfirst( $result['status'] ) ); ?></span>
						<strong><?php echo esc_html( $result['label'] ); ?></strong> — <?php echo esc_html( $result['description'] ); ?>
					</li>
				<?php endforeach; ?>
			</ul>
			<p><a href="<?php echo esc_url( Screens::url( Screens::HEALTH ) ); ?>"><?php esc_html_e( 'View full System Health', 'kmd-docs-pro' ); ?></a></p>
		</section>
		<?php
	}

	/**
	 * @internal `admin_post_{action}` callback.
	 */
	public function handle_reindex(): void {
		$this->guard();

		$result = $this->indexer->reindex_all();

		$this->finish(
			sprintf(
				/* translators: 1: documents indexed, 2: terms indexed, 3: duration in seconds. */
				__( 'Reindexed %1$d documents (%2$d terms) in %3$s seconds.', 'kmd-docs-pro' ),
				$result['indexed'],
				$result['rows'],
				(string) $result['duration']
			)
		);
	}

	/**
	 * @internal `admin_post_{action}` callback.
	 */
	public function handle_demo_content(): void {
		$this->guard();

		$result = $this->demo->generate();

		$this->finish(
			sprintf(
				/* translators: 1: categories created, 2: documents created. */
				__( 'Created %1$d categories and %2$d documents.', 'kmd-docs-pro' ),
				(int) ( $result['categories'] ?? 0 ),
				(int) ( $result['documents'] ?? 0 )
			)
		);
	}

	/**
	 * @internal `admin_post_{action}` callback.
	 */
	public function handle_clear_cache(): void {
		$this->guard();

		$this->cache->flush_all();

		$this->finish( __( 'Plugin caches cleared.', 'kmd-docs-pro' ) );
	}

	/**
	 * @internal `admin_post_{action}` callback.
	 */
	public function handle_debug_export(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to perform this action.', 'kmd-docs-pro' ), '', array( 'response' => 403 ) );
		}

		$this->nonces->check_admin( self::NONCE_ACTION );

		$lines = array(
			'KMD Docs Pro Debug Report',
			'Generated: ' . gmdate( 'c' ),
			'',
			'Plugin version: ' . KMD_DOCS_PRO_VERSION,
			'PHP version: ' . PHP_VERSION,
			'WordPress version: ' . get_bloginfo( 'version' ),
			'Environment: ' . $this->environment->name(),
			'Debug mode: ' . ( $this->environment->is_debug() ? 'on' : 'off' ),
			'Memory limit: ' . (string) ini_get( 'memory_limit' ),
			'Requirements satisfied: ' . ( $this->requirements->satisfied() ? 'yes' : 'no: ' . implode( '; ', $this->requirements->failures() ) ),
			'',
			'Health checks:',
		);

		foreach ( $this->health->run() as $id => $result ) {
			$lines[] = sprintf( '- [%s] %s: %s', strtoupper( $result['status'] ), $result['label'], $result['description'] );
		}

		$body = implode( "\n", $lines ) . "\n";

		nocache_headers();
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="kmd-docs-pro-debug-' . gmdate( 'Y-m-d' ) . '.txt"' );
		echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- A plain-text file download built entirely from internal strings (version constants, Health results), not HTML output; esc_html() would incorrectly entity-encode it.
		exit;
	}

	/**
	 * Render the post-action admin notice.
	 *
	 * @internal `admin_notices` callback.
	 */
	public function render_notice(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen check, not a state change.
		if ( ! isset( $_GET['page'] ) || Screens::TOOLS !== $_GET['page'] ) {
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
	 * Shared capability/nonce guard for the three redirect-back tool actions.
	 */
	private function guard(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to perform this action.', 'kmd-docs-pro' ), '', array( 'response' => 403 ) );
		}

		$this->nonces->check_admin( self::NONCE_ACTION );
	}

	/**
	 * Store the result message and redirect back to the Tools page.
	 */
	private function finish( string $message ): void {
		set_transient( self::TRANSIENT_KEY, $message, MINUTE_IN_SECONDS );

		wp_safe_redirect( Screens::url( Screens::TOOLS ) );
		exit;
	}
}
