<?php
/**
 * Abstract block.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Blocks;

use KMD\DocsPro\Blocks\Contracts\Block;
use KMD\DocsPro\Support\Paths;

/**
 * Convenience base for every block: derives {@see Block::name()} and
 * {@see Block::metadata_path()} from a single `SLUG` constant each subclass
 * declares, so a concrete block class only has to implement `render()` and
 * whatever service dependencies it needs — the exact same "convenience base
 * + one required method" shape as
 * {@see \KMD\DocsPro\Core\Providers\AbstractServiceProvider}.
 *
 * Adding a new block means: create `blocks/{slug}/block.json`, create one
 * class here declaring `protected const SLUG = '{slug}';` and a `render()`
 * method, then register the class in {@see \KMD\DocsPro\Core\Providers\BlocksProvider}.
 * Nothing else in the framework needs to change — this is the "modular
 * block registration system" the M5 brief asks for.
 */
abstract class AbstractBlock implements Block {

	/**
	 * Block slug (without the `kmd-docs-pro/` namespace prefix) — also the
	 * directory name under `blocks/`. Every concrete subclass must override this.
	 */
	protected const SLUG = '';

	private Paths $paths;

	public function __construct( Paths $paths ) {
		$this->paths = $paths;
	}

	/**
	 * {@inheritDoc}
	 */
	public function name(): string {
		return 'kmd-docs-pro/' . static::SLUG;
	}

	/**
	 * {@inheritDoc}
	 */
	public function metadata_path(): string {
		return $this->paths->blocks( static::SLUG );
	}
}
