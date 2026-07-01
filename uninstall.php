<?php
/**
 * Uninstall entry point.
 *
 * Runs when the user deletes the plugin from the WordPress admin. Data teardown
 * is delegated to the {@see \KMD\DocsPro\Core\Lifecycle\Uninstaller}, which only
 * removes data when the operator enabled `delete_data_on_uninstall`
 * (PRODUCT_REQUIREMENTS NFR-7). No runtime hooks are attached here.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Pull in constants + Composer autoloader (the bootstrap skips boot during uninstall).
require_once __DIR__ . '/kmd-docs-pro.php';

if ( class_exists( \KMD\DocsPro\Core\Plugin::class ) && defined( 'KMD_DOCS_PRO_FILE' ) ) {
	\KMD\DocsPro\Core\Plugin::instance( KMD_DOCS_PRO_FILE )->uninstall();
}
