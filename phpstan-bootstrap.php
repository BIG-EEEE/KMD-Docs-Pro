<?php
/**
 * PHPStan-only bootstrap: declares the plugin's runtime constants.
 *
 * `kmd-docs-pro.php` defines these via `define()` at plugin load time, but it
 * also starts with an `if ( ! defined( 'ABSPATH' ) ) { exit; }` guard, so it
 * cannot be required directly by PHPStan's `bootstrapFiles` (that would just
 * exit the analysis process). This file exists purely so static analysis can
 * see the constants; it is never included at runtime.
 *
 * Keep this in sync with the `define()` calls in `kmd-docs-pro.php`.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

if ( ! defined( 'KMD_DOCS_PRO_VERSION' ) ) {
	define( 'KMD_DOCS_PRO_VERSION', '0.11.0' );
}

if ( ! defined( 'KMD_DOCS_PRO_DB_VERSION' ) ) {
	define( 'KMD_DOCS_PRO_DB_VERSION', 4 );
}

if ( ! defined( 'KMD_DOCS_PRO_MIN_PHP' ) ) {
	define( 'KMD_DOCS_PRO_MIN_PHP', '8.2' );
}

if ( ! defined( 'KMD_DOCS_PRO_MIN_WP' ) ) {
	define( 'KMD_DOCS_PRO_MIN_WP', '6.4' );
}

if ( ! defined( 'KMD_DOCS_PRO_FILE' ) ) {
	define( 'KMD_DOCS_PRO_FILE', __DIR__ . '/kmd-docs-pro.php' );
}

if ( ! defined( 'KMD_DOCS_PRO_DIR' ) ) {
	define( 'KMD_DOCS_PRO_DIR', __DIR__ . '/' );
}

if ( ! defined( 'KMD_DOCS_PRO_URL' ) ) {
	define( 'KMD_DOCS_PRO_URL', 'https://example.com/wp-content/plugins/kmd-docs-pro/' );
}

if ( ! defined( 'KMD_DOCS_PRO_BASENAME' ) ) {
	define( 'KMD_DOCS_PRO_BASENAME', 'kmd-docs-pro/kmd-docs-pro.php' );
}
