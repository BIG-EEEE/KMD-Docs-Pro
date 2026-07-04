<?php
/**
 * Upgrade handler.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core\Lifecycle;

use KMD\DocsPro\Database\Migrator;
use KMD\DocsPro\Interfaces\LoggerInterface;
use KMD\DocsPro\Security\Capabilities;
use KMD\DocsPro\Services\Caching\CacheManager;
use KMD\DocsPro\Services\Options;

/**
 * Detects and handles version upgrades on a normal request.
 *
 * Activation hooks do NOT fire when a plugin is updated in place (e.g. via the
 * updater or by replacing files), so the plugin also checks its stored version
 * against the code version on `plugins_loaded` and runs any pending schema
 * migrations exactly once. This is the safety net that keeps the database in
 * step with the code between formal activations.
 *
 * It also reconciles role capabilities on a version change: {@see
 * Capabilities::install()} is idempotent (WordPress ignores duplicate grants),
 * so an in-place update that adds new capabilities (as M2 did) grants them to
 * an already-active install without requiring deactivate/reactivate.
 */
final class Upgrader {

	private Options $options;

	private Migrator $migrator;

	private Capabilities $capabilities;

	private CacheManager $cache;

	private LoggerInterface $logger;

	/**
	 * @param Options         $options      Option store.
	 * @param Migrator        $migrator     Migration runner.
	 * @param Capabilities    $capabilities Capability manager.
	 * @param CacheManager    $cache        Cache manager.
	 * @param LoggerInterface $logger       Logger.
	 */
	public function __construct(
		Options $options,
		Migrator $migrator,
		Capabilities $capabilities,
		CacheManager $cache,
		LoggerInterface $logger
	) {
		$this->options      = $options;
		$this->migrator     = $migrator;
		$this->capabilities = $capabilities;
		$this->cache        = $cache;
		$this->logger       = $logger;
	}

	/**
	 * Run pending upgrades if the code version moved or a migration is pending.
	 *
	 * Cheap to call on every request: it returns immediately when the stored
	 * version already matches and no migration is outstanding.
	 */
	public function maybe_upgrade(): void {
		$stored  = (string) $this->options->get( 'version', '' );
		$current = KMD_DOCS_PRO_VERSION;

		$version_changed = '' !== $stored && version_compare( $stored, $current, '!=' );

		if ( ! $version_changed && ! $this->migrator->needs_migration() ) {
			return;
		}

		if ( $version_changed ) {
			$this->capabilities->install();

			// An in-place file update (the normal deploy path — no
			// activation hook fires) can change bundled static assets
			// (e.g. the icon sprite) or any cached-page-affecting markup
			// without any single document/setting save to trigger the
			// usual CacheInvalidator hooks. Flushing every pool here closes
			// that gap so a version bump always serves fresh output.
			$this->cache->flush_all();
		}

		$applied = $this->migrator->migrate();

		$this->options->set( 'version', $current, false );
		$this->options->set( 'db_version', $this->migrator->current_version(), false );

		$this->logger->info(
			'Upgraded from {from} to {to} ({migrations} migrations applied).',
			array(
				'from'       => '' !== $stored ? $stored : 'unknown',
				'to'         => $current,
				'migrations' => $applied,
			)
		);

		/**
		 * Fires after an in-place upgrade has been reconciled.
		 *
		 * @param string $from Previous version ('' if unknown).
		 * @param string $to   Current version.
		 */
		do_action( 'kmd_docs_pro/upgraded', $stored, $current );
	}
}
