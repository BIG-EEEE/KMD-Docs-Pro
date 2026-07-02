<?php
/**
 * Settings provider.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core\Providers;

use KMD\DocsPro\Core\Container;
use KMD\DocsPro\Services\Options;
use KMD\DocsPro\Support\Sanitizer;

/**
 * Foundation for the settings subsystem.
 *
 * The full typed Settings Engine (schema, validation, admin UI) arrives in M6.
 * This milestone registers the single `kmd_docs_pro_settings` option with a
 * default and a strict, allowlist sanitizer, and exposes the schema filter seam
 * (`kmd_docs_pro/settings/schema`). Only the one setting the foundation needs —
 * `delete_data_on_uninstall`, consumed by the {@see \KMD\DocsPro\Core\Lifecycle\Uninstaller} —
 * is defined now; M6 extends the schema through the same filter.
 */
final class SettingsProvider extends AbstractServiceProvider {

	private const OPTION = 'kmd_docs_pro_settings';

	private ?Sanitizer $sanitizer = null;

	/**
	 * {@inheritDoc}
	 */
	public function boot( Container $container ): void {
		$this->sanitizer = $container->get( Sanitizer::class );
		$options         = $container->get( Options::class );

		if ( ! $options->has( 'settings' ) ) {
			$options->add( 'settings', $this->defaults(), true );
		}

		add_action(
			'init',
			function () use ( $options ): void {
				register_setting(
					'kmd_docs_pro',
					self::OPTION,
					array(
						'type'              => 'object',
						'default'           => $options->get( 'settings', $this->defaults() ),
						'sanitize_callback' => array( $this, 'sanitize' ),
						'show_in_rest'      => false,
					)
				);
			}
		);
	}

	/**
	 * Default settings for the foundation.
	 *
	 * @return array<string, mixed>
	 */
	private function defaults(): array {
		/**
		 * Filters the default plugin settings.
		 *
		 * @param array<string, mixed> $defaults Default settings.
		 */
		return (array) apply_filters(
			'kmd_docs_pro/settings/defaults',
			array(
				'delete_data_on_uninstall' => false,
			)
		);
	}

	/**
	 * Sanitize the settings blob against the known schema keys.
	 *
	 * Unknown keys are dropped, so a tampered payload cannot inject arbitrary
	 * option data. The schema grows in M6 via the schema filter.
	 *
	 * @param mixed $value Raw submitted value.
	 * @return array<string, mixed>
	 */
	public function sanitize( mixed $value ): array {
		$value     = is_array( $value ) ? $value : array();
		$sanitizer = $this->sanitizer;
		$clean     = array();

		/**
		 * Filters the settings schema (key => type) used for sanitization.
		 *
		 * @param array<string, string> $schema Map of setting key to scalar type.
		 */
		$schema = (array) apply_filters(
			'kmd_docs_pro/settings/schema',
			array(
				'delete_data_on_uninstall' => 'bool',
			)
		);

		foreach ( $schema as $key => $type ) {
			if ( ! array_key_exists( $key, $value ) || ! $sanitizer instanceof Sanitizer ) {
				continue;
			}

			$clean[ $key ] = match ( $type ) {
				'int'   => $sanitizer->int( $value[ $key ] ),
				'text'  => $sanitizer->text( $value[ $key ] ),
				'url'   => $sanitizer->url( $value[ $key ] ),
				'color' => $sanitizer->hex_color( $value[ $key ] ),
				default => $sanitizer->bool( $value[ $key ] ),
			};
		}

		return $clean;
	}
}
