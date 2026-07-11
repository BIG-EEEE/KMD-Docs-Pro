<?php
/**
 * Admin menu registration.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Admin;

use KMD\DocsPro\Admin\Onboarding\SetupWizardPage;
use KMD\DocsPro\Admin\Onboarding\WelcomePage;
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

	private HeaderBuilderPage $header;

	private RedirectManagerPage $redirects;

	private LinkAuditPage $link_audit;

	private WelcomePage $welcome;

	private SetupWizardPage $setup_wizard;

	/**
	 * Screen slug ({@see Screens}) => the real hook suffix WordPress assigned
	 * that page, captured from `add_menu_page()`/`add_submenu_page()`'s own
	 * return value rather than reconstructed by guessing at WordPress's
	 * internal `sanitize_title()` computation — that computation depends on
	 * the *menu title* string at registration time, not a value this class
	 * controls directly, so hand-deriving it is one accidental copy edit away
	 * from silently going stale (see `Core\Providers\AdminProvider`, the
	 * consumer of this map).
	 *
	 * @var array<string, string>
	 */
	private array $hook_suffixes = array();

	public function __construct(
		DashboardPage $dashboard,
		SettingsPage $settings,
		ToolsPage $tools,
		HealthPage $health,
		VersionsPage $versions,
		NavigationBuilderPage $navigation,
		HeaderBuilderPage $header,
		RedirectManagerPage $redirects,
		LinkAuditPage $link_audit,
		WelcomePage $welcome,
		SetupWizardPage $setup_wizard
	) {
		$this->dashboard    = $dashboard;
		$this->settings     = $settings;
		$this->tools        = $tools;
		$this->health       = $health;
		$this->versions     = $versions;
		$this->navigation   = $navigation;
		$this->header       = $header;
		$this->redirects    = $redirects;
		$this->link_audit   = $link_audit;
		$this->welcome      = $welcome;
		$this->setup_wizard = $setup_wizard;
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
		$this->add_page(
			Screens::DASHBOARD,
			add_menu_page(
				__( 'KMD Docs Pro', 'kmd-docs-pro' ),
				__( 'KMD Docs Pro', 'kmd-docs-pro' ),
				self::CAPABILITY,
				Screens::DASHBOARD,
				array( $this->dashboard, 'render' ),
				'dashicons-book-alt',
				25
			)
		);

		$this->add_page(
			Screens::DASHBOARD,
			add_submenu_page(
				Screens::DASHBOARD,
				__( 'Dashboard', 'kmd-docs-pro' ),
				__( 'Dashboard', 'kmd-docs-pro' ),
				self::CAPABILITY,
				Screens::DASHBOARD,
				array( $this->dashboard, 'render' )
			)
		);

		$this->add_page(
			Screens::SETTINGS,
			add_submenu_page(
				Screens::DASHBOARD,
				__( 'Settings', 'kmd-docs-pro' ),
				__( 'Settings', 'kmd-docs-pro' ),
				self::CAPABILITY,
				Screens::SETTINGS,
				array( $this->settings, 'render' )
			)
		);

		$this->add_page(
			Screens::TOOLS,
			add_submenu_page(
				Screens::DASHBOARD,
				__( 'Tools', 'kmd-docs-pro' ),
				__( 'Tools', 'kmd-docs-pro' ),
				self::CAPABILITY,
				Screens::TOOLS,
				array( $this->tools, 'render' )
			)
		);

		$this->add_page(
			Screens::HEALTH,
			add_submenu_page(
				Screens::DASHBOARD,
				__( 'System Health', 'kmd-docs-pro' ),
				__( 'System Health', 'kmd-docs-pro' ),
				self::CAPABILITY,
				Screens::HEALTH,
				array( $this->health, 'render' )
			)
		);

		$this->add_page(
			Screens::VERSIONS,
			add_submenu_page(
				Screens::DASHBOARD,
				__( 'Versions', 'kmd-docs-pro' ),
				__( 'Versions', 'kmd-docs-pro' ),
				self::CAPABILITY,
				Screens::VERSIONS,
				array( $this->versions, 'render' )
			)
		);

		$this->add_page(
			Screens::NAVIGATION,
			add_submenu_page(
				Screens::DASHBOARD,
				__( 'Navigation', 'kmd-docs-pro' ),
				__( 'Navigation', 'kmd-docs-pro' ),
				self::CAPABILITY,
				Screens::NAVIGATION,
				array( $this->navigation, 'render' )
			)
		);

		$this->add_page(
			Screens::HEADER,
			add_submenu_page(
				Screens::DASHBOARD,
				__( 'Header', 'kmd-docs-pro' ),
				__( 'Header', 'kmd-docs-pro' ),
				self::CAPABILITY,
				Screens::HEADER,
				array( $this->header, 'render' )
			)
		);

		$this->add_page(
			Screens::REDIRECTS,
			add_submenu_page(
				Screens::DASHBOARD,
				__( 'Redirects', 'kmd-docs-pro' ),
				__( 'Redirects', 'kmd-docs-pro' ),
				self::CAPABILITY,
				Screens::REDIRECTS,
				array( $this->redirects, 'render' )
			)
		);

		$this->add_page(
			Screens::LINK_AUDIT,
			add_submenu_page(
				Screens::DASHBOARD,
				__( 'Link Audit', 'kmd-docs-pro' ),
				__( 'Link Audit', 'kmd-docs-pro' ),
				self::CAPABILITY,
				Screens::LINK_AUDIT,
				array( $this->link_audit, 'render' )
			)
		);

		// Welcome and the Setup Wizard are reachable by URL only (a `null`
		// parent slug is WordPress's own convention for "register the page,
		// but don't add a permanent menu item for it") — the first-run
		// redirect and the Settings page's "Run Setup Wizard Again" link are
		// the only ways an admin ever navigates here, per the M12 brief.
		$welcome_title = __( 'Welcome to KMD Docs Pro', 'kmd-docs-pro' );
		$welcome_hook  = add_submenu_page(
			null, // @phpstan-ignore-line argument.type (php-stubs/wordpress-stubs declares $parent_slug as non-nullable string, but WordPress core's own add_submenu_page() genuinely accepts null at runtime — the documented way to register a page with no permanent menu item — a stub precision gap, not a real bug).
			$welcome_title,
			'',
			self::CAPABILITY,
			Screens::WELCOME,
			array( $this->welcome, 'render' )
		);
		$this->add_page( Screens::WELCOME, $welcome_hook );
		$this->set_hidden_page_title( $welcome_hook, $welcome_title );

		$wizard_title = __( 'KMD Docs Pro Setup', 'kmd-docs-pro' );
		$wizard_hook  = add_submenu_page(
			null, // @phpstan-ignore-line argument.type (same stub precision gap as the Welcome page registration above).
			$wizard_title,
			'',
			self::CAPABILITY,
			Screens::SETUP_WIZARD,
			array( $this->setup_wizard, 'render' )
		);
		$this->add_page( Screens::SETUP_WIZARD, $wizard_hook );
		$this->set_hidden_page_title( $wizard_hook, $wizard_title );
	}

	/**
	 * WordPress core cannot resolve a page title for a hidden submenu page
	 * (registered above with a `null` parent slug): `get_admin_page_title()`
	 * (`wp-admin/includes/plugin.php`) resolves a hidden page's `null` parent
	 * to `''`, takes its top-level-menu search branch, finds no match, and
	 * falls through to the uninitialized global `$title` (`null`) —
	 * `wp-admin/admin-header.php` then passes that straight to
	 * `strip_tags()`, which is deprecated for a `null` argument in PHP 8.1+.
	 * `load-{$hook_suffix}` fires before `admin-header.php`, and
	 * `get_admin_page_title()` short-circuits on a non-empty
	 * `$GLOBALS['title']`, so setting it here sidesteps the broken branch
	 * entirely rather than suppressing the resulting deprecation notice.
	 *
	 * @param string|false $hook_suffix Return value of `add_submenu_page()`.
	 */
	private function set_hidden_page_title( $hook_suffix, string $title ): void {
		if ( ! is_string( $hook_suffix ) ) {
			return;
		}

		add_action(
			'load-' . $hook_suffix,
			static function () use ( $title ): void {
				$GLOBALS['title'] = $title; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- The documented WP-core mechanism for supplying a hidden page's title before admin-header.php renders it; see this method's docblock for why get_admin_page_title() can't resolve one itself.
			}
		);
	}

	/**
	 * Record the real hook suffix WordPress assigned a page, keyed by our own
	 * screen slug. `add_menu_page()`/`add_submenu_page()` return `false` only
	 * when the current user lacks the given capability — never happens here
	 * in practice since `register_menu()` itself runs on `admin_menu`, which
	 * WordPress only fires for users who can see wp-admin at all, but the
	 * capability is re-checked per-page regardless, so the guard is real.
	 *
	 * @param string|false $hook_suffix Return value of `add_(sub)menu_page()`.
	 */
	private function add_page( string $screen_slug, $hook_suffix ): void {
		if ( is_string( $hook_suffix ) ) {
			$this->hook_suffixes[ $screen_slug ] = $hook_suffix;
		}
	}

	/**
	 * The real WordPress hook suffix for one of this plugin's screens, or
	 * `null` if `register_menu()` hasn't run yet (e.g. called before
	 * `admin_menu`) or the current user couldn't see that page.
	 */
	public function hook_suffix( string $screen_slug ): ?string {
		return $this->hook_suffixes[ $screen_slug ] ?? null;
	}

	/**
	 * Every real hook suffix captured so far.
	 *
	 * @return list<string>
	 */
	public function hook_suffixes(): array {
		return array_values( $this->hook_suffixes );
	}
}
