<?php
/**
 * Admin screen slugs.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Admin;

/**
 * The single source of truth for the M6 admin experience's page slugs and
 * URLs — referenced by every admin page class, {@see AdminMenu}'s
 * registration, {@see \KMD\DocsPro\Core\Providers\AdminProvider}'s asset
 * screen allowlist, and any section's `custom_html()` cross-links — so a
 * slug never has to be typed as a literal string more than once.
 */
final class Screens {

	public const DASHBOARD = 'kmd-docs-pro-dashboard';

	public const SETTINGS = 'kmd-docs-pro-settings';

	public const TOOLS = 'kmd-docs-pro-tools';

	public const HEALTH = 'kmd-docs-pro-health';

	public const VERSIONS = 'kmd-docs-pro-versions';

	public const NAVIGATION = 'kmd-docs-pro-navigation';

	public const HEADER = 'kmd-docs-pro-header';

	public const REDIRECTS = 'kmd-docs-pro-redirects';

	public const LINK_AUDIT = 'kmd-docs-pro-link-audit';

	public const WELCOME = 'kmd-docs-pro-welcome';

	public const SETUP_WIZARD = 'kmd-docs-pro-setup-wizard';

	/**
	 * Build an admin URL for one of this plugin's top-level pages.
	 *
	 * @param string               $page_slug One of this class's constants.
	 * @param array<string, mixed> $args      Extra query args.
	 */
	public static function url( string $page_slug, array $args = array() ): string {
		return add_query_arg( array_merge( array( 'page' => $page_slug ), $args ), admin_url( 'admin.php' ) );
	}
}
