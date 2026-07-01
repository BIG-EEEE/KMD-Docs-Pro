<?php
/**
 * Migration contract.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Interfaces;

/**
 * A single, ordered, reversible schema/data migration.
 *
 * The M1 foundation ships the {@see \KMD\DocsPro\Database\Migrator} that runs
 * these; concrete migrations (table creation, etc.) arrive in M2. Each
 * migration is identified by an integer {@see self::version()} used to compare
 * against the stored `kmd_docs_pro_db_version` marker.
 */
interface MigrationInterface {

	/**
	 * Monotonically increasing schema version this migration brings the
	 * database up to. Migrations run in ascending version order.
	 */
	public function version(): int;

	/**
	 * Short human-readable description (used in logs).
	 */
	public function description(): string;

	/**
	 * Apply the migration. Implementations must be idempotent
	 * (safe to run twice) and must not throw on already-applied state.
	 */
	public function up(): void;

	/**
	 * Reverse the migration for rollback. Implementations that cannot be
	 * safely reversed should document that and perform no destructive action.
	 */
	public function down(): void;
}
