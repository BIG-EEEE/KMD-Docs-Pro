<?php
/**
 * Header builder.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services;

/**
 * Stores and validates the manual top-bar layout override (ROADMAP.md M11.5
 * "Header Builder") — a flat, ordered list of items mixing the reader's
 * existing chrome pieces (brand, version selector, search, the
 * `kmd_docs_pro/header/links` integration slot, theme toggle, GitHub/profile
 * buttons) with fully custom admin-defined link buttons:
 *
 * `array{type: string, enabled: bool, label: string, url: string, icon:
 * string, target: bool}`
 *
 * `type` is one of {@see self::BUILT_IN_TYPES} or `'custom'`. Built-in items
 * only ever use `enabled` (position + visibility) — their actual content
 * (URLs, version list, etc.) is still resolved from its real source
 * ({@see \KMD\DocsPro\Services\SettingsService}, {@see VersionGroupService})
 * at render time, exactly as it is without an override; `label`/`url`/
 * `icon`/`target` are only meaningful on a `'custom'` item, which has no
 * other source of truth. When no layout has been saved,
 * {@see \KMD\DocsPro\Services\HeaderService} falls back to the fixed default
 * order every install already renders — the builder is entirely optional.
 */
final class HeaderBuilder {

	private const OPTION_KEY = 'header_layout';

	/**
	 * Chrome pieces the builder can toggle/reorder. Deliberately excludes the
	 * mobile hamburger toggle — that is structural navigation chrome, not a
	 * content item, and must always render or the mobile drawer becomes
	 * unreachable.
	 */
	public const BUILT_IN_TYPES = array( 'brand', 'version', 'search', 'integration_links', 'theme_toggle', 'github', 'profile' );

	/**
	 * A malformed/adversarial payload can't grow the option past this many
	 * items — comfortably above any real header's item count.
	 */
	private const MAX_ITEMS = 40;

	private Options $options;

	public function __construct( Options $options ) {
		$this->options = $options;
	}

	/**
	 * The raw override layout, or `[]` when nothing has been configured.
	 *
	 * @return list<array{type: string, enabled: bool, label: string, url: string, icon: string, target: bool}>
	 */
	public function get_layout(): array {
		$stored = $this->options->get( self::OPTION_KEY, array() );

		return is_array( $stored ) ? $stored : array();
	}

	/**
	 * Whether a manual layout override has been configured.
	 */
	public function has_override(): bool {
		return array() !== $this->get_layout();
	}

	/**
	 * Validate and persist the layout.
	 *
	 * @param list<array<string, mixed>> $items Raw items, e.g. from an admin JS payload.
	 */
	public function save_layout( array $items ): void {
		$this->options->set( self::OPTION_KEY, $this->sanitize_items( $items ) );
		do_action( 'kmd_docs_pro/header/layout_saved' );
	}

	/**
	 * Remove the layout override, reverting to the fixed default header.
	 */
	public function delete_layout(): void {
		$this->options->delete( self::OPTION_KEY );
		do_action( 'kmd_docs_pro/header/layout_saved' );
	}

	/**
	 * Validate/sanitize a list of raw items. Unknown types are dropped
	 * (rather than recast, unlike {@see NavigationBuilder}'s node types) —
	 * each built-in type is a unique, singular slot, so silently relabeling
	 * a bad payload entry as some other built-in would misrepresent intent
	 * more than simply dropping it. A duplicate built-in type is also
	 * dropped (its first occurrence wins) to avoid rendering the same
	 * chrome piece twice.
	 *
	 * @param list<array<string, mixed>> $items Raw items.
	 * @return list<array{type: string, enabled: bool, label: string, url: string, icon: string, target: bool}>
	 */
	private function sanitize_items( array $items ): array {
		$sanitized = array();
		$seen      = array();

		foreach ( array_slice( $items, 0, self::MAX_ITEMS ) as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			$type        = is_string( $item['type'] ?? null ) ? $item['type'] : '';
			$is_built_in = in_array( $type, self::BUILT_IN_TYPES, true );
			$is_custom   = 'custom' === $type;

			if ( ! $is_built_in && ! $is_custom ) {
				continue;
			}

			if ( $is_built_in ) {
				if ( isset( $seen[ $type ] ) ) {
					continue;
				}

				$seen[ $type ] = true;
			}

			$sanitized[] = array(
				'type'    => $type,
				'enabled' => (bool) ( $item['enabled'] ?? true ),
				'label'   => $is_custom ? sanitize_text_field( (string) ( $item['label'] ?? '' ) ) : '',
				'url'     => $is_custom ? esc_url_raw( (string) ( $item['url'] ?? '' ) ) : '',
				'icon'    => $is_custom ? sanitize_key( (string) ( $item['icon'] ?? '' ) ) : '',
				'target'  => $is_custom && (bool) ( $item['target'] ?? false ),
			);
		}

		return $sanitized;
	}
}
