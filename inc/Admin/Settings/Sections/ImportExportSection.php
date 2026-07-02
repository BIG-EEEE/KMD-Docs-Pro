<?php
/**
 * Import/Export settings section.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Admin\Settings\Sections;

use KMD\DocsPro\Admin\ImportExportTool;
use KMD\DocsPro\Admin\Settings\AbstractSettingsSection;
use KMD\DocsPro\Core\Container;

/**
 * Declares no settings fields of its own — export/import are actions, not
 * persisted values. The entire tab is {@see ImportExportTool}'s rendered
 * form (export button + import upload), reached through this section's
 * `custom_html()` seam so the generic settings-page renderer needs no
 * special-casing for a tab that happens to be action-only.
 *
 * Resolves {@see ImportExportTool} lazily from the container (rather than
 * constructor-injecting it directly) because `ImportExportTool` depends on
 * `Services\SettingsService`, which depends on
 * `Admin\Settings\SettingsRegistry` — the very registry this section is one
 * entry of. Constructor-injecting `ImportExportTool` here would make
 * building the registry require this section, which requires
 * `ImportExportTool`, which requires the registry again: a genuine
 * circular dependency the container's cycle guard would reject. Deferring
 * the lookup to `custom_html()` — called only after the registry has
 * already finished building and been cached as a singleton — resolves the
 * exact same object graph without the cycle.
 */
final class ImportExportSection extends AbstractSettingsSection {

	private Container $container;

	public function __construct( Container $container ) {
		$this->container = $container;
	}

	public function slug(): string {
		return 'import-export';
	}

	public function label(): string {
		return __( 'Import / Export', 'kmd-docs-pro' );
	}

	public function icon(): string {
		return 'exchange';
	}

	public function description(): string {
		return __( 'Export settings, categories, documents, and versions as a JSON file, or import one.', 'kmd-docs-pro' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function fields(): array {
		return array();
	}

	/**
	 * {@inheritDoc}
	 */
	public function custom_html(): string {
		$tool = $this->container->get( ImportExportTool::class );

		return $tool instanceof ImportExportTool ? $tool->render_section() : '';
	}
}
