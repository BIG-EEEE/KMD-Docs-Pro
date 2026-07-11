<?php
/**
 * Plugin orchestrator.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core;

use KMD\DocsPro\Core\Contracts\ServiceProvider;
use KMD\DocsPro\Core\Lifecycle\Activator;
use KMD\DocsPro\Core\Lifecycle\Deactivator;
use KMD\DocsPro\Core\Lifecycle\Uninstaller;
use KMD\DocsPro\Core\Providers\AdminProvider;
use KMD\DocsPro\Core\Providers\AssetProvider;
use KMD\DocsPro\Core\Providers\BlocksProvider;
use KMD\DocsPro\Core\Providers\CacheProvider;
use KMD\DocsPro\Core\Providers\CoreProvider;
use KMD\DocsPro\Core\Providers\DatabaseProvider;
use KMD\DocsPro\Core\Providers\DocumentationProvider;
use KMD\DocsPro\Core\Providers\ElementorProvider;
use KMD\DocsPro\Core\Providers\FrontendProvider;
use KMD\DocsPro\Core\Providers\HealthProvider;
use KMD\DocsPro\Core\Providers\LoggingProvider;
use KMD\DocsPro\Core\Providers\MaintenanceProvider;
use KMD\DocsPro\Core\Providers\MediaProvider;
use KMD\DocsPro\Core\Providers\NavigationProvider;
use KMD\DocsPro\Core\Providers\OnboardingProvider;
use KMD\DocsPro\Core\Providers\QueueProvider;
use KMD\DocsPro\Core\Providers\RenderingProvider;
use KMD\DocsPro\Core\Providers\RestProvider;
use KMD\DocsPro\Core\Providers\SearchProvider;
use KMD\DocsPro\Core\Providers\SettingsProvider;
use KMD\DocsPro\Support\Paths;
use KMD\DocsPro\Support\Urls;

/**
 * The plugin composition root and lifecycle coordinator.
 *
 * A single instance is created by the bootstrap file (see kmd-docs-pro.php).
 * {@see self::run()} wires the WordPress lifecycle; {@see self::boot()} builds
 * the container, registers every service provider (register phase), then boots
 * them (boot phase), exactly as ARCHITECTURE.md §2–5 prescribes.
 *
 * The container is the only global surface, exposed for template/edge use via
 * the `kmd_docs_pro_container()` helper; everything else is injected.
 */
final class Plugin {

	/**
	 * Ordered list of service providers.
	 *
	 * Order matters for the boot phase: logging first (so every later provider
	 * can log); DatabaseProvider next so its migrations are registered with
	 * the Migrator before CoreProvider's boot triggers the in-place upgrade
	 * check (AI_MEMORY.md D-018); RenderingProvider before SettingsProvider so
	 * its `brand_color` addition to the `kmd_docs_pro/settings/*` filters is
	 * in place before SettingsProvider seeds/registers the option (AI_MEMORY.md
	 * M3 notes); SearchProvider after DocumentationProvider since it indexes
	 * that layer's data (no hard ordering constraint beyond that — its own
	 * boot() only registers hooks for later lifecycle events); BlocksProvider
	 * has no ordering constraint at all (every block resolves
	 * `Services\RenderingService` lazily, at render time, long after every
	 * provider has both registered and booted — AI_MEMORY.md D-026); MediaProvider
	 * likewise has no ordering constraint — every `Services\Media\*` service is
	 * resolved lazily (at shortcode-render or upload-filter time), long after
	 * every provider has registered and booted (AI_MEMORY.md D-028);
	 * NavigationProvider similarly has no ordering constraint — its
	 * `template_redirect` 404-redirect check and RenderingProvider's own
	 * `template_redirect` singular/archive takeover are mutually exclusive
	 * conditions (a request is never both a 404 and a matched singular/
	 * archive view), so whichever registers its callback first never
	 * affects the other (AI_MEMORY.md D-029). CacheProvider/QueueProvider/
	 * MaintenanceProvider (M9) likewise have no ordering constraint — every
	 * consumer resolves `Services\Caching\CacheManager`/
	 * `Services\Queue\QueueService` lazily at read/write time, long after
	 * every provider has registered and booted (the same lazy-resolution
	 * reasoning as Media/Blocks/Navigation, AI_MEMORY.md D-030); ElementorProvider
	 * (M11.8) likewise has no ordering constraint — it's a soft dependency
	 * that no-ops entirely unless Elementor is active, and every widget it
	 * registers resolves `Services\RenderingService`/`Support\Sanitizer`
	 * lazily, same reasoning as BlocksProvider; OnboardingProvider (M12)
	 * sits right before AdminProvider since `Admin\AdminMenu`
	 * (constructed by AdminProvider) depends on the Welcome/Setup-Wizard
	 * page classes this provider binds — though, as with every provider
	 * here, this is purely a documentation aid: every provider's register()
	 * phase completes before any provider's boot() phase begins, so the
	 * container can already resolve those classes regardless of array
	 * order; then the remaining core/feature/context providers.
	 *
	 * @var list<class-string<ServiceProvider>>
	 */
	private const PROVIDERS = array(
		LoggingProvider::class,
		DatabaseProvider::class,
		CacheProvider::class,
		CoreProvider::class,
		DocumentationProvider::class,
		SearchProvider::class,
		RenderingProvider::class,
		BlocksProvider::class,
		ElementorProvider::class,
		SettingsProvider::class,
		MediaProvider::class,
		NavigationProvider::class,
		QueueProvider::class,
		MaintenanceProvider::class,
		AssetProvider::class,
		FrontendProvider::class,
		OnboardingProvider::class,
		AdminProvider::class,
		RestProvider::class,
		HealthProvider::class,
	);

	private static ?Plugin $instance = null;

	private string $file;

	private string $dir;

	private string $url;

	private string $basename;

	private ?Container $container = null;

	/**
	 * Instantiated providers, keyed by class name.
	 *
	 * @var array<class-string<ServiceProvider>, ServiceProvider>
	 */
	private array $providers = array();

	private bool $booted = false;

	/**
	 * @param string $file Absolute path to the main plugin file.
	 */
	private function __construct( string $file ) {
		$this->file     = $file;
		$this->dir      = rtrim( plugin_dir_path( $file ), '/' );
		$this->url      = rtrim( plugin_dir_url( $file ), '/' );
		$this->basename = plugin_basename( $file );
	}

	/**
	 * Get (creating on first call) the singleton instance.
	 *
	 * @param string|null $file Plugin file (required on the first call only).
	 */
	public static function instance( ?string $file = null ): Plugin {
		if ( null === self::$instance ) {
			if ( null === $file ) {
				throw new \LogicException( 'KMD\\DocsPro\\Core\\Plugin::instance() requires the plugin file on first call.' );
			}

			self::$instance = new self( $file );
		}

		return self::$instance;
	}

	/**
	 * Register the WordPress lifecycle hooks and schedule boot.
	 *
	 * Called immediately from the bootstrap while the main plugin file is being
	 * included — the only point at which activation/deactivation hooks may be
	 * registered.
	 */
	public function run(): void {
		register_activation_hook( $this->file, array( $this, 'activate' ) );
		register_deactivation_hook( $this->file, array( $this, 'deactivate' ) );

		add_action( 'plugins_loaded', array( $this, 'boot' ), 5 );

		if ( is_multisite() ) {
			add_action( 'wp_initialize_site', array( $this, 'activate_new_site' ), 10, 1 );
		}
	}

	/**
	 * Build the container and boot every provider. Idempotent.
	 */
	public function boot(): void {
		if ( $this->booted ) {
			return;
		}

		$container = $this->container();

		foreach ( $this->providers as $provider ) {
			$provider->boot( $container );
		}

		$this->booted = true;

		/**
		 * Fires after all providers have booted.
		 *
		 * @param Container $container The plugin container.
		 */
		do_action( 'kmd_docs_pro/booted', $container );
	}

	/**
	 * Activation callback.
	 *
	 * @param bool $network_wide Whether the plugin is being network-activated
	 *                            (WordPress's own second argument to an
	 *                            activation hook callback).
	 * @internal Registered via {@see register_activation_hook()}.
	 */
	public function activate( bool $network_wide = false ): void {
		$this->container()->get( Activator::class )->activate( $network_wide );
	}

	/**
	 * Provision a newly created site on a network the plugin is already
	 * network-activated on, so it gets the same tables/capabilities every
	 * other site received at network-activation time.
	 *
	 * @param \WP_Site $new_site The site just created.
	 * @internal `wp_initialize_site` callback — WordPress core fires this
	 *           while already switched into the new site's context.
	 */
	public function activate_new_site( \WP_Site $new_site ): void {
		if ( ! function_exists( 'is_plugin_active_for_network' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		if ( ! is_plugin_active_for_network( $this->basename ) ) {
			return;
		}

		$this->container()->get( Activator::class )->activate( false );
	}

	/**
	 * Deactivation callback.
	 *
	 * @param bool $network_wide Whether the plugin is being network-deactivated
	 *                            (WordPress's own second argument to a
	 *                            deactivation hook callback).
	 * @internal Registered via {@see register_deactivation_hook()}.
	 */
	public function deactivate( bool $network_wide = false ): void {
		$this->container()->get( Deactivator::class )->deactivate( $network_wide );
	}

	/**
	 * Uninstall routine, invoked from uninstall.php.
	 */
	public function uninstall(): void {
		$this->container()->get( Uninstaller::class )->uninstall();
	}

	/**
	 * Return the container, building and registering providers on first call.
	 *
	 * Registration (binding) happens here; booting (hooks) happens in
	 * {@see self::boot()}. Lifecycle callbacks use this without booting, so
	 * activation/uninstall never attach runtime hooks.
	 */
	public function container(): Container {
		if ( null !== $this->container ) {
			return $this->container;
		}

		$container = new Container();

		$container->instance( Paths::class, new Paths( $this->dir ) );
		$container->instance( Urls::class, new Urls( $this->url ) );

		$config = new Config( $this->dir . '/config' );
		$config->load();
		$container->instance( Config::class, $config );

		$container->instance( Environment::class, new Environment() );

		foreach ( self::PROVIDERS as $provider_class ) {
			$provider = new $provider_class();
			$provider->register( $container );
			$this->providers[ $provider_class ] = $provider;
		}

		$this->container = $container;

		return $this->container;
	}

	/**
	 * Absolute path to the main plugin file.
	 */
	public function file(): string {
		return $this->file;
	}

	/**
	 * Plugin base directory (no trailing slash).
	 */
	public function dir(): string {
		return $this->dir;
	}

	/**
	 * Plugin base URL (no trailing slash).
	 */
	public function url(): string {
		return $this->url;
	}

	/**
	 * Plugin basename (e.g. `kmd-docs-pro/kmd-docs-pro.php`).
	 */
	public function basename(): string {
		return $this->basename;
	}
}
