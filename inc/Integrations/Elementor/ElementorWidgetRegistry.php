<?php
/**
 * Elementor integration — widget registry.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Integrations\Elementor;

use Elementor\Widgets_Manager;
use KMD\DocsPro\Integrations\Elementor\Widgets\AbstractKmdWidget;

/**
 * Holds every registered {@see AbstractKmdWidget} and registers them with
 * Elementor's own widget manager — the Elementor-specific mirror of
 * `Blocks\BlockRegistry` (same "plain domain object, a provider only
 * decides *when*" shape).
 */
final class ElementorWidgetRegistry {

	/**
	 * @var list<AbstractKmdWidget>
	 */
	private array $widgets = array();

	public function add( AbstractKmdWidget $widget ): void {
		$this->widgets[] = $widget;
	}

	/**
	 * @return list<AbstractKmdWidget>
	 */
	public function all(): array {
		return $this->widgets;
	}

	/**
	 * Register every widget with Elementor core — called from the
	 * `elementor/widgets/register` action, the hook Elementor itself
	 * documents for this purpose.
	 */
	public function register_all( Widgets_Manager $manager ): void {
		foreach ( $this->widgets as $widget ) {
			$manager->register( $widget );
		}
	}
}
