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
use KMD\DocsPro\Database\Schema;
use KMD\DocsPro\Services\AssetService;
use KMD\DocsPro\Services\Health;
use KMD\DocsPro\Services\SearchService;
use KMD\DocsPro\Support\Paths;
use wpdb;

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

		$health->add_check(
			'database_tables',
			static function () use ( $container ): array {
				$wpdb    = $container->get( wpdb::class );
				$missing = array();

				foreach (
					array(
						Schema::versions_table( $wpdb->prefix ),
						Schema::search_index_table( $wpdb->prefix ),
					) as $table
				) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off SHOW TABLES probe, not a repeated/cacheable data query.
					$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );

					if ( $found !== $table ) {
						$missing[] = $table;
					}
				}

				return array(
					'status'      => array() === $missing ? Health::GOOD : Health::CRITICAL,
					'label'       => 'Database tables',
					'description' => array() === $missing
						? 'Both custom tables exist.'
						: 'Missing table(s): ' . implode( ', ', $missing ) . '. Deactivating and reactivating the plugin re-runs migrations.',
				);
			}
		);

		$health->add_check(
			'search_index',
			static function () use ( $container ): array {
				$status = $container->get( SearchService::class )->status();

				return array(
					'status'      => $status['up_to_date'] ? Health::GOOD : Health::RECOMMENDED,
					'label'       => 'Search index',
					'description' => sprintf(
						'%d of %d documents indexed (%d indexed terms).',
						$status['indexed_documents'],
						$status['total_documents'],
						$status['indexed_rows']
					),
				);
			}
		);

		$health->add_check(
			'permalinks',
			static function (): array {
				$structure = (string) get_option( 'permalink_structure', '' );

				return array(
					'status'      => '' !== $structure ? Health::GOOD : Health::RECOMMENDED,
					'label'       => 'Pretty permalinks',
					'description' => '' !== $structure
						? 'A custom permalink structure is active.'
						: 'Plain permalinks are active; documentation URLs will use ?post_type=kmd_doc query strings instead of clean paths.',
				);
			}
		);

		$health->add_check(
			'uploads_writable',
			static function (): array {
				$uploads  = wp_upload_dir();
				$writable = empty( $uploads['error'] ) && wp_is_writable( (string) $uploads['basedir'] );

				return array(
					'status'      => $writable ? Health::GOOD : Health::RECOMMENDED,
					'label'       => 'Uploads directory',
					'description' => $writable
						? 'The uploads directory is writable.'
						: 'The uploads directory is not writable; logo/favicon/media uploads may fail.',
				);
			}
		);

		$health->add_check(
			'scheduled_events',
			static function (): array {
				if ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ) {
					return array(
						'status'      => Health::RECOMMENDED,
						'label'       => 'Scheduled events (WP-Cron)',
						'description' => 'WP-Cron is disabled; confirm a real system cron job is calling wp-cron.php instead.',
					);
				}

				return array(
					'status'      => Health::GOOD,
					'label'       => 'Scheduled events (WP-Cron)',
					'description' => 'WP-Cron is enabled.',
				);
			}
		);

		$health->add_check(
			'rest_api',
			static function (): array {
				$response = wp_remote_get(
					rest_url( 'kmd-docs-pro/v1/documents' ),
					array(
						'timeout'   => 3,
						'sslverify' => false,
					)
				);

				if ( is_wp_error( $response ) ) {
					return array(
						'status'      => Health::RECOMMENDED,
						'label'       => 'REST API',
						'description' => 'The REST API could not be reached via a loopback request: ' . $response->get_error_message(),
					);
				}

				$code = wp_remote_retrieve_response_code( $response );

				return array(
					'status'      => $code < 500 ? Health::GOOD : Health::RECOMMENDED,
					'label'       => 'REST API',
					'description' => sprintf( 'kmd-docs-pro/v1/documents responded with HTTP %d.', $code ),
				);
			}
		);

		$health->add_check(
			'mysql_version',
			static function () use ( $container ): array {
				$wpdb    = $container->get( wpdb::class );
				$version = $wpdb->db_version();

				return array(
					'status'      => version_compare( $version, '5.6', '>=' ) ? Health::GOOD : Health::RECOMMENDED,
					'label'       => 'MySQL version',
					'description' => version_compare( $version, '5.6', '>=' )
						? sprintf( 'Running MySQL/MariaDB %s.', $version )
						: sprintf( 'Running MySQL/MariaDB %s; 5.6 or higher is recommended.', $version ),
				);
			}
		);

		$health->add_check(
			'max_upload_size',
			static function (): array {
				$bytes = wp_max_upload_size();
				$mb    = $bytes / ( 1024 * 1024 );

				return array(
					'status'      => $mb >= 8 ? Health::GOOD : Health::RECOMMENDED,
					'label'       => 'Maximum upload size',
					'description' => $mb >= 8
						? sprintf( '%s is available for uploads.', size_format( $bytes ) )
						: sprintf( 'Only %s is available for uploads; 8 MB or higher is recommended for logos, favicons, and documentation media.', size_format( $bytes ) ),
				);
			}
		);

		$health->add_check(
			'php_extensions',
			static function (): array {
				$recommended = array( 'mbstring', 'json', 'dom', 'curl', 'gd' );
				$missing     = array_values( array_filter( $recommended, static fn ( string $extension ): bool => ! extension_loaded( $extension ) ) );

				return array(
					'status'      => array() === $missing ? Health::GOOD : Health::RECOMMENDED,
					'label'       => 'PHP extensions',
					'description' => array() === $missing
						? sprintf( 'All recommended PHP extensions are loaded (%s).', implode( ', ', $recommended ) )
						: 'Missing recommended PHP extension(s): ' . implode( ', ', $missing ) . '.',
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
