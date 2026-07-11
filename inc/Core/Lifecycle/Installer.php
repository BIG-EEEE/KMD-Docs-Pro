<?php
/**
 * Installer.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core\Lifecycle;

use KMD\DocsPro\Database\Migrator;
use KMD\DocsPro\Interfaces\LoggerInterface;
use KMD\DocsPro\Security\Capabilities;
use KMD\DocsPro\Services\Options;

/**
 * Performs first-time and repeat-activation setup.
 *
 * Runs the schema migrations, grants capabilities, seeds the version markers,
 * and records the install timestamp. Everything here is idempotent so it is
 * safe to run on every activation (WordPress fires the activation hook each
 * time a plugin is activated, including re-activation after an update).
 *
 * `should_redirect_to_welcome` is set once, guarded by the same
 * `installed_at` first-activation check — {@see \KMD\DocsPro\Admin\Onboarding\FirstRunRedirector}
 * consumes and clears it on the very next admin request, so a re-activation
 * (or a network-wide activation looping every site) never re-triggers it.
 */
final class Installer {

	private Options $options;

	private Capabilities $capabilities;

	private Migrator $migrator;

	private LoggerInterface $logger;

	/**
	 * @param Options         $options      Option store.
	 * @param Capabilities    $capabilities Capability manager.
	 * @param Migrator        $migrator     Migration runner.
	 * @param LoggerInterface $logger       Logger.
	 */
	public function __construct(
		Options $options,
		Capabilities $capabilities,
		Migrator $migrator,
		LoggerInterface $logger
	) {
		$this->options      = $options;
		$this->capabilities = $capabilities;
		$this->migrator     = $migrator;
		$this->logger       = $logger;
	}

	/**
	 * Run installation.
	 */
	public function install(): void {
		$this->capabilities->install();

		$applied = $this->migrator->migrate();

		if ( ! $this->options->has( 'installed_at' ) ) {
			$this->options->set( 'installed_at', gmdate( 'c' ), false );
			$this->options->set( 'should_redirect_to_welcome', true, false );
		}

		$this->options->set( 'version', KMD_DOCS_PRO_VERSION, false );
		$this->options->set( 'db_version', $this->migrator->current_version(), false );

		$this->logger->info(
			'KMD Docs Pro installed/activated (version {version}, {migrations} migrations applied).',
			array(
				'version'    => KMD_DOCS_PRO_VERSION,
				'migrations' => $applied,
			)
		);
	}
}
