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
	 */
	public function activate(): void {
		$this->installer->install();

		flush_rewrite_rules();

		/**
		 * Fires after the plugin has finished activating and migrating.
		 */
		do_action( 'kmd_docs_pro/activated' );

		$this->logger->info( 'KMD Docs Pro activation complete.' );
	}
}
