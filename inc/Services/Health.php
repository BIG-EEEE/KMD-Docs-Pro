<?php
/**
 * Health check registry.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services;

/**
 * A registry of self-diagnostic checks.
 *
 * This is the M1 foundation: subsystems register named checks (a callable
 * returning a status array), and {@see self::run()} executes them and collects
 * results. The full diagnostics UI and WordPress Site Health integration build
 * on this later; keeping the registry central now means every future module has
 * one obvious place to expose a check.
 *
 * A check callable returns an array shaped:
 *   array{ status: 'good'|'recommended'|'critical', label: string, description?: string }
 */
final class Health {

	public const GOOD        = 'good';
	public const RECOMMENDED = 'recommended';
	public const CRITICAL    = 'critical';

	/**
	 * Registered checks, keyed by id.
	 *
	 * @var array<string, callable():array{status: string, label: string, description?: string}>
	 */
	private array $checks = array();

	/**
	 * Register (or replace) a named check.
	 *
	 * @param string   $id    Unique check id.
	 * @param callable $check Callable returning a status array.
	 */
	public function add_check( string $id, callable $check ): void {
		$this->checks[ $id ] = $check;
	}

	/**
	 * Whether a check id is registered.
	 *
	 * @param string $id Check id.
	 */
	public function has_check( string $id ): bool {
		return isset( $this->checks[ $id ] );
	}

	/**
	 * Run all registered checks and return results keyed by id.
	 *
	 * A check that throws is reported as critical rather than being allowed to
	 * break the diagnostics run.
	 *
	 * @return array<string, array{status: string, label: string, description: string}>
	 */
	public function run(): array {
		$results = array();

		foreach ( $this->checks as $id => $check ) {
			try {
				$result = $check();
			} catch ( \Throwable $e ) {
				$result = array(
					'status'      => self::CRITICAL,
					'label'       => $id,
					'description' => $e->getMessage(),
				);
			}

			$results[ $id ] = array(
				'status'      => is_string( $result['status'] ?? null ) ? $result['status'] : self::CRITICAL,
				'label'       => is_string( $result['label'] ?? null ) ? $result['label'] : $id,
				'description' => is_string( $result['description'] ?? null ) ? $result['description'] : '',
			);
		}

		return $results;
	}

	/**
	 * Overall status: critical if any check is critical, else recommended if any
	 * is recommended, else good.
	 */
	public function overall_status(): string {
		$status = self::GOOD;

		foreach ( $this->run() as $result ) {
			if ( self::CRITICAL === $result['status'] ) {
				return self::CRITICAL;
			}

			if ( self::RECOMMENDED === $result['status'] ) {
				$status = self::RECOMMENDED;
			}
		}

		return $status;
	}
}
