<?php
/**
 * Settings section contract.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Admin\Settings\Contracts;

/**
 * One tab in the Settings admin page (ROADMAP.md M6 "Settings Framework").
 *
 * A section is a pure declaration of a slice of the settings schema — it
 * never touches WordPress hooks, persistence, or sanitization directly.
 * {@see \KMD\DocsPro\Services\SettingsService} reads every registered
 * section's {@see self::fields()} to build the full settings schema,
 * defaults, and sanitizer; {@see \KMD\DocsPro\Admin\SettingsPage} reads the
 * same fields to render the generic form. Adding a new settings field is
 * therefore always a two-step change — declare the field here, consume the
 * resulting value wherever it's needed — never a new admin-page template.
 *
 * A field definition is a `string => array` map (field key => shape):
 *
 *     array{
 *         type: 'bool'|'int'|'text'|'textarea'|'css'|'url'|'color'|'select'|'attachment',
 *         label: string,
 *         description?: string,
 *         default: mixed,
 *         choices?: array<string, string>, // value => label, 'select' only
 *         min?: int, max?: int, step?: int, // 'int' only
 *     }
 */
interface SettingsSection {

	/**
	 * Unique section slug (also the tab's URL fragment / query arg value).
	 */
	public function slug(): string;

	/**
	 * Tab label shown in the settings navigation.
	 */
	public function label(): string;

	/**
	 * Sprite icon id (without the `kmd-icon-` prefix) shown next to the tab label.
	 */
	public function icon(): string;

	/**
	 * One-line description shown under the tab's heading.
	 */
	public function description(): string;

	/**
	 * The section's field declarations, keyed by settings key.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function fields(): array;

	/**
	 * Optional extra markup rendered after this section's generated fields
	 * (e.g. Import/Export's action buttons, Search's "Rebuild Index" link) —
	 * already-escaped HTML, or '' when a section needs none.
	 */
	public function custom_html(): string;
}
