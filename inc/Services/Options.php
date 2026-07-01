<?php
/**
 * Option manager.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services;

/**
 * Typed access to WordPress options, with automatic plugin prefixing.
 *
 * Every option the plugin owns is stored under the `kmd_docs_pro_` prefix
 * (AI_MEMORY naming conventions). Callers pass bare keys; this class prefixes
 * them, so the prefix is defined in exactly one place. The schema-validated
 * settings blob (`kmd_docs_pro_settings`) is layered on top of this by the
 * Settings Engine in M6.
 */
final class Options {

	private string $prefix;

	/**
	 * @param string $prefix Option key prefix (with trailing underscore).
	 */
	public function __construct( string $prefix = 'kmd_docs_pro_' ) {
		$this->prefix = $prefix;
	}

	/**
	 * Read an option.
	 *
	 * @param string $key     Bare option key.
	 * @param mixed  $default Fallback when unset.
	 * @return mixed
	 */
	public function get( string $key, mixed $default = null ): mixed {
		return get_option( $this->key( $key ), $default );
	}

	/**
	 * Write an option.
	 *
	 * @param string    $key      Bare option key.
	 * @param mixed     $value    Value to store.
	 * @param bool|null $autoload Whether WordPress should autoload it.
	 */
	public function set( string $key, mixed $value, ?bool $autoload = null ): bool {
		return update_option( $this->key( $key ), $value, $autoload );
	}

	/**
	 * Create an option only if it does not already exist.
	 *
	 * @param string $key      Bare option key.
	 * @param mixed  $value    Default value.
	 * @param bool   $autoload Whether WordPress should autoload it.
	 */
	public function add( string $key, mixed $value, bool $autoload = false ): bool {
		return add_option( $this->key( $key ), $value, '', $autoload );
	}

	/**
	 * Delete an option.
	 *
	 * @param string $key Bare option key.
	 */
	public function delete( string $key ): bool {
		return delete_option( $this->key( $key ) );
	}

	/**
	 * Whether an option exists (distinguishes a stored null/false from absent).
	 *
	 * @param string $key Bare option key.
	 */
	public function has( string $key ): bool {
		$sentinel = "\0__kmd_missing__\0";

		return $this->get( $key, $sentinel ) !== $sentinel;
	}

	/**
	 * Fully-qualified option name for a bare key.
	 *
	 * @param string $key Bare option key.
	 */
	public function key( string $key ): string {
		return str_starts_with( $key, $this->prefix ) ? $key : $this->prefix . $key;
	}
}
