<?php
/**
 * Configuration manager.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core;

/**
 * Central configuration registry.
 *
 * Configuration is authored as plain PHP files under `config/` that return an
 * associative array. Files are loaded lazily and merged under a top-level key
 * equal to the file's basename (e.g. `config/app.php` → the `app` namespace).
 * Values are read with dot notation: `$config->get( 'app.name' )`.
 */
final class Config {

	/**
	 * Loaded configuration data, namespaced by file.
	 *
	 * @var array<string, mixed>
	 */
	private array $items = array();

	/**
	 * Absolute path to the config directory (with trailing slash), or null when
	 * configuration is supplied entirely in memory.
	 */
	private ?string $path;

	/**
	 * @param string|null          $path      Absolute path to the config directory.
	 * @param array<string, mixed> $overrides In-memory values merged over file values.
	 */
	public function __construct( ?string $path = null, array $overrides = array() ) {
		$this->path  = null !== $path ? rtrim( $path, '/\\' ) . '/' : null;
		$this->items = $overrides;
	}

	/**
	 * Load and merge every `*.php` file found in the config directory.
	 *
	 * Safe to call more than once; already-loaded namespaces are not clobbered
	 * by re-reading, and in-memory overrides always win.
	 */
	public function load(): void {
		if ( null === $this->path || ! is_dir( $this->path ) ) {
			return;
		}

		foreach ( (array) glob( $this->path . '*.php' ) as $file ) {
			if ( ! is_string( $file ) || ! is_readable( $file ) ) {
				continue;
			}

			$namespace = basename( $file, '.php' );
			$loaded    = require $file;

			if ( ! is_array( $loaded ) ) {
				continue;
			}

			$existing                  = $this->items[ $namespace ] ?? array();
			$this->items[ $namespace ] = is_array( $existing )
				? array_replace_recursive( $loaded, $existing )
				: $existing;
		}
	}

	/**
	 * Read a configuration value by dot-notation key.
	 *
	 * @param string $key     Dot-notation key, e.g. `app.assets.manifest`.
	 * @param mixed  $default Fallback when the key is absent.
	 * @return mixed
	 */
	public function get( string $key, mixed $default = null ): mixed {
		$segments = explode( '.', $key );
		$value    = $this->items;

		foreach ( $segments as $segment ) {
			if ( ! is_array( $value ) || ! array_key_exists( $segment, $value ) ) {
				return $default;
			}

			$value = $value[ $segment ];
		}

		return $value;
	}

	/**
	 * Whether a dot-notation key exists.
	 *
	 * @param string $key Dot-notation key.
	 */
	public function has( string $key ): bool {
		$sentinel = "\0__missing__\0";

		return $this->get( $key, $sentinel ) !== $sentinel;
	}

	/**
	 * Set (or override) a value at a dot-notation key, in memory.
	 *
	 * @param string $key   Dot-notation key.
	 * @param mixed  $value Value to store.
	 */
	public function set( string $key, mixed $value ): void {
		$segments = explode( '.', $key );
		$cursor   = &$this->items;

		foreach ( $segments as $i => $segment ) {
			if ( count( $segments ) - 1 === $i ) {
				$cursor[ $segment ] = $value;
				break;
			}

			if ( ! isset( $cursor[ $segment ] ) || ! is_array( $cursor[ $segment ] ) ) {
				$cursor[ $segment ] = array();
			}

			$cursor = &$cursor[ $segment ];
		}
	}

	/**
	 * Return the entire configuration tree.
	 *
	 * @return array<string, mixed>
	 */
	public function all(): array {
		return $this->items;
	}
}
