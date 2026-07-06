<?php
/**
 * Elementor integration provider.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core\Providers;

use Elementor\Elements_Manager;
use Elementor\Widgets_Manager;
use KMD\DocsPro\Core\Container;
use KMD\DocsPro\Database\Schema;
use KMD\DocsPro\Integrations\Elementor\ElementorContentResolver;
use KMD\DocsPro\Integrations\Elementor\ElementorSupport;
use KMD\DocsPro\Integrations\Elementor\ElementorWidgetRegistry;
use KMD\DocsPro\Integrations\Elementor\Widgets\AbstractKmdWidget;
use KMD\DocsPro\Integrations\Elementor\Widgets\AccordionWidget;
use KMD\DocsPro\Integrations\Elementor\Widgets\ApiEndpointWidget;
use KMD\DocsPro\Integrations\Elementor\Widgets\BadgeWidget;
use KMD\DocsPro\Integrations\Elementor\Widgets\ButtonWidget;
use KMD\DocsPro\Integrations\Elementor\Widgets\CalloutWidget;
use KMD\DocsPro\Integrations\Elementor\Widgets\CardGridWidget;
use KMD\DocsPro\Integrations\Elementor\Widgets\CardWidget;
use KMD\DocsPro\Integrations\Elementor\Widgets\CodeGroupWidget;
use KMD\DocsPro\Integrations\Elementor\Widgets\CodeWidget;
use KMD\DocsPro\Integrations\Elementor\Widgets\DividerWidget;
use KMD\DocsPro\Integrations\Elementor\Widgets\DownloadCardWidget;
use KMD\DocsPro\Integrations\Elementor\Widgets\FileAttachmentWidget;
use KMD\DocsPro\Integrations\Elementor\Widgets\GalleryWidget;
use KMD\DocsPro\Integrations\Elementor\Widgets\ImageComparisonWidget;
use KMD\DocsPro\Integrations\Elementor\Widgets\LinkPreviewWidget;
use KMD\DocsPro\Integrations\Elementor\Widgets\NoticeWidget;
use KMD\DocsPro\Integrations\Elementor\Widgets\StepsWidget;
use KMD\DocsPro\Integrations\Elementor\Widgets\TableWidget;
use KMD\DocsPro\Integrations\Elementor\Widgets\TabsWidget;
use KMD\DocsPro\Integrations\Elementor\Widgets\TimelineWidget;
use KMD\DocsPro\Services\SettingsService;

/**
 * The Elementor content-authoring-layer integration (ROADMAP.md M11.8): a
 * soft dependency — every method returns immediately when Elementor isn't
 * active (or the `elementor_enabled` setting is off), so this provider
 * registers zero hooks and resolves zero widgets/services beyond the one
 * dependency-free {@see ElementorSupport} checker (always bound, cheaply,
 * so anything can ask "is Elementor here") on every install that doesn't
 * have Elementor. See AI_MEMORY.md's M11.8 decision for the full
 * architecture: Elementor is content-only (the article body), never the
 * surrounding reader shell.
 *
 * Every widget resolves `Services\RenderingService`/`Support\Sanitizer`
 * (and, for a few, `Services\Media\*`) lazily, at render time, long after
 * every provider has both registered and booted — the exact same
 * no-ordering-constraint reasoning `BlocksProvider`'s docblock already
 * documents, so this provider's position in `Core\Plugin::PROVIDERS` is
 * unconstrained; it sits after `BlocksProvider` since it's the same kind of
 * "authoring surface" concern.
 */
final class ElementorProvider extends AbstractServiceProvider {

	/**
	 * Every concrete widget class, in panel-relevant order.
	 *
	 * @var list<class-string<AbstractKmdWidget>>
	 */
	private const WIDGETS = array(
		CalloutWidget::class,
		NoticeWidget::class,
		BadgeWidget::class,
		CardWidget::class,
		CardGridWidget::class,
		AccordionWidget::class,
		TabsWidget::class,
		StepsWidget::class,
		TimelineWidget::class,
		CodeWidget::class,
		CodeGroupWidget::class,
		ApiEndpointWidget::class,
		TableWidget::class,
		ButtonWidget::class,
		DividerWidget::class,
		DownloadCardWidget::class,
		FileAttachmentWidget::class,
		GalleryWidget::class,
		ImageComparisonWidget::class,
		LinkPreviewWidget::class,
	);

	/**
	 * {@inheritDoc}
	 */
	public function register( Container $container ): void {
		$container->singleton( ElementorSupport::class );

		if ( ! $container->get( ElementorSupport::class )->is_active() ) {
			return;
		}

		$container->singleton( ElementorContentResolver::class );

		foreach ( self::WIDGETS as $widget_class ) {
			$container->singleton( $widget_class );
		}

		$container->singleton(
			ElementorWidgetRegistry::class,
			static function ( Container $c ): ElementorWidgetRegistry {
				$registry = new ElementorWidgetRegistry();

				foreach ( self::WIDGETS as $widget_class ) {
					$registry->add( $c->get( $widget_class ) );
				}

				/**
				 * Filters the Elementor widget registry after every built-in KMD
				 * widget has been added, so an integration can register its own
				 * {@see AbstractKmdWidget} instances without touching this
				 * provider.
				 *
				 * @param ElementorWidgetRegistry $registry The widget registry.
				 */
				return apply_filters( 'kmd_docs_pro/elementor/register_widgets', $registry );
			}
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot( Container $container ): void {
		$support = $container->get( ElementorSupport::class );

		if ( ! $support->is_active() ) {
			return;
		}

		if ( ! (bool) $container->get( SettingsService::class )->get( 'elementor_enabled', true ) ) {
			return;
		}

		add_action( 'init', static fn () => add_post_type_support( Schema::POST_TYPE, 'elementor' ), 20 );

		add_action(
			'elementor/elements/categories_registered',
			static function ( Elements_Manager $manager ): void {
				$manager->add_category(
					'kmd-docs',
					array(
						'title' => __( 'KMD Docs', 'kmd-docs-pro' ),
						'icon'  => 'eicon-file-text',
					)
				);
			}
		);

		add_action(
			'elementor/widgets/register',
			static function ( Widgets_Manager $manager ) use ( $container ): void {
				$container->get( ElementorWidgetRegistry::class )->register_all( $manager );
			}
		);
	}
}
