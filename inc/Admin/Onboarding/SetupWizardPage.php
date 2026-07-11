<?php
/**
 * Setup wizard admin page.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Admin\Onboarding;

use KMD\DocsPro\Admin\AbstractAdminPage;
use KMD\DocsPro\Admin\Screens;
use KMD\DocsPro\Core\Contracts\Bootable;
use KMD\DocsPro\Database\Schema;
use KMD\DocsPro\Security\Capabilities;
use KMD\DocsPro\Security\Nonces;
use KMD\DocsPro\Services\Options;
use KMD\DocsPro\Services\SettingsService;
use KMD\DocsPro\Support\Sanitizer;
use KMD\DocsPro\Templates\TemplateRepository;

/**
 * The multi-step Setup Wizard (M12/M13). Every step still submits through the
 * exact same `admin-post.php` handler and reads/writes the same
 * `Options`-backed `onboarding_wizard_state` array it always has —
 * {@see self::save_step_fields()}, {@see self::apply_settings()}, and
 * {@see self::resolve_next_step()} are untouched. What changed (M13) is
 * transport only: {@see self::handle_step()} now recognizes an `ajax=1`
 * marker sent by `assets/ts/admin/wizard-stepper.ts`'s step-navigation
 * controller and responds with a JSON-encoded HTML fragment
 * ({@see self::render_step_fragment()}) instead of redirecting, so the
 * browser URL never changes and no full page reload happens while stepping
 * through the wizard — a classic (no-JS) form submission still gets the
 * original full-page redirect, unchanged, as a graceful fallback.
 *
 * The Import step's own progress UI (`[data-kmd-component="wizard-stepper"]`,
 * driven by {@see \KMD\DocsPro\Rest\OnboardingController}) is untouched by
 * any of this — it already didn't reload the page.
 */
final class SetupWizardPage extends AbstractAdminPage implements Bootable {

	private const CAPABILITY = Capabilities::MANAGE_SETTINGS;

	private const NONCE_ACTION = 'wizard_step';

	private const STEP_ACTION = 'kmd_docs_pro_wizard_step';

	private const STATE_OPTION = 'onboarding_wizard_state';

	/**
	 * @var list<string>
	 */
	private const STEPS = array(
		'welcome',
		'name-slug',
		'homepage',
		'search',
		'sidebar',
		'breadcrumbs',
		'reading',
		'import',
		'review',
		'finish',
	);

	private Options $options;

	private SettingsService $settings;

	private TemplateRepository $templates;

	private Nonces $nonces;

	private Sanitizer $sanitizer;

	public function __construct(
		Options $options,
		SettingsService $settings,
		TemplateRepository $templates,
		Nonces $nonces,
		Sanitizer $sanitizer
	) {
		$this->options   = $options;
		$this->settings  = $settings;
		$this->templates = $templates;
		$this->nonces    = $nonces;
		$this->sanitizer = $sanitizer;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		add_action( 'admin_post_' . self::STEP_ACTION, array( $this, 'handle_step' ) );
	}

	/**
	 * {@inheritDoc}
	 */
	protected function render_body(): void {
		$step = $this->current_step();

		$this->render_header( 'play', __( 'KMD Docs Pro Setup', 'kmd-docs-pro' ) );

		printf(
			'<div class="kmd-wizard-shell" data-kmd-component="wizard-nav" data-kmd-ajax-url="%s">',
			esc_url( admin_url( 'admin-post.php' ) )
		);
		$this->render_exit_link();
		echo '<div class="kmd-card kmd-wizard">';
		echo '<div class="kmd-wizard__body">';
		echo $this->render_step_fragment( $step ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- composes already-escaped output from this class's own render_*() methods.
		echo '</div>';
		echo '</div>';
		echo '</div>';
	}

	/**
	 * A small, always-present exit control (top-right of the card) using the
	 * exact existing `goto=cancel` handling — clears wizard state, returns to
	 * the Dashboard. Shares the `.kmd-wizard__form` class with every per-step
	 * form so the JS step controller's single delegated submit listener
	 * covers it too, with no separate wiring.
	 */
	private function render_exit_link(): void {
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="kmd-wizard__form kmd-wizard__exit">
			<?php echo $this->nonces->field( self::NONCE_ACTION ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Nonces::field() returns an already-escaped wp_nonce_field() string. ?>
			<input type="hidden" name="action" value="<?php echo esc_attr( self::STEP_ACTION ); ?>" />
			<input type="hidden" name="step" value="<?php echo esc_attr( $this->current_step() ); ?>" />
			<input type="hidden" name="fields" value="" />
			<button type="submit" name="goto" value="cancel" class="kmd-wizard__exit-btn" formnovalidate aria-label="<?php esc_attr_e( 'Exit setup', 'kmd-docs-pro' ); ?>">
				<?php echo $this->icon( 'close', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- self::icon() escapes its own attribute. ?>
				<span><?php esc_html_e( 'Exit setup', 'kmd-docs-pro' ); ?></span>
			</button>
		</form>
		<?php
	}

	/**
	 * Renders the progress bar/label plus one step's body — the exact HTML
	 * both the classic full-page load and every AJAX step-navigation
	 * response are built from, so the two paths can never visually drift
	 * apart.
	 */
	private function render_step_fragment( string $step ): string {
		ob_start();

		if ( 'complete' !== $step ) {
			$this->render_progress( $step );
		}

		$this->render_step_body( $step );

		return (string) ob_get_clean();
	}

	private function render_step_body( string $step ): void {
		$state = $this->state();

		match ( $step ) {
			'welcome'     => $this->render_welcome_step(),
			'name-slug'   => $this->render_name_slug_step( $state ),
			'homepage'    => $this->render_homepage_step(),
			'search'      => $this->render_search_step( $state ),
			'sidebar'     => $this->render_sidebar_step( $state ),
			'breadcrumbs' => $this->render_breadcrumbs_step( $state ),
			'reading'     => $this->render_reading_step( $state ),
			'import'      => $this->render_import_step(),
			'review'      => $this->render_review_step( $state ),
			'finish'      => $this->render_finish_step(),
			'complete'    => $this->render_complete_step(),
			default       => $this->render_welcome_step(),
		};
	}

	private function render_progress( string $step ): void {
		$index   = array_search( $step, self::STEPS, true );
		$index   = false === $index ? 0 : $index;
		$total   = count( self::STEPS );
		$percent = $total > 1 ? (int) round( $index / ( $total - 1 ) * 100 ) : 100;
		?>
		<div class="kmd-wizard__progress">
			<p class="kmd-wizard__progress-label">
				<?php
				echo esc_html(
					sprintf(
						/* translators: 1: current step number, 2: total steps. */
						__( 'Step %1$d of %2$d', 'kmd-docs-pro' ),
						$index + 1,
						$total
					)
				);
				?>
			</p>
			<div class="kmd-wizard__progress-track">
				<div class="kmd-wizard__progress-bar" style="width: <?php echo esc_attr( (string) $percent ); ?>%"></div>
			</div>
		</div>
		<?php
	}

	/**
	 * The shared icon/heading/description block every step opens with.
	 */
	private function render_step_header( string $icon, string $heading, string $description = '' ): void {
		echo '<div class="kmd-wizard__step-header">';
		echo '<div class="kmd-wizard__step-icon">' . $this->icon( $icon, 32 ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- self::icon() escapes its own attribute.
		echo '<h2>' . esc_html( $heading ) . '</h2>';

		if ( '' !== $description ) {
			echo '<p class="kmd-wizard__step-description">' . esc_html( $description ) . '</p>';
		}

		echo '</div>';
	}

	private function render_welcome_step(): void {
		$this->render_step_header(
			'play',
			__( "Let's set up your documentation", 'kmd-docs-pro' ),
			__( 'This takes a few minutes. You can skip any step and change everything later in Settings.', 'kmd-docs-pro' )
		);
		$this->render_step_form( 'welcome', array(), array( 'next' => __( 'Get Started', 'kmd-docs-pro' ) ), false );
	}

	/**
	 * @param array<string, mixed> $state
	 */
	private function render_name_slug_step( array $state ): void {
		$title = (string) ( $state['documentation_title'] ?? $this->settings->get( 'documentation_title', __( 'Documentation', 'kmd-docs-pro' ) ) );
		$slug  = (string) ( $state['documentation_slug'] ?? $this->settings->get( 'documentation_slug', 'docs' ) );

		$this->render_step_header(
			'file-text',
			__( 'Name your documentation', 'kmd-docs-pro' ),
			__( 'Choose the name that appears throughout your documentation, and the URL slug it lives at.', 'kmd-docs-pro' )
		);
		echo '<div class="kmd-wizard__step-content">';
		echo '<div class="kmd-field"><label class="kmd-field__label" for="kmd-wizard-title">' . esc_html__( 'Documentation title', 'kmd-docs-pro' ) . '</label><input type="text" class="regular-text" id="kmd-wizard-title" name="documentation_title" form="kmd-wizard-step-form" value="' . esc_attr( $title ) . '" /></div>';
		echo '<div class="kmd-field"><label class="kmd-field__label" for="kmd-wizard-slug">' . esc_html__( 'Documentation URL slug', 'kmd-docs-pro' ) . '</label><input type="text" class="regular-text" id="kmd-wizard-slug" name="documentation_slug" form="kmd-wizard-step-form" value="' . esc_attr( $slug ) . '" /><p class="kmd-field__description">' . esc_html__( 'e.g. "docs" for example.com/docs/getting-started.', 'kmd-docs-pro' ) . '</p></div>';
		echo '</div>';

		$this->render_step_form( 'name-slug', array( 'documentation_title', 'documentation_slug' ) );
	}

	private function render_homepage_step(): void {
		$archive_link = get_post_type_archive_link( Schema::POST_TYPE );
		$archive_url  = is_string( $archive_link ) && '' !== $archive_link ? $archive_link : home_url( '/' );

		$this->render_step_header(
			'home',
			__( 'Choose your homepage', 'kmd-docs-pro' ),
			__( 'Your documentation home is already live at the URL below.', 'kmd-docs-pro' )
		);
		echo '<div class="kmd-wizard__step-content">';
		echo '<p><a class="kmd-btn kmd-btn--secondary" href="' . esc_url( $archive_url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $archive_url ) . '</a></p>';
		echo '<p class="kmd-wizard__step-note">' . esc_html__( 'To make it your site\'s front page instead of the current homepage, use Settings → Reading in wp-admin — that\'s a site-wide choice WordPress already manages, so this wizard only links to it rather than changing it for you.', 'kmd-docs-pro' ) . '</p>';
		echo '</div>';

		$this->render_step_form( 'homepage', array() );
	}

	/**
	 * @param array<string, mixed> $state
	 */
	private function render_search_step( array $state ): void {
		$this->render_step_header( 'search', __( 'Search preferences', 'kmd-docs-pro' ) );
		echo '<div class="kmd-wizard__step-content">';
		$this->render_bool_field( 'search_enabled', __( 'Enable search', 'kmd-docs-pro' ), $this->step_bool( $state, 'search_enabled', true ) );
		echo '</div>';
		$this->render_step_form( 'search', array( 'search_enabled' ) );
	}

	/**
	 * @param array<string, mixed> $state
	 */
	private function render_sidebar_step( array $state ): void {
		$this->render_step_header( 'sidebar', __( 'Sidebar behaviour', 'kmd-docs-pro' ) );
		echo '<div class="kmd-wizard__step-content">';
		$this->render_bool_field( 'sidebar_collapsed_default', __( 'Collapse the sidebar by default', 'kmd-docs-pro' ), $this->step_bool( $state, 'sidebar_collapsed_default', false ) );
		$this->render_bool_field( 'sticky_sidebar', __( 'Keep the sidebar visible while scrolling', 'kmd-docs-pro' ), $this->step_bool( $state, 'sticky_sidebar', true ) );
		echo '</div>';
		$this->render_step_form( 'sidebar', array( 'sidebar_collapsed_default', 'sticky_sidebar' ) );
	}

	/**
	 * @param array<string, mixed> $state
	 */
	private function render_breadcrumbs_step( array $state ): void {
		$this->render_step_header( 'list', __( 'Breadcrumbs & related articles', 'kmd-docs-pro' ) );
		echo '<div class="kmd-wizard__step-content">';
		$this->render_bool_field( 'show_breadcrumbs', __( 'Show breadcrumbs', 'kmd-docs-pro' ), $this->step_bool( $state, 'show_breadcrumbs', true ) );
		$this->render_bool_field( 'show_related_articles', __( 'Show related articles', 'kmd-docs-pro' ), $this->step_bool( $state, 'show_related_articles', true ) );
		echo '</div>';
		$this->render_step_form( 'breadcrumbs', array( 'show_breadcrumbs', 'show_related_articles' ) );
	}

	/**
	 * @param array<string, mixed> $state
	 */
	private function render_reading_step( array $state ): void {
		$this->render_step_header( 'clock', __( 'Reading experience', 'kmd-docs-pro' ) );
		echo '<div class="kmd-wizard__step-content">';
		$this->render_bool_field( 'show_reading_progress', __( 'Show reading progress bar', 'kmd-docs-pro' ), $this->step_bool( $state, 'show_reading_progress', true ) );
		$this->render_bool_field( 'show_reading_time', __( 'Show estimated reading time', 'kmd-docs-pro' ), $this->step_bool( $state, 'show_reading_time', true ) );
		$this->render_bool_field( 'show_back_to_top', __( 'Show "Back to top" button', 'kmd-docs-pro' ), $this->step_bool( $state, 'show_back_to_top', true ) );
		echo '</div>';
		$this->render_step_form( 'reading', array( 'show_reading_progress', 'show_reading_time', 'show_back_to_top' ) );
	}

	private function render_import_step(): void {
		$template = $this->templates->find( 'starter-documentation' );

		$this->render_step_header(
			'download',
			__( 'Import starter documentation', 'kmd-docs-pro' ),
			__( 'Start with a curated content pack, or begin with a completely empty documentation site — you can always import the starter pack later from Settings.', 'kmd-docs-pro' )
		);

		echo '<div class="kmd-wizard__step-content">';
		echo '<div class="kmd-wizard__option-cards">';

		echo '<div class="kmd-wizard__option-card">';
		echo '<h3>' . esc_html__( 'Starter Documentation', 'kmd-docs-pro' ) . '</h3>';

		if ( null !== $template ) {
			echo '<p>' . esc_html( $template->description() ) . '</p>';
			echo '<ul class="kmd-mini-list">';
			echo '<li>' . esc_html__( 'Professional documentation', 'kmd-docs-pro' ) . '</li>';
			echo '<li>' . esc_html__( '10 real starter articles', 'kmd-docs-pro' ) . '</li>';
			echo '<li>' . esc_html__( 'Beautiful navigation', 'kmd-docs-pro' ) . '</li>';
			echo '<li>' . esc_html__( 'Modern components: callouts, tabs, accordions, tables', 'kmd-docs-pro' ) . '</li>';
			echo '</ul>';
			printf(
				'<div data-kmd-component="wizard-stepper" data-kmd-template-id="%1$s" data-kmd-rest-url="%2$s" data-kmd-nonce="%3$s"></div>',
				esc_attr( $template->id() ),
				esc_url( rest_url( 'kmd-docs-pro/v1/onboarding/import' ) ),
				esc_attr( wp_create_nonce( 'wp_rest' ) )
			);
		} else {
			echo '<p>' . esc_html__( 'No starter template is available.', 'kmd-docs-pro' ) . '</p>';
		}

		echo '</div>';

		echo '<div class="kmd-wizard__option-card">';
		echo '<h3>' . esc_html__( 'Blank Project', 'kmd-docs-pro' ) . '</h3>';
		echo '<p>' . esc_html__( 'Start with an empty documentation website and add your own content.', 'kmd-docs-pro' ) . '</p>';
		echo '<button type="submit" form="kmd-wizard-step-form" name="goto" value="skip" formnovalidate class="kmd-btn kmd-btn--secondary">' . esc_html__( 'Select', 'kmd-docs-pro' ) . '</button>';
		echo '</div>';

		echo '</div>';
		echo '</div>';

		$this->render_step_form( 'import', array(), array( 'next' => __( 'Continue to Review', 'kmd-docs-pro' ) ) );
	}

	/**
	 * @param array<string, mixed> $state
	 */
	private function render_review_step( array $state ): void {
		$this->render_step_header( 'check-circle', __( 'Review your settings', 'kmd-docs-pro' ) );
		echo '<div class="kmd-wizard__step-content">';
		echo '<ul class="kmd-mini-list">';
		foreach ( $this->reviewable_fields() as $key => $label ) {
			$value   = $state[ $key ] ?? $this->settings->get( $key );
			$display = is_bool( $value ) ? ( $value ? __( 'On', 'kmd-docs-pro' ) : __( 'Off', 'kmd-docs-pro' ) ) : (string) $value;
			echo '<li><strong>' . esc_html( $label ) . ':</strong> ' . esc_html( $display ) . '</li>';
		}
		echo '</ul>';

		$this->render_bool_field( 'elementor_enabled', __( 'Enable Elementor editing (if Elementor is installed)', 'kmd-docs-pro' ), $this->step_bool( $state, 'elementor_enabled', true ) );
		echo '</div>';

		$this->render_step_form( 'review', array( 'elementor_enabled' ), array( 'next' => __( 'Continue to Finish', 'kmd-docs-pro' ) ) );
	}

	private function render_finish_step(): void {
		$this->render_step_header(
			'shield-check',
			__( "You're all set!", 'kmd-docs-pro' ),
			__( 'Click Finish to apply your settings.', 'kmd-docs-pro' )
		);
		$this->render_step_form( 'finish', array(), array( 'finish' => __( 'Finish', 'kmd-docs-pro' ) ) );
	}

	/**
	 * The post-Finish completion screen — only ever reached through the AJAX
	 * response path (see {@see self::handle_step()}'s `finish` branch); the
	 * classic no-JS fallback keeps redirecting straight to the Welcome
	 * screen, unchanged, since there is no client-side view to hand it to.
	 */
	private function render_complete_step(): void {
		$archive_link = get_post_type_archive_link( Schema::POST_TYPE );
		$archive_url  = is_string( $archive_link ) && '' !== $archive_link ? $archive_link : home_url( '/' );
		?>
		<div class="kmd-wizard__complete">
			<div class="kmd-wizard__step-icon kmd-wizard__step-icon--success"><?php echo $this->icon( 'check-circle', 40 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- self::icon() escapes its own attribute. ?></div>
			<h2><?php esc_html_e( 'Your Documentation Site Is Ready', 'kmd-docs-pro' ); ?></h2>
			<p><?php esc_html_e( 'Everything has been configured successfully.', 'kmd-docs-pro' ); ?></p>
			<div class="kmd-wizard__complete-actions">
				<a class="kmd-btn kmd-btn--secondary" href="<?php echo esc_url( $archive_url ); ?>"><?php esc_html_e( 'View Documentation', 'kmd-docs-pro' ); ?></a>
				<a class="kmd-btn kmd-btn--secondary" href="<?php echo esc_url( Screens::url( Screens::DASHBOARD ) ); ?>"><?php esc_html_e( 'Go To Dashboard', 'kmd-docs-pro' ); ?></a>
				<a class="kmd-btn kmd-btn--primary" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=' . Schema::POST_TYPE ) ); ?>"><?php esc_html_e( 'Create First Article', 'kmd-docs-pro' ); ?></a>
			</div>
		</div>
		<?php
	}

	/**
	 * @return array<string, string>
	 */
	private function reviewable_fields(): array {
		return array(
			'documentation_title'       => __( 'Documentation title', 'kmd-docs-pro' ),
			'documentation_slug'        => __( 'Documentation URL slug', 'kmd-docs-pro' ),
			'search_enabled'            => __( 'Search enabled', 'kmd-docs-pro' ),
			'sidebar_collapsed_default' => __( 'Sidebar collapsed by default', 'kmd-docs-pro' ),
			'sticky_sidebar'            => __( 'Sticky sidebar', 'kmd-docs-pro' ),
			'show_breadcrumbs'          => __( 'Breadcrumbs', 'kmd-docs-pro' ),
			'show_related_articles'     => __( 'Related articles', 'kmd-docs-pro' ),
			'show_reading_progress'     => __( 'Reading progress bar', 'kmd-docs-pro' ),
			'show_reading_time'         => __( 'Estimated reading time', 'kmd-docs-pro' ),
			'show_back_to_top'          => __( 'Back to top button', 'kmd-docs-pro' ),
		);
	}

	/**
	 * A checkbox rendered as a premium toggle switch — same `<input
	 * type="checkbox" name="{$key}" value="1">` `{@see self::save_step_fields()}`
	 * has always read, just visually restyled (a sibling `<span>` track
	 * styled in `_wizard.scss`, no JS required).
	 *
	 * `form="kmd-wizard-step-form"` associates the input with the step's
	 * `<form>` by id rather than DOM nesting — every `render_*_step()` method
	 * renders its fields (via this method) *before* calling
	 * {@see self::render_step_form()}, so the checkbox is always a document
	 * sibling of the `<form>`, never a descendant of it, and an element
	 * outside a `<form>` is only counted in that form's submission (by a
	 * classic POST *or* by `new FormData(form)`, which the AJAX step
	 * controller uses) when explicitly associated this way — omitting it
	 * silently drops every boolean field from every step submission.
	 */
	private function render_bool_field( string $key, string $label, bool $value ): void {
		printf(
			'<label class="kmd-toggle-field" for="kmd-wizard-%1$s"><span class="kmd-toggle-field__control"><input type="checkbox" id="kmd-wizard-%1$s" name="%1$s" value="1" form="kmd-wizard-step-form"%2$s /><span class="kmd-toggle-field__track" aria-hidden="true"></span></span><span class="kmd-toggle-field__label">%3$s</span></label>',
			esc_attr( $key ),
			checked( $value, true, false ),
			esc_html( $label )
		);
	}

	/**
	 * @param array<string, mixed> $state
	 */
	private function step_bool( array $state, string $key, bool $fallback ): bool {
		return array_key_exists( $key, $state ) ? (bool) $state[ $key ] : $fallback;
	}

	/**
	 * Render the shared Back/Skip Setup/primary control row as one form.
	 * "Cancel" lives outside this row now (see {@see self::render_exit_link()}).
	 *
	 * @param list<string>          $fields  Field names this step collects (for `handle_step()`'s save allowlist).
	 * @param array<string, string> $primary_labels Overrides for the primary submit button, keyed by `goto` value.
	 */
	private function render_step_form( string $step, array $fields, array $primary_labels = array(), bool $show_previous = true ): void {
		$index         = array_search( $step, self::STEPS, true );
		$index         = false === $index ? 0 : $index;
		$is_first      = 0 === $index;
		$is_last       = count( self::STEPS ) - 1 === $index;
		$primary_goto  = $is_last ? 'finish' : 'next';
		$primary_label = $primary_labels[ $primary_goto ] ?? __( 'Next', 'kmd-docs-pro' );
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="kmd-wizard__form" id="kmd-wizard-step-form">
			<?php echo $this->nonces->field( self::NONCE_ACTION ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Nonces::field() returns an already-escaped wp_nonce_field() string. ?>
			<input type="hidden" name="action" value="<?php echo esc_attr( self::STEP_ACTION ); ?>" />
			<input type="hidden" name="step" value="<?php echo esc_attr( $step ); ?>" />
			<input type="hidden" name="fields" value="<?php echo esc_attr( implode( ',', $fields ) ); ?>" />
			<div class="kmd-wizard__actions">
				<div class="kmd-wizard__actions-left">
					<?php if ( ! $is_first && $show_previous ) : ?>
						<button type="submit" name="goto" value="previous" class="kmd-btn kmd-btn--ghost"><?php esc_html_e( 'Back', 'kmd-docs-pro' ); ?></button>
					<?php endif; ?>
					<?php if ( ! $is_last && array() !== $fields ) : ?>
						<button type="submit" name="goto" value="skip" class="kmd-btn kmd-btn--ghost" formnovalidate><?php esc_html_e( 'Skip Setup', 'kmd-docs-pro' ); ?></button>
					<?php endif; ?>
				</div>
				<button type="submit" name="goto" value="<?php echo esc_attr( $primary_goto ); ?>" class="kmd-btn kmd-btn--primary kmd-btn--wizard-next"><?php echo esc_html( $primary_label ); ?></button>
			</div>
		</form>
		<?php
	}

	/**
	 * @internal `admin_post_{action}` callback.
	 */
	public function handle_step(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to perform this action.', 'kmd-docs-pro' ), '', array( 'response' => 403 ) );
		}

		$this->nonces->check_admin( self::NONCE_ACTION );

		$step      = sanitize_key( (string) ( $_POST['step'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above via Nonces::check_admin().
		$direction = sanitize_key( (string) ( $_POST['goto'] ?? 'next' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above via Nonces::check_admin().
		$is_ajax   = isset( $_POST['ajax'] ) && '1' === $_POST['ajax']; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above via Nonces::check_admin(); a transport-format marker, not state.

		if ( 'cancel' === $direction ) {
			$this->options->delete( self::STATE_OPTION );
			$this->respond_or_redirect(
				$is_ajax,
				array(
					'action' => 'redirect',
					'url'    => Screens::url( Screens::DASHBOARD ),
				),
				Screens::url( Screens::DASHBOARD )
			);

			return;
		}

		if ( 'finish' === $direction ) {
			$this->apply_settings();
			$this->options->delete( self::STATE_OPTION );
			$this->respond_or_redirect(
				$is_ajax,
				array(
					'action' => 'complete',
					'html'   => $this->render_step_fragment( 'complete' ),
				),
				add_query_arg( 'setup', 'complete', Screens::url( Screens::WELCOME ) )
			);

			return;
		}

		if ( 'skip' !== $direction ) {
			$this->save_step_fields();
		}

		$next = $this->resolve_next_step( $step, $direction );

		$this->respond_or_redirect(
			$is_ajax,
			array(
				'action' => 'step',
				'step'   => $next,
				'html'   => $this->render_step_fragment( $next ),
			),
			Screens::url( Screens::SETUP_WIZARD, array( 'step' => $next ) )
		);
	}

	/**
	 * The one transport-layer branch point (M13): an AJAX-driven request
	 * gets a JSON fragment back (no navigation); a classic form submission
	 * gets the exact original full-page redirect. Every state mutation
	 * happens identically before this is ever called.
	 *
	 * @param array<string, mixed> $ajax_payload
	 */
	private function respond_or_redirect( bool $is_ajax, array $ajax_payload, string $redirect_url ): void {
		if ( $is_ajax ) {
			wp_send_json_success( $ajax_payload );
		}

		wp_safe_redirect( $redirect_url );
		exit;
	}

	private function save_step_fields(): void {
		$allowed = array_filter( array_map( 'sanitize_key', explode( ',', (string) ( $_POST['fields'] ?? '' ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in handle_step() before this is called.
		$state   = $this->state();

		foreach ( $allowed as $field ) {
			if ( ! isset( $_POST[ $field ] ) && ! $this->is_bool_field( $field ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in handle_step() before this method is ever called.
				continue;
			}

			$state[ $field ] = $this->is_bool_field( $field )
				? isset( $_POST[ $field ] ) // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in handle_step().
				: $this->sanitizer->text( wp_unslash( $_POST[ $field ] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- unslashed explicitly above; nonce verified in handle_step().
		}

		if ( isset( $state['documentation_slug'] ) ) {
			$state['documentation_slug'] = $this->sanitizer->key( $state['documentation_slug'] );
		}

		$this->options->set( self::STATE_OPTION, $state, false );
	}

	private function is_bool_field( string $field ): bool {
		return in_array(
			$field,
			array(
				'search_enabled',
				'sidebar_collapsed_default',
				'sticky_sidebar',
				'show_breadcrumbs',
				'show_related_articles',
				'show_reading_progress',
				'show_reading_time',
				'show_back_to_top',
				'elementor_enabled',
			),
			true
		);
	}

	private function apply_settings(): void {
		$state = $this->state();

		if ( array() === $state ) {
			return;
		}

		$this->settings->update( $state );
	}

	private function resolve_next_step( string $current, string $direction ): string {
		$index = array_search( $current, self::STEPS, true );
		$index = false === $index ? 0 : $index;

		$delta = 'previous' === $direction ? -1 : 1;
		$next  = max( 0, min( count( self::STEPS ) - 1, $index + $delta ) );

		return self::STEPS[ $next ];
	}

	private function current_step(): string {
		$step = sanitize_key( (string) ( $_GET['step'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only step-navigation query arg, not a state change.

		return in_array( $step, self::STEPS, true ) ? $step : self::STEPS[0];
	}

	/**
	 * @return array<string, mixed>
	 */
	private function state(): array {
		$state = $this->options->get( self::STATE_OPTION, array() );

		return is_array( $state ) ? $state : array();
	}
}
