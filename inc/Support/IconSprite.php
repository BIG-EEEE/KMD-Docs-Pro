<?php
/**
 * Icon sprite loader.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Support;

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
 * partials ask for it.
 */
final class IconSprite {

	private Filesystem $filesystem;

	private Paths $paths;

	private ?string $cached = null;

	public function __construct( Filesystem $filesystem, Paths $paths ) {
		$this->filesystem = $filesystem;
		$this->paths      = $paths;
	}

	/**
	 * The sprite's raw, already-safe SVG markup (self-authored, never user
	 * input), or '' if the file is missing.
	 */
	public function inline(): string {
		if ( null === $this->cached ) {
			$contents     = $this->filesystem->read( $this->paths->join( 'assets/icons/sprite.svg' ) );
			$this->cached = null !== $contents ? $contents : '';
		}

		return $this->cached;
	}
}
