<?php
/**
 * Inline SVG icon library.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Support;

/**
 * Renders a self-contained `<svg>` element per icon — no `<symbol>`/`<use>`,
 * no sprite file, no `xlink:href`. Every icon is emitted inline, in place,
 * every time it's rendered (ROADMAP.md M11.4 "Replace the SVG Sprite
 * System"): the sprite technique traded a handful of duplicate inline
 * `<svg>` bytes for a same-document `<use>` reference that turned out to be
 * unreliable across real hosting environments (a WebKit `display:none`-
 * ancestor bug, among other things — see AI_MEMORY.md D-033). Inline SVG has
 * no equivalent failure mode: there is nothing to reference, so there is
 * nothing that can fail to resolve.
 *
 * All 24x24, 2px-stroke, round-cap/round-join outline icons (a handful are
 * intentionally solid fills — `play`, `github`, `grip` — matching their
 * platform convention). Path data carried over verbatim from the plugin's
 * former `assets/icons/sprite.svg` (same icons, same look — only the
 * delivery mechanism changed).
 */
final class Icon {

	/**
	 * Icon name => raw inner SVG markup (paths/circles/rects only — no
	 * wrapping `<svg>`/`<symbol>` tag). Every icon shares one 24x24 viewBox.
	 *
	 * @var array<string, string>
	 */
	private const PATHS = array(
		'info'            => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5"/><path d="M12 8h.01"/>',
		'check-circle'    => '<circle cx="12" cy="12" r="9"/><path d="M8.5 12.5l2.5 2.5 5-5"/>',
		'x-circle'        => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5l5 5M14.5 9.5l-5 5"/>',
		'help-circle'     => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 1 1 3.7 2.2c-.75.4-1.2 1-1.2 1.8v.3"/><path d="M12 17h.01"/>',
		'alert-triangle'  => '<path d="M12 3.5 21 19H3L12 3.5z"/><path d="M12 10v4"/><path d="M12 16.5h.01"/>',
		'alert-octagon'   => '<path d="M8 3h8l5 5v8l-5 5H8l-5-5V8l5-5z"/><path d="M12 8v5"/><path d="M12 16.5h.01"/>',
		'note'            => '<path d="M6 3h9l5 5v13H6z"/><path d="M15 3v5h5"/><path d="M9 13h6M9 17h6"/>',
		'link'            => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1.5 1.4"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1.4-1.4"/>',
		'chevron-down'    => '<path d="M6 9l6 6 6-6"/>',
		'chevron-up'      => '<path d="M6 15l6-6 6 6"/>',
		'chevron-left'    => '<path d="M15 6l-6 6 6 6"/>',
		'chevron-right'   => '<path d="M9 6l6 6-6 6"/>',
		'search'          => '<circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/>',
		'sun'             => '<circle cx="12" cy="12" r="4.5"/><path d="M12 2.5v2M12 19.5v2M4.2 4.2l1.4 1.4M18.4 18.4l1.4 1.4M2.5 12h2M19.5 12h2M4.2 19.8l1.4-1.4M18.4 5.6l1.4-1.4"/>',
		'moon'            => '<path d="M20 14.5A8.5 8.5 0 1 1 9.5 4a7 7 0 0 0 10.5 10.5z"/>',
		'monitor'         => '<rect x="3" y="4.5" width="18" height="12" rx="1.5"/><path d="M8 20h8M12 16.5V20"/>',
		'menu'            => '<path d="M4 7h16M4 12h16M4 17h16"/>',
		'close'           => '<path d="M6 6l12 12M18 6L6 18"/>',
		'x'               => '<path d="M6 6l12 12M18 6L6 18"/>',
		'copy'            => '<rect x="9" y="9" width="11" height="11" rx="1.5"/><path d="M5 15H4.5A1.5 1.5 0 0 1 3 13.5v-9A1.5 1.5 0 0 1 4.5 3h9A1.5 1.5 0 0 1 15 4.5V5"/>',
		'check'           => '<path d="M5 12.5l4.5 4.5L19 7"/>',
		'arrow-up'        => '<path d="M12 19V5M6 11l6-6 6 6"/>',
		'arrow-down'      => '<path d="M12 5v14M18 13l-6 6-6-6"/>',
		'arrow-left'      => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
		'arrow-right'     => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'external-link'   => '<path d="M10 6H6a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-4"/><path d="M14 4h6v6M20 4l-9 9"/>',
		'download'        => '<path d="M12 3v12M7 10l5 5 5-5"/><path d="M4 19.5h16"/>',
		'play'            => '<path d="M8 5.5v13l11-6.5z"/>',
		'book'            => '<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5v-15z"/><path d="M4 20.5A2.5 2.5 0 0 1 6.5 18H20"/>',
		'home'            => '<path d="M4 11.5 12 4l8 7.5"/><path d="M6 10v9.5h12V10"/><path d="M10 19.5V14h4v5.5"/>',
		'user'            => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
		'clock'           => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/>',
		'file-text'       => '<path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5"/><path d="M10 13h5M10 17h5"/>',
		'document'        => '<path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5"/><path d="M10 13h5M10 17h5"/>',
		'github'          => '<path d="M12 2a10 10 0 0 0-3.16 19.49c.5.09.68-.22.68-.48v-1.7c-2.78.6-3.37-1.34-3.37-1.34-.46-1.15-1.11-1.46-1.11-1.46-.91-.62.07-.6.07-.6 1 .07 1.53 1.03 1.53 1.03.89 1.52 2.34 1.08 2.91.83.09-.65.35-1.08.63-1.33-2.22-.25-4.56-1.11-4.56-4.94 0-1.09.39-1.98 1.03-2.68-.1-.25-.45-1.27.1-2.64 0 0 .84-.27 2.75 1.02a9.5 9.5 0 0 1 5 0c1.91-1.3 2.75-1.02 2.75-1.02.55 1.37.2 2.39.1 2.64.64.7 1.03 1.59 1.03 2.68 0 3.84-2.35 4.68-4.58 4.93.36.31.68.92.68 1.85v2.74c0 .27.18.58.69.48A10 10 0 0 0 12 2z"/>',
		'smile'           => '<circle cx="12" cy="12" r="9"/><path d="M8.5 14.5s1.25 2 3.5 2 3.5-2 3.5-2"/><path d="M9 9.5h.01M15 9.5h.01"/>',
		'meh'             => '<circle cx="12" cy="12" r="9"/><path d="M8.5 15h7"/><path d="M9 9.5h.01M15 9.5h.01"/>',
		'frown'           => '<circle cx="12" cy="12" r="9"/><path d="M8.5 16s1.25-2 3.5-2 3.5 2 3.5 2"/><path d="M9 9.5h.01M15 9.5h.01"/>',
		'lightbulb'       => '<path d="M9 18h6"/><path d="M10 21h4"/><path d="M12 3a6 6 0 0 0-3.5 10.9c.6.45.9 1.03.9 1.6H14.6c0-.57.3-1.15.9-1.6A6 6 0 0 0 12 3z"/>',
		'plus'            => '<path d="M12 5v14M5 12h14"/>',
		'dashboard'       => '<rect x="3.5" y="3.5" width="7.5" height="7.5" rx="1.2"/><rect x="13" y="3.5" width="7.5" height="4.5" rx="1.2"/><rect x="13" y="10" width="7.5" height="10.5" rx="1.2"/><rect x="3.5" y="13" width="7.5" height="7.5" rx="1.2"/>',
		'settings'        => '<circle cx="12" cy="12" r="3"/><path d="M19.4 13.5a1.7 1.7 0 0 0 .34 1.87l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.7 1.7 0 0 0-1.87-.34 1.7 1.7 0 0 0-1 1.55V19.5a2 2 0 1 1-4 0v-.09a1.7 1.7 0 0 0-1.1-1.55 1.7 1.7 0 0 0-1.87.34l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.7 1.7 0 0 0 .34-1.87 1.7 1.7 0 0 0-1.55-1H4.5a2 2 0 1 1 0-4h.09A1.7 1.7 0 0 0 6.14 9.6a1.7 1.7 0 0 0-.34-1.87l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.7 1.7 0 0 0 1.87.34H10.5a1.7 1.7 0 0 0 1-1.55V4.5a2 2 0 1 1 4 0v.09a1.7 1.7 0 0 0 1 1.55 1.7 1.7 0 0 0 1.87-.34l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.7 1.7 0 0 0-.34 1.87V10c.63.24 1.3.86 1.55 1.5H19.5a2 2 0 1 1 0 4h-.09a1.7 1.7 0 0 0-1.55 1z"/>',
		'gear'            => '<circle cx="12" cy="12" r="3"/><path d="M19.4 13.5a1.7 1.7 0 0 0 .34 1.87l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.7 1.7 0 0 0-1.87-.34 1.7 1.7 0 0 0-1 1.55V19.5a2 2 0 1 1-4 0v-.09a1.7 1.7 0 0 0-1.1-1.55 1.7 1.7 0 0 0-1.87.34l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.7 1.7 0 0 0 .34-1.87 1.7 1.7 0 0 0-1.55-1H4.5a2 2 0 1 1 0-4h.09A1.7 1.7 0 0 0 6.14 9.6a1.7 1.7 0 0 0-.34-1.87l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.7 1.7 0 0 0 1.87.34H10.5a1.7 1.7 0 0 0 1-1.55V4.5a2 2 0 1 1 4 0v.09a1.7 1.7 0 0 0 1 1.55 1.7 1.7 0 0 0 1.87-.34l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.7 1.7 0 0 0-.34 1.87V10c.63.24 1.3.86 1.55 1.5H19.5a2 2 0 1 1 0 4h-.09a1.7 1.7 0 0 0-1.55 1z"/>',
		'palette'         => '<path d="M12 3a9 9 0 1 0 0 18c1.1 0 1.8-.9 1.5-1.9-.2-.6.2-1.3.9-1.3H16a4 4 0 0 0 4-4c0-6-3.6-10.8-8-10.8z"/><circle cx="7.5" cy="10.5" r="1.3" fill="currentColor" stroke="none"/><circle cx="12" cy="7.5" r="1.3" fill="currentColor" stroke="none"/><circle cx="16.5" cy="10.5" r="1.3" fill="currentColor" stroke="none"/>',
		'droplet'         => '<path d="M12 3.5s6.5 6.6 6.5 11a6.5 6.5 0 1 1-13 0c0-4.4 6.5-11 6.5-11z"/>',
		'layout'          => '<rect x="3.5" y="4" width="17" height="16" rx="1.5"/><path d="M9 4v16M15 4v16"/>',
		'sidebar'         => '<rect x="3.5" y="4" width="17" height="16" rx="1.5"/><path d="M9 4v16M15 4v16"/>',
		'code'            => '<path d="M9 8 4.5 12 9 16M15 8l4.5 4-4.5 4"/>',
		'brackets'        => '<path d="M9 8 4.5 12 9 16M15 8l4.5 4-4.5 4"/>',
		'image'           => '<rect x="3.5" y="4.5" width="17" height="15" rx="1.5"/><circle cx="8.5" cy="9.5" r="1.5"/><path d="M20.5 15.5 15 10l-9 9"/>',
		'compass'         => '<circle cx="12" cy="12" r="9"/><path d="m14.8 9.2-2 5.6-5.6 2 2-5.6z"/>',
		'gauge'           => '<path d="M4 15a8 8 0 1 1 16 0"/><path d="M12 15 15.5 10"/><path d="M4 15h16"/>',
		'tool'            => '<path d="M14.7 6.3a4 4 0 0 0-5.4 4.6L4 16.2V20h3.8l5.3-5.3a4 4 0 0 0 4.6-5.4l-2.6 2.6-2.4-.8-.8-2.4z"/>',
		'tools'           => '<path d="M14.7 6.3a4 4 0 0 0-5.4 4.6L4 16.2V20h3.8l5.3-5.3a4 4 0 0 0 4.6-5.4l-2.6 2.6-2.4-.8-.8-2.4z"/>',
		'wrench'          => '<path d="M14.7 6.3a4 4 0 0 0-5.4 4.6L4 16.2V20h3.8l5.3-5.3a4 4 0 0 0 4.6-5.4l-2.6 2.6-2.4-.8-.8-2.4z"/>',
		'terminal'        => '<rect x="3" y="4" width="18" height="16" rx="1.5"/><path d="M7 9.5 10.5 12 7 14.5"/><path d="M12.5 15h4.5"/>',
		'exchange'        => '<path d="M7 4v13M7 17l-3.5-3.5M7 17l3.5-3.5"/><path d="M17 20V7M17 7l3.5 3.5M17 7l-3.5 3.5"/>',
		'git-branch'      => '<path d="M7 4v13M7 17l-3.5-3.5M7 17l3.5-3.5"/><path d="M17 20V7M17 7l3.5 3.5M17 7l-3.5 3.5"/>',
		'refresh'         => '<path d="M20 11A8 8 0 0 0 6.3 6.3L4 8.5"/><path d="M4 4v4.5h4.5"/><path d="M4 13a8 8 0 0 0 13.7 4.7L20 15.5"/><path d="M20 20v-4.5h-4.5"/>',
		'update'          => '<path d="M20 11A8 8 0 0 0 6.3 6.3L4 8.5"/><path d="M4 4v4.5h4.5"/><path d="M4 13a8 8 0 0 0 13.7 4.7L20 15.5"/><path d="M20 20v-4.5h-4.5"/>',
		'trash'           => '<path d="M4 7h16M9 7V4.5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1V7"/><path d="M6 7l1 12.5a1.5 1.5 0 0 0 1.5 1.5h7a1.5 1.5 0 0 0 1.5-1.5L18 7"/><path d="M10 11v6M14 11v6"/>',
		'server'          => '<rect x="3.5" y="4" width="17" height="6.5" rx="1.5"/><rect x="3.5" y="13.5" width="17" height="6.5" rx="1.5"/><path d="M7 7.25h.01M7 16.75h.01"/>',
		'database'        => '<rect x="3.5" y="4" width="17" height="6.5" rx="1.5"/><rect x="3.5" y="13.5" width="17" height="6.5" rx="1.5"/><path d="M7 7.25h.01M7 16.75h.01"/>',
		'activity'        => '<path d="M3 12h4l2-7 4 14 2-7h6"/>',
		'pulse'           => '<path d="M3 12h4l2-7 4 14 2-7h6"/>',
		'shield'          => '<path d="M12 3.5 19 6v6c0 4.5-3 7.5-7 8.5-4-1-7-4-7-8.5V6z"/>',
		'shield-check'    => '<path d="M12 3.5 19 6v6c0 4.5-3 7.5-7 8.5-4-1-7-4-7-8.5V6z"/><path d="M9 12l2 2 4-4"/>',
		'upload'          => '<path d="M12 15V3M7 8l5-5 5 5"/><path d="M4 15.5v4a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-4"/>',
		'zoom-in'         => '<circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/><path d="M11 8v6M8 11h6"/>',
		'zoom-out'        => '<circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/><path d="M8 11h6"/>',
		'expand'          => '<path d="M9 4H4v5M15 4h5v5M9 20H4v-5M15 20h5v-5"/>',
		'minimize'        => '<path d="M4 9h5V4M20 9h-5V4M4 15h5v5M20 15h-5v5"/>',
		'list'            => '<path d="M8 6h13M8 12h13M8 18h13"/><path d="M3 6h.01M3 12h.01M3 18h.01"/>',
		'split'           => '<path d="M12 3v18"/><path d="M6 9l-3 3 3 3M18 9l3 3-3 3"/>',
		'compare'         => '<path d="M12 3v18"/><path d="M6 9l-3 3 3 3M18 9l3 3-3 3"/>',
		'pdf'             => '<path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5"/><rect x="7" y="13.5" width="8" height="4.5" rx="1" fill="currentColor" stroke="none"/>',
		'grip'            => '<circle cx="8" cy="6" r="1.6"/><circle cx="16" cy="6" r="1.6"/><circle cx="8" cy="12" r="1.6"/><circle cx="16" cy="12" r="1.6"/><circle cx="8" cy="18" r="1.6"/><circle cx="16" cy="18" r="1.6"/>',
		'drag'            => '<circle cx="8" cy="6" r="1.6"/><circle cx="16" cy="6" r="1.6"/><circle cx="8" cy="12" r="1.6"/><circle cx="16" cy="12" r="1.6"/><circle cx="8" cy="18" r="1.6"/><circle cx="16" cy="18" r="1.6"/>',
		'move'            => '<circle cx="8" cy="6" r="1.6"/><circle cx="16" cy="6" r="1.6"/><circle cx="8" cy="12" r="1.6"/><circle cx="16" cy="12" r="1.6"/><circle cx="8" cy="18" r="1.6"/><circle cx="16" cy="18" r="1.6"/>',
		'more-vertical'   => '<circle cx="12" cy="5" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="12" cy="19" r="1.6"/>',
		'more-horizontal' => '<circle cx="5" cy="12" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="19" cy="12" r="1.6"/>',
	);

	/**
	 * Icons whose default fill is solid `currentColor` (stroke none) rather
	 * than an outline (fill none, `currentColor` stroke).
	 *
	 * @var list<string>
	 */
	private const SOLID = array( 'play', 'github', 'grip', 'drag', 'move', 'more-vertical', 'more-horizontal' );

	/**
	 * Icons whose strokes read better a touch heavier (small glyphs — chevrons,
	 * arrows, the close/menu/search/plus/check marks) than the default 1.5.
	 *
	 * @var list<string>
	 */
	private const HEAVY_STROKE = array(
		'chevron-down',
		'chevron-up',
		'chevron-left',
		'chevron-right',
		'search',
		'menu',
		'close',
		'x',
		'check',
		'arrow-up',
		'arrow-down',
		'arrow-left',
		'arrow-right',
		'plus',
		'list',
	);

	/**
	 * Render one icon as a self-contained inline `<svg>` — no sprite,
	 * `<symbol>`, `<use>`, or `xlink:href` involved. Returns '' for an
	 * unknown name (same silent-no-op contract the old sprite reference had
	 * for a missing symbol) rather than erroring.
	 *
	 * @param string $name Icon name (see self::PATHS).
	 * @param array{class?: string, size?: int, aria_hidden?: bool} $args Optional overrides.
	 */
	public static function render( string $name, array $args = array() ): string {
		if ( ! isset( self::PATHS[ $name ] ) ) {
			return '';
		}

		$size        = isset( $args['size'] ) ? (int) $args['size'] : 20;
		$class       = isset( $args['class'] ) ? (string) $args['class'] : '';
		$aria_hidden = $args['aria_hidden'] ?? true;
		$is_solid    = in_array( $name, self::SOLID, true );
		$fill        = $is_solid ? 'currentColor' : 'none';
		$stroke      = $is_solid ? 'none' : 'currentColor';
		$classes     = trim( 'kmd-icon ' . $class );

		$attributes = sprintf(
			'class="%s" width="%d" height="%d" viewBox="0 0 24 24" fill="%s"',
			esc_attr( $classes ),
			$size,
			$size,
			esc_attr( $fill )
		);

		if ( ! $is_solid ) {
			$stroke_width = in_array( $name, self::HEAVY_STROKE, true ) ? '1.75' : '1.5';
			$attributes  .= sprintf( ' stroke="%s" stroke-width="%s" stroke-linecap="round" stroke-linejoin="round"', esc_attr( $stroke ), esc_attr( $stroke_width ) );
		}

		if ( $aria_hidden ) {
			$attributes .= ' aria-hidden="true"';
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- self::PATHS entries are static, developer-authored path data (no user input); $attributes is built entirely from esc_attr()'d values above.
		return sprintf( '<svg %s>%s</svg>', $attributes, self::PATHS[ $name ] );
	}

	/**
	 * Whether an icon name is known — lets a caller decide whether to render
	 * a wrapper element at all rather than emit '' inside one.
	 */
	public static function has( string $name ): bool {
		return isset( self::PATHS[ $name ] );
	}

	/**
	 * Every known icon name — e.g. to populate an admin picker's
	 * autocomplete list ({@see \KMD\DocsPro\Admin\HeaderBuilderPage}).
	 *
	 * @return list<string>
	 */
	public static function names(): array {
		return array_keys( self::PATHS );
	}
}
