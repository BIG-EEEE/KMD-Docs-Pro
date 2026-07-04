<?php
/**
 * Plugin Name:       KMD Docs Pro
 * Plugin URI:        https://example.com/kmd-docs-pro
 * Description:       A premium, self-hosted documentation platform for WordPress.
 * Version:           0.12.2
 * Requires at least: 6.4
 * Requires PHP:      8.2
 * Author:            KMD
 * Author URI:        https://example.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       kmd-docs-pro
 * Domain Path:       /languages
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

/*
 * Bootstrap file. It contains NO business logic (ARCHITECTURE.md §3): only
 * requirement guards, constant definitions, autoloader wiring, and handoff to
 * the Plugin orchestrator.
 *
 * The requirement guard below is written in a conservative PHP subset so it can
 * run and show a friendly notice even on unsupported PHP versions — the 8.2+
 * class files are only loaded once the guard passes.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'KMD_DOCS_PRO_VERSION', '0.12.2' );
define( 'KMD_DOCS_PRO_DB_VERSION', 4 );
define( 'KMD_DOCS_PRO_MIN_PHP', '8.2' );
define( 'KMD_DOCS_PRO_MIN_WP', '6.4' );
define( 'KMD_DOCS_PRO_FILE', __FILE__ );
define( 'KMD_DOCS_PRO_DIR', plugin_dir_path( __FILE__ ) );
define( 'KMD_DOCS_PRO_URL', plugin_dir_url( __FILE__ ) );
define( 'KMD_DOCS_PRO_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Collect any unmet requirements, then abort with an admin notice if present.
 */
$kmd_docs_pro_requirement_errors = array();

if ( version_compare( PHP_VERSION, KMD_DOCS_PRO_MIN_PHP, '<' ) ) {
	$kmd_docs_pro_requirement_errors[] = sprintf(
		/* translators: 1: required PHP version, 2: current PHP version. */
		'KMD Docs Pro requires PHP %1$s or higher. This site runs PHP %2$s.',
		KMD_DOCS_PRO_MIN_PHP,
		PHP_VERSION
	);
}

if ( isset( $GLOBALS['wp_version'] ) && version_compare( (string) $GLOBALS['wp_version'], KMD_DOCS_PRO_MIN_WP, '<' ) ) {
	$kmd_docs_pro_requirement_errors[] = sprintf(
		/* translators: 1: required WordPress version, 2: current WordPress version. */
		'KMD Docs Pro requires WordPress %1$s or higher. This site runs WordPress %2$s.',
		KMD_DOCS_PRO_MIN_WP,
		(string) $GLOBALS['wp_version']
	);
}

if ( ! empty( $kmd_docs_pro_requirement_errors ) ) {
	add_action(
		'admin_notices',
		function () use ( $kmd_docs_pro_requirement_errors ) {
			echo '<div class="notice notice-error"><p><strong>KMD Docs Pro</strong> could not load:</p><ul style="list-style:disc;margin-left:20px;">';
			foreach ( $kmd_docs_pro_requirement_errors as $kmd_docs_pro_message ) {
				echo '<li>' . esc_html( $kmd_docs_pro_message ) . '</li>';
			}
			echo '</ul></div>';
		}
	);

	// Abort loading without a fatal error.
	return;
}

/*
 * Composer autoloader. Present in the distributed artifact; generated locally by
 * `composer install`. If it is missing we show a notice instead of fataling.
 */
$kmd_docs_pro_autoload = KMD_DOCS_PRO_DIR . 'vendor/autoload.php';

if ( ! is_readable( $kmd_docs_pro_autoload ) ) {
	add_action(
		'admin_notices',
		function () {
			echo '<div class="notice notice-error"><p><strong>KMD Docs Pro</strong> is missing its autoloader. Run <code>composer install</code> in the plugin directory.</p></div>';
		}
	);

	return;
}

require $kmd_docs_pro_autoload;

/*
 * Hand off to the orchestrator. `run()` registers the activation/deactivation
 * hooks now and schedules the container boot on `plugins_loaded`. Skipped when
 * the file is included by uninstall.php purely to obtain constants + autoload.
 */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	\KMD\DocsPro\Core\Plugin::instance( __FILE__ )->run();
}
