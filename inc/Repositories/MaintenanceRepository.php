<?php
/**
 * Maintenance repository.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Repositories;

use wpdb;

/**
 * Read access needed by {@see \KMD\DocsPro\Services\Maintenance\DatabaseMaintenanceService}
 * that doesn't belong to any single existing repository — expired transient
 * discovery (core has no bulk "list expired transients" API) and custom
 * table size reporting for the System Health dashboard.
 */
final class MaintenanceRepository {

	private wpdb $wpdb;

	public function __construct( wpdb $wpdb ) {
		$this->wpdb = $wpdb;
	}

	/**
	 * Bare keys (without the `_transient_timeout_` prefix) of every expired
	 * transient under `$prefix` — {@see \KMD\DocsPro\Services\Maintenance\DatabaseMaintenanceService}
	 * deletes each through {@see delete_transient()} (never a raw `DELETE`),
	 * so any object-cache-backed transient storage is torn down correctly
	 * too.
	 *
	 * @return list<string>
	 */
	public function expired_transient_keys( string $prefix, int $limit = 200 ): array {
		$wpdb    = $this->wpdb;
		$like    = $wpdb->esc_like( '_transient_timeout_' . $prefix ) . '%';
		$options = $wpdb->get_col(
			$wpdb->prepare(
				'SELECT option_name FROM %i WHERE option_name LIKE %s AND CAST(option_value AS UNSIGNED) < %d LIMIT %d',
				$wpdb->options,
				$like,
				time(),
				$limit
			)
		);

		if ( ! is_array( $options ) ) {
			return array();
		}

		return array_values(
			array_map(
				static fn ( string $option_name ): string => substr( $option_name, strlen( '_transient_timeout_' ) ),
				array_map( 'strval', $options )
			)
		);
	}

	/**
	 * `(table_name => approximate_row_count)` for the plugin's own custom
	 * tables — used by the System Health "Database" panel, never for a query
	 * plan decision.
	 *
	 * @param list<string> $tables Fully-prefixed table names.
	 * @return array<string, int>
	 */
	public function table_row_counts( array $tables ): array {
		$wpdb   = $this->wpdb;
		$counts = array();

		foreach ( $tables as $table ) {
			$counts[ $table ] = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $table ) );
		}

		return $counts;
	}
}
