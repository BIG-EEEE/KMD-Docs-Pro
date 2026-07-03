<?php
/**
 * Navigation builder.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services;

/**
 * Stores and validates the manual sidebar-navigation override tree
 * (ROADMAP.md M8 "Sidebar Builder") — one tree per version group (an empty
 * string key means "the default/unversioned tree"). Unlimited nesting,
 * collapsible groups (a node with children), section headings, hidden
 * items, external links, icons, and explicit ordering (array order) are all
 * just properties of this same recursive node shape:
 *
 * `array{type: 'document'|'category'|'link'|'heading', id?: int, label?:
 * string, url?: string, icon?: string, hidden?: bool, children?: array}`
 *
 * When no override exists for a version, {@see NavigationService} falls
 * back to the fully automatic tree ({@see HierarchyManager::tree()}) — the
 * builder never needs to be used for the plugin to have working navigation.
 */
final class NavigationBuilder {

	private const OPTION_KEY = 'navigation_overrides';

	private const NODE_TYPES = array( 'document', 'category', 'link', 'heading' );

	/**
	 * Recursive nesting is capped so a malformed/adversarial payload can't
	 * exhaust memory building an effectively unbounded tree.
	 */
	private const MAX_DEPTH = 12;

	private Options $options;

	public function __construct( Options $options ) {
		$this->options = $options;
	}

	/**
	 * The raw override tree for a version (or the default tree when
	 * `$version_slug` is ''), or `[]` when nothing has been configured.
	 *
	 * @return list<array<string, mixed>>
	 */
	public function get_tree( string $version_slug ): array {
		$stored = $this->options->get( self::OPTION_KEY, array() );

		if ( ! is_array( $stored ) || ! isset( $stored[ $version_slug ] ) || ! is_array( $stored[ $version_slug ] ) ) {
			return array();
		}

		return $stored[ $version_slug ];
	}

	/**
	 * Whether a manual override tree has been configured for a version.
	 */
	public function has_override( string $version_slug ): bool {
		return array() !== $this->get_tree( $version_slug );
	}

	/**
	 * Validate and persist a version's override tree.
	 *
	 * @param list<array<string, mixed>> $tree Raw tree, e.g. from an admin JS payload.
	 */
	public function save_tree( string $version_slug, array $tree ): void {
		$stored                  = $this->options->get( self::OPTION_KEY, array() );
		$stored                  = is_array( $stored ) ? $stored : array();
		$stored[ $version_slug ] = $this->sanitize_nodes( $tree, 0 );

		$this->options->set( self::OPTION_KEY, $stored );
		self::fire_changed( $version_slug );
	}

	/**
	 * Remove a version's override tree, reverting it to fully automatic
	 * navigation.
	 */
	public function delete_tree( string $version_slug ): void {
		$stored = $this->options->get( self::OPTION_KEY, array() );

		if ( ! is_array( $stored ) ) {
			return;
		}

		unset( $stored[ $version_slug ] );
		$this->options->set( self::OPTION_KEY, $stored );
		self::fire_changed( $version_slug );
	}

	/**
	 * Fires whenever a version's override tree is saved or reset, so
	 * {@see \KMD\DocsPro\Services\Caching\CacheInvalidator} can invalidate
	 * that version's cached navigation/sidebar without this class needing to
	 * depend on the caching layer directly.
	 */
	private static function fire_changed( string $version_slug ): void {
		/**
		 * Fires after a version's manual navigation override tree is saved or reset.
		 *
		 * @param string $version_slug The affected version slug ('' = default/unversioned).
		 */
		do_action( 'kmd_docs_pro/navigation/overrides_saved', $version_slug );
	}

	/**
	 * Every version slug with a configured override.
	 *
	 * @return list<string>
	 */
	public function overridden_versions(): array {
		$stored = $this->options->get( self::OPTION_KEY, array() );

		return is_array( $stored ) ? array_keys( $stored ) : array();
	}

	/**
	 * Recursively validate/sanitize a list of raw nodes.
	 *
	 * @param list<array<string, mixed>> $nodes Raw nodes.
	 * @return list<array{type: string, id: int, label: string, url: string, icon: string, hidden: bool, children: array<mixed>}>
	 */
	private function sanitize_nodes( array $nodes, int $depth ): array {
		if ( $depth >= self::MAX_DEPTH ) {
			return array();
		}

		$sanitized = array();

		foreach ( $nodes as $node ) {
			if ( ! is_array( $node ) ) {
				continue;
			}

			$type = is_string( $node['type'] ?? null ) && in_array( $node['type'], self::NODE_TYPES, true )
				? $node['type']
				: 'document';

			$children = is_array( $node['children'] ?? null ) ? $this->sanitize_nodes( $node['children'], $depth + 1 ) : array();

			$sanitized[] = array(
				'type'     => $type,
				'id'       => absint( $node['id'] ?? 0 ),
				'label'    => sanitize_text_field( (string) ( $node['label'] ?? '' ) ),
				'url'      => 'link' === $type ? esc_url_raw( (string) ( $node['url'] ?? '' ) ) : '',
				'icon'     => sanitize_key( (string) ( $node['icon'] ?? '' ) ),
				'hidden'   => (bool) ( $node['hidden'] ?? false ),
				'children' => $children,
			);
		}

		return $sanitized;
	}
}
