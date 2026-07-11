<?php
/**
 * System Health admin page.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Admin;

use KMD\DocsPro\Core\Contracts\Bootable;
use KMD\DocsPro\Core\Environment;
use KMD\DocsPro\Core\Providers\MaintenanceProvider;
use KMD\DocsPro\Core\Providers\QueueProvider;
use KMD\DocsPro\Core\Requirements;
use KMD\DocsPro\Security\Capabilities;
use KMD\DocsPro\Security\Nonces;
use KMD\DocsPro\Services\Caching\CacheKeys;
use KMD\DocsPro\Services\Caching\CacheManager;
use KMD\DocsPro\Services\Health;
use KMD\DocsPro\Services\Maintenance\DatabaseMaintenanceService;
use KMD\DocsPro\Services\Maintenance\OptimizationService;
use KMD\DocsPro\Services\Maintenance\QueryProfiler;
use KMD\DocsPro\Services\Queue\QueueService;
use KMD\DocsPro\Services\SearchMaintenanceService;
use KMD\DocsPro\Services\SettingsService;
use KMD\DocsPro\Support\Icon;

/**
 * The full production diagnostics page (ROADMAP.md M6 "System Health",
 * expanded in M9 into a production diagnostics dashboard): every check
 * registered in the shared {@see Health} registry, actionable optimization
 * recommendations, cache/search/database/rendering statistics, environment
 * details, and the background job queue — with cancel/retry actions for
 * queued/failed jobs.
 */
final class HealthPage extends AbstractAdminPage implements Bootable {

	private const CAPABILITY = Capabilities::MANAGE_SETTINGS;

	private const NONCE_ACTION = 'manage_job';

	private const CANCEL_ACTION = 'kmd_docs_pro_job_cancel';

	private const RETRY_ACTION = 'kmd_docs_pro_job_retry';

	private const RUN_MAINTENANCE_ACTION = 'kmd_docs_pro_run_maintenance';

	private const TRANSIENT_KEY = 'kmd_docs_pro_health_result';

	private const JOBS_PER_PAGE = 20;

	private Health $health;

	private Requirements $requirements;

	private Environment $environment;

	private SettingsService $settings;

	private CacheManager $cache;

	private SearchMaintenanceService $search_maintenance;

	private OptimizationService $optimization;

	private QueryProfiler $profiler;

	private DatabaseMaintenanceService $db_maintenance;

	private QueueService $queue;

	private Nonces $nonces;

	public function __construct(
		Health $health,
		Requirements $requirements,
		Environment $environment,
		SettingsService $settings,
		CacheManager $cache,
		SearchMaintenanceService $search_maintenance,
		OptimizationService $optimization,
		QueryProfiler $profiler,
		DatabaseMaintenanceService $db_maintenance,
		QueueService $queue,
		Nonces $nonces
	) {
		$this->health             = $health;
		$this->requirements       = $requirements;
		$this->environment        = $environment;
		$this->settings           = $settings;
		$this->cache              = $cache;
		$this->search_maintenance = $search_maintenance;
		$this->optimization       = $optimization;
		$this->profiler           = $profiler;
		$this->db_maintenance     = $db_maintenance;
		$this->queue              = $queue;
		$this->nonces             = $nonces;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		add_action( 'admin_post_' . self::CANCEL_ACTION, array( $this, 'handle_cancel_job' ) );
		add_action( 'admin_post_' . self::RETRY_ACTION, array( $this, 'handle_retry_job' ) );
		add_action( 'admin_post_' . self::RUN_MAINTENANCE_ACTION, array( $this, 'handle_run_maintenance' ) );
		add_action( 'admin_notices', array( $this, 'render_notice' ) );
	}

	/**
	 * {@inheritDoc}
	 */
	protected function render_body(): void {
		$this->render_header( 'activity', __( 'System Health', 'kmd-docs-pro' ), __( 'Diagnostics for this installation.', 'kmd-docs-pro' ) );

		$this->render_recommendations();
		$this->render_checks();
		$this->render_cache();
		$this->render_search();
		$this->render_database();
		$this->render_rendering();
		$this->render_jobs();
		$this->render_environment();

		if ( (bool) $this->settings->get( 'show_rest_endpoints_in_health', false ) ) {
			$this->render_rest_routes();
		}
	}

	private function render_recommendations(): void {
		?>
		<section class="kmd-card">
			<h2><?php esc_html_e( 'Recommendations', 'kmd-docs-pro' ); ?></h2>
			<ul class="kmd-mini-list">
				<?php foreach ( $this->optimization->recommendations() as $recommendation ) : ?>
					<li>
						<span class="kmd-badge kmd-badge--<?php echo esc_attr( $this->badge_class( $recommendation['level'] ) ); ?>"><?php echo esc_html( ucfirst( $recommendation['level'] ) ); ?></span>
						<?php echo esc_html( $recommendation['message'] ); ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
		<?php
	}

	private function render_checks(): void {
		?>
		<section class="kmd-card">
			<h2><?php esc_html_e( 'Checks', 'kmd-docs-pro' ); ?></h2>
			<div class="kmd-health-grid">
				<?php foreach ( $this->health->run() as $result ) : ?>
					<?php
					$status_class = Health::GOOD === $result['status'] ? 'success' : ( Health::CRITICAL === $result['status'] ? 'danger' : 'warning' );
					$status_icon  = Health::GOOD === $result['status'] ? 'check-circle' : ( Health::CRITICAL === $result['status'] ? 'alert-octagon' : 'alert-triangle' );
					?>
					<div class="kmd-health-status kmd-health-status--<?php echo esc_attr( $status_class ); ?>">
						<?php
						echo Icon::render( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() builds its own escaped attributes; $status_icon is one of three fixed literals above, not user input.
							$status_icon,
							array(
								'class' => 'kmd-health-status__icon',
								'size'  => 28,
							)
						);
						?>
						<div class="kmd-health-status__body">
							<div class="kmd-health-status__row">
								<p class="kmd-health-status__label"><?php echo esc_html( $result['label'] ); ?></p>
								<span class="kmd-badge kmd-badge--<?php echo esc_attr( $status_class ); ?>"><?php echo esc_html( ucfirst( $result['status'] ) ); ?></span>
							</div>
							<p class="kmd-health-status__description"><?php echo esc_html( $result['description'] ); ?></p>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</section>
		<?php
	}

	private function render_cache(): void {
		$stats      = $this->cache->stats();
		$persistent = wp_using_ext_object_cache();
		?>
		<section class="kmd-card">
			<h2><?php esc_html_e( 'Cache', 'kmd-docs-pro' ); ?></h2>
			<p>
				<?php
				echo esc_html(
					$persistent
						? __( 'Object cache backend: persistent (survives across requests).', 'kmd-docs-pro' )
						: __( 'Object cache backend: non-persistent (per-request only — stats below reset every request).', 'kmd-docs-pro' )
				);
				?>
			</p>
			<table class="kmd-table">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Pool', 'kmd-docs-pro' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Hits', 'kmd-docs-pro' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Misses', 'kmd-docs-pro' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Invalidations', 'kmd-docs-pro' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $stats as $pool => $pool_stats ) : ?>
						<tr>
							<td><code><?php echo esc_html( $pool ); ?></code></td>
							<td><?php echo esc_html( (string) $pool_stats['hits'] ); ?></td>
							<td><?php echo esc_html( (string) $pool_stats['misses'] ); ?></td>
							<td><?php echo esc_html( (string) $pool_stats['invalidations'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</section>
		<?php
	}

	private function render_search(): void {
		$stats = $this->search_maintenance->stats();
		?>
		<section class="kmd-card">
			<h2><?php esc_html_e( 'Search Index', 'kmd-docs-pro' ); ?></h2>
			<table class="kmd-table">
				<tbody>
					<tr><th scope="row"><?php esc_html_e( 'Indexed documents', 'kmd-docs-pro' ); ?></th><td><?php echo esc_html( (string) $stats['indexed_documents'] ); ?></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Indexed term rows', 'kmd-docs-pro' ); ?></th><td><?php echo esc_html( (string) $stats['indexed_rows'] ); ?></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Stale entries', 'kmd-docs-pro' ); ?></th><td><?php echo esc_html( (string) $stats['stale_count'] ); ?></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Orphaned entries', 'kmd-docs-pro' ); ?></th><td><?php echo esc_html( (string) $stats['orphaned_count'] ); ?></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Pending indexing jobs', 'kmd-docs-pro' ); ?></th><td><?php echo esc_html( (string) $stats['pending_queue_count'] ); ?></td></tr>
				</tbody>
			</table>
		</section>
		<?php
	}

	private function render_database(): void {
		$preview = $this->db_maintenance->preview();
		?>
		<section class="kmd-card">
			<h2><?php esc_html_e( 'Database', 'kmd-docs-pro' ); ?></h2>
			<table class="kmd-table">
				<thead>
					<tr><th scope="col"><?php esc_html_e( 'Table', 'kmd-docs-pro' ); ?></th><th scope="col"><?php esc_html_e( 'Rows', 'kmd-docs-pro' ); ?></th></tr>
				</thead>
				<tbody>
					<?php foreach ( $this->db_maintenance->table_stats() as $table => $rows ) : ?>
						<tr><td><code><?php echo esc_html( $table ); ?></code></td><td><?php echo esc_html( (string) $rows ); ?></td></tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<p>
				<?php
				printf(
					/* translators: 1: orphaned search rows, 2: orphaned redirects, 3: expired transients. */
					esc_html__( 'Cleanup would remove: %1$d orphaned search row(s), %2$d orphaned redirect(s), %3$d expired transient(s).', 'kmd-docs-pro' ),
					(int) $preview['orphaned_search_rows'],
					(int) $preview['orphaned_redirects'],
					(int) $preview['expired_transients']
				);
				?>
			</p>
			<a class="kmd-btn kmd-btn--secondary" href="<?php echo esc_url( $this->maintenance_url() ); ?>"><?php esc_html_e( 'Run Maintenance Now', 'kmd-docs-pro' ); ?></a>
		</section>
		<?php
	}

	private function render_rendering(): void {
		$summary      = $this->profiler->summary();
		$render_stats = $this->cache->stats()[ CacheKeys::POOL_RENDER ] ?? array(
			'hits'          => 0,
			'misses'        => 0,
			'invalidations' => 0,
		);
		?>
		<section class="kmd-card">
			<h2><?php esc_html_e( 'Rendering', 'kmd-docs-pro' ); ?></h2>
			<table class="kmd-table">
				<tbody>
					<tr><th scope="row"><?php esc_html_e( 'Cached page renders (hits)', 'kmd-docs-pro' ); ?></th><td><?php echo esc_html( (string) $render_stats['hits'] ); ?></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Fresh page renders (misses)', 'kmd-docs-pro' ); ?></th><td><?php echo esc_html( (string) $render_stats['misses'] ); ?></td></tr>
				</tbody>
			</table>
			<?php if ( $this->profiler->enabled() ) : ?>
				<p>
					<?php
					printf(
						/* translators: 1: query count, 2: total query time in seconds. */
						esc_html__( 'This request ran %1$d database queries in %2$s seconds.', 'kmd-docs-pro' ),
						(int) $summary['total_queries'],
						esc_html( (string) $summary['total_time'] )
					);
					?>
				</p>
				<?php if ( array() !== $summary['slow_queries'] ) : ?>
					<ul class="kmd-mini-list">
						<?php foreach ( array_slice( $summary['slow_queries'], 0, 5 ) as $query ) : ?>
							<li><code><?php echo esc_html( $query['sql'] ); ?></code> — <?php echo esc_html( (string) $query['time'] ); ?>s</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			<?php else : ?>
				<p class="kmd-empty-state kmd-empty-state--inline"><?php esc_html_e( 'Enable "Enable query/render profiling" in Performance settings, and define SAVEQUERIES as true, to see per-request query timings here.', 'kmd-docs-pro' ); ?></p>
			<?php endif; ?>
		</section>
		<?php
	}

	private function render_jobs(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only pagination, not a state change.
		$page   = max( 1, (int) ( $_GET['jobs_paged'] ?? 1 ) );
		$counts = $this->queue->counts();
		$batch  = $this->queue->list( self::JOBS_PER_PAGE, $page );
		?>
		<section class="kmd-card">
			<h2><?php esc_html_e( 'Background Jobs', 'kmd-docs-pro' ); ?></h2>
			<p>
				<?php
				printf(
					/* translators: 1: queued, 2: running, 3: completed, 4: failed. */
					esc_html__( 'Queued: %1$d · Running: %2$d · Completed: %3$d · Failed: %4$d', 'kmd-docs-pro' ),
					(int) $counts['queued'],
					(int) $counts['running'],
					(int) $counts['completed'],
					(int) $counts['failed']
				);
				?>
			</p>
			<?php if ( array() === $batch['items'] ) : ?>
				<p class="kmd-empty-state kmd-empty-state--inline"><?php esc_html_e( 'No jobs yet.', 'kmd-docs-pro' ); ?></p>
			<?php else : ?>
				<table class="widefat striped">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'ID', 'kmd-docs-pro' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Type', 'kmd-docs-pro' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Status', 'kmd-docs-pro' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Progress', 'kmd-docs-pro' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Attempts', 'kmd-docs-pro' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Updated', 'kmd-docs-pro' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Actions', 'kmd-docs-pro' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $batch['items'] as $job ) : ?>
							<tr>
								<td><?php echo esc_html( (string) $job->id() ); ?></td>
								<td><code><?php echo esc_html( $job->type() ); ?></code></td>
								<td><span class="kmd-badge <?php echo esc_attr( '' !== $this->job_badge_class( $job->status() ) ? 'kmd-badge--' . $this->job_badge_class( $job->status() ) : '' ); ?>"><?php echo esc_html( ucfirst( $job->status() ) ); ?></span></td>
								<td><?php echo esc_html( (string) $job->progress() ); ?>%</td>
								<td><?php echo esc_html( sprintf( '%1$d / %2$d', $job->attempts(), $job->max_attempts() ) ); ?></td>
								<td><?php echo esc_html( $job->updated_at() ); ?></td>
								<td>
									<?php if ( 'queued' === $job->status() ) : ?>
										<a href="<?php echo esc_url( $this->job_action_url( self::CANCEL_ACTION, $job->id() ) ); ?>"><?php esc_html_e( 'Cancel', 'kmd-docs-pro' ); ?></a>
									<?php elseif ( 'failed' === $job->status() ) : ?>
										<a href="<?php echo esc_url( $this->job_action_url( self::RETRY_ACTION, $job->id() ) ); ?>"><?php esc_html_e( 'Retry', 'kmd-docs-pro' ); ?></a>
									<?php else : ?>
										&mdash;
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</section>
		<?php
	}

	private function render_environment(): void {
		global $wp_version;

		$next_queue_tick  = wp_next_scheduled( QueueProvider::CRON_HOOK );
		$next_maintenance = wp_next_scheduled( MaintenanceProvider::CRON_HOOK );

		$rows = array(
			__( 'Plugin version', 'kmd-docs-pro' )         => KMD_DOCS_PRO_VERSION,
			__( 'Database schema version', 'kmd-docs-pro' ) => (string) KMD_DOCS_PRO_DB_VERSION,
			__( 'PHP version', 'kmd-docs-pro' )            => PHP_VERSION,
			__( 'WordPress version', 'kmd-docs-pro' )      => is_string( $wp_version ) ? $wp_version : get_bloginfo( 'version' ),
			__( 'Memory limit', 'kmd-docs-pro' )           => (string) ini_get( 'memory_limit' ),
			__( 'Max execution time', 'kmd-docs-pro' )     => (string) ini_get( 'max_execution_time' ) . 's',
			__( 'Environment', 'kmd-docs-pro' )            => ucfirst( $this->environment->name() ),
			__( 'Debug mode', 'kmd-docs-pro' )             => $this->environment->is_debug() ? __( 'On', 'kmd-docs-pro' ) : __( 'Off', 'kmd-docs-pro' ),
			__( 'Minimum PHP required', 'kmd-docs-pro' )   => $this->requirements->min_php(),
			__( 'Minimum WordPress required', 'kmd-docs-pro' ) => $this->requirements->min_wp(),
			__( 'OPcache', 'kmd-docs-pro' )                => function_exists( 'opcache_get_status' ) && ini_get( 'opcache.enable' ) ? __( 'Enabled', 'kmd-docs-pro' ) : __( 'Disabled', 'kmd-docs-pro' ),
			__( 'Persistent object cache', 'kmd-docs-pro' ) => wp_using_ext_object_cache() ? __( 'Yes', 'kmd-docs-pro' ) : __( 'No', 'kmd-docs-pro' ),
			__( 'WP-Cron', 'kmd-docs-pro' )                => ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ) ? __( 'Disabled (DISABLE_WP_CRON)', 'kmd-docs-pro' ) : __( 'Enabled', 'kmd-docs-pro' ),
			__( 'Next job queue tick', 'kmd-docs-pro' )    => false !== $next_queue_tick ? gmdate( 'Y-m-d H:i:s', $next_queue_tick ) . ' UTC' : __( 'Not scheduled', 'kmd-docs-pro' ),
			__( 'Next daily maintenance', 'kmd-docs-pro' ) => false !== $next_maintenance ? gmdate( 'Y-m-d H:i:s', $next_maintenance ) . ' UTC' : __( 'Not scheduled', 'kmd-docs-pro' ),
		);
		?>
		<section class="kmd-card">
			<h2><?php esc_html_e( 'Environment', 'kmd-docs-pro' ); ?></h2>
			<table class="kmd-table">
				<tbody>
					<?php foreach ( $rows as $label => $value ) : ?>
						<tr>
							<th scope="row"><?php echo esc_html( $label ); ?></th>
							<td><?php echo esc_html( $value ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</section>
		<?php
	}

	private function render_rest_routes(): void {
		$routes        = array_keys( rest_get_server()->get_routes() );
		$plugin_routes = array_values(
			array_filter(
				$routes,
				static fn ( string $route ): bool => str_starts_with( $route, '/kmd-docs-pro/v1' )
			)
		);
		?>
		<section class="kmd-card">
			<h2><?php esc_html_e( 'Registered REST Routes', 'kmd-docs-pro' ); ?></h2>
			<?php if ( array() === $plugin_routes ) : ?>
				<p class="kmd-empty-state kmd-empty-state--inline"><?php esc_html_e( 'No routes registered yet — REST routes register on rest_api_init.', 'kmd-docs-pro' ); ?></p>
			<?php else : ?>
				<ul class="kmd-mini-list">
					<?php foreach ( $plugin_routes as $route ) : ?>
						<li><code><?php echo esc_html( $route ); ?></code></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</section>
		<?php
	}

	/**
	 * @internal `admin_post_{action}` callback.
	 */
	public function handle_cancel_job(): void {
		$this->guard();

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.NonceVerification.Missing -- Verified above via guard()'s Nonces::check_admin().
		$id = isset( $_REQUEST['id'] ) ? absint( $_REQUEST['id'] ) : 0;

		$this->queue->cancel( $id );

		$this->finish( __( 'Job cancelled.', 'kmd-docs-pro' ) );
	}

	/**
	 * @internal `admin_post_{action}` callback.
	 */
	public function handle_retry_job(): void {
		$this->guard();

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.NonceVerification.Missing -- Verified above via guard()'s Nonces::check_admin().
		$id = isset( $_REQUEST['id'] ) ? absint( $_REQUEST['id'] ) : 0;

		$this->queue->retry( $id );

		$this->finish( __( 'Job re-queued.', 'kmd-docs-pro' ) );
	}

	/**
	 * @internal `admin_post_{action}` callback.
	 */
	public function handle_run_maintenance(): void {
		$this->guard();

		$result = $this->db_maintenance->run_cleanup();

		$this->finish(
			sprintf(
				/* translators: 1: orphaned search rows, 2: orphaned redirects, 3: expired transients, 4: purged jobs. */
				__( 'Maintenance complete: %1$d orphaned search row(s), %2$d orphaned redirect(s), %3$d expired transient(s), %4$d old job(s) removed.', 'kmd-docs-pro' ),
				$result['orphaned_search_rows'],
				$result['orphaned_redirects'],
				$result['expired_transients'],
				$result['completed_jobs_purged']
			)
		);
	}

	/**
	 * Render the post-action admin notice.
	 *
	 * @internal `admin_notices` callback.
	 */
	public function render_notice(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen check, not a state change.
		if ( ! isset( $_GET['page'] ) || Screens::HEALTH !== $_GET['page'] ) {
			return;
		}

		$message = get_transient( self::TRANSIENT_KEY );

		if ( ! is_string( $message ) || '' === $message ) {
			return;
		}

		delete_transient( self::TRANSIENT_KEY );

		echo '<div class="notice notice-success is-dismissible" role="status"><p>' . esc_html( $message ) . '</p></div>';
	}

	private function job_action_url( string $action, int $id ): string {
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

	private function maintenance_url(): string {
		return $this->nonces->url(
			add_query_arg( 'action', self::RUN_MAINTENANCE_ACTION, admin_url( 'admin-post.php' ) ),
			self::NONCE_ACTION
		);
	}

	private function badge_class( string $level ): string {
		return match ( $level ) {
			'critical' => 'danger',
			'recommended' => 'warning',
			default => 'success',
		};
	}

	private function job_badge_class( string $status ): string {
		return match ( $status ) {
			'completed' => 'success',
			'failed' => 'danger',
			'running' => 'warning',
			default => '',
		};
	}

	/**
	 * Shared capability/nonce guard for job/maintenance actions.
	 */
	private function guard(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to perform this action.', 'kmd-docs-pro' ), '', array( 'response' => 403 ) );
		}

		$this->nonces->check_admin( self::NONCE_ACTION );
	}

	/**
	 * Store the result message and redirect back to the Health page.
	 */
	private function finish( string $message ): void {
		set_transient( self::TRANSIENT_KEY, $message, MINUTE_IN_SECONDS );

		wp_safe_redirect( Screens::url( Screens::HEALTH ) );
		exit;
	}
}
