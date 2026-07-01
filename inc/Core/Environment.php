<?php
/**
 * Environment manager.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core;

/**
 * Detects and exposes the runtime environment and mode flags.
 *
 * The environment name is derived, in order of precedence, from:
 *  1. an explicit constructor argument (used by tests / config),
 *  2. the WordPress {@see wp_get_environment_type()} value,
 * falling back to `production`. Debug mode reflects `WP_DEBUG`.
 */
final class Environment {

	public const PRODUCTION  = 'production';
	public const STAGING     = 'staging';
	public const DEVELOPMENT = 'development';
	public const LOCAL       = 'local';

	private string $environment;

	private bool $debug;

	/**
	 * @param string|null $environment Forced environment name, or null to auto-detect.
	 * @param bool|null    $debug       Forced debug flag, or null to read `WP_DEBUG`.
	 */
	public function __construct( ?string $environment = null, ?bool $debug = null ) {
		$this->environment = $this->normalize( $environment ?? $this->detect() );
		$this->debug       = $debug ?? ( defined( 'WP_DEBUG' ) && WP_DEBUG );
	}

	/**
	 * Detect the environment name from WordPress, defaulting to production.
	 */
	private function detect(): string {
		if ( function_exists( 'wp_get_environment_type' ) ) {
			return (string) wp_get_environment_type();
		}

		return self::PRODUCTION;
	}

	/**
	 * Constrain an arbitrary environment string to a known value.
	 *
	 * @param string $value Candidate environment name.
	 */
	private function normalize( string $value ): string {
		$value = strtolower( trim( $value ) );

		return in_array( $value, array( self::PRODUCTION, self::STAGING, self::DEVELOPMENT, self::LOCAL ), true )
			? $value
			: self::PRODUCTION;
	}

	/**
	 * Current environment name.
	 */
	public function name(): string {
		return $this->environment;
	}

	/**
	 * Whether the current environment matches any of the given names.
	 */
	public function is( string ...$names ): bool {
		return in_array( $this->environment, $names, true );
	}

	/**
	 * True in production.
	 */
	public function is_production(): bool {
		return self::PRODUCTION === $this->environment;
	}

	/**
	 * True in local or development.
	 */
	public function is_development(): bool {
		return $this->is( self::DEVELOPMENT, self::LOCAL );
	}

	/**
	 * Whether WordPress debug mode is on.
	 */
	public function is_debug(): bool {
		return $this->debug;
	}
}
