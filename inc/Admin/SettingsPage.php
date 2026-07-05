<?php
/**
 * Settings admin page.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Admin;

use KMD\DocsPro\Admin\Settings\Contracts\SettingsSection;
use KMD\DocsPro\Admin\Settings\SettingsRegistry;
use KMD\DocsPro\Core\Contracts\Bootable;
use KMD\DocsPro\Security\Capabilities;
use KMD\DocsPro\Security\Nonces;
use KMD\DocsPro\Services\SettingsService;

/**
 * The tabbed Settings page (ROADMAP.md M6): renders every registered
 * {@see SettingsSection} generically from its declared fields — a new
 * section registered through `kmd_docs_pro/settings/register` (M5/M6
 * pattern) needs no change here at all, it simply appears as a new tab.
 *
 * Every section with at least one declared field renders into one shared
 * `<form>`; JavaScript (`assets/ts/admin/settings-tabs.ts`) only toggles
 * which panel is visible — every such field is always present in the
 * submitted payload, which is what lets {@see SettingsService::sanitize()}
 * treat an absent checkbox as a real "unchecked", not "a different tab"
 * (see that class's docblock). A section with an EMPTY `fields()` array has
 * nothing for that form to submit and renders as a standalone panel outside
 * it instead — HTML forms cannot nest, and a section whose `custom_html()`
 * renders its own `<form>` (e.g. Import/Export's upload form) would
 * otherwise silently break the shared form's own submit button (a browser
 * closes the *outer* form at the inner form's closing tag). A future
 * section needing both real fields AND a form-bearing `custom_html()` on
 * the same tab isn't supported by this split and would need its own case.
 */
final class SettingsPage extends AbstractAdminPage implements Bootable {

	private const NONCE_ACTION = 'save_settings';

	private const ACTION = 'kmd_docs_pro_save_settings';

	private const TRANSIENT_KEY = 'kmd_docs_pro_settings_saved';

	private SettingsRegistry $registry;

	private SettingsService $settings;

	private Nonces $nonces;

	public function __construct(
		SettingsRegistry $registry,
		SettingsService $settings,
		Nonces $nonces
	) {
		$this->registry = $registry;
		$this->settings = $settings;
		$this->nonces   = $nonces;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle_save' ) );
		add_action( 'admin_notices', array( $this, 'render_notice' ) );
	}

	/**
	 * {@inheritDoc}
	 */
	protected function render_body(): void {
		$this->render_header( 'settings', __( 'Settings', 'kmd-docs-pro' ), __( 'Configure every aspect of the documentation experience.', 'kmd-docs-pro' ) );

		$sections = $this->registry->all();

		if ( array() === $sections ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab selector, not a state change.
		$requested   = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		$active_slug = null !== $this->registry->find( $requested ) ? $requested : $sections[0]->slug();
		$values      = $this->settings->all();

		echo '<div class="kmd-settings" data-kmd-component="settings-tabs">';
		echo '<nav class="kmd-settings__tabs" role="tablist" aria-label="' . esc_attr__( 'Settings sections', 'kmd-docs-pro' ) . '">';

		foreach ( $sections as $section ) {
			printf(
				'<button type="button" class="kmd-settings__tab%1$s" data-kmd-tab="%2$s" role="tab" aria-selected="%3$s">%4$s<span>%5$s</span></button>',
				$section->slug() === $active_slug ? ' is-active' : '',
				esc_attr( $section->slug() ),
				$section->slug() === $active_slug ? 'true' : 'false',
				$this->icon( $section->icon(), 16 ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- self::icon() escapes its own attribute.
				esc_html( $section->label() )
			);
		}

		echo '</nav>';

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="kmd-settings__form" enctype="multipart/form-data">';
		echo '<input type="hidden" name="action" value="' . esc_attr( self::ACTION ) . '" />';
		echo '<input type="hidden" name="active_tab" value="' . esc_attr( $active_slug ) . '" data-kmd-active-tab-input />';
		echo $this->nonces->field( self::NONCE_ACTION ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_nonce_field() output is trusted, plugin-generated markup.

		foreach ( $sections as $section ) {
			if ( array() === $section->fields() ) {
				continue;
			}

			$this->render_panel( $section, $section->slug() === $active_slug, $values );
		}

		echo '<p class="kmd-settings__submit"><button type="submit" class="kmd-btn kmd-btn--primary">' . esc_html__( 'Save Settings', 'kmd-docs-pro' ) . '</button></p>';
		echo '</form>';

		// A section with no fields at all has nothing for the Save Settings
		// form above to submit — it's pure `custom_html()` (e.g. Import/Export's
		// own upload form). Rendered as a sibling of <form>, never nested
		// inside it: HTML forms cannot nest, and a browser encountering a
		// second <form> while one is already open silently closes the
		// *outer* one at the inner form's closing tag — which orphaned the
		// Save Settings button outside any form entirely, silently breaking
		// every save on every tab. `assets/ts/admin/settings-tabs.ts` only
		// looks for `[data-kmd-panel]` inside the shared `.kmd-settings`
		// root, not specifically inside the form, so tab switching is
		// unaffected by moving these panels out.
		foreach ( $sections as $section ) {
			if ( array() !== $section->fields() ) {
				continue;
			}

			$this->render_panel( $section, $section->slug() === $active_slug, $values );
		}

		echo '</div>';
	}

	/**
	 * @param array<string, mixed> $values Current settings values.
	 */
	private function render_panel( SettingsSection $section, bool $is_active, array $values ): void {
		printf(
			'<div class="kmd-settings__panel%s" data-kmd-panel="%s"%s>',
			$is_active ? ' is-active' : '',
			esc_attr( $section->slug() ),
			$is_active ? '' : ' hidden'
		);

		if ( '' !== $section->description() ) {
			echo '<p class="kmd-settings__panel-description">' . esc_html( $section->description() ) . '</p>';
		}

		foreach ( $section->fields() as $key => $field ) {
			$this->render_field( $key, $field, $values[ $key ] ?? ( $field['default'] ?? '' ) );
		}

		echo $section->custom_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Every SettingsSection::custom_html() implementation is responsible for escaping its own output.

		echo '</div>';
	}

	/**
	 * Render one generic settings field from its declaration.
	 *
	 * @param array<string, mixed> $field Field definition.
	 */
	private function render_field( string $key, array $field, mixed $value ): void {
		$type  = is_string( $field['type'] ?? null ) ? $field['type'] : 'text';
		$id    = 'kmd-field-' . $key;
		$label = is_string( $field['label'] ?? null ) ? $field['label'] : $key;

		echo '<div class="kmd-field kmd-field--' . esc_attr( $type ) . '">';

		if ( 'bool' !== $type ) {
			echo '<label class="kmd-field__label" for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
		}

		match ( $type ) {
			'bool'       => $this->render_bool_field( $id, $key, $label, (bool) $value ),
			'select'     => $this->render_select_field( $id, $key, $field, (string) $value ),
			'textarea', 'css' => $this->render_textarea_field( $id, $key, (string) $value ),
			'color'      => $this->render_color_field( $id, $key, (string) $value ),
			'attachment' => $this->render_attachment_field( $id, $key, (int) $value ),
			'int'        => $this->render_int_field( $id, $key, $field, (int) $value ),
			'url'        => printf( '<input type="url" class="regular-text" id="%1$s" name="%2$s" value="%3$s" />', esc_attr( $id ), esc_attr( $key ), esc_attr( (string) $value ) ),
			default      => printf( '<input type="text" class="regular-text" id="%1$s" name="%2$s" value="%3$s" />', esc_attr( $id ), esc_attr( $key ), esc_attr( (string) $value ) ),
		};

		if ( ! empty( $field['description'] ) ) {
			echo '<p class="kmd-field__description">' . esc_html( (string) $field['description'] ) . '</p>';
		}

		echo '</div>';
	}

	private function render_bool_field( string $id, string $key, string $label, bool $value ): void {
		printf(
			'<label class="kmd-field__checkbox-label" for="%1$s"><input type="checkbox" id="%1$s" name="%2$s" value="1"%3$s /> %4$s</label>',
			esc_attr( $id ),
			esc_attr( $key ),
			checked( $value, true, false ),
			esc_html( $label )
		);
	}

	/**
	 * @param array<string, mixed> $field Field definition (needs `choices`).
	 */
	private function render_select_field( string $id, string $key, array $field, string $value ): void {
		$choices = is_array( $field['choices'] ?? null ) ? $field['choices'] : array();

		echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $key ) . '">';
		foreach ( $choices as $choice_value => $choice_label ) {
			printf(
				'<option value="%1$s"%2$s>%3$s</option>',
				esc_attr( (string) $choice_value ),
				selected( $value, (string) $choice_value, false ),
				esc_html( (string) $choice_label )
			);
		}
		echo '</select>';
	}

	private function render_textarea_field( string $id, string $key, string $value ): void {
		printf(
			'<textarea class="large-text code" rows="6" id="%1$s" name="%2$s">%3$s</textarea>',
			esc_attr( $id ),
			esc_attr( $key ),
			esc_textarea( $value )
		);
	}

	private function render_color_field( string $id, string $key, string $value ): void {
		printf(
			'<span class="kmd-color-field" data-kmd-color-field><input type="color" id="%1$s" data-kmd-color-input value="%2$s" /><input type="hidden" name="%3$s" value="%4$s" data-kmd-color-value /><button type="button" class="kmd-btn kmd-btn--ghost kmd-btn--small" data-kmd-color-clear>%5$s</button></span>',
			esc_attr( $id ),
			esc_attr( '' !== $value ? $value : '#2f6bff' ),
			esc_attr( $key ),
			esc_attr( $value ),
			esc_html__( 'Clear', 'kmd-docs-pro' )
		);
	}

	private function render_attachment_field( string $id, string $key, int $value ): void {
		$url = $value > 0 ? wp_get_attachment_image_url( $value, 'medium' ) : false;
		?>
		<div class="kmd-media-picker" data-kmd-media-picker>
			<input type="hidden" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( (string) $value ); ?>" data-kmd-media-input />
			<div class="kmd-media-picker__preview"<?php echo false === $url ? ' hidden' : ''; ?>>
				<?php if ( false !== $url ) : ?>
					<img src="<?php echo esc_url( $url ); ?>" alt="" />
				<?php endif; ?>
			</div>
			<button type="button" class="kmd-btn kmd-btn--ghost kmd-btn--small" data-kmd-media-select><?php esc_html_e( 'Select Image', 'kmd-docs-pro' ); ?></button>
			<button type="button" class="kmd-btn kmd-btn--ghost kmd-btn--small" data-kmd-media-remove<?php echo false === $url ? ' hidden' : ''; ?>><?php esc_html_e( 'Remove', 'kmd-docs-pro' ); ?></button>
		</div>
		<?php
	}

	/**
	 * @param array<string, mixed> $field Field definition (may carry `min`/`max`).
	 */
	private function render_int_field( string $id, string $key, array $field, int $value ): void {
		printf(
			'<input type="number" class="small-text" id="%1$s" name="%2$s" value="%3$d"%4$s%5$s />',
			esc_attr( $id ),
			esc_attr( $key ),
			$value, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Typed `int $value`, printed via the `%d` format specifier; nothing to escape.
			isset( $field['min'] ) ? sprintf( ' min="%d"', (int) $field['min'] ) : '',
			isset( $field['max'] ) ? sprintf( ' max="%d"', (int) $field['max'] ) : ''
		);
	}

	/**
	 * Handle the settings form submission.
	 *
	 * @internal `admin_post_{action}` callback.
	 */
	public function handle_save(): void {
		if ( ! current_user_can( Capabilities::MANAGE_SETTINGS ) ) {
			wp_die( esc_html__( 'You are not allowed to perform this action.', 'kmd-docs-pro' ), '', array( 'response' => 403 ) );
		}

		$this->nonces->check_admin( self::NONCE_ACTION );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce verified above via Nonces::check_admin(); SettingsService::update()/sanitize() sanitizes every field against the declared schema, unslashing each string-typed value exactly once itself (see Support\Sanitizer) — unslashing the whole array here too would strip literal backslashes via a second stripslashes() pass (M11.1 fix, see AI_MEMORY.md D-033).
		$this->settings->update( $_POST );

		set_transient( self::TRANSIENT_KEY, true, MINUTE_IN_SECONDS );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above via Nonces::check_admin().
		$tab = isset( $_POST['active_tab'] ) ? sanitize_key( wp_unslash( $_POST['active_tab'] ) ) : '';

		wp_safe_redirect( Screens::url( Screens::SETTINGS, '' !== $tab ? array( 'tab' => $tab ) : array() ) );
		exit;
	}

	/**
	 * Render the post-save admin notice.
	 *
	 * @internal `admin_notices` callback.
	 */
	public function render_notice(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen check, not a state change.
		if ( ! isset( $_GET['page'] ) || Screens::SETTINGS !== $_GET['page'] || ! get_transient( self::TRANSIENT_KEY ) ) {
			return;
		}

		delete_transient( self::TRANSIENT_KEY );

		echo '<div class="notice notice-success is-dismissible" role="status"><p>' . esc_html__( 'Settings saved.', 'kmd-docs-pro' ) . '</p></div>';
	}
}
