<?php
/**
 * Header layout resolution.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services;

/**
 * Resolves the ordered list of top-bar items to render — the manual
 * {@see HeaderBuilder} override when one is configured, otherwise the fixed
 * default order every install has always rendered. Mirrors
 * {@see NavigationService::tree_for()}'s "override or auto" shape for the
 * sidebar, one level simpler since the header has no per-version variation
 * and no nesting.
 */
final class HeaderService {

	private HeaderBuilder $builder;

	public function __construct( HeaderBuilder $builder ) {
		$this->builder = $builder;
	}

	/**
	 * Whether a manual layout override is configured.
	 */
	public function has_override(): bool {
		return $this->builder->has_override();
	}

	/**
	 * @return list<array{type: string, enabled: bool, label: string, url: string, icon: string, target: bool}>
	 */
	public function items(): array {
		return $this->has_override() ? $this->builder->get_layout() : self::default_items();
	}

	/**
	 * The fixed order every install renders until an admin configures a
	 * Header Builder override — identical to the top bar's original,
	 * hardcoded markup order.
	 *
	 * @return list<array{type: string, enabled: bool, label: string, url: string, icon: string, target: bool}>
	 */
	public static function default_items(): array {
		return array_map(
			static fn ( string $type ): array => array(
				'type'    => $type,
				'enabled' => true,
				'label'   => '',
				'url'     => '',
				'icon'    => '',
				'target'  => false,
			),
			HeaderBuilder::BUILT_IN_TYPES
		);
	}

	/**
	 * Built-in type catalog for the admin "add item back" picker — label
	 * only; each type's live content is resolved in `templates/partials/topbar.php`.
	 *
	 * @return list<array{type: string, label: string}>
	 */
	public static function built_in_catalog(): array {
		return array(
			array(
				'type'  => 'brand',
				'label' => __( 'Brand / Logo', 'kmd-docs-pro' ),
			),
			array(
				'type'  => 'version',
				'label' => __( 'Version Selector', 'kmd-docs-pro' ),
			),
			array(
				'type'  => 'search',
				'label' => __( 'Search', 'kmd-docs-pro' ),
			),
			array(
				'type'  => 'integration_links',
				'label' => __( 'Integration Links', 'kmd-docs-pro' ),
			),
			array(
				'type'  => 'theme_toggle',
				'label' => __( 'Theme Toggle', 'kmd-docs-pro' ),
			),
			array(
				'type'  => 'github',
				'label' => __( 'GitHub Button', 'kmd-docs-pro' ),
			),
			array(
				'type'  => 'profile',
				'label' => __( 'Profile Button', 'kmd-docs-pro' ),
			),
		);
	}
}
