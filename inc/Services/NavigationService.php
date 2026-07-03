<?php
/**
 * Navigation service.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services;

use KMD\DocsPro\Models\Document;
use KMD\DocsPro\Repositories\CategoryRepository;
use KMD\DocsPro\Repositories\DocumentRepository;
use KMD\DocsPro\Services\Caching\CacheKeys;
use KMD\DocsPro\Services\Caching\CacheManager;

/**
 * The sidebar's read-side (ROADMAP.md M8 "Automatic Navigation" +
 * "Sidebar Builder"): resolves a version's navigation tree, preferring a
 * manual {@see NavigationBuilder} override when one exists and otherwise
 * auto-generating from {@see HierarchyManager::tree()} filtered to that
 * version — with manual overrides always available as an escape hatch,
 * per the brief's "Allow manual overrides."
 *
 * Every node this service returns (whichever source it came from) is
 * normalized to one shape so `templates/partials/sidebar.php` never needs
 * to know which path produced it:
 *
 * `array{type: string, document: ?Document, label: string, url: string,
 * icon: string, children: list<self-same-shape>}`
 *
 * A document with an empty `version_group()` is treated as belonging to
 * whichever version is currently the site default — so a site with no
 * version groups configured yet (or documents never explicitly tagged)
 * keeps showing every document exactly as before M8, no regression and no
 * required migration step.
 */
final class NavigationService {

	private NavigationBuilder $builder;

	private HierarchyManager $hierarchy;

	private DocumentRepository $documents;

	private CategoryRepository $categories;

	private VersionGroupService $versions;

	private CacheManager $cache;

	public function __construct(
		NavigationBuilder $builder,
		HierarchyManager $hierarchy,
		DocumentRepository $documents,
		CategoryRepository $categories,
		VersionGroupService $versions,
		CacheManager $cache
	) {
		$this->builder    = $builder;
		$this->hierarchy  = $hierarchy;
		$this->documents  = $documents;
		$this->categories = $categories;
		$this->versions   = $versions;
		$this->cache      = $cache;
	}

	/**
	 * The navigation tree to render for a given version — cached per version
	 * ({@see CacheManager} pool `nav_tree`), since building it walks the full
	 * document hierarchy (ROADMAP.md M9 "navigation tree caching").
	 *
	 * @return list<array{type: string, document: ?Document, label: string, url: string, icon: string, children: array<mixed>}>
	 */
	public function tree_for( string $version_slug ): array {
		return $this->cache->remember(
			CacheKeys::POOL_NAV_TREE,
			CacheKeys::nav_tree( $version_slug ),
			function () use ( $version_slug ): array {
				if ( $this->builder->has_override( $version_slug ) ) {
					return $this->hydrate( $this->builder->get_tree( $version_slug ) );
				}

				return $this->auto_generate( $this->hierarchy->tree(), $version_slug );
			}
		);
	}

	/**
	 * Hydrate a manually-configured override tree into renderable nodes,
	 * dropping hidden nodes and any node whose referenced document/category
	 * no longer exists (a stale reference left behind by a since-deleted
	 * document — a broken sidebar entry is worse than a missing one).
	 *
	 * @param list<array<string, mixed>> $nodes Raw {@see NavigationBuilder} nodes.
	 * @return list<array{type: string, document: ?Document, label: string, url: string, icon: string, children: array<mixed>}>
	 */
	private function hydrate( array $nodes ): array {
		$hydrated = array();

		foreach ( $nodes as $node ) {
			if ( ! empty( $node['hidden'] ) ) {
				continue;
			}

			$type     = (string) ( $node['type'] ?? 'document' );
			$children = is_array( $node['children'] ?? null ) ? $this->hydrate( $node['children'] ) : array();

			if ( 'document' === $type ) {
				$document = $this->documents->find( absint( $node['id'] ?? 0 ) );

				if ( null === $document || 'publish' !== $document->status() ) {
					continue;
				}

				$hydrated[] = array(
					'type'     => 'document',
					'document' => $document,
					'label'    => '' !== (string) ( $node['label'] ?? '' ) ? (string) $node['label'] : $document->title(),
					'url'      => (string) get_permalink( $document->id() ),
					'icon'     => '' !== (string) ( $node['icon'] ?? '' ) ? (string) $node['icon'] : $document->icon(),
					'children' => $children,
				);

				continue;
			}

			if ( 'category' === $type ) {
				$category = $this->categories->find( absint( $node['id'] ?? 0 ) );

				if ( null === $category ) {
					continue;
				}

				$term_link = get_term_link( $category->id() );

				$hydrated[] = array(
					'type'     => 'category',
					'document' => null,
					'label'    => '' !== (string) ( $node['label'] ?? '' ) ? (string) $node['label'] : $category->name(),
					'url'      => is_string( $term_link ) ? $term_link : '',
					'icon'     => (string) ( $node['icon'] ?? '' ),
					'children' => $children,
				);

				continue;
			}

			// 'link' and 'heading' nodes carry their own label/url as-authored.
			$hydrated[] = array(
				'type'     => $type,
				'document' => null,
				'label'    => (string) ( $node['label'] ?? '' ),
				'url'      => 'link' === $type ? (string) ( $node['url'] ?? '' ) : '',
				'icon'     => (string) ( $node['icon'] ?? '' ),
				'children' => $children,
			);
		}

		return $hydrated;
	}

	/**
	 * Auto-generate a normalized tree from the hierarchy tree, filtered to
	 * documents belonging to `$version_slug` (an empty `version_group()` is
	 * treated as belonging to the default version — see class docblock).
	 *
	 * @param list<array{document: Document, children: array<mixed>}> $tree_nodes Raw {@see HierarchyManager::tree()} nodes.
	 * @return list<array{type: string, document: ?Document, label: string, url: string, icon: string, children: array<mixed>}>
	 */
	private function auto_generate( array $tree_nodes, string $version_slug ): array {
		$normalized = array();

		foreach ( $tree_nodes as $node ) {
			$document = $node['document'];

			if ( $document->is_hidden() ) {
				continue;
			}

			if ( ! $this->belongs_to_version( $document, $version_slug ) ) {
				continue;
			}

			$normalized[] = array(
				'type'     => 'document',
				'document' => $document,
				'label'    => $document->title(),
				'url'      => (string) get_permalink( $document->id() ),
				'icon'     => $document->icon(),
				'children' => $this->auto_generate( $node['children'], $version_slug ),
			);
		}

		return $normalized;
	}

	/**
	 * Whether a document belongs to a version, treating an untagged
	 * (`version_group() === ''`) document as belonging to whichever version
	 * is currently the site default — so existing M1–M7 content (created
	 * before version groups existed) keeps appearing in the sidebar even
	 * after an admin configures and defaults a real version group.
	 */
	private function belongs_to_version( Document $document, string $version_slug ): bool {
		if ( $document->version_group() === $version_slug ) {
			return true;
		}

		if ( '' !== $document->version_group() ) {
			return false;
		}

		$default = $this->versions->default_version();

		return null === $default ? '' === $version_slug : $default->slug() === $version_slug;
	}
}
