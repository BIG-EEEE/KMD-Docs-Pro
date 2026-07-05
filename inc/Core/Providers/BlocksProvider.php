<?php
/**
 * Blocks provider.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core\Providers;

use KMD\DocsPro\Admin\ShortcodeMigrationTool;
use KMD\DocsPro\Blocks\AccordionBlock;
use KMD\DocsPro\Blocks\AccordionItemBlock;
use KMD\DocsPro\Blocks\ApiEndpointBlock;
use KMD\DocsPro\Blocks\BadgeBlock;
use KMD\DocsPro\Blocks\BlockCommentBuilder;
use KMD\DocsPro\Blocks\BlockRegistry;
use KMD\DocsPro\Blocks\ButtonBlock;
use KMD\DocsPro\Blocks\CalloutBlock;
use KMD\DocsPro\Blocks\CardBlock;
use KMD\DocsPro\Blocks\CardGridBlock;
use KMD\DocsPro\Blocks\CodeBlock;
use KMD\DocsPro\Blocks\CodeGroupBlock;
use KMD\DocsPro\Blocks\Contracts\Block;
use KMD\DocsPro\Blocks\DividerBlock;
use KMD\DocsPro\Blocks\DocumentationPatterns;
use KMD\DocsPro\Blocks\PatternRegistry;
use KMD\DocsPro\Blocks\TabBlock;
use KMD\DocsPro\Blocks\TableBlock;
use KMD\DocsPro\Blocks\TableCellBlock;
use KMD\DocsPro\Blocks\TableRowBlock;
use KMD\DocsPro\Blocks\TabsBlock;
use KMD\DocsPro\Core\Config;
use KMD\DocsPro\Core\Container;
use KMD\DocsPro\Services\AssetService;
use KMD\DocsPro\Services\ShortcodeMigrator;

/**
 * The Gutenberg block framework (ROADMAP.md M5): binds every block, wires
 * the shared editor script/style handles each block's `block.json`
 * references by name, registers the "KMD Docs Pro" inserter category, and
 * registers every block with WordPress core on `init`.
 *
 * Every block is dynamic — see {@see \KMD\DocsPro\Blocks\Contracts\Block}'s
 * docblock — so this provider's `boot()` never touches the reader/rendering
 * pipeline at all; blocks render through the exact same
 * `Services\RenderingService::render_component()` partials M3's shortcodes
 * use (AI_MEMORY.md D-026), so nothing here can regress M1-M4 behavior.
 */
final class BlocksProvider extends AbstractServiceProvider {

	/**
	 * Every concrete block class, in inserter-relevant order. Adding a block
	 * (see `AbstractBlock`'s docblock for the three steps) means adding its
	 * class here and nowhere else in this provider.
	 *
	 * @var list<class-string<Block>>
	 */
	private const BLOCKS = array(
		CalloutBlock::class,
		BadgeBlock::class,
		DividerBlock::class,
		CardBlock::class,
		CardGridBlock::class,
		AccordionBlock::class,
		AccordionItemBlock::class,
		TabsBlock::class,
		TabBlock::class,
		CodeBlock::class,
		CodeGroupBlock::class,
		ApiEndpointBlock::class,
		TableBlock::class,
		TableRowBlock::class,
		TableCellBlock::class,
		ButtonBlock::class,
	);

	/**
	 * {@inheritDoc}
	 */
	public function register( Container $container ): void {
		foreach ( self::BLOCKS as $block_class ) {
			$container->singleton( $block_class );
		}

		$container->singleton( BlockCommentBuilder::class );
		$container->singleton( ShortcodeMigrator::class );
		$container->singleton( ShortcodeMigrationTool::class );
		$container->singleton( DocumentationPatterns::class );

		$container->singleton(
			BlockRegistry::class,
			static function ( Container $c ): BlockRegistry {
				$registry = new BlockRegistry();

				foreach ( self::BLOCKS as $block_class ) {
					$registry->add( $c->get( $block_class ) );
				}

				/**
				 * Filters the block registry after every built-in block has been
				 * added, so an integration can register its own {@see Block}
				 * instances without touching this provider.
				 *
				 * @param BlockRegistry $registry The block registry.
				 */
				return apply_filters( 'kmd_docs_pro/blocks/register', $registry );
			}
		);

		$container->singleton(
			PatternRegistry::class,
			static function ( Container $c ): PatternRegistry {
				$registry = new PatternRegistry();

				$c->get( DocumentationPatterns::class )->register_all( $registry );

				/**
				 * Filters the pattern registry after every built-in pattern has
				 * been added, so an integration can register its own patterns
				 * without touching this provider.
				 *
				 * @param PatternRegistry $registry The pattern registry.
				 */
				return apply_filters( 'kmd_docs_pro/blocks/register_patterns', $registry );
			}
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot( Container $container ): void {
		add_filter( 'block_categories_all', array( $this, 'register_category' ) );

		if ( is_admin() ) {
			$container->get( ShortcodeMigrationTool::class )->register_hooks();
		}

		add_action(
			'init',
			static function () use ( $container ): void {
				self::register_assets( $container );
			},
			5
		);

		add_action(
			'init',
			static function () use ( $container ): void {
				$container->get( BlockRegistry::class )->register_all();
				$container->get( PatternRegistry::class )->register_all();
			},
			10
		);
	}

	/**
	 * Add the "KMD Docs Pro" category to the block inserter, placed first so
	 * every block this plugin ships is easy to find in one place rather than
	 * scattered across core's generic categories.
	 *
	 * @param array<int, array{slug: string, title: string, icon?: string|null}> $categories Existing categories.
	 * @return array<int, array{slug: string, title: string, icon?: string|null}>
	 */
	public function register_category( array $categories ): array {
		return array_merge(
			array(
				array(
					'slug'  => 'kmd-docs-pro',
					'title' => __( 'KMD Docs Pro', 'kmd-docs-pro' ),
					'icon'  => 'book-alt',
				),
			),
			$categories
		);
	}

	/**
	 * Register (not enqueue — `register_block_type()`'s `editorScript`/
	 * `style`/`editorStyle` string-handle references only take effect for
	 * handles that already exist) the editor script and both stylesheets
	 * every block's `block.json` points at. Must run before the `init`
	 * priority 10 callback that calls `register_block_type()`.
	 */
	private static function register_assets( Container $container ): void {
		$assets = $container->get( AssetService::class );
		$config = $container->get( Config::class );

		$assets->register_entry(
			'kmd-docs-pro-editor',
			(string) $config->get( 'app.assets.entries.editor', '' ),
			// Exactly the `@wordpress/*` packages assets/ts/editor actually
			// imports (see vite.config.js's WORDPRESS_EXPORTS) — WordPress's
			// own script registrations already declare each of these
			// handles' further transitive dependencies (e.g. `wp-components`
			// on `wp-primitives`), so nothing beyond direct imports is listed.
			array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' )
		);
		$assets->register_style(
			'kmd-docs-pro-frontend-style',
			(string) $config->get( 'app.assets.entries.frontend_style', '' )
		);
		$assets->register_style(
			'kmd-docs-pro-editor-style',
			(string) $config->get( 'app.assets.entries.editor_style', '' )
		);
	}
}
