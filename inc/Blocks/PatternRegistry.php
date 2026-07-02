<?php
/**
 * Block pattern registry.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Blocks;

/**
 * Holds every registered block pattern (and the one pattern category they
 * live in) and registers them with WordPress core's own pattern registry
 * (`register_block_pattern()` / `register_block_pattern_category()`).
 *
 * A plain domain object mirroring {@see BlockRegistry}'s shape for the same
 * reasons documented there — kept separate from
 * {@see \KMD\DocsPro\Core\Providers\BlocksProvider}, and the seam the
 * `kmd_docs_pro/blocks/register_patterns` filter hangs off of so an
 * integration can add its own patterns without touching that provider.
 */
final class PatternRegistry {

	/**
	 * @var array<string, array{slug: string, label: string}>
	 */
	private array $categories = array();

	/**
	 * @var array<string, array<string, mixed>>
	 */
	private array $patterns = array();

	/**
	 * Register a pattern category. Re-adding the same slug replaces the
	 * earlier definition rather than double-registering.
	 */
	public function add_category( string $slug, string $label ): void {
		$this->categories[ $slug ] = array(
			'slug'  => $slug,
			'label' => $label,
		);
	}

	/**
	 * Add a pattern, keyed by its name so re-adding the same pattern never
	 * double-registers.
	 *
	 * @param array<string, mixed> $args {@see register_block_pattern()}'s `$args`.
	 */
	public function add( string $name, array $args ): void {
		$this->patterns[ $name ] = $args;
	}

	/**
	 * Every registered pattern, keyed by name.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function all(): array {
		return $this->patterns;
	}

	/**
	 * Register every category and pattern with WordPress core (`init` hook
	 * — the standard timing both registration functions document).
	 */
	public function register_all(): void {
		foreach ( $this->categories as $category ) {
			register_block_pattern_category( $category['slug'], array( 'label' => $category['label'] ) );
		}

		foreach ( $this->patterns as $name => $args ) {
			register_block_pattern( $name, $args );
		}
	}
}
