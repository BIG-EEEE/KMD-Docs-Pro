<?php
/**
 * Admin menu registration.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Admin;

use KMD\DocsPro\Core\Contracts\Bootable;
use KMD\DocsPro\Security\Capabilities;

/**
 * Registers the top-level "KMD Docs Pro" admin menu (Dashboard, Settings,
 * Tools, System Health) — the M6 SaaS-style admin experience, entirely
 * separate from the existing `edit.php?post_type=kmd_doc` Documents menu
 * (M2, unchanged) and its Demo Content (M4) / Convert Shortcodes (M5)
 * submenus.
 */
final class AdminMenu implements Bootable {

	private const CAPABILITY = Capabilities::MANAGE_SETTINGS;

	private DashboardPage $dashboard;

	private SettingsPage $settings;

	private ToolsPage $tools;

	private HealthPage $health;

	private VersionsPage $versions;

	private NavigationBuilderPage $navigation;

	private RedirectManagerPage $redirects;

	private LinkAuditPage $link_audit;

	public function __construct(
		DashboardPage $dashboard,
		SettingsPage $settings,
		ToolsPage $tools,
		HealthPage $health,
		VersionsPage $versions,
		NavigationBuilderPage $navigation,
		RedirectManagerPage $redirects,
		LinkAuditPage $link_audit
	) {
		$this->dashboard  = $dashboard;
		$this->settings   = $settings;
		$this->tools      = $tools;
		$this->health     = $health;
		$this->versions   = $versions;
		$this->navigation = $navigation;
		$this->redirects  = $redirects;
		$this->link_audit = $link_audit;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
	}

	/**
	 * @internal `admin_menu` callback.
	 */
	public function register_menu(): void {
		add_menu_page(
			__( 'KMD Docs Pro', 'kmd-docs-pro' ),
			__( 'KMD Docs Pro', 'kmd-docs-pro' ),
			self::CAPABILITY,
			Screens::DASHBOARD,
			array( $this->dashboard, 'render' ),
			'dashicons-book-alt',
			25
		);

		add_submenu_page(
			Screens::DASHBOARD,
			__( 'Dashboard', 'kmd-docs-pro' ),
			__( 'Dashboard', 'kmd-docs-pro' ),
			self::CAPABILITY,
			Screens::DASHBOARD,
			array( $this->dashboard, 'render' )
		);

		add_submenu_page(
			Screens::DASHBOARD,
			__( 'Settings', 'kmd-docs-pro' ),
			__( 'Settings', 'kmd-docs-pro' ),
			self::CAPABILITY,
			Screens::SETTINGS,
			array( $this->settings, 'render' )
		);

		add_submenu_page(
			Screens::DASHBOARD,
			__( 'Tools', 'kmd-docs-pro' ),
			__( 'Tools', 'kmd-docs-pro' ),
			self::CAPABILITY,
			Screens::TOOLS,
			array( $this->tools, 'render' )
		);

		add_submenu_page(
			Screens::DASHBOARD,
			__( 'System Health', 'kmd-docs-pro' ),
			__( 'System Health', 'kmd-docs-pro' ),
			self::CAPABILITY,
			Screens::HEALTH,
			array( $this->health, 'render' )
		);

		add_submenu_page(
			Screens::DASHBOARD,
			__( 'Versions', 'kmd-docs-pro' ),
			__( 'Versions', 'kmd-docs-pro' ),
			self::CAPABILITY,
			Screens::VERSIONS,
			array( $this->versions, 'render' )
		);

		add_submenu_page(
			Screens::DASHBOARD,
			__( 'Navigation', 'kmd-docs-pro' ),
			__( 'Navigation', 'kmd-docs-pro' ),
			self::CAPABILITY,
			Screens::NAVIGATION,
			array( $this->navigation, 'render' )
		);

		add_submenu_page(
			Screens::DASHBOARD,
			__( 'Redirects', 'kmd-docs-pro' ),
			__( 'Redirects', 'kmd-docs-pro' ),
			self::CAPABILITY,
			Screens::REDIRECTS,
			array( $this->redirects, 'render' )
		);

		add_submenu_page(
			Screens::DASHBOARD,
			__( 'Link Audit', 'kmd-docs-pro' ),
			__( 'Link Audit', 'kmd-docs-pro' ),
			self::CAPABILITY,
			Screens::LINK_AUDIT,
			array( $this->link_audit, 'render' )
		);
	}
}
