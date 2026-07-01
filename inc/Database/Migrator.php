<?php
/**
 * Migration manager.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Database;

use KMD\DocsPro\Interfaces\LoggerInterface;
use KMD\DocsPro\Interfaces\MigrationInterface;
use KMD\DocsPro\Services\Options;

/**
 * Runs ordered, versioned migrations and tracks the applied schema version.
 *
 * This is the M1 foundation of the data layer's lifecycle: it compares the
 * stored `kmd_docs_pro_db_version` marker against the code's target version
 * ({@see KMD_DOCS_PRO_DB_VERSION}) and applies any pending migrations in
 * ascending order, with a matching rollback path. Concrete migrations (table
 * creation via `dbDelta()`) are registered by the DatabaseProvider in M2; the
 * runner itself is complete and needs no change then.
 */
final class Migrator {

	private const VERSION_KEY = 'db_version';

	private Options $options;

	private LoggerInterface $logger;

	private int $target;

	/**
	 * Registered migrations, keyed and sorted by version on demand.
	 *
	 * @var array<int, MigrationInterface>
	 */
	private array $migrations = array();

	/**
	 * @param Options         $options Option store (holds the version marker).
	 * @param LoggerInterface $logger  Logger.
	 * @param int             $target  Target schema version (code side).
	 */
	public function __construct( Options $options, LoggerInterface $logger, int $target ) {
		$this->options = $options;
		$this->logger  = $logger;
		$this->target  = $target;
	}

	/**
	 * Register a migration. Later duplicates of the same version replace earlier.
	 *
	 * @param MigrationInterface $migration Migration to register.
	 */
	public function register( MigrationInterface $migration ): void {
		$this->migrations[ $migration->version() ] = $migration;
	}

	/**
	 * Currently applied schema version (0 before any migration).
	 */
	public function current_version(): int {
		return (int) $this->options->get( self::VERSION_KEY, 0 );
	}

	/**
	 * Target schema version the code expects.
	 */
	public function target_version(): int {
		return $this->target;
	}

	/**
	 * Whether any migration is pending.
	 */
	public function needs_migration(): bool {
		return $this->current_version() < $this->target;
	}

	/**
	 * Apply all pending migrations in ascending version order.
	 *
	 * Idempotent and safe to call on every activation: migrations at or below
	 * the stored version are skipped. Returns the number applied.
	 */
	public function migrate(): int {
		$from    = $this->current_version();
		$applied = 0;

		foreach ( $this->ordered() as $version => $migration ) {
			if ( $version <= $from || $version > $this->target ) {
				continue;
			}

			$migration->up();
			$this->options->set( self::VERSION_KEY, $version, false );
			++$applied;

			$this->logger->info(
				'Applied migration {version}: {description}',
				array(
					'version'     => $version,
					'description' => $migration->description(),
				)
			);
		}

		return $applied;
	}

	/**
	 * Roll back migrations down to (and excluding) a target version.
	 *
	 * Runs {@see MigrationInterface::down()} for each applied migration whose
	 * version is greater than `$to`, in descending order. Returns the number
	 * rolled back.
	 *
	 * @param int $to Version to roll back to (0 = undo everything).
	 */
	public function rollback( int $to = 0 ): int {
		$current    = $this->current_version();
		$rolledback = 0;

		foreach ( array_reverse( $this->ordered(), true ) as $version => $migration ) {
			if ( $version <= $to || $version > $current ) {
				continue;
			}

			$migration->down();
			$this->options->set( self::VERSION_KEY, $version - 1, false );
			++$rolledback;

			$this->logger->warning(
				'Rolled back migration {version}: {description}',
				array(
					'version'     => $version,
					'description' => $migration->description(),
				)
			);
		}

		$this->options->set( self::VERSION_KEY, max( 0, $to ), false );

		return $rolledback;
	}

	/**
	 * Migrations sorted ascending by version.
	 *
	 * @return array<int, MigrationInterface>
	 */
	private function ordered(): array {
		ksort( $this->migrations );

		return $this->migrations;
	}
}
