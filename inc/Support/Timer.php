<?php
/**
 * Timing utility.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Support;

/**
 * A tiny stopwatch (ROADMAP.md M9 "Developer Instrumentation" / "timing
 * utilities") — {@see self::measure()} times a callable and returns both its
 * result and the elapsed milliseconds, so a caller never has to hand-roll
 * `microtime( true )` bookkeeping.
 */
final class Timer {

	/**
	 * Run `$callback`, returning its result alongside the elapsed time.
	 *
	 * @template T
	 * @param callable():T $callback Work to time.
	 * @return array{result: T, elapsed_ms: float}
	 */
	public static function measure( callable $callback ): array {
		$started = microtime( true );
		$result  = $callback();

		return array(
			'result'     => $result,
			'elapsed_ms' => round( ( microtime( true ) - $started ) * 1000, 2 ),
		);
	}
}
