<?php
/**
 * Editor settings section.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Admin\Settings\Sections;

use KMD\DocsPro\Admin\Settings\AbstractSettingsSection;

/**
 * Defaults applied to newly-inserted Code blocks/`[kmd_code]` shortcodes —
 * read by {@see \KMD\DocsPro\Services\ShortcodeService} and
 * {@see \KMD\DocsPro\Blocks\CodeBlock} whenever an attribute is left at its
 * own literal (non-configurable) `block.json`/shortcode default, so both
 * authoring surfaces immediately reflect a site's preferred defaults.
 */
final class EditorSection extends AbstractSettingsSection {

	public function slug(): string {
		return 'editor';
	}

	public function label(): string {
		return __( 'Editor', 'kmd-docs-pro' );
	}

	public function icon(): string {
		return 'code';
	}

	public function description(): string {
		return __( 'Defaults for new Code blocks and the [kmd_code] shortcode.', 'kmd-docs-pro' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function fields(): array {
		return array(
			'default_code_language'     => array(
				'type'        => 'text',
				'label'       => __( 'Default code language', 'kmd-docs-pro' ),
				'description' => __( 'Used when a code sample doesn\'t specify one, e.g. "js", "php", "bash".', 'kmd-docs-pro' ),
				'default'     => 'text',
			),
			'code_line_numbers_default' => array(
				'type'    => 'bool',
				'label'   => __( 'Show line numbers by default', 'kmd-docs-pro' ),
				'default' => true,
			),
			'code_wrap_default'         => array(
				'type'    => 'bool',
				'label'   => __( 'Wrap long lines by default', 'kmd-docs-pro' ),
				'default' => false,
			),
		);
	}
}
