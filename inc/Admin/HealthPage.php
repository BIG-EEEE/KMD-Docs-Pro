<?php
/**
 * System Health admin page.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Admin;

use KMD\DocsPro\Core\Environment;
use KMD\DocsPro\Core\Requirements;
use KMD\DocsPro\Services\Health;
use KMD\DocsPro\Services\SettingsService;
use KMD\DocsPro\Support\IconSprite;

/**
 * The full diagnostics page (ROADMAP.md M6 "System Health"): every check
 * registered in the shared {@see Health} registry
 * (`Core\Providers\HealthProvider`, also surfaced in WordPress's own Site
 * Health "Info" tab), plus PHP/WordPress/environment details and — when
 * `Admin\Settings\Sections\DeveloperSection`'s `show_rest_endpoints_in_health`
 * setting is on — every registered `kmd-docs-pro/v1` REST route.
 */
final class HealthPage extends AbstractAdminPage {

	private Health $health;

	private Requirements $requirements;

	private Environment $environment;

	private SettingsService $settings;

	public function __construct(
		IconSprite $sprite,
		Health $health,
		Requirements $requirements,
		Environment $environment,
		SettingsService $settings
	) {
		parent::__construct( $sprite );

		$this->health       = $health;
		$this->requirements = $requirements;
		$this->environment  = $environment;
		$this->settings     = $settings;
	}

	/**
	 * {@inheritDoc}
	 */
	protected function render_body(): void {
		$this->render_header( 'activity', __( 'System Health', 'kmd-docs-pro' ), __( 'Diagnostics for this installation.', 'kmd-docs-pro' ) );

		$this->render_checks();
		$this->render_environment();

		if ( (bool) $this->settings->get( 'show_rest_endpoints_in_health', false ) ) {
			$this->render_rest_routes();
		}
	}

	private function render_checks(): void {
		?>
		<section class="kmd-card">
			<h2><?php esc_html_e( 'Checks', 'kmd-docs-pro' ); ?></h2>
			<table class="kmd-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Status', 'kmd-docs-pro' ); ?></th>
						<th><?php esc_html_e( 'Check', 'kmd-docs-pro' ); ?></th>
						<th><?php esc_html_e( 'Details', 'kmd-docs-pro' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $this->health->run() as $result ) : ?>
						<tr>
							<td><span class="kmd-badge kmd-badge--<?php echo esc_attr( Health::GOOD === $result['status'] ? 'success' : ( Health::CRITICAL === $result['status'] ? 'danger' : 'warning' ) ); ?>"><?php echo esc_html( ucfirst( $result['status'] ) ); ?></span></td>
							<td><?php echo esc_html( $result['label'] ); ?></td>
							<td><?php echo esc_html( $result['description'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</section>
		<?php
	}

	private function render_environment(): void {
		global $wp_version;

		$rows = array(
			__( 'Plugin version', 'kmd-docs-pro' )       => KMD_DOCS_PRO_VERSION,
			__( 'Database schema version', 'kmd-docs-pro' ) => (string) KMD_DOCS_PRO_DB_VERSION,
			__( 'PHP version', 'kmd-docs-pro' )          => PHP_VERSION,
			__( 'WordPress version', 'kmd-docs-pro' )    => is_string( $wp_version ) ? $wp_version : get_bloginfo( 'version' ),
			__( 'Memory limit', 'kmd-docs-pro' )         => (string) ini_get( 'memory_limit' ),
			__( 'Max execution time', 'kmd-docs-pro' )   => (string) ini_get( 'max_execution_time' ) . 's',
			__( 'Environment', 'kmd-docs-pro' )          => ucfirst( $this->environment->name() ),
			__( 'Debug mode', 'kmd-docs-pro' )           => $this->environment->is_debug() ? __( 'On', 'kmd-docs-pro' ) : __( 'Off', 'kmd-docs-pro' ),
			__( 'Minimum PHP required', 'kmd-docs-pro' ) => $this->requirements->min_php(),
			__( 'Minimum WordPress required', 'kmd-docs-pro' ) => $this->requirements->min_wp(),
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
}
