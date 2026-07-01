<?php
/**
 * Requirements / compatibility checker.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core;

/**
 * Evaluates whether the runtime satisfies the plugin's minimum requirements:
 * PHP version, WordPress version, PHP extensions, and required functions.
 *
 * The bootstrap performs a minimal inline PHP-version guard (it cannot safely
 * load this 8.2-typed class on older PHP). Once the plugin has booted, this
 * class provides the full, structured check surface reused by the health
 * subsystem.
 */
final class Requirements {

	private string $min_php;

	private string $min_wp;

	/**
	 * Required PHP extensions.
	 *
	 * @var list<string>
	 */
	private array $extensions;

	/**
	 * Required PHP functions.
	 *
	 * @var list<string>
	 */
	private array $functions;

	/**
	 * @param string       $min_php    Minimum PHP version, e.g. `8.2`.
	 * @param string       $min_wp     Minimum WordPress version, e.g. `6.4`.
	 * @param list<string> $extensions Required PHP extensions.
	 * @param list<string> $functions  Required PHP functions.
	 */
	public function __construct(
		string $min_php,
		string $min_wp,
		array $extensions = array(),
		array $functions = array()
	) {
		$this->min_php    = $min_php;
		$this->min_wp     = $min_wp;
		$this->extensions = array_values( $extensions );
		$this->functions  = array_values( $functions );
	}

	/**
	 * Whether every requirement is satisfied.
	 */
	public function satisfied(): bool {
		return array() === $this->failures();
	}

	/**
	 * Return a human-readable list of unmet requirements (empty when all pass).
	 *
	 * @return list<string>
	 */
	public function failures(): array {
		$failures = array();

		if ( version_compare( PHP_VERSION, $this->min_php, '<' ) ) {
			$failures[] = sprintf(
				'PHP %1$s or higher is required. This site runs PHP %2$s.',
				$this->min_php,
				PHP_VERSION
			);
		}

		$wp_version = $this->wp_version();
		if ( '' !== $wp_version && version_compare( $wp_version, $this->min_wp, '<' ) ) {
			$failures[] = sprintf(
				'WordPress %1$s or higher is required. This site runs WordPress %2$s.',
				$this->min_wp,
				$wp_version
			);
		}

		foreach ( $this->extensions as $extension ) {
			if ( ! extension_loaded( $extension ) ) {
				$failures[] = sprintf( 'The PHP extension "%s" is required but not loaded.', $extension );
			}
		}

		foreach ( $this->functions as $function ) {
			if ( ! function_exists( $function ) ) {
				$failures[] = sprintf( 'The PHP function "%s()" is required but unavailable.', $function );
			}
		}

		return $failures;
	}

	/**
	 * Best-effort read of the WordPress version (empty string outside WP).
	 */
	private function wp_version(): string {
		if ( isset( $GLOBALS['wp_version'] ) && is_string( $GLOBALS['wp_version'] ) ) {
			return $GLOBALS['wp_version'];
		}

		return '';
	}

	/**
	 * Minimum PHP version.
	 */
	public function min_php(): string {
		return $this->min_php;
	}

	/**
	 * Minimum WordPress version.
	 */
	public function min_wp(): string {
		return $this->min_wp;
	}
}
