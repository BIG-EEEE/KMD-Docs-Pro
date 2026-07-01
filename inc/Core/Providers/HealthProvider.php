<?php
/**
 * Health provider.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core\Providers;

use KMD\DocsPro\Core\Container;
use KMD\DocsPro\Core\Requirements;
use KMD\DocsPro\Database\Migrator;
use KMD\DocsPro\Services\AssetService;
use KMD\DocsPro\Services\Health;
use KMD\DocsPro\Support\Paths;

/**
 * Registers the plugin's foundational self-diagnostics into the {@see Health}
 * registry and surfaces a summary in the WordPress Site Health "Info" screen.
 *
 * The checks are deliberately concrete and useful from day one: environment
 * requirements, presence of the compiled asset manifest, writability of the log
 * directory, and whether the database schema is up to date.
 */
final class HealthProvider extends AbstractServiceProvider {

	/**
	 * {@inheritDoc}
	 */
	public function boot( Container $container ): void {
		$health = $container->get( Health::class );

		$health->add_check(
			'requirements',
			static function () use ( $container ): array {
				$requirements = $container->get( Requirements::class );
				$failures     = $requirements->failures();

				return array(
					'status'      => array() === $failures ? Health::GOOD : Health::CRITICAL,
					'label'       => 'Environment requirements',
					'description' => array() === $failures ? 'All requirements met.' : implode( ' ', $failures ),
				);
			}
		);

		$health->add_check(
			'asset_manifest',
			static function () use ( $container ): array {
				$present = $container->get( AssetService::class )->has_manifest();

				return array(
					'status'      => $present ? Health::GOOD : Health::RECOMMENDED,
					'label'       => 'Compiled assets',
					'description' => $present ? 'Asset manifest found.' : 'Run the asset build (npm run build) to compile assets.',
				);
			}
		);

		$health->add_check(
			'log_directory',
			static function () use ( $container ): array {
				$dir      = $container->get( Paths::class )->logs();
				$writable = is_dir( $dir ) && wp_is_writable( $dir );

				return array(
					'status'      => $writable ? Health::GOOD : Health::RECOMMENDED,
					'label'       => 'Log directory',
					'description' => $writable ? 'Log directory is writable.' : 'Log directory is not writable; logs fall back to the PHP error log.',
				);
			}
		);

		$health->add_check(
			'schema',
			static function () use ( $container ): array {
				$migrator = $container->get( Migrator::class );
				$pending  = $migrator->needs_migration();

				return array(
					'status'      => $pending ? Health::RECOMMENDED : Health::GOOD,
					'label'       => 'Database schema',
					'description' => $pending
						? sprintf( 'Schema update pending (at %d, expected %d).', $migrator->current_version(), $migrator->target_version() )
						: 'Database schema is up to date.',
				);
			}
		);

		add_filter(
			'debug_information',
			static function ( array $info ) use ( $health ): array {
				$fields = array();

				foreach ( $health->run() as $id => $result ) {
					$fields[ $id ] = array(
						'label' => $result['label'],
						'value' => sprintf( '%s — %s', strtoupper( $result['status'] ), $result['description'] ),
					);
				}

				$info['kmd-docs-pro'] = array(
					'label'  => 'KMD Docs Pro',
					'fields' => array_merge(
						array(
							'version' => array(
								'label' => 'Version',
								'value' => KMD_DOCS_PRO_VERSION,
							),
						),
						$fields
					),
				);

				return $info;
			}
		);
	}
}
