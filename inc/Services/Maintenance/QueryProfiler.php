<?php
/**
 * Query profiler.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services\Maintenance;

use KMD\DocsPro\Services\Options;
use wpdb;

/**
 * A thin reader over WordPress core's own `$wpdb->queries` log (ROADMAP.md
 * M9 "Developer Instrumentation" / System Health "render timings"). Only
 * ever returns data when both `SAVEQUERIES` is defined true (a standard,
 * well-known WordPress debugging constant — core itself only populates
 * `$wpdb->queries` when it is) and the `debug_profiling_enabled` Performance
 * setting is on, so this never runs — and never carries the memory/CPU cost
 * of query logging — on a production site that hasn't explicitly opted in.
 */
final class QueryProfiler {

	private const MAX_SLOW_QUERIES = 10;

	private const SQL_PREVIEW_LENGTH = 200;

	private Options $options;

	public function __construct( Options $options ) {
		$this->options = $options;
	}

	/**
	 * Whether query profiling data is available this request.
	 */
	public function enabled(): bool {
		return defined( 'SAVEQUERIES' ) && SAVEQUERIES && $this->debug_profiling_enabled();
	}

	/**
	 * @return array{total_queries: int, total_time: float, slow_queries: list<array{sql: string, time: float}>}
	 */
	public function summary(): array {
		if ( ! $this->enabled() ) {
			return array(
				'total_queries' => 0,
				'total_time'    => 0.0,
				'slow_queries'  => array(),
			);
		}

		/** @var wpdb $wpdb */
		global $wpdb;

		$queries = $wpdb->queries;

		if ( ! is_array( $queries ) ) {
			return array(
				'total_queries' => 0,
				'total_time'    => 0.0,
				'slow_queries'  => array(),
			);
		}

		$total_time = 0.0;
		$rows       = array();

		foreach ( $queries as $query ) {
			$sql  = is_array( $query ) ? (string) ( $query[0] ?? '' ) : '';
			$time = is_array( $query ) ? (float) ( $query[1] ?? 0.0 ) : 0.0;

			$total_time += $time;
			$rows[]      = array(
				'sql'  => mb_substr( $sql, 0, self::SQL_PREVIEW_LENGTH ),
				'time' => round( $time, 4 ),
			);
		}

		usort( $rows, static fn ( array $a, array $b ): int => $b['time'] <=> $a['time'] );

		return array(
			'total_queries' => count( $queries ),
			'total_time'    => round( $total_time, 4 ),
			'slow_queries'  => array_slice( $rows, 0, self::MAX_SLOW_QUERIES ),
		);
	}

	private function debug_profiling_enabled(): bool {
		$stored = $this->options->get( 'settings', array() );

		return is_array( $stored ) && ! empty( $stored['debug_profiling_enabled'] );
	}
}
