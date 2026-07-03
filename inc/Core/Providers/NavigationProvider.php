<?php
/**
 * Navigation provider.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core\Providers;

use KMD\DocsPro\Core\Container;
use KMD\DocsPro\Services\BreadcrumbService;
use KMD\DocsPro\Services\LinkAuditService;
use KMD\DocsPro\Services\NavigationBuilder;
use KMD\DocsPro\Services\NavigationService;
use KMD\DocsPro\Services\ReadingHistoryService;
use KMD\DocsPro\Services\RedirectService;
use KMD\DocsPro\Services\RelatedContentService;
use KMD\DocsPro\Services\VersionGroupService;

/**
 * Navigation Intelligence & Version Management (ROADMAP.md M8): binds every
 * new M8 service and resolves redirects on a 404 before WordPress ever
 * shows its default "not found" page — rendering itself stays exactly
 * where it already lives (`Core\Providers\RenderingProvider`'s
 * `template_redirect` takeover for `kmd_doc` singular/archive requests);
 * this provider only adds a second, earlier `template_redirect` callback
 * that runs solely on a genuine 404, so it can never intercept a request
 * `RenderingProvider` would otherwise have rendered.
 */
final class NavigationProvider extends AbstractServiceProvider {

	/**
	 * {@inheritDoc}
	 */
	public function register( Container $container ): void {
		$container->singleton( VersionGroupService::class );
		$container->singleton( RedirectService::class );
		$container->singleton( NavigationBuilder::class );
		$container->singleton( NavigationService::class );
		$container->singleton( RelatedContentService::class );
		$container->singleton( LinkAuditService::class );
		$container->singleton( BreadcrumbService::class );
		$container->singleton( ReadingHistoryService::class );
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot( Container $container ): void {
		add_filter(
			'query_vars',
			static function ( array $vars ): array {
				$vars[] = 'kmd_version';

				return $vars;
			}
		);

		add_action(
			'template_redirect',
			static function () use ( $container ): void {
				if ( ! is_404() ) {
					return;
				}

				self::maybe_redirect( $container );
			}
		);
	}

	/**
	 * Resolve and follow a redirect for the current 404 request, if one is
	 * configured. A no-op (falls through to the normal 404 page) when
	 * nothing matches.
	 */
	private static function maybe_redirect( Container $container ): void {
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['REQUEST_URI'] ) ) : '';

		if ( '' === $request_uri ) {
			return;
		}

		$redirects = $container->get( RedirectService::class );
		$redirect  = $redirects->find_for_path( $request_uri );

		if ( null === $redirect ) {
			return;
		}

		$target_url = $redirects->resolve_target_url( $redirect );

		if ( '' === $target_url ) {
			return;
		}

		$redirects->record_hit( $redirect->id() );

		wp_safe_redirect( $target_url, $redirect->status_code() );

		exit;
	}
}
