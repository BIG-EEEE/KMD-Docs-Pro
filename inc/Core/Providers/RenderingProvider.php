<?php
/**
 * Rendering provider.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core\Providers;

use KMD\DocsPro\Core\Config;
use KMD\DocsPro\Core\Container;
use KMD\DocsPro\Core\TemplateLoader;
use KMD\DocsPro\Database\Schema;
use KMD\DocsPro\Models\Document;
use KMD\DocsPro\Repositories\DocumentRepository;
use KMD\DocsPro\Services\DocumentViewFactory;
use KMD\DocsPro\Services\HeadingProcessor;
use KMD\DocsPro\Services\HierarchyManager;
use KMD\DocsPro\Services\RenderingService;
use KMD\DocsPro\Services\SettingsService;
use KMD\DocsPro\Services\ShortcodeService;
use KMD\DocsPro\Services\ThemeService;
use KMD\DocsPro\Support\IconSprite;
use KMD\DocsPro\Support\Paths;

/**
 * The Reader Frontend (ROADMAP.md M3): owns the rendering pipeline bindings,
 * the content-component shortcodes, and the `template_redirect` takeover
 * that renders a `kmd_doc` singular view or the documentation archive as a
 * complete, self-contained page (see `templates/single-kmd-doc.php`'s
 * docblock for why `template_redirect` + exit rather than `template_include`).
 */
final class RenderingProvider extends AbstractServiceProvider {

	/**
	 * {@inheritDoc}
	 */
	public function register( Container $container ): void {
		$container->singleton(
			TemplateLoader::class,
			static fn ( Container $c ): TemplateLoader => new TemplateLoader( $c->get( Paths::class )->join( 'templates' ) )
		);

		$container->singleton( RenderingService::class );
		$container->singleton( ThemeService::class );
		$container->singleton( HeadingProcessor::class );
		$container->singleton( DocumentViewFactory::class );
		$container->singleton( ShortcodeService::class );
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot( Container $container ): void {
		$container->get( ShortcodeService::class )->register_hooks();

		add_filter(
			'kmd_docs_pro/is_reader_context',
			static fn ( bool $is_reader ): bool => $is_reader || is_post_type_archive( Schema::POST_TYPE )
		);

		add_action(
			'template_redirect',
			static function () use ( $container ): void {
				if ( is_singular( Schema::POST_TYPE ) ) {
					self::render_single( $container );

					exit;
				}

				if ( is_post_type_archive( Schema::POST_TYPE ) ) {
					self::render_archive( $container );

					exit;
				}
			}
		);
	}

	/**
	 * Render and emit the full `single-kmd-doc` page.
	 */
	private static function render_single( Container $container ): void {
		$doc = $container->get( DocumentRepository::class )->find( get_queried_object_id() );

		if ( null === $doc ) {
			return;
		}

		$view     = $container->get( DocumentViewFactory::class )->for_document( $doc );
		$renderer = $container->get( RenderingService::class );
		$settings = $container->get( SettingsService::class );
		$chrome   = self::chrome_view_model( $container, $doc );

		$show_breadcrumbs      = (bool) $settings->get( 'show_breadcrumbs', true );
		$show_prev_next        = (bool) $settings->get( 'show_prev_next', true );
		$show_toc              = (bool) $settings->get( 'show_toc', true );
		$show_reading_progress = (bool) $settings->get( 'show_reading_progress', true );

		$view_model = array_merge(
			$chrome,
			array(
				'document'              => $doc,
				'content_html'          => $view['content_html'],
				'toc'                   => $show_toc ? $view['toc'] : array(),
				'show_reading_progress' => $show_reading_progress,
				'breadcrumb_html'       => $show_breadcrumbs ? $renderer->render_partial(
					'breadcrumb',
					array(
						'breadcrumb' => $view['breadcrumb'],
						'document'   => $doc,
						'home_url'   => $chrome['home_url'],
						'home_label' => __( 'Home', 'kmd-docs-pro' ),
					)
				) : '',
				'toc_rail_html'         => $show_toc ? $renderer->render_partial(
					'toc-rail',
					array(
						'toc'                  => $view['toc'],
						'document'             => $doc,
						'toc_behavior'         => $settings->get( 'toc_behavior', 'scrollspy' ),
						'show_feedback_widget' => (bool) $settings->get( 'show_feedback_widget', true ),
					)
				) : '',
				'prev_next_html'        => $show_prev_next ? $renderer->render_partial(
					'prev-next',
					array(
						'prev' => $view['prev'],
						'next' => $view['next'],
					)
				) : '',
			)
		);

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fully self-escaping template (templates/single-kmd-doc.php); see its own inline ignores.
		echo $renderer->render( 'single-kmd-doc', $view_model );
	}

	/**
	 * Render and emit the full documentation archive/home page.
	 */
	private static function render_archive( Container $container ): void {
		$documents = $container->get( DocumentViewFactory::class );
		$hierarchy = $container->get( HierarchyManager::class );
		$renderer  = $container->get( RenderingService::class );
		$chrome    = self::chrome_view_model( $container, null );

		$view_model = array_merge(
			$chrome,
			array(
				'tree'             => $hierarchy->tree(),
				'popular'          => $documents->popular(),
				'recently_updated' => $documents->recently_updated(),
			)
		);

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fully self-escaping template (templates/archive-kmd-doc.php); see its own inline ignores.
		echo $renderer->render( 'archive-kmd-doc', $view_model );
	}

	/**
	 * Shared page-chrome pieces (sidebar, topbar, theme, icon sprite) common
	 * to both the single-document and archive renders.
	 *
	 * @return array<string, mixed>
	 */
	private static function chrome_view_model( Container $container, ?Document $current ): array {
		$renderer  = $container->get( RenderingService::class );
		$theme     = $container->get( ThemeService::class );
		$hierarchy = $container->get( HierarchyManager::class );
		$config    = $container->get( Config::class );
		$sprite    = $container->get( IconSprite::class );
		$settings  = $container->get( SettingsService::class );

		$site_name  = (string) $config->get( 'app.name', 'Documentation' );
		$home_link  = get_post_type_archive_link( Schema::POST_TYPE );
		$home_url   = is_string( $home_link ) && '' !== $home_link ? $home_link : home_url( '/' );
		$version    = null !== $current ? $current->version_group() : '';
		$current_id = null !== $current ? $current->id() : 0;

		return array(
			'site_name'              => $site_name,
			'home_url'               => $home_url,
			'version'                => $version,
			'icon_sprite'            => $sprite->inline(),
			'theme_bootstrap_script' => $theme->bootstrap_script(),
			'theme_inline_style'     => $theme->inline_style(),
			'theme_density'          => $theme->density(),
			'theme_font_scale'       => $theme->font_scale(),
			'theme_typography'       => $theme->typography(),
			'favicon_url'            => $theme->favicon_url(),
			'custom_css'             => (string) $settings->get( 'custom_css', '' ),
			'debug_comment'          => self::debug_comment( $settings ),
			'sidebar_html'           => $renderer->render_partial(
				'sidebar',
				array(
					'tree'              => $hierarchy->tree(),
					'current_id'        => $current_id,
					'site_name'         => $site_name,
					'home_url'          => $home_url,
					'version'           => $version,
					'logo_url'          => $theme->logo_url(),
					'logo_dark_url'     => $theme->logo_dark_url(),
					'sticky'            => $theme->sticky_sidebar(),
					'collapsed_default' => (bool) $settings->get( 'sidebar_collapsed_default', false ),
				)
			),
			'topbar_html'            => $renderer->render_partial( 'topbar' ),
			'search_modal_html'      => $renderer->render_partial(
				'search-modal',
				array(
					'debounce_ms'     => (int) $settings->get( 'search_debounce_ms', 250 ),
					'history_enabled' => (bool) $settings->get( 'search_history_enabled', true ),
				)
			),
		);
	}

	/**
	 * A `<!-- KMD Docs Pro rendered in Xms -->` comment when the Advanced
	 * "debug mode" setting is on, else ''.
	 */
	private static function debug_comment( SettingsService $settings ): string {
		if ( ! (bool) $settings->get( 'debug_mode', false ) ) {
			return '';
		}

		$request_start = isset( $_SERVER['REQUEST_TIME_FLOAT'] ) ? (float) $_SERVER['REQUEST_TIME_FLOAT'] : microtime( true );
		$elapsed_ms    = ( microtime( true ) - $request_start ) * 1000;

		return sprintf( '<!-- KMD Docs Pro rendered in %sms -->', number_format( $elapsed_ms, 2 ) );
	}
}
