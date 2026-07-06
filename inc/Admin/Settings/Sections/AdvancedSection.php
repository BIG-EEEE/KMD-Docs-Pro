<?php
/**
 * Advanced settings section.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Admin\Settings\Sections;

use KMD\DocsPro\Admin\Settings\AbstractSettingsSection;

/**
 * Custom CSS injection, a render-time debug comment, and (M11.8) an escape
 * hatch for the Elementor integration. Deliberately does NOT include a
 * "custom JS" field — an arbitrary-script-injection setting is a real
 * XSS-adjacent risk surface the M6 brief never asked for, so it is not
 * invented speculatively (SECURITY_GUIDE.md: sanitize every option).
 */
final class AdvancedSection extends AbstractSettingsSection {

	public function slug(): string {
		return 'advanced';
	}

	public function label(): string {
		return __( 'Advanced', 'kmd-docs-pro' );
	}

	public function icon(): string {
		return 'tool';
	}

	public function description(): string {
		return __( 'Custom CSS, debug output, and the Elementor integration.', 'kmd-docs-pro' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function fields(): array {
		return array(
			'custom_css'        => array(
				'type'        => 'css',
				'label'       => __( 'Custom CSS', 'kmd-docs-pro' ),
				'description' => __( 'Injected into the reader\'s <head> on every documentation page. HTML tags are stripped; only CSS is stored.', 'kmd-docs-pro' ),
				'default'     => '',
			),
			'debug_mode'        => array(
				'type'        => 'bool',
				'label'       => __( 'Debug mode', 'kmd-docs-pro' ),
				'description' => __( 'Appends an HTML comment with render timing to every reader page.', 'kmd-docs-pro' ),
				'default'     => false,
			),
			'elementor_enabled' => array(
				'type'        => 'bool',
				'label'       => __( 'Enable Elementor editing', 'kmd-docs-pro' ),
				'description' => __( 'Lets documentation posts be edited with Elementor when it\'s installed and active. Has no effect if Elementor isn\'t installed. Turning this off disables Elementor editing without deactivating the Elementor plugin itself.', 'kmd-docs-pro' ),
				'default'     => true,
			),
		);
	}
}
