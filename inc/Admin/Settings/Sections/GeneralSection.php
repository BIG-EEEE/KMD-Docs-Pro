<?php
/**
 * General settings section.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Admin\Settings\Sections;

use KMD\DocsPro\Admin\Screens;
use KMD\DocsPro\Admin\Settings\AbstractSettingsSection;

/**
 * Uninstall behavior, list pagination, and the admin-bar shortcut.
 *
 * `delete_data_on_uninstall` is the one field carried over unchanged from
 * the M1 settings foundation (`Core\Providers\SettingsProvider`'s original
 * hardcoded schema) — same key, same default, same consumer
 * ({@see \KMD\DocsPro\Core\Lifecycle\Uninstaller}), now declared here
 * instead of inline in the provider.
 */
final class GeneralSection extends AbstractSettingsSection {

	public function slug(): string {
		return 'general';
	}

	public function label(): string {
		return __( 'General', 'kmd-docs-pro' );
	}

	public function icon(): string {
		return 'settings';
	}

	public function description(): string {
		return __( 'Core plugin behavior.', 'kmd-docs-pro' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function fields(): array {
		return array(
			'documentation_title'      => array(
				'type'        => 'text',
				'label'       => __( 'Documentation title', 'kmd-docs-pro' ),
				'description' => __( 'Shown in the sidebar header and browser tab of the reader — e.g. "Developer Docs", "Knowledge Base", "Help Center", "API Docs".', 'kmd-docs-pro' ),
				'default'     => __( 'Documentation', 'kmd-docs-pro' ),
			),
			'documentation_slug'       => array(
				'type'        => 'slug',
				'label'       => __( 'Documentation URL slug', 'kmd-docs-pro' ),
				'description' => __( 'The URL path segment documentation lives under, e.g. "docs" for example.com/docs/getting-started. Changing this updates every documentation URL on the site — existing links elsewhere will need updating.', 'kmd-docs-pro' ),
				'default'     => 'docs',
			),
			'documents_per_page'       => array(
				'type'        => 'int',
				'label'       => __( 'Documents per page', 'kmd-docs-pro' ),
				'description' => __( 'Default page size for document listings that do not specify one explicitly.', 'kmd-docs-pro' ),
				'default'     => 20,
				'min'         => 5,
				'max'         => 100,
			),
			'admin_bar_link'           => array(
				'type'        => 'bool',
				'label'       => __( 'Show a "View Documentation" link in the admin bar', 'kmd-docs-pro' ),
				'description' => __( 'Adds a quick link to the documentation home for logged-in users.', 'kmd-docs-pro' ),
				'default'     => true,
			),
			'delete_data_on_uninstall' => array(
				'type'        => 'bool',
				'label'       => __( 'Delete all data on uninstall', 'kmd-docs-pro' ),
				'description' => __( 'Permanently removes documents, categories, versions, the search index, and all settings when the plugin is deleted. This cannot be undone.', 'kmd-docs-pro' ),
				'default'     => false,
			),
			'github_url'               => array(
				'type'        => 'url',
				'label'       => __( 'GitHub link', 'kmd-docs-pro' ),
				'description' => __( 'Shows a GitHub icon button in the reader top bar linking to this URL. Leave blank to hide it.', 'kmd-docs-pro' ),
				'default'     => '',
			),
			'profile_url'              => array(
				'type'        => 'url',
				'label'       => __( 'Profile link', 'kmd-docs-pro' ),
				'description' => __( 'Shows a profile icon button in the reader top bar linking to this URL (e.g. a WordPress profile edit screen or an external profile page). Leave blank to hide it.', 'kmd-docs-pro' ),
				'default'     => '',
			),
			'support_label'            => array(
				'type'        => 'text',
				'label'       => __( 'Support link text', 'kmd-docs-pro' ),
				'description' => __( 'Wording for the support link shown above the "Powered by" credit in the sidebar footer — e.g. "Contact Support", "Need help?", "Get in touch".', 'kmd-docs-pro' ),
				'default'     => __( 'Contact Support', 'kmd-docs-pro' ),
			),
			'support_url'              => array(
				'type'        => 'url',
				'label'       => __( 'Support link URL', 'kmd-docs-pro' ),
				'description' => __( 'Where the sidebar footer support link points — a mailto: address, a help-desk URL, anything. Leave blank to hide the link entirely.', 'kmd-docs-pro' ),
				'default'     => '',
			),
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function custom_html(): string {
		return sprintf(
			'<p class="kmd-settings-links"><a class="kmd-btn kmd-btn--ghost" href="%1$s">%2$s</a></p>',
			esc_url( Screens::url( Screens::SETUP_WIZARD ) ),
			esc_html__( 'Run Setup Wizard Again', 'kmd-docs-pro' )
		);
	}
}
