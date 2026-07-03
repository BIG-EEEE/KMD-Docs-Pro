<?php
/**
 * Deactivation handler.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core\Lifecycle;

use KMD\DocsPro\Interfaces\LoggerInterface;

/**
 * Runs on plugin deactivation (see ARCHITECTURE.md §2).
 *
 * Deactivation is non-destructive: it flushes rewrite rules and clears the
 * plugin's scheduled events, but never touches user data or capabilities — that
 * is reserved for uninstall, and only when the operator opts in.
 */
final class Deactivator {

	/**
	 * Cron hooks the plugin may have scheduled. Extended as modules add jobs.
	 *
	 * @var list<string>
	 */
	private const SCHEDULED_HOOKS = array(
		'kmd_docs_pro/queue/process',
		'kmd_docs_pro/maintenance/daily',
	);

	private LoggerInterface $logger;

	/**
	 * @param LoggerInterface $logger Logger.
	 */
	public function __construct( LoggerInterface $logger ) {
		$this->logger = $logger;
	}

	/**
	 * Handle deactivation.
	 */
	public function deactivate(): void {
		foreach ( self::SCHEDULED_HOOKS as $hook ) {
			wp_clear_scheduled_hook( $hook );
		}

		flush_rewrite_rules();

		/**
		 * Fires after the plugin has deactivated.
		 */
		do_action( 'kmd_docs_pro/deactivated' );

		$this->logger->info( 'KMD Docs Pro deactivated.' );
	}
}
