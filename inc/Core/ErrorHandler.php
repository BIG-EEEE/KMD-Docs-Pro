<?php
/**
 * Error & exception handler.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core;

use KMD\DocsPro\Interfaces\LoggerInterface;
use Throwable;

/**
 * Centralized handling for exceptions and fatal errors.
 *
 * This single class covers both the "error handler" and "exception handler"
 * roles: keeping them together avoids duplicated logging/formatting logic.
 * Its job is graceful degradation — the plugin logs the fault and, in
 * development, surfaces it, but a failure inside one subsystem must never take
 * down the whole request.
 */
final class ErrorHandler {

	private LoggerInterface $logger;

	private Environment $environment;

	private string $plugin_dir;

	/**
	 * @param LoggerInterface $logger      Logger sink.
	 * @param Environment     $environment Runtime environment.
	 * @param string          $plugin_dir  Plugin base directory (to scope fatal capture).
	 */
	public function __construct( LoggerInterface $logger, Environment $environment, string $plugin_dir ) {
		$this->logger      = $logger;
		$this->environment = $environment;
		$this->plugin_dir  = rtrim( $plugin_dir, '/\\' );
	}

	/**
	 * Register a shutdown handler that captures fatal errors originating from
	 * within the plugin and logs them.
	 */
	public function register(): void {
		register_shutdown_function( array( $this, 'on_shutdown' ) );
	}

	/**
	 * Log a caught throwable at the given level.
	 *
	 * @param Throwable $e     The throwable.
	 * @param string    $level Severity level.
	 */
	public function report( Throwable $e, string $level = LoggerInterface::ERROR ): void {
		$this->logger->log(
			$level,
			sprintf( '%s: %s', $e::class, $e->getMessage() ),
			array(
				'file'      => $e->getFile(),
				'line'      => $e->getLine(),
				'exception' => $e,
			)
		);
	}

	/**
	 * Run a callable, reporting (not re-throwing) any exception and returning a
	 * fallback. Use around non-critical subsystem work so one failure cannot
	 * abort the request.
	 *
	 * @template T
	 * @param callable():T $callback Work to run.
	 * @param T            $fallback Value to return on failure.
	 * @return T
	 */
	public function guard( callable $callback, mixed $fallback = null ): mixed {
		try {
			return $callback();
		} catch ( Throwable $e ) {
			$this->report( $e );

			if ( $this->environment->is_development() ) {
				throw $e;
			}

			return $fallback;
		}
	}

	/**
	 * Shutdown callback: capture a plugin-scoped fatal error, if any.
	 *
	 * @internal Registered via {@see self::register()}.
	 */
	public function on_shutdown(): void {
		$error = error_get_last();

		if ( null === $error ) {
			return;
		}

		$fatal = array( E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR );
		if ( ! in_array( $error['type'], $fatal, true ) ) {
			return;
		}

		$file = $error['file'] ?? '';
		if ( '' === $file || ! str_starts_with( $file, $this->plugin_dir ) ) {
			return;
		}

		$this->logger->critical(
			'Fatal error: {message}',
			array(
				'message' => $error['message'] ?? 'unknown',
				'file'    => $file,
				'line'    => $error['line'] ?? 0,
			)
		);
	}
}
