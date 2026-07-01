<?php
/**
 * Logger contract.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Interfaces;

/**
 * Minimal, PSR-3 shaped logging contract.
 *
 * We deliberately do not depend on `psr/log` at runtime (see DEPENDENCIES.md —
 * minimal runtime dependencies). The method surface mirrors PSR-3 so that a
 * future adapter can bridge to a full PSR-3 logger without touching call sites.
 *
 * The eight RFC 5424 severities are exposed as level constants and dedicated
 * methods; {@see self::log()} accepts an arbitrary level string.
 */
interface LoggerInterface {

	public const EMERGENCY = 'emergency';
	public const ALERT     = 'alert';
	public const CRITICAL  = 'critical';
	public const ERROR     = 'error';
	public const WARNING   = 'warning';
	public const NOTICE    = 'notice';
	public const INFO      = 'info';
	public const DEBUG     = 'debug';

	/**
	 * System is unusable.
	 *
	 * @param string               $message Message, may contain `{placeholder}` tokens.
	 * @param array<string, mixed> $context Interpolation values / structured data.
	 */
	public function emergency( string $message, array $context = array() ): void;

	/**
	 * Action must be taken immediately.
	 *
	 * @param string               $message Message, may contain `{placeholder}` tokens.
	 * @param array<string, mixed> $context Interpolation values / structured data.
	 */
	public function alert( string $message, array $context = array() ): void;

	/**
	 * Critical conditions.
	 *
	 * @param string               $message Message, may contain `{placeholder}` tokens.
	 * @param array<string, mixed> $context Interpolation values / structured data.
	 */
	public function critical( string $message, array $context = array() ): void;

	/**
	 * Runtime errors that do not require immediate action.
	 *
	 * @param string               $message Message, may contain `{placeholder}` tokens.
	 * @param array<string, mixed> $context Interpolation values / structured data.
	 */
	public function error( string $message, array $context = array() ): void;

	/**
	 * Exceptional occurrences that are not errors.
	 *
	 * @param string               $message Message, may contain `{placeholder}` tokens.
	 * @param array<string, mixed> $context Interpolation values / structured data.
	 */
	public function warning( string $message, array $context = array() ): void;

	/**
	 * Normal but significant events.
	 *
	 * @param string               $message Message, may contain `{placeholder}` tokens.
	 * @param array<string, mixed> $context Interpolation values / structured data.
	 */
	public function notice( string $message, array $context = array() ): void;

	/**
	 * Interesting events.
	 *
	 * @param string               $message Message, may contain `{placeholder}` tokens.
	 * @param array<string, mixed> $context Interpolation values / structured data.
	 */
	public function info( string $message, array $context = array() ): void;

	/**
	 * Detailed debug information.
	 *
	 * @param string               $message Message, may contain `{placeholder}` tokens.
	 * @param array<string, mixed> $context Interpolation values / structured data.
	 */
	public function debug( string $message, array $context = array() ): void;

	/**
	 * Log with an arbitrary level.
	 *
	 * @param string               $level   One of the level constants above.
	 * @param string               $message Message, may contain `{placeholder}` tokens.
	 * @param array<string, mixed> $context Interpolation values / structured data.
	 */
	public function log( string $level, string $message, array $context = array() ): void;
}
