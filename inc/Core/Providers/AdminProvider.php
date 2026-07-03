<?php
/**
 * Admin provider.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core\Providers;

use KMD\DocsPro\Admin\AdminMenu;
use KMD\DocsPro\Admin\DashboardPage;
use KMD\DocsPro\Admin\HealthPage;
use KMD\DocsPro\Admin\LinkAuditPage;
use KMD\DocsPro\Admin\NavigationBuilderPage;
use KMD\DocsPro\Admin\RedirectManagerPage;
use KMD\DocsPro\Admin\Screens;
use KMD\DocsPro\Admin\SettingsPage;
use KMD\DocsPro\Admin\ToolsPage;
use KMD\DocsPro\Admin\VersionsPage;
use KMD\DocsPro\Core\Config;
use KMD\DocsPro\Core\Container;
use KMD\DocsPro\Core\ErrorHandler;
use KMD\DocsPro\Services\AssetService;

/**
 * Owns the M6 admin experience: the "KMD Docs Pro" top-level menu
 * (Dashboard/Settings/Tools/System Health, {@see AdminMenu}) and the admin
 * asset enqueue *policy* — on `admin_enqueue_scripts` it enqueues the admin
 * bundle only on this plugin's own screens (PERFORMANCE_GUIDE.md), via the
 * filterable `kmd_docs_pro/admin/screens` allowlist, plus `wp_enqueue_media()`
 * for the Settings page's logo/favicon media picker.
 */
final class AdminProvider extends AbstractServiceProvider {

	private const SETTINGS_SUFFIX = 'kmd-docs-pro-dashboard_page_' . Screens::SETTINGS;

	/**
	 * {@inheritDoc}
	 */
	public function register( Container $container ): void {
		$container->singleton( DashboardPage::class );
		$container->singleton( SettingsPage::class );
		$container->singleton( ToolsPage::class );
		$container->singleton( HealthPage::class );
		$container->singleton( VersionsPage::class );
		$container->singleton( NavigationBuilderPage::class );
		$container->singleton( RedirectManagerPage::class );
		$container->singleton( LinkAuditPage::class );
		$container->singleton( AdminMenu::class );
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot( Container $container ): void {
		if ( ! is_admin() ) {
			return;
		}

		$container->get( AdminMenu::class )->register_hooks();
		$container->get( SettingsPage::class )->register_hooks();
		$container->get( ToolsPage::class )->register_hooks();
		$container->get( HealthPage::class )->register_hooks();
		$container->get( VersionsPage::class )->register_hooks();
		$container->get( NavigationBuilderPage::class )->register_hooks();
		$container->get( RedirectManagerPage::class )->register_hooks();
		$container->get( LinkAuditPage::class )->register_hooks();

		add_filter( 'kmd_docs_pro/admin/screens', array( self::class, 'add_plugin_screens' ) );

		add_action(
			'admin_enqueue_scripts',
			static function ( string $hook_suffix ) use ( $container ): void {
				$container->get( ErrorHandler::class )->guard(
					static function () use ( $container, $hook_suffix ): void {
						if ( ! self::is_plugin_screen( $hook_suffix ) ) {
							return;
						}

						if ( self::SETTINGS_SUFFIX === $hook_suffix ) {
							wp_enqueue_media();
						}

						$assets = $container->get( AssetService::class );
						$config = $container->get( Config::class );

						$assets->enqueue_entry(
							'kmd-docs-pro-admin',
							(string) $config->get( 'app.assets.entries.admin', '' )
						);
						$assets->enqueue_style(
							'kmd-docs-pro-admin-style',
							(string) $config->get( 'app.assets.entries.admin_style', '' )
						);

						wp_localize_script(
							'kmd-docs-pro-admin',
							'kmdDocsProAdmin',
							array( 'i18n' => self::admin_i18n_strings() )
						);
					}
				);
			}
		);
	}

	/**
	 * Add this plugin's own screen hook suffixes to the enqueue allowlist.
	 *
	 * WordPress's own `add_menu_page()`/`add_submenu_page()` hook-suffix
	 * convention: the top-level page (whose slug doubles as the first
	 * submenu's slug) gets `toplevel_page_{slug}`; every other submenu gets
	 * `{parent_slug}_page_{submenu_slug}`.
	 *
	 * @param list<string> $screens Existing allowlisted hook suffixes.
	 * @return list<string>
	 */
	public static function add_plugin_screens( array $screens ): array {
		return array_merge(
			$screens,
			array(
				'toplevel_page_' . Screens::DASHBOARD,
				self::SETTINGS_SUFFIX,
				'kmd-docs-pro-dashboard_page_' . Screens::TOOLS,
				'kmd-docs-pro-dashboard_page_' . Screens::HEALTH,
				'kmd-docs-pro-dashboard_page_' . Screens::VERSIONS,
				'kmd-docs-pro-dashboard_page_' . Screens::NAVIGATION,
				'kmd-docs-pro-dashboard_page_' . Screens::REDIRECTS,
				'kmd-docs-pro-dashboard_page_' . Screens::LINK_AUDIT,
			)
		);
	}

	/**
	 * Whether the given admin screen belongs to this plugin.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 */
	private static function is_plugin_screen( string $hook_suffix ): bool {
		/**
		 * Filters the admin screen hook suffixes that load plugin admin assets.
		 *
		 * @param list<string> $screens Hook suffixes.
		 */
		$screens = (array) apply_filters( 'kmd_docs_pro/admin/screens', array() );

		return in_array( $hook_suffix, $screens, true );
	}

	/**
	 * Every user-facing string the admin TS bundle needs (M10) — read back
	 * via `dom.ts`'s `ta()` helper, the admin-bundle counterpart of
	 * {@see \KMD\DocsPro\Core\Providers\FrontendProvider::frontend_i18n_strings()}.
	 *
	 * @return array<string, string>
	 */
	private static function admin_i18n_strings(): array {
		return array(
			'documentToAdd'     => __( 'Document to add', 'kmd-docs-pro' ),
			'addDocument'       => __( 'Add Document', 'kmd-docs-pro' ),
			'categoryToAdd'     => __( 'Category to add', 'kmd-docs-pro' ),
			'addCategory'       => __( 'Add Category', 'kmd-docs-pro' ),
			'addExternalLink'   => __( 'Add External Link', 'kmd-docs-pro' ),
			'newLink'           => __( 'New Link', 'kmd-docs-pro' ),
			'addSectionHeading' => __( 'Add Section Heading', 'kmd-docs-pro' ),
			'newSection'        => __( 'New Section', 'kmd-docs-pro' ),
			'saveNavigation'    => __( 'Save Navigation', 'kmd-docs-pro' ),
			'hidden'            => __( 'Hidden', 'kmd-docs-pro' ),
			'untitledItem'      => __( 'Untitled item', 'kmd-docs-pro' ),
			/* translators: %s: the navigation item's own label. */
			'moveUp'            => __( 'Move "%s" up', 'kmd-docs-pro' ),
			/* translators: %s: the navigation item's own label. */
			'moveDown'          => __( 'Move "%s" down', 'kmd-docs-pro' ),
			/* translators: %s: the navigation item's own label. */
			'outdent'           => __( 'Move "%s" out one level', 'kmd-docs-pro' ),
			/* translators: %s: the navigation item's own label. */
			'indent'            => __( 'Nest "%s" under the previous item', 'kmd-docs-pro' ),
			/* translators: %s: the navigation item's own label. */
			'removeItem'        => __( 'Remove "%s"', 'kmd-docs-pro' ),
			'selectAnImage'     => __( 'Select an image', 'kmd-docs-pro' ),
			'useThisImage'      => __( 'Use this image', 'kmd-docs-pro' ),
		);
	}
}
