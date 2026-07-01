<?php
/**
 * Uninstall handler.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core\Lifecycle;

use KMD\DocsPro\Interfaces\LoggerInterface;
use KMD\DocsPro\Security\Capabilities;
use KMD\DocsPro\Services\Options;

/**
 * Performs data teardown on uninstall — but only when the operator opted in via
 * the `delete_data_on_uninstall` setting (see DATABASE.md, PRODUCT_REQUIREMENTS
 * NFR-7). Absent that opt-in, uninstalling the plugin leaves all content and
 * settings untouched so nothing is lost by accident.
 *
 * Table drops for the custom tables land in M2; this foundation removes the
 * options and capabilities the M1 layer creates and exposes a single extension
 * point for later modules to hook their own teardown.
 */
final class Uninstaller {

	private Options $options;

	private Capabilities $capabilities;

	private LoggerInterface $logger;

	/**
	 * @param Options         $options      Option store.
	 * @param Capabilities    $capabilities Capability manager.
	 * @param LoggerInterface $logger       Logger.
	 */
	public function __construct( Options $options, Capabilities $capabilities, LoggerInterface $logger ) {
		$this->options      = $options;
		$this->capabilities = $capabilities;
		$this->logger       = $logger;
	}

	/**
	 * Handle uninstall.
	 */
	public function uninstall(): void {
		if ( ! $this->should_delete_data() ) {
			$this->logger->info( 'Uninstall: data retention enabled — nothing removed.' );

			return;
		}

		$this->capabilities->uninstall();

		foreach ( array( 'settings', 'version', 'db_version', 'installed_at' ) as $key ) {
			$this->options->delete( $key );
		}

		/**
		 * Fires during uninstall when data deletion is enabled, so modules can
		 * remove their own tables/options.
		 */
		do_action( 'kmd_docs_pro/uninstall' );

		$this->logger->info( 'Uninstall: plugin data removed per operator setting.' );
	}

	/**
	 * Whether the operator enabled data deletion on uninstall.
	 */
	private function should_delete_data(): bool {
		$settings = $this->options->get( 'settings', array() );

		return is_array( $settings ) && ! empty( $settings['delete_data_on_uninstall'] );
	}
}
