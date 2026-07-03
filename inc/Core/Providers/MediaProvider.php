<?php
/**
 * Media provider.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core\Providers;

use KMD\DocsPro\Core\Container;
use KMD\DocsPro\Services\Media\AssetManager;
use KMD\DocsPro\Services\Media\DownloadService;
use KMD\DocsPro\Services\Media\GalleryService;
use KMD\DocsPro\Services\Media\ImageService;
use KMD\DocsPro\Services\Media\LightboxService;
use KMD\DocsPro\Services\Media\MediaService;
use KMD\DocsPro\Services\Media\VideoService;
use KMD\DocsPro\Services\SettingsService;

/**
 * The Media Framework (ROADMAP.md M7): binds every `Services\Media\*`
 * service and enforces upload-time security — real MIME/extension
 * cross-validation on every upload, and SVG uploads rejected by default
 * (opt-in via the Media settings' `svg_upload_enabled` field, and even then
 * only accepted after {@see AssetManager::validate_svg()} passes).
 *
 * Rendering stays where it already lives (`Services\ShortcodeService` +
 * `templates/partials/components/*.php`) — this provider is data/validation
 * only, so it can never become a second, parallel rendering path.
 */
final class MediaProvider extends AbstractServiceProvider {

	/**
	 * {@inheritDoc}
	 */
	public function register( Container $container ): void {
		$container->singleton( MediaService::class );
		$container->singleton( ImageService::class );
		$container->singleton( GalleryService::class );
		$container->singleton( VideoService::class );
		$container->singleton( DownloadService::class );
		$container->singleton( AssetManager::class );
		$container->singleton( LightboxService::class );
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot( Container $container ): void {
		add_filter(
			'upload_mimes',
			static function ( array $mimes ) use ( $container ): array {
				$settings = $container->get( SettingsService::class );

				if ( (bool) $settings->get( 'svg_upload_enabled', false ) ) {
					$mimes['svg'] = 'image/svg+xml';
				} else {
					unset( $mimes['svg'] );
				}

				return $mimes;
			}
		);

		add_filter(
			'wp_handle_upload_prefilter',
			static function ( array $file ) use ( $container ): array {
				return self::validate_upload( $container, $file );
			}
		);
	}

	/**
	 * `wp_handle_upload_prefilter` callback: real MIME/extension
	 * cross-validation on every upload, plus SVG-safety validation when the
	 * uploaded file is an SVG.
	 *
	 * @param array<string, mixed> $file `$_FILES`-shaped upload array.
	 * @return array<string, mixed>
	 */
	private static function validate_upload( Container $container, array $file ): array {
		$tmp_name = (string) ( $file['tmp_name'] ?? '' );
		$name     = (string) ( $file['name'] ?? '' );

		if ( '' === $tmp_name || '' === $name ) {
			return $file;
		}

		$manager     = $container->get( AssetManager::class );
		$mime_result = $manager->validate_mime( $tmp_name, $name );

		if ( is_wp_error( $mime_result ) ) {
			$file['error'] = $mime_result->get_error_message();

			return $file;
		}

		if ( str_ends_with( strtolower( $name ), '.svg' ) ) {
			$svg_result = $manager->validate_svg( $tmp_name );

			if ( is_wp_error( $svg_result ) ) {
				$file['error'] = $svg_result->get_error_message();
			}
		}

		return $file;
	}
}
