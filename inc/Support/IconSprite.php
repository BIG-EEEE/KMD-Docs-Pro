<?php
/**
 * Icon sprite loader.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Support;

use KMD\DocsPro\Services\Caching\CacheKeys;
use KMD\DocsPro\Services\Caching\CacheManager;

/**
 * Reads and caches the plugin's inline SVG icon sprite
 * (`assets/icons/sprite.svg`) for embedding once at the top of a page's own
 * HTML document — `<use href="#kmd-icon-x">` only resolves against symbols
 * already present in the *same* DOM document, so every admin page and the
 * M3 reader page each embed it once themselves (there is no cross-document/
 * cross-iframe sharing possible, the same limitation M5's block-editor
 * canvas iframe ran into).
 *
 * Extracted from `Core\Providers\RenderingProvider`'s original inline
 * `Filesystem::read()` call (M3) so the M6 admin pages reuse the exact same
 * read-and-cache logic rather than duplicating it (hard rule: no
 * duplicated logic). Bound as a singleton by `Core\Providers\AssetProvider`
 * so the read only happens once per request no matter how many pages/
 * partials ask for it; the file's contents are additionally cached across
 * requests via {@see CacheManager} (pool `icon_sprite`, ROADMAP.md M9 "icon
 * sprite caching") with a long TTL, since this file only ever changes on a
 * plugin update.
 */
final class IconSprite {

	private Filesystem $filesystem;

	private Paths $paths;

	private CacheManager $cache;

	private ?string $cached = null;

	public function __construct( Filesystem $filesystem, Paths $paths, CacheManager $cache ) {
		$this->filesystem = $filesystem;
		$this->paths      = $paths;
		$this->cache      = $cache;
	}

	/**
	 * The sprite's raw, already-safe SVG markup (self-authored, never user
	 * input), or '' if the file is missing.
	 */
	public function inline(): string {
		if ( null === $this->cached ) {
			$this->cached = $this->cache->remember(
				CacheKeys::POOL_ICON_SPRITE,
				CacheKeys::suffix( array( KMD_DOCS_PRO_VERSION ) ),
				function (): string {
					$contents = $this->filesystem->read( $this->paths->join( 'assets/icons/sprite.svg' ) );

					return null !== $contents ? $contents : '';
				}
			);
		}

		return $this->cached;
	}
}
