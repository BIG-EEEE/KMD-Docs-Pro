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
 *
 * Multisite-aware (M10): WordPress calls the deactivation hook once with
 * `$network_wide = true` on a network deactivation without looping sites —
 * {@see self::deactivate()} does that itself via `switch_to_blog()`, so every
 * site's own scheduled cron events actually get cleared, not just whichever
 * site the hook happened to fire in.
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
	 *
	 * @param bool $network_wide Whether the plugin is being network-deactivated.
	 */
	public function deactivate( bool $network_wide = false ): void {
		if ( $network_wide && is_multisite() ) {
			foreach ( get_sites( array( 'fields' => 'ids' ) ) as $site_id ) {
				switch_to_blog( (int) $site_id );
				$this->deactivate_for_current_site();
				restore_current_blog();
			}

			return;
		}

		$this->deactivate_for_current_site();
	}

	private function deactivate_for_current_site(): void {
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
