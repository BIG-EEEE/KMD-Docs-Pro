<?php
/**
 * Welcome admin page.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Admin\Onboarding;

use KMD\DocsPro\Admin\AbstractAdminPage;
use KMD\DocsPro\Admin\Screens;
use KMD\DocsPro\Core\Environment;
use KMD\DocsPro\Core\Requirements;
use KMD\DocsPro\Database\Schema;
use KMD\DocsPro\Integrations\Elementor\ElementorSupport;
use KMD\DocsPro\Services\Health;
use KMD\DocsPro\Services\SettingsService;
use KMD\DocsPro\Support\ChangelogReader;

/**
 * The one-time (or manually reopened) Welcome screen — reachable only via
 * {@see FirstRunRedirector}'s first-activation redirect or the Settings
 * page's "Run Setup Wizard Again" link (which lands here first), never a
 * permanent menu item (M12). Redesigned (M13) into a premium "Welcome
 * Dashboard": a hero, a row of large primary action cards, then Latest
 * Updates / System Status / Resources — every data source is the exact same
 * one the pre-M13 version used, only the presentation changed.
 */
final class WelcomePage extends AbstractAdminPage {

	private Health $health;

	private Requirements $requirements;

	private Environment $environment;

	private SettingsService $settings;

	private ChangelogReader $changelog;

	private ElementorSupport $elementor;

	public function __construct(
		Health $health,
		Requirements $requirements,
		Environment $environment,
		SettingsService $settings,
		ChangelogReader $changelog,
		ElementorSupport $elementor
	) {
		$this->health       = $health;
		$this->requirements = $requirements;
		$this->environment  = $environment;
		$this->settings     = $settings;
		$this->changelog    = $changelog;
		$this->elementor    = $elementor;
	}

	/**
	 * {@inheritDoc}
	 */
	protected function render_body(): void {
		$this->render_hero();
		$this->render_action_cards();

		echo '<div class="kmd-grid kmd-grid--welcome">';
		$this->render_whats_new();
		$this->render_system_status();
		echo '</div>';

		$this->render_resources();
	}

	private function render_hero(): void {
		?>
		<div class="kmd-card kmd-card--welcome kmd-welcome-hero">
			<h1><?php echo $this->icon( 'book', 28 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- self::icon() escapes its own attribute. ?> <?php esc_html_e( 'Welcome to KMD Docs Pro', 'kmd-docs-pro' ); ?></h1>
			<p><?php esc_html_e( "Let's get your documentation website ready in just a few minutes. The guided wizard includes an optional starter content pack so you can see a working site right away.", 'kmd-docs-pro' ); ?></p>
			<p>
				<a class="kmd-btn kmd-btn--primary" href="<?php echo esc_url( Screens::url( Screens::SETUP_WIZARD ) ); ?>"><?php esc_html_e( 'Start Setup Wizard', 'kmd-docs-pro' ); ?></a>
				<a class="kmd-btn kmd-btn--ghost" href="<?php echo esc_url( Screens::url( Screens::DASHBOARD ) ); ?>"><?php esc_html_e( 'Skip to Dashboard', 'kmd-docs-pro' ); ?></a>
			</p>
			<p class="kmd-welcome-hero__version">
				<?php
				printf(
					/* translators: %s: plugin version. */
					esc_html__( 'Version %s', 'kmd-docs-pro' ),
					esc_html( KMD_DOCS_PRO_VERSION )
				);
				?>
			</p>
		</div>
		<?php
	}

	/**
	 * The primary "what do you want to do" row — large premium cards, not
	 * the small `.kmd-quick-action` pills the permanent Dashboard uses.
	 */
	private function render_action_cards(): void {
		$actions = array(
			array(
				'label'       => __( 'Create Documentation', 'kmd-docs-pro' ),
				'description' => __( 'Write a new document from scratch.', 'kmd-docs-pro' ),
				'icon'        => 'file-text',
				'url'         => admin_url( 'post-new.php?post_type=' . Schema::POST_TYPE ),
			),
			array(
				'label'       => __( 'Create Category', 'kmd-docs-pro' ),
				'description' => __( 'Organize documentation into categories.', 'kmd-docs-pro' ),
				'icon'        => 'list',
				'url'         => admin_url( 'edit-tags.php?taxonomy=' . Schema::CATEGORY_TAXONOMY . '&post_type=' . Schema::POST_TYPE ),
			),
			array(
				'label'       => __( 'Navigation Builder', 'kmd-docs-pro' ),
				'description' => __( 'Arrange your sidebar navigation.', 'kmd-docs-pro' ),
				'icon'        => 'sidebar',
				'url'         => Screens::url( Screens::NAVIGATION ),
			),
			array(
				'label'       => __( 'Settings', 'kmd-docs-pro' ),
				'description' => __( 'Configure documentation, search, and reader preferences.', 'kmd-docs-pro' ),
				'icon'        => 'tools',
				'url'         => Screens::url( Screens::SETTINGS ),
			),
		);

		if ( $this->elementor->is_active() ) {
			$actions[] = array(
				'label'       => __( 'Elementor', 'kmd-docs-pro' ),
				'description' => __( 'Open Elementor to design a document visually.', 'kmd-docs-pro' ),
				'icon'        => 'layout',
				'url'         => admin_url( 'admin.php?page=elementor' ),
			);
		}

		echo '<div class="kmd-welcome-actions">';
		foreach ( $actions as $action ) {
			echo '<a class="kmd-welcome-action-card" href="' . esc_url( (string) $action['url'] ) . '">';
			echo '<span class="kmd-welcome-action-card__icon">' . $this->icon( (string) $action['icon'], 24 ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- self::icon() escapes its own attribute.
			echo '<span class="kmd-welcome-action-card__label">' . esc_html( (string) $action['label'] ) . '</span>';
			echo '<span class="kmd-welcome-action-card__description">' . esc_html( (string) $action['description'] ) . '</span>';
			echo '</a>';
		}
		echo '</div>';
	}

	private function render_whats_new(): void {
		$entry = $this->changelog->latest();
		?>
		<section class="kmd-card">
			<h2><?php echo $this->icon( 'list', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <?php esc_html_e( 'Latest Updates', 'kmd-docs-pro' ); ?></h2>
			<?php if ( null !== $entry ) : ?>
				<h3><?php echo esc_html( $entry['heading'] ); ?></h3>
				<p><?php echo esc_html( $entry['excerpt'] ); ?></p>
			<?php else : ?>
				<p><?php esc_html_e( 'Changelog not available.', 'kmd-docs-pro' ); ?></p>
			<?php endif; ?>
			<p>
				<?php
				printf(
					/* translators: %s: plugin version. */
					esc_html__( 'You are running version %s.', 'kmd-docs-pro' ),
					esc_html( KMD_DOCS_PRO_VERSION )
				);
				?>
			</p>
		</section>
		<?php
	}

	private function render_system_status(): void {
		$status  = $this->health->overall_status();
		$variant = Health::GOOD === $status ? 'success' : ( Health::CRITICAL === $status ? 'danger' : 'warning' );
		?>
		<section class="kmd-card">
			<h2><?php echo $this->icon( 'activity', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <?php esc_html_e( 'System Status', 'kmd-docs-pro' ); ?></h2>
			<p>
				<span class="kmd-badge kmd-badge--<?php echo esc_attr( $variant ); ?>"><?php echo esc_html( ucfirst( $status ) ); ?></span>
			</p>
			<div class="kmd-health-grid">
				<?php foreach ( $this->health->run() as $result ) : ?>
					<div class="kmd-health-status kmd-health-status--<?php echo esc_attr( Health::GOOD === $result['status'] ? 'success' : ( Health::CRITICAL === $result['status'] ? 'danger' : 'warning' ) ); ?>">
						<div class="kmd-health-status__row">
							<span class="kmd-health-status__label"><?php echo esc_html( $result['label'] ); ?></span>
						</div>
						<p class="kmd-health-status__description"><?php echo esc_html( $result['description'] ); ?></p>
					</div>
				<?php endforeach; ?>
			</div>
			<p>
				<?php
				printf(
					/* translators: 1: PHP version, 2: WordPress version, 3: minimum PHP version, 4: minimum WordPress version. */
					esc_html__( 'Environment: PHP %1$s, WordPress %2$s (minimum required: PHP %3$s, WordPress %4$s).', 'kmd-docs-pro' ),
					esc_html( PHP_VERSION ),
					esc_html( get_bloginfo( 'version' ) ),
					esc_html( $this->requirements->min_php() ),
					esc_html( $this->requirements->min_wp() )
				);
				?>
			</p>
			<p>
				<?php
				printf(
					/* translators: 1: environment name (e.g. Production), 2: On or Off. */
					esc_html__( 'Running in %1$s, debug mode %2$s.', 'kmd-docs-pro' ),
					esc_html( ucfirst( $this->environment->name() ) ),
					esc_html( $this->environment->is_debug() ? __( 'on', 'kmd-docs-pro' ) : __( 'off', 'kmd-docs-pro' ) )
				);
				?>
			</p>
			<p><a href="<?php echo esc_url( Screens::url( Screens::HEALTH ) ); ?>"><?php esc_html_e( 'View full System Health', 'kmd-docs-pro' ); ?></a></p>
		</section>
		<?php
	}

	/**
	 * Documentation links, support links, and the Quick Start checklist —
	 * consolidated into one Resources card (M13; previously three separate
	 * cards) so the large action cards stay the visual focus of the page.
	 */
	private function render_resources(): void {
		$archive_link  = get_post_type_archive_link( Schema::POST_TYPE );
		$archive_url   = is_string( $archive_link ) && '' !== $archive_link ? $archive_link : home_url( '/' );
		$support_label = (string) $this->settings->get( 'support_label', __( 'Contact Support', 'kmd-docs-pro' ) );
		$support_url   = (string) $this->settings->get( 'support_url', '' );
		?>
		<section class="kmd-card">
			<h2><?php echo $this->icon( 'external-link', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <?php esc_html_e( 'Resources', 'kmd-docs-pro' ); ?></h2>
			<ul class="kmd-mini-list">
				<li><a href="<?php echo esc_url( $archive_url ); ?>"><?php esc_html_e( 'View your documentation site', 'kmd-docs-pro' ); ?></a></li>
				<li><a href="https://kwesimooredigital.com/kmd-docs-pro" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'KMD Docs Pro homepage', 'kmd-docs-pro' ); ?></a></li>
				<?php if ( '' !== $support_url ) : ?>
					<li><a href="<?php echo esc_url( $support_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $support_label ); ?></a></li>
				<?php endif; ?>
			</ul>
			<h4><?php esc_html_e( 'Quick Start', 'kmd-docs-pro' ); ?></h4>
			<ol class="kmd-mini-list">
				<li><?php esc_html_e( 'Run the Setup Wizard to name your documentation and choose your preferences.', 'kmd-docs-pro' ); ?></li>
				<li><?php esc_html_e( 'Optionally import the Starter Documentation pack to see every content component in action.', 'kmd-docs-pro' ); ?></li>
				<li><?php esc_html_e( 'Visit Documents to edit the starter content or add your own.', 'kmd-docs-pro' ); ?></li>
			</ol>
		</section>
		<?php
	}
}
