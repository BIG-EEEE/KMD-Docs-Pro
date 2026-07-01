<?php
/**
 * Global helper functions.
 *
 * Loaded via Composer's `files` autoload. These are the only global functions
 * the plugin defines (CODING_STANDARDS: prefix all globals). They exist to give
 * templates and other edge contexts, where constructor injection is not
 * possible, a way to reach the container. Business logic never uses them.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

use KMD\DocsPro\Core\Container;
use KMD\DocsPro\Core\Plugin;

if ( ! function_exists( 'kmd_docs_pro' ) ) {
	/**
	 * The plugin orchestrator singleton.
	 */
	function kmd_docs_pro(): Plugin {
		return Plugin::instance();
	}
}

if ( ! function_exists( 'kmd_docs_pro_container' ) ) {
	/**
	 * The plugin service container.
	 *
	 * Intended for templates / edge cases only — prefer dependency injection.
	 */
	function kmd_docs_pro_container(): Container {
		return Plugin::instance()->container();
	}
}
