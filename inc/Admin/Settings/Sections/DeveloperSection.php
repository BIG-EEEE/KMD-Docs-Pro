<?php
/**
 * Developer settings section.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Admin\Settings\Sections;

use KMD\DocsPro\Admin\Screens;
use KMD\DocsPro\Admin\Settings\AbstractSettingsSection;

/**
 * A small set of developer-facing toggles, plus quick links to the Tools
 * and System Health pages — the real diagnostics live there; this tab is
 * the settings-adjacent entry point to them.
 */
final class DeveloperSection extends AbstractSettingsSection {

	public function slug(): string {
		return 'developer';
	}

	public function label(): string {
		return __( 'Developer', 'kmd-docs-pro' );
	}

	public function icon(): string {
		return 'terminal';
	}

	public function description(): string {
		return __( 'Diagnostic toggles and quick links.', 'kmd-docs-pro' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function fields(): array {
		return array(
			'show_rest_endpoints_in_health' => array(
				'type'        => 'bool',
				'label'       => __( 'List REST routes in System Health', 'kmd-docs-pro' ),
				'description' => __( 'Shows every registered kmd-docs-pro/v1 REST route on the System Health page.', 'kmd-docs-pro' ),
				'default'     => false,
			),
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function custom_html(): string {
		return sprintf(
			'<p class="kmd-settings-links"><a class="kmd-btn kmd-btn--ghost" href="%1$s">%2$s</a> <a class="kmd-btn kmd-btn--ghost" href="%3$s">%4$s</a></p>',
			esc_url( Screens::url( Screens::TOOLS ) ),
			esc_html__( 'Open Tools', 'kmd-docs-pro' ),
			esc_url( Screens::url( Screens::HEALTH ) ),
			esc_html__( 'Open System Health', 'kmd-docs-pro' )
		);
	}
}
