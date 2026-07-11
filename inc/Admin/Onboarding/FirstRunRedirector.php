<?php
/**
 * First-run redirector.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Admin\Onboarding;

use KMD\DocsPro\Admin\Screens;
use KMD\DocsPro\Core\Contracts\Bootable;
use KMD\DocsPro\Security\Capabilities;
use KMD\DocsPro\Services\Options;

/**
 * Redirects a genuinely first-ever activation to the Welcome screen, exactly
 * once. {@see \KMD\DocsPro\Core\Lifecycle\Installer} sets the
 * `should_redirect_to_welcome` option only inside its own `installed_at`
 * first-activation guard; this class consumes and clears it on the very next
 * qualifying admin request, so a re-activation, an update, or any later
 * request never redirects again.
 */
final class FirstRunRedirector implements Bootable {

	private Options $options;

	/**
	 * @param Options $options Option store.
	 */
	public function __construct( Options $options ) {
		$this->options = $options;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		add_action( 'admin_init', array( $this, 'maybe_redirect' ) );
	}

	/**
	 * Redirect to the Welcome screen if this is the qualifying first
	 * request after a genuinely first-ever activation.
	 */
	public function maybe_redirect(): void {
		if ( ! $this->options->get( 'should_redirect_to_welcome', false ) ) {
			return;
		}

		// Consume the flag immediately, regardless of what happens next, so
		// a bulk/network activation only ever attempts this once.
		$this->options->delete( 'should_redirect_to_welcome' );

		if ( wp_doing_ajax() || wp_doing_cron() || defined( 'REST_REQUEST' ) ) {
			return;
		}

		// Bulk-activating several plugins at once must not redirect away
		// from the plugins list screen WordPress itself is about to render.
		if ( isset( $_GET['activate-multi'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		if ( ! current_user_can( Capabilities::MANAGE_SETTINGS ) ) {
			return;
		}

		wp_safe_redirect( Screens::url( Screens::WELCOME ) );
		exit;
	}
}
