<?php
/**
 * Settings provider.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core\Providers;

use KMD\DocsPro\Admin\ImportExportTool;
use KMD\DocsPro\Admin\Settings\SettingsRegistry;
use KMD\DocsPro\Admin\Settings\Sections\AdvancedSection;
use KMD\DocsPro\Admin\Settings\Sections\AppearanceSection;
use KMD\DocsPro\Admin\Settings\Sections\BrandingSection;
use KMD\DocsPro\Admin\Settings\Sections\DeveloperSection;
use KMD\DocsPro\Admin\Settings\Sections\EditorSection;
use KMD\DocsPro\Admin\Settings\Sections\GeneralSection;
use KMD\DocsPro\Admin\Settings\Sections\ImportExportSection;
use KMD\DocsPro\Admin\Settings\Sections\MediaSection;
use KMD\DocsPro\Admin\Settings\Sections\NavigationSection;
use KMD\DocsPro\Admin\Settings\Sections\PerformanceSection;
use KMD\DocsPro\Admin\Settings\Sections\ReaderSection;
use KMD\DocsPro\Admin\Settings\Sections\SearchSection;
use KMD\DocsPro\Core\Container;
use KMD\DocsPro\Services\Options;
use KMD\DocsPro\Services\SettingsService;

/**
 * The full Settings Engine (ROADMAP.md M6, ARCHITECTURE.md §7): binds every
 * {@see \KMD\DocsPro\Admin\Settings\Contracts\SettingsSection} into a
 * {@see SettingsRegistry}, binds {@see SettingsService} on top of it, and
 * registers the single `kmd_docs_pro_settings` option with WordPress's
 * Settings API — its `sanitize_callback`/`default` both delegate to
 * `SettingsService`, which derives the full schema/defaults generically
 * from every registered section's declared fields. Section classes are pure
 * field declarations; this provider is the only place that turns them into
 * WordPress registration.
 */
final class SettingsProvider extends AbstractServiceProvider {

	private const OPTION = 'kmd_docs_pro_settings';

	/**
	 * Every built-in settings section, tab order.
	 *
	 * @var list<class-string<\KMD\DocsPro\Admin\Settings\Contracts\SettingsSection>>
	 */
	private const SECTIONS = array(
		GeneralSection::class,
		AppearanceSection::class,
		BrandingSection::class,
		ReaderSection::class,
		SearchSection::class,
		EditorSection::class,
		MediaSection::class,
		NavigationSection::class,
		PerformanceSection::class,
		AdvancedSection::class,
		DeveloperSection::class,
		ImportExportSection::class,
	);

	/**
	 * {@inheritDoc}
	 */
	public function register( Container $container ): void {
		foreach ( self::SECTIONS as $section_class ) {
			$container->singleton( $section_class );
		}

		$container->singleton( ImportExportTool::class );

		$container->singleton(
			SettingsRegistry::class,
			static function ( Container $c ): SettingsRegistry {
				$registry = new SettingsRegistry();

				foreach ( self::SECTIONS as $section_class ) {
					$registry->add( $c->get( $section_class ) );
				}

				/**
				 * Filters the settings registry after every built-in section has
				 * been added, so an integration can register its own
				 * {@see \KMD\DocsPro\Admin\Settings\Contracts\SettingsSection}
				 * instances without touching this provider.
				 *
				 * @param SettingsRegistry $registry The settings registry.
				 */
				return apply_filters( 'kmd_docs_pro/settings/register', $registry );
			}
		);

		$container->singleton( SettingsService::class );
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot( Container $container ): void {
		$settings = $container->get( SettingsService::class );
		$options  = $container->get( Options::class );

		if ( is_admin() ) {
			$container->get( ImportExportTool::class )->register_hooks();
		}

		// Both the fresh-install seed and register_setting()'s `default` call
		// SettingsService::defaults(), which walks every section's fields()
		// — each a __('...', 'kmd-docs-pro') call. Deferred to `init` (rather
		// than run here, at `plugins_loaded` priority 5) so that first
		// translation-function call never happens before WordPress considers
		// it safe to, which otherwise trips a `_load_textdomain_just_in_time()`
		// "too early" notice on every fresh install (WP 6.7+).
		add_action(
			'init',
			static function () use ( $settings, $options ): void {
				if ( ! $options->has( 'settings' ) ) {
					$options->add( 'settings', $settings->defaults(), true );
				}

				register_setting(
					'kmd_docs_pro',
					self::OPTION,
					array(
						'type'              => 'object',
						'default'           => $settings->defaults(),
						'sanitize_callback' => static fn ( mixed $value ): array => $settings->sanitize( $value ),
						'show_in_rest'      => false,
					)
				);
			}
		);
	}
}
