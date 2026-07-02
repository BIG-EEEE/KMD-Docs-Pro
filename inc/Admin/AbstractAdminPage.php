<?php
/**
 * Abstract admin page.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Admin;

use KMD\DocsPro\Support\IconSprite;

/**
 * Shared chrome for the four M6 admin pages (Dashboard, Settings, Tools,
 * System Health): the icon sprite inlined once, a consistent page header,
 * and small escaping helpers — so a new admin page in a future milestone
 * only has to implement {@see self::render_body()}, not rebuild the shell.
 *
 * A plain base class rather than a `Bootable`/hook-registering one — page
 * classes render on demand (WordPress calls the callback passed to
 * `add_submenu_page()`); {@see AdminMenu} owns all of the actual
 * `admin_menu` wiring.
 */
abstract class AbstractAdminPage {

	protected IconSprite $sprite;

	public function __construct( IconSprite $sprite ) {
		$this->sprite = $sprite;
	}

	/**
	 * `add_submenu_page()`/`add_menu_page()` render callback.
	 */
	final public function render(): void {
		echo '<div class="wrap kmd-admin">';
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Inlined from the plugin's own bundled assets/icons/sprite.svg (Support\IconSprite), never user input.
		echo $this->sprite->inline();

		$this->render_body();

		echo '</div>';
	}

	/**
	 * Render the page's own content, inside the shared `.wrap` shell.
	 */
	abstract protected function render_body(): void;

	/**
	 * A page header: icon, title, and an optional one-line description.
	 */
	protected function render_header( string $icon, string $title, string $description = '' ): void {
		echo '<header class="kmd-admin__header">';
		echo '<h1 class="kmd-admin__title">' . $this->icon( $icon, 28 ) . esc_html( $title ) . '</h1>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- self::icon() escapes its own attribute; the title is esc_html()'d here.

		if ( '' !== $description ) {
			echo '<p class="kmd-admin__description">' . esc_html( $description ) . '</p>';
		}

		echo '</header>';
	}

	/**
	 * Inline `<svg><use></use></svg>` markup referencing one sprite symbol.
	 */
	protected function icon( string $name, int $size = 16 ): string {
		return sprintf(
			'<svg class="kmd-icon" width="%1$d" height="%1$d" aria-hidden="true"><use href="#kmd-icon-%2$s"></use></svg>',
			$size,
			esc_attr( $name )
		);
	}
}
