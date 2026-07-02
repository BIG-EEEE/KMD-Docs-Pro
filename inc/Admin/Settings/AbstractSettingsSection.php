<?php
/**
 * Abstract settings section.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Admin\Settings;

use KMD\DocsPro\Admin\Settings\Contracts\SettingsSection;

/**
 * Base class for a {@see SettingsSection}: supplies the two optional methods
 * every section is allowed to skip, so a typical concrete section only
 * implements `slug()`, `label()`, `icon()`, and `fields()`.
 */
abstract class AbstractSettingsSection implements SettingsSection {

	/**
	 * {@inheritDoc}
	 */
	public function description(): string {
		return '';
	}

	/**
	 * {@inheritDoc}
	 */
	public function custom_html(): string {
		return '';
	}
}
