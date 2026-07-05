<?php
/**
 * Branding settings section.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Admin\Settings\Sections;

use KMD\DocsPro\Admin\Settings\AbstractSettingsSection;

/**
 * Logo, favicon, and color identity. Every field here immediately affects
 * the frontend (M6 brief requirement), via the same
 * {@see \KMD\DocsPro\Services\ThemeService::tokens()} /
 * `kmd_docs_pro/theme/tokens` mechanism `brand_color` already used since M3
 * — this section is now that field's single source of truth (superseding
 * `Core\Providers\RenderingProvider`'s inline filter extension, AI_MEMORY
 * D-027) — plus a new `templates/partials/sidebar.php` logo swap and a
 * `<link rel="icon">` tag for the favicon.
 */
final class BrandingSection extends AbstractSettingsSection {

	public function slug(): string {
		return 'branding';
	}

	public function label(): string {
		return __( 'Branding', 'kmd-docs-pro' );
	}

	public function icon(): string {
		return 'droplet';
	}

	public function description(): string {
		return __( 'Logo, favicon, and color identity.', 'kmd-docs-pro' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function fields(): array {
		return array(
			'logo'                  => array(
				'type'        => 'attachment',
				'label'       => __( 'Logo', 'kmd-docs-pro' ),
				'description' => __( 'Shown in the sidebar header. Falls back to the site name when unset.', 'kmd-docs-pro' ),
				'default'     => 0,
			),
			'logo_dark'             => array(
				'type'        => 'attachment',
				'label'       => __( 'Dark-mode logo', 'kmd-docs-pro' ),
				'description' => __( 'Swapped in automatically when a visitor is using dark mode. Falls back to the regular logo.', 'kmd-docs-pro' ),
				'default'     => 0,
			),
			'favicon'               => array(
				'type'        => 'attachment',
				'label'       => __( 'Favicon', 'kmd-docs-pro' ),
				'description' => __( 'Shown in the browser tab on documentation pages.', 'kmd-docs-pro' ),
				'default'     => 0,
			),
			'brand_color'           => array(
				'type'        => 'color',
				'label'       => __( 'Brand color (light mode)', 'kmd-docs-pro' ),
				'description' => __( 'Primary accent used for links, buttons, and active states when the reader is in light mode.', 'kmd-docs-pro' ),
				'default'     => '',
			),
			'bg_color'              => array(
				'type'        => 'color',
				'label'       => __( 'Background color (light mode)', 'kmd-docs-pro' ),
				'description' => __( 'The page background behind cards and content.', 'kmd-docs-pro' ),
				'default'     => '',
			),
			'card_color'            => array(
				'type'        => 'color',
				'label'       => __( 'Card / surface color (light mode)', 'kmd-docs-pro' ),
				'description' => __( 'Cards, code blocks, and other raised surfaces sitting on top of the background.', 'kmd-docs-pro' ),
				'default'     => '',
			),
			'border_color'          => array(
				'type'    => 'color',
				'label'   => __( 'Border color (light mode)', 'kmd-docs-pro' ),
				'default' => '',
			),
			'text_color'            => array(
				'type'    => 'color',
				'label'   => __( 'Text color (light mode)', 'kmd-docs-pro' ),
				'default' => '',
			),
			'text_muted_color'      => array(
				'type'        => 'color',
				'label'       => __( 'Muted text color (light mode)', 'kmd-docs-pro' ),
				'description' => __( 'Secondary text — descriptions, timestamps, breadcrumbs.', 'kmd-docs-pro' ),
				'default'     => '',
			),
			'brand_color_dark'      => array(
				'type'        => 'color',
				'label'       => __( 'Brand color (dark mode)', 'kmd-docs-pro' ),
				'description' => __( 'Independent of the light-mode brand color above — dark surfaces usually need a lighter, higher-contrast accent than light surfaces do.', 'kmd-docs-pro' ),
				'default'     => '',
			),
			'bg_color_dark'         => array(
				'type'    => 'color',
				'label'   => __( 'Background color (dark mode)', 'kmd-docs-pro' ),
				'default' => '',
			),
			'card_color_dark'       => array(
				'type'    => 'color',
				'label'   => __( 'Card / surface color (dark mode)', 'kmd-docs-pro' ),
				'default' => '',
			),
			'border_color_dark'     => array(
				'type'    => 'color',
				'label'   => __( 'Border color (dark mode)', 'kmd-docs-pro' ),
				'default' => '',
			),
			'text_color_dark'       => array(
				'type'    => 'color',
				'label'   => __( 'Text color (dark mode)', 'kmd-docs-pro' ),
				'default' => '',
			),
			'text_muted_color_dark' => array(
				'type'    => 'color',
				'label'   => __( 'Muted text color (dark mode)', 'kmd-docs-pro' ),
				'default' => '',
			),
			'accent_color'          => array(
				'type'        => 'color',
				'label'       => __( 'Secondary accent color', 'kmd-docs-pro' ),
				'description' => __( 'Used for "New"/"Beta" badges and other secondary highlights, distinct from the primary brand color. Applies in both light and dark mode.', 'kmd-docs-pro' ),
				'default'     => '',
			),
			'reader_width'          => array(
				'type'        => 'int',
				'label'       => __( 'Reader content width (px)', 'kmd-docs-pro' ),
				'description' => __( 'Maximum width of the article text column.', 'kmd-docs-pro' ),
				'default'     => 800,
				'min'         => 600,
				'max'         => 1200,
			),
			'typography'            => array(
				'type'        => 'select',
				'label'       => __( 'Typography', 'kmd-docs-pro' ),
				'description' => __( '"System" skips requesting the (not yet self-hosted) brand webfont entirely, avoiding a wasted network request.', 'kmd-docs-pro' ),
				'default'     => 'default',
				'choices'     => array(
					'default' => __( 'Default (brand font, falls back to system)', 'kmd-docs-pro' ),
					'system'  => __( 'System font only', 'kmd-docs-pro' ),
				),
			),
			'default_theme_mode'    => array(
				'type'        => 'select',
				'label'       => __( 'Default theme mode', 'kmd-docs-pro' ),
				'description' => __( 'Used for a visitor\'s first page load, before they choose a preference.', 'kmd-docs-pro' ),
				'default'     => 'system',
				'choices'     => array(
					'system' => __( 'Match system preference', 'kmd-docs-pro' ),
					'light'  => __( 'Light', 'kmd-docs-pro' ),
					'dark'   => __( 'Dark', 'kmd-docs-pro' ),
				),
			),
		);
	}
}
