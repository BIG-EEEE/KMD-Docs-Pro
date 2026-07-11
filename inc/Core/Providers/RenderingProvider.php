<?php
/**
 * Rendering provider.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core\Providers;

use KMD\DocsPro\Core\Container;
use KMD\DocsPro\Core\TemplateLoader;
use KMD\DocsPro\Database\Schema;
use KMD\DocsPro\Models\Document;
use KMD\DocsPro\Repositories\DocumentRepository;
use KMD\DocsPro\Services\BreadcrumbService;
use KMD\DocsPro\Services\Caching\CacheKeys;
use KMD\DocsPro\Services\Caching\RenderCache;
use KMD\DocsPro\Services\DocumentViewFactory;
use KMD\DocsPro\Services\HeaderBuilder;
use KMD\DocsPro\Services\HeaderService;
use KMD\DocsPro\Services\HeadingProcessor;
use KMD\DocsPro\Services\HierarchyManager;
use KMD\DocsPro\Services\NavigationService;
use KMD\DocsPro\Services\RelatedContentService;
use KMD\DocsPro\Services\RenderingService;
use KMD\DocsPro\Services\SettingsService;
use KMD\DocsPro\Services\ShortcodeService;
use KMD\DocsPro\Services\ThemeService;
use KMD\DocsPro\Services\VersionGroupService;
use KMD\DocsPro\Support\Paths;
use KMD\DocsPro\Support\Timer;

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
		$container->singleton( HeaderBuilder::class );
		$container->singleton( HeaderService::class );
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

		$html = self::timed_render(
			$container,
			'single:' . $doc->id(),
			static fn (): string => $container->get( RenderCache::class )->remember_page(
				CacheKeys::render_page( $doc->id(), $doc->date_modified(), $doc->version_group() ),
				static fn (): string => self::build_single_html( $container, $doc )
			)
		);

		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $html is the fully self-escaping single-kmd-doc template's own output (see its inline ignores); RenderCache only stores/replays this same string, it never alters it.
	}

	/**
	 * Build the complete `single-kmd-doc` page HTML — the expensive body
	 * {@see self::render_single()} caches for anonymous readers via
	 * {@see RenderCache} (ROADMAP.md M9 "rendered document caching").
	 */
	private static function build_single_html( Container $container, Document $doc ): string {
		$view     = $container->get( DocumentViewFactory::class )->for_document( $doc );
		$renderer = $container->get( RenderingService::class );
		$settings = $container->get( SettingsService::class );
		$chrome   = self::chrome_view_model( $container, $doc );

		$show_breadcrumbs      = (bool) $settings->get( 'show_breadcrumbs', true );
		$show_prev_next        = (bool) $settings->get( 'show_prev_next', true );
		$show_toc              = (bool) $settings->get( 'show_toc', true );
		$show_reading_progress = (bool) $settings->get( 'show_reading_progress', true );
		$show_related          = (bool) $settings->get( 'show_related_articles', true );

		$view_model = array_merge(
			$chrome,
			array(
				'document'                 => $doc,
				'content_html'             => $view['content_html'],
				'toc'                      => $show_toc ? $view['toc'] : array(),
				'show_reading_progress'    => $show_reading_progress,
				'reading_history_enabled'  => (bool) $settings->get( 'reading_history_enabled', true ),
				'continue_reading_enabled' => (bool) $settings->get( 'continue_reading_enabled', true ),
				'breadcrumb_html'          => $show_breadcrumbs ? $renderer->render_partial(
					'breadcrumb',
					array(
						'breadcrumb_items' => $container->get( BreadcrumbService::class )->items_for(
							$doc,
							(string) $chrome['home_url'],
							__( 'Home', 'kmd-docs-pro' )
						),
					)
				) : '',
				'toc_rail_html'            => $show_toc ? $renderer->render_partial(
					'toc-rail',
					array(
						'toc'                  => $view['toc'],
						'document'             => $doc,
						'toc_behavior'         => $settings->get( 'toc_behavior', 'scrollspy' ),
						'show_feedback_widget' => (bool) $settings->get( 'show_feedback_widget', true ),
						'show_reading_time'    => (bool) $settings->get( 'show_reading_time', true ),
					)
				) : '',
				'related_html'             => $show_related ? $renderer->render_partial(
					'related-articles',
					array(
						'documents' => $container->get( RelatedContentService::class )->related(
							$doc,
							(int) $settings->get( 'related_articles_count', 5 )
						),
					)
				) : '',
				'prev_next_html'           => $show_prev_next ? $renderer->render_partial(
					'prev-next',
					array(
						'prev' => $view['prev'],
						'next' => $view['next'],
					)
				) : '',
			)
		);

		return $renderer->render( 'single-kmd-doc', $view_model );
	}

	/**
	 * Render and emit the full documentation archive/home page.
	 */
	private static function render_archive( Container $container ): void {
		$versions = $container->get( VersionGroupService::class );
		$version  = self::active_version_slug( null, $versions );

		$html = self::timed_render(
			$container,
			'archive:' . $version,
			static fn (): string => $container->get( RenderCache::class )->remember_page(
				CacheKeys::render_archive( $version ),
				static fn (): string => self::build_archive_html( $container )
			)
		);

		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $html is the fully self-escaping archive-kmd-doc template's own output (see its inline ignores); RenderCache only stores/replays this same string, it never alters it.
	}

	/**
	 * Run a render callback, firing `kmd_docs_pro/render/timing` with its
	 * elapsed time when the `debug_profiling_enabled` Performance setting is
	 * on (ROADMAP.md M9 "Developer Instrumentation" / "render hooks") — a
	 * no-op wrapper (just calls `$callback()`) otherwise, so this never adds
	 * overhead on a site that hasn't opted in.
	 *
	 * @param callable():string $callback Render callback.
	 */
	private static function timed_render( Container $container, string $label, callable $callback ): string {
		if ( ! (bool) $container->get( SettingsService::class )->get( 'debug_profiling_enabled', false ) ) {
			return $callback();
		}

		$timed = Timer::measure( $callback );

		/**
		 * Fires after a full page render, when debug profiling is enabled.
		 *
		 * @param string $label      `single:{doc_id}` or `archive:{version}`.
		 * @param float  $elapsed_ms Wall-clock milliseconds, including any
		 *                           cached-fetch time (a cache hit reports a
		 *                           near-zero value).
		 */
		do_action( 'kmd_docs_pro/render/timing', $label, $timed['elapsed_ms'] );

		return $timed['result'];
	}

	/**
	 * Build the complete documentation archive/home page HTML — the
	 * expensive body {@see self::render_archive()} caches for anonymous
	 * readers via {@see RenderCache} (ROADMAP.md M9 "rendered document
	 * caching").
	 */
	private static function build_archive_html( Container $container ): string {
		$documents = $container->get( DocumentViewFactory::class );
		$hierarchy = $container->get( HierarchyManager::class );
		$renderer  = $container->get( RenderingService::class );
		$chrome    = self::chrome_view_model( $container, null );

		$view_model = array_merge(
			$chrome,
			array(
				'tree'                     => $hierarchy->tree(),
				'popular'                  => $documents->popular(),
				'recently_updated'         => $documents->recently_updated(),
				'continue_reading_enabled' => (bool) $container->get( SettingsService::class )->get( 'continue_reading_enabled', true ),
			)
		);

		return $renderer->render( 'archive-kmd-doc', $view_model );
	}

	/**
	 * Shared page-chrome pieces (sidebar, topbar, theme) common to both the
	 * single-document and archive renders.
	 *
	 * @return array<string, mixed>
	 */
	private static function chrome_view_model( Container $container, ?Document $current ): array {
		$renderer = $container->get( RenderingService::class );
		$theme    = $container->get( ThemeService::class );
		$settings = $container->get( SettingsService::class );
		$versions = $container->get( VersionGroupService::class );
		$nav      = $container->get( NavigationService::class );
		$header   = $container->get( HeaderService::class );

		$site_name      = (string) $settings->get( 'documentation_title', __( 'Documentation', 'kmd-docs-pro' ) );
		$home_link      = get_post_type_archive_link( Schema::POST_TYPE );
		$home_url       = is_string( $home_link ) && '' !== $home_link ? $home_link : home_url( '/' );
		$version        = null !== $current ? $current->version_group() : '';
		$current_id     = null !== $current ? $current->id() : 0;
		$active_version = self::active_version_slug( $current, $versions );

		$version_options = array();

		foreach ( $versions->list() as $version_group ) {
			if ( $version_group->is_archived() ) {
				continue;
			}

			$version_options[] = array(
				'slug'  => $version_group->slug(),
				'label' => $version_group->label(),
			);
		}

		if ( array() !== $version_options && ! in_array( $active_version, array_column( $version_options, 'slug' ), true ) ) {
			array_unshift(
				$version_options,
				array(
					'slug'  => '',
					'label' => __( 'Default', 'kmd-docs-pro' ),
				)
			);
		}

		$search_enabled = (bool) $settings->get( 'search_enabled', true );
		$header_items   = $header->items();

		if ( ! $search_enabled ) {
			$header_items = array_values( array_filter( $header_items, static fn ( array $item ): bool => 'search' !== ( $item['type'] ?? '' ) ) );
		}

		$github_url       = (string) $settings->get( 'github_url', '' );
		$profile_url      = (string) $settings->get( 'profile_url', '' );
		$version_selector = (bool) $settings->get( 'version_selector_enabled', true );

		return array(
			'site_name'              => $site_name,
			'home_url'               => $home_url,
			'version'                => $version,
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
					'tree'                => $nav->tree_for( $active_version ),
					'current_id'          => $current_id,
					'sticky'              => $theme->sticky_sidebar(),
					'collapsed_default'   => (bool) $settings->get( 'sidebar_collapsed_default', false ),
					'mobile_actions_html' => $renderer->render_partial(
						'header-actions',
						array(
							'header_items'             => $header_items,
							'version_options'          => $version_options,
							'current_version_slug'     => $active_version,
							'version_selector_enabled' => $version_selector,
							'home_url'                 => $home_url,
							'github_url'               => $github_url,
							'profile_url'              => $profile_url,
						)
					),
					'footer_html'         => $renderer->render_partial(
						'footer',
						array(
							'support_label' => (string) $settings->get( 'support_label', __( 'Contact Support', 'kmd-docs-pro' ) ),
							'support_url'   => (string) $settings->get( 'support_url', '' ),
						)
					),
				)
			),
			'topbar_html'            => $renderer->render_partial(
				'topbar',
				array(
					'header_items'             => $header_items,
					'site_name'                => $site_name,
					'home_url'                 => $home_url,
					'version'                  => $version,
					'version_options'          => $version_options,
					'current_version_slug'     => $active_version,
					'version_selector_enabled' => $version_selector,
					'logo_url'                 => $theme->logo_url(),
					'logo_dark_url'            => $theme->logo_dark_url(),
					'github_url'               => $github_url,
					'profile_url'              => $profile_url,
				)
			),
			'search_modal_html'      => $search_enabled ? $renderer->render_partial(
				'search-modal',
				array(
					'debounce_ms'     => (int) $settings->get( 'search_debounce_ms', 250 ),
					'history_enabled' => (bool) $settings->get( 'search_history_enabled', true ),
				)
			) : '',
			'show_back_to_top'       => (bool) $settings->get( 'show_back_to_top', true ),
		);
	}

	/**
	 * The version whose navigation tree should be shown: a singular
	 * document's own version, or (on the archive) the `kmd_version` query
	 * var when it names a real version, else the site's configured default
	 * — falling back to '' (every untagged document) when no version group
	 * exists yet at all.
	 */
	private static function active_version_slug( ?Document $current, VersionGroupService $versions ): string {
		if ( null !== $current ) {
			return $current->version_group();
		}

		$requested = sanitize_key( (string) get_query_var( 'kmd_version', '' ) );

		if ( '' !== $requested && null !== $versions->find_by_slug( $requested ) ) {
			return $requested;
		}

		$default = $versions->default_version();

		return null !== $default ? $default->slug() : '';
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
