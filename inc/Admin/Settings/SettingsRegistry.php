<?php
/**
 * Settings registry.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Admin\Settings;

use KMD\DocsPro\Admin\Settings\Contracts\SettingsSection;

/**
 * Holds every registered {@see SettingsSection}, in tab order.
 *
 * A plain domain object mirroring {@see \KMD\DocsPro\Blocks\BlockRegistry}'s
 * shape (M5) for the same reason: "what's registered" lives here, separate
 * from {@see \KMD\DocsPro\Core\Providers\SettingsProvider}'s "when it's
 * wired up." This is also the seam the `kmd_docs_pro/settings/register`
 * filter hangs off of, so an integration can add its own settings tab
 * without touching that provider.
 */
final class SettingsRegistry {

	/**
	 * @var array<string, SettingsSection>
	 */
	private array $sections = array();

	/**
	 * Add a section, keyed by its slug so re-adding the same section never
	 * double-registers.
	 */
	public function add( SettingsSection $section ): void {
		$this->sections[ $section->slug() ] = $section;
	}

	/**
	 * Every registered section, insertion (tab) order.
	 *
	 * @return list<SettingsSection>
	 */
	public function all(): array {
		return array_values( $this->sections );
	}

	/**
	 * Find a section by slug.
	 */
	public function find( string $slug ): ?SettingsSection {
		return $this->sections[ $slug ] ?? null;
	}

	/**
	 * The field definition for a settings key, searching every section, or
	 * null when no registered section declares it.
	 *
	 * @return array<string, mixed>|null
	 */
	public function field( string $key ): ?array {
		foreach ( $this->sections as $section ) {
			$fields = $section->fields();

			if ( isset( $fields[ $key ] ) ) {
				return $fields[ $key ];
			}
		}

		return null;
	}
}
