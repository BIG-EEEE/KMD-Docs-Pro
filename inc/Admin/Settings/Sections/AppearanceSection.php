<?php
/**
 * Appearance settings section.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Admin\Settings\Sections;

use KMD\DocsPro\Admin\Settings\AbstractSettingsSection;

/**
 * Structural layout tokens: container width, sidebar width, radius, shadows,
 * and spacing density — the "live preview architecture for future settings"
 * the brief asks for (M6). Every field here is read by
 * {@see \KMD\DocsPro\Services\ThemeService::tokens()} and re-emitted as a
 * `--kmd-*` CSS custom-property override, the same mechanism `brand_color`
 * (now {@see BrandingSection}) already used since M3 — so a change here
 * takes effect on the very next page load, matching the brief's "should
 * immediately affect the frontend" requirement, and the Settings admin
 * page's live-preview panel reads the same values client-side for an
 * instant, pre-save preview.
 */
final class AppearanceSection extends AbstractSettingsSection {

	public function slug(): string {
		return 'appearance';
	}

	public function label(): string {
		return __( 'Appearance', 'kmd-docs-pro' );
	}

	public function icon(): string {
		return 'palette';
	}

	public function description(): string {
		return __( 'Layout, radius, shadows, and spacing density for the reader.', 'kmd-docs-pro' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function fields(): array {
		return array(
			'layout_width'   => array(
				'type'        => 'select',
				'label'       => __( 'Overall layout width', 'kmd-docs-pro' ),
				'description' => __( 'The outer three-column container\'s maximum width.', 'kmd-docs-pro' ),
				'default'     => 'comfortable',
				'choices'     => array(
					'comfortable' => __( 'Comfortable (1280px)', 'kmd-docs-pro' ),
					'wide'        => __( 'Wide (1440px)', 'kmd-docs-pro' ),
					'full'        => __( 'Full width', 'kmd-docs-pro' ),
				),
			),
			'sidebar_width'  => array(
				'type'        => 'int',
				'label'       => __( 'Sidebar width (px)', 'kmd-docs-pro' ),
				'description' => __( 'Width of the left navigation column on desktop.', 'kmd-docs-pro' ),
				'default'     => 280,
				'min'         => 200,
				'max'         => 400,
			),
			'border_radius'  => array(
				'type'        => 'select',
				'label'       => __( 'Corner radius', 'kmd-docs-pro' ),
				'description' => __( 'Roundedness of cards, buttons, and callouts.', 'kmd-docs-pro' ),
				'default'     => 'md',
				'choices'     => array(
					'none' => __( 'Square', 'kmd-docs-pro' ),
					'sm'   => __( 'Subtle', 'kmd-docs-pro' ),
					'md'   => __( 'Default', 'kmd-docs-pro' ),
					'lg'   => __( 'Rounded', 'kmd-docs-pro' ),
				),
			),
			'enable_shadows' => array(
				'type'        => 'bool',
				'label'       => __( 'Enable shadows', 'kmd-docs-pro' ),
				'description' => __( 'Turns off drop shadows on cards and popovers for a flatter look.', 'kmd-docs-pro' ),
				'default'     => true,
			),
			'spacing_preset' => array(
				'type'        => 'select',
				'label'       => __( 'Spacing density', 'kmd-docs-pro' ),
				'description' => __( 'Overall whitespace throughout the reader.', 'kmd-docs-pro' ),
				'default'     => 'comfortable',
				'choices'     => array(
					'compact'     => __( 'Compact', 'kmd-docs-pro' ),
					'comfortable' => __( 'Comfortable', 'kmd-docs-pro' ),
					'spacious'    => __( 'Spacious', 'kmd-docs-pro' ),
				),
			),
		);
	}
}
