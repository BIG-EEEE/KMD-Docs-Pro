<?php
/**
 * Settings service.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services;

use KMD\DocsPro\Admin\Settings\SettingsRegistry;
use KMD\DocsPro\Support\Sanitizer;

/**
 * The full typed Settings Engine (ARCHITECTURE.md §7 "Settings Engine",
 * ROADMAP.md M6): reads the field schema every registered
 * {@see \KMD\DocsPro\Admin\Settings\Contracts\SettingsSection} declares,
 * derives defaults/schema/sanitization from it generically (no per-field
 * bespoke code needed either here or in a section), and layers the result
 * over the single `kmd_docs_pro_settings` option {@see Options} already
 * manages.
 *
 * Two write paths exist and are both real, not redundant: {@see self::sanitize()}
 * is the pure `sanitize_callback` `Core\Providers\SettingsProvider` registers
 * with WordPress's Settings API (defense in depth for any code that calls
 * `update_option()` directly); {@see self::update()} is what the plugin's own
 * Settings admin page calls — sanitize, persist, and fire the (previously
 * documented-but-unwired since M1) `kmd_docs_pro/settings/updated` action.
 */
final class SettingsService {

	private const OPTION_KEY = 'settings';

	private Options $options;

	private SettingsRegistry $registry;

	private Sanitizer $sanitizer;

	public function __construct( Options $options, SettingsRegistry $registry, Sanitizer $sanitizer ) {
		$this->options   = $options;
		$this->registry  = $registry;
		$this->sanitizer = $sanitizer;
	}

	/**
	 * Read one setting, falling back to its schema default (then `$default`
	 * when the key isn't part of the schema at all).
	 */
	public function get( string $key, mixed $default = null ): mixed {
		$all = $this->all();

		return array_key_exists( $key, $all ) ? $all[ $key ] : $default;
	}

	/**
	 * Every current setting value: schema defaults overlaid with whatever is
	 * actually stored.
	 *
	 * @return array<string, mixed>
	 */
	public function all(): array {
		return array_merge( $this->defaults(), (array) $this->options->get( self::OPTION_KEY, array() ) );
	}

	/**
	 * Default value for every field every registered section declares.
	 *
	 * @return array<string, mixed>
	 */
	public function defaults(): array {
		$defaults = array();

		foreach ( $this->registry->all() as $section ) {
			foreach ( $section->fields() as $key => $field ) {
				$defaults[ $key ] = $field['default'] ?? null;
			}
		}

		/**
		 * Filters the default plugin settings.
		 *
		 * @param array<string, mixed> $defaults Default settings.
		 */
		return (array) apply_filters( 'kmd_docs_pro/settings/defaults', $defaults );
	}

	/**
	 * Settings schema: key => scalar type string, derived from every
	 * registered section's fields.
	 *
	 * @return array<string, string>
	 */
	public function schema(): array {
		$schema = array();

		foreach ( $this->registry->all() as $section ) {
			foreach ( $section->fields() as $key => $field ) {
				$schema[ $key ] = is_string( $field['type'] ?? null ) ? $field['type'] : 'text';
			}
		}

		/**
		 * Filters the settings schema (key => type) used for sanitization.
		 *
		 * @param array<string, string> $schema Map of setting key to scalar type.
		 */
		return (array) apply_filters( 'kmd_docs_pro/settings/schema', $schema );
	}

	/**
	 * The full field definition (label, description, choices, min/max, ...)
	 * for one settings key, or null when no registered section declares it.
	 *
	 * @return array<string, mixed>|null
	 */
	public function field_definition( string $key ): ?array {
		return $this->registry->field( $key );
	}

	/**
	 * Sanitize a raw settings payload against the known schema.
	 *
	 * Unknown keys are dropped, so a tampered payload cannot inject
	 * arbitrary option data. Boolean fields always resolve to a real
	 * `true`/`false` from presence alone (an HTML checkbox is absent from
	 * its POST payload entirely when unchecked) — correct as long as every
	 * field lives in one submitted form, which is how the Settings admin
	 * page is built (all tabs' fields render into one `<form>`; JS only
	 * toggles which tab panel is visible).
	 *
	 * @param mixed $value Raw submitted value.
	 * @return array<string, mixed>
	 */
	public function sanitize( mixed $value ): array {
		$value = is_array( $value ) ? $value : array();
		$clean = array();

		foreach ( $this->schema() as $key => $type ) {
			if ( 'bool' === $type ) {
				$clean[ $key ] = $this->sanitizer->bool( $value[ $key ] ?? false );
				continue;
			}

			if ( ! array_key_exists( $key, $value ) ) {
				continue;
			}

			$clean[ $key ] = $this->sanitize_field( $key, $type, $value[ $key ] );
		}

		return $clean;
	}

	/**
	 * Sanitize, persist, and announce a settings update.
	 *
	 * @param array<string, mixed> $input Raw submitted values (e.g. `$_POST`).
	 * @return array<string, mixed> The full settings blob after the update.
	 */
	public function update( array $input ): array {
		$old    = $this->all();
		$clean  = $this->sanitize( $input );
		$merged = array_merge( $old, $clean );

		$this->options->set( self::OPTION_KEY, $merged );

		/**
		 * Fires after the settings blob has been updated.
		 *
		 * @param array<string, mixed> $new The settings after the update.
		 * @param array<string, mixed> $old The settings before the update.
		 */
		do_action( 'kmd_docs_pro/settings/updated', $merged, $old );

		return $merged;
	}

	/**
	 * Sanitize one field value according to its declared type.
	 */
	private function sanitize_field( string $key, string $type, mixed $raw ): mixed {
		return match ( $type ) {
			'int', 'attachment' => $this->clamp_int( $key, $type, $this->sanitizer->int( $raw ) ),
			'url'     => $this->sanitizer->url( $raw ),
			'color'   => $this->sanitizer->hex_color( $raw ),
			'textarea' => $this->sanitizer->textarea( $raw ),
			'css'     => $this->sanitizer->css( $raw ),
			'select'  => $this->sanitize_select( $key, $raw ),
			'slug'    => $this->sanitizer->key( $raw ),
			default   => $this->sanitizer->text( $raw ),
		};
	}

	/**
	 * Clamp an `int`/`attachment` field to its declared `min`/`max`, when set.
	 */
	private function clamp_int( string $key, string $type, int $value ): int {
		if ( 'attachment' === $type ) {
			return max( 0, $value );
		}

		$field = $this->registry->field( $key );

		if ( null === $field ) {
			return $value;
		}

		if ( isset( $field['min'] ) && is_numeric( $field['min'] ) ) {
			$value = max( (int) $field['min'], $value );
		}

		if ( isset( $field['max'] ) && is_numeric( $field['max'] ) ) {
			$value = min( (int) $field['max'], $value );
		}

		return $value;
	}

	/**
	 * Constrain a `select` field to its declared `choices` keys.
	 */
	private function sanitize_select( string $key, mixed $raw ): string {
		$field   = $this->registry->field( $key );
		$choices = is_array( $field['choices'] ?? null ) ? array_keys( $field['choices'] ) : array();
		$default = is_string( $field['default'] ?? null ) ? $field['default'] : '';

		return $this->sanitizer->select( $raw, $choices, $default );
	}
}
