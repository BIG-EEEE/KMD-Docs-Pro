<?php
/**
 * Activation handler.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core\Lifecycle;

use KMD\DocsPro\Interfaces\LoggerInterface;

/**
 * Runs on plugin activation (see ARCHITECTURE.md §2).
 *
 * Delegates setup to the {@see Installer}, then flushes rewrite rules so any
 * custom rewrite (added from M2 onward) takes effect immediately, and fires the
 * public `kmd_docs_pro/activated` action for integrations.
 *
 * Multisite-aware (M10): WordPress calls the activation hook once with
 * `$network_wide = true` on a network activation — it never loops sites for
 * you. {@see self::activate_for_current_site()} is the single-site body
 * (capabilities, migrations, rewrite flush); {@see self::activate()} runs it
 * for every site on the network when activated network-wide, via
 * `switch_to_blog()`, so every site actually gets its custom tables and role
 * capabilities instead of only whichever site the hook happened to fire in.
 */
final class Activator {

	private Installer $installer;

	private LoggerInterface $logger;

	/**
	 * @param Installer       $installer Install routine.
	 * @param LoggerInterface $logger    Logger.
	 */
	public function __construct( Installer $installer, LoggerInterface $logger ) {
		$this->installer = $installer;
		$this->logger    = $logger;
	}

	/**
	 * Handle activation.
	 *
	 * @param bool $network_wide Whether the plugin was network-activated (the
	 *                            second argument WordPress passes to an
	 *                            activation hook callback).
	 */
	public function activate( bool $network_wide = false ): void {
		if ( $network_wide && is_multisite() ) {
			foreach ( get_sites( array( 'fields' => 'ids' ) ) as $site_id ) {
				switch_to_blog( (int) $site_id );
				$this->activate_for_current_site();
				restore_current_blog();
			}

			return;
		}

		$this->activate_for_current_site();
	}

	/**
	 * Run activation for whichever site is currently the "current blog" —
	 * a single-site install, or one site of a network being activated
	 * network-wide.
	 */
	private function activate_for_current_site(): void {
		$this->installer->install();

		flush_rewrite_rules();

		/**
		 * Fires after the plugin has finished activating and migrating.
		 */
		do_action( 'kmd_docs_pro/activated' );

		$this->logger->info( 'KMD Docs Pro activation complete.' );
	}
}
