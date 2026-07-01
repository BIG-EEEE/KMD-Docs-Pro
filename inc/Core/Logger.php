<?php
/**
 * File logger.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core;

use KMD\DocsPro\Interfaces\LoggerInterface;

/**
 * Guarded, dependency-free file logger.
 *
 * Writes one JSON object per line to a dated file inside the plugin `logs/`
 * directory (which is git-ignored and shipped empty). Messages below the
 * configured threshold are dropped cheaply. The logger never throws and never
 * emits output: if the log directory is unwritable it silently falls back to
 * the PHP {@see error_log()} sink so a logging failure can never break a
 * request. A future PSR-3 adapter can wrap this without changing call sites.
 */
final class Logger implements LoggerInterface {

	/**
	 * Severity weights (higher = more severe), used for threshold filtering.
	 *
	 * @var array<string, int>
	 */
	private const WEIGHTS = array(
		self::DEBUG     => 100,
		self::INFO      => 200,
		self::NOTICE    => 250,
		self::WARNING   => 300,
		self::ERROR     => 400,
		self::CRITICAL  => 500,
		self::ALERT     => 550,
		self::EMERGENCY => 600,
	);

	private string $directory;

	private int $threshold;

	private bool $enabled;

	private ?string $resolved_file = null;

	/**
	 * @param string $directory  Absolute path to the log directory.
	 * @param string $min_level  Minimum level to record.
	 * @param bool   $enabled    Master on/off switch.
	 */
	public function __construct( string $directory, string $min_level = self::INFO, bool $enabled = true ) {
		$this->directory = rtrim( $directory, '/\\' );
		$this->threshold = self::WEIGHTS[ $min_level ] ?? self::WEIGHTS[ self::INFO ];
		$this->enabled   = $enabled;
	}

	public function emergency( string $message, array $context = array() ): void {
		$this->log( self::EMERGENCY, $message, $context );
	}

	public function alert( string $message, array $context = array() ): void {
		$this->log( self::ALERT, $message, $context );
	}

	public function critical( string $message, array $context = array() ): void {
		$this->log( self::CRITICAL, $message, $context );
	}

	public function error( string $message, array $context = array() ): void {
		$this->log( self::ERROR, $message, $context );
	}

	public function warning( string $message, array $context = array() ): void {
		$this->log( self::WARNING, $message, $context );
	}

	public function notice( string $message, array $context = array() ): void {
		$this->log( self::NOTICE, $message, $context );
	}

	public function info( string $message, array $context = array() ): void {
		$this->log( self::INFO, $message, $context );
	}

	public function debug( string $message, array $context = array() ): void {
		$this->log( self::DEBUG, $message, $context );
	}

	/**
	 * Record a log line at an arbitrary level.
	 *
	 * @param string               $level   Level constant.
	 * @param string               $message Message with optional `{placeholders}`.
	 * @param array<string, mixed> $context Interpolation / structured context.
	 */
	public function log( string $level, string $message, array $context = array() ): void {
		if ( ! $this->enabled ) {
			return;
		}

		$weight = self::WEIGHTS[ $level ] ?? self::WEIGHTS[ self::INFO ];
		if ( $weight < $this->threshold ) {
			return;
		}

		$record = array(
			'time'    => gmdate( 'c' ),
			'level'   => $level,
			'message' => $this->interpolate( $message, $context ),
			'context' => $this->normalize_context( $context ),
		);

		$line = wp_json_encode( $record );
		if ( false === $line ) {
			return;
		}

		$this->write( $line . PHP_EOL );
	}

	/**
	 * Substitute `{key}` tokens in the message with scalar context values.
	 *
	 * @param string               $message Raw message.
	 * @param array<string, mixed> $context Context values.
	 */
	private function interpolate( string $message, array $context ): string {
		if ( array() === $context || ! str_contains( $message, '{' ) ) {
			return $message;
		}

		$replacements = array();
		foreach ( $context as $key => $value ) {
			if ( is_scalar( $value ) || null === $value || $value instanceof \Stringable ) {
				$replacements[ '{' . $key . '}' ] = (string) $value;
			}
		}

		return strtr( $message, $replacements );
	}

	/**
	 * Reduce context to a JSON-safe structure (stringify throwables/objects).
	 *
	 * @param array<string, mixed> $context Raw context.
	 * @return array<string, mixed>
	 */
	private function normalize_context( array $context ): array {
		$out = array();

		foreach ( $context as $key => $value ) {
			if ( $value instanceof \Throwable ) {
				$out[ $key ] = array(
					'exception' => $value::class,
					'message'   => $value->getMessage(),
					'code'      => $value->getCode(),
				);
				continue;
			}

			$out[ $key ] = is_scalar( $value ) || null === $value || is_array( $value )
				? $value
				: get_debug_type( $value );
		}

		return $out;
	}

	/**
	 * Append a line to today's log file, falling back to error_log().
	 *
	 * @param string $line Fully-formatted line (with trailing EOL).
	 */
	private function write( string $line ): void {
		$file = $this->file();

		if ( null !== $file ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Guarded plugin log sink, not the WP filesystem.
			$written = @file_put_contents( $file, $line, FILE_APPEND | LOCK_EX );
			if ( false !== $written ) {
				return;
			}
		}

		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Deliberate last-resort sink.
		error_log( 'kmd-docs-pro: ' . rtrim( $line ) );
	}

	/**
	 * Resolve (and lazily create) the writable log file path, or null.
	 */
	private function file(): ?string {
		if ( null !== $this->resolved_file ) {
			return '' === $this->resolved_file ? null : $this->resolved_file;
		}

		if ( ! is_dir( $this->directory ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir -- Plugin-owned log dir.
			@mkdir( $this->directory, 0755, true );
		}

		if ( ! is_dir( $this->directory ) || ! is_writable( $this->directory ) ) {
			$this->resolved_file = '';
			return null;
		}

		$this->harden();
		$this->resolved_file = $this->directory . '/kmd-docs-pro-' . gmdate( 'Y-m-d' ) . '.log';

		return $this->resolved_file;
	}

	/**
	 * Drop protective files so logs are never web-served or directory-listed.
	 */
	private function harden(): void {
		$index = $this->directory . '/index.html';
		if ( ! file_exists( $index ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Silence file.
			@file_put_contents( $index, '<!-- Silence is golden. -->' );
		}

		$htaccess = $this->directory . '/.htaccess';
		if ( ! file_exists( $htaccess ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Deny file.
			@file_put_contents( $htaccess, "Require all denied\n" );
		}
	}
}
