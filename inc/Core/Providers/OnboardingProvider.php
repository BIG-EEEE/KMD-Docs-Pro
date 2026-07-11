<?php
/**
 * Onboarding provider.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core\Providers;

use KMD\DocsPro\Admin\Onboarding\FirstRunRedirector;
use KMD\DocsPro\Admin\Onboarding\SetupWizardPage;
use KMD\DocsPro\Admin\Onboarding\WelcomePage;
use KMD\DocsPro\Core\Container;
use KMD\DocsPro\Rest\OnboardingController;
use KMD\DocsPro\Templates\Manifests\StarterDocumentationManifest;
use KMD\DocsPro\Templates\TemplateImporter;
use KMD\DocsPro\Templates\TemplateRepository;

/**
 * Binds and boots the M12 first-run experience: the Welcome screen, the
 * Setup Wizard, the first-activation redirect, the local starter-template
 * registry/importer, and the Onboarding REST routes.
 *
 * Registered right after {@see FrontendProvider} and before
 * {@see AdminProvider} — {@see \KMD\DocsPro\Admin\AdminMenu} (built by
 * `AdminProvider`) constructor-depends on {@see WelcomePage}/{@see
 * SetupWizardPage}, both bound here; every provider's register() phase
 * completes before any provider boots (ARCHITECTURE.md's two-phase boot),
 * so this ordering is a documentation aid for readers, not a hard
 * requirement the container itself needs.
 */
final class OnboardingProvider extends AbstractServiceProvider {

	/**
	 * {@inheritDoc}
	 */
	public function register( Container $container ): void {
		$container->singleton( TemplateRepository::class );
		$container->singleton( TemplateImporter::class );
		$container->singleton( OnboardingController::class );
		$container->singleton( FirstRunRedirector::class );
		$container->singleton( WelcomePage::class );
		$container->singleton( SetupWizardPage::class );
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot( Container $container ): void {
		// StarterDocumentationManifest::build() evaluates ~90 translated
		// strings as constructor arguments — deferred to `init` so they never
		// run during the `plugins_loaded` boot window (before WordPress
		// considers translations loadable), matching DatabaseProvider::boot()'s
		// identical deferral for its own init-time registration.
		add_action(
			'init',
			static function () use ( $container ): void {
				$container->get( TemplateRepository::class )->register( StarterDocumentationManifest::build() );
			}
		);

		if ( is_admin() ) {
			$container->get( FirstRunRedirector::class )->register_hooks();
			$container->get( SetupWizardPage::class )->register_hooks();
		}

		add_action(
			'kmd_docs_pro/rest/register_routes',
			static function () use ( $container ): void {
				$container->get( OnboardingController::class )->register_routes();
			}
		);
	}
}
