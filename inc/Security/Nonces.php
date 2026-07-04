<?php
/**
 * Nonce manager.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Security;

/**
 * Creates and verifies CSRF nonces for the plugin's state-changing actions.
 *
 * Every action name is namespaced (`kmd_docs_pro/<action>`) so plugin nonces
 * never collide with core or other plugins. All admin-post/AJAX writes verify
 * through here; REST writes rely on the WordPress cookie nonce (`X-WP-Nonce`)
 * as documented in SECURITY_GUIDE.md.
 */
final class Nonces {

	private const PREFIX = 'kmd_docs_pro/';

	/**
	 * Create a nonce token for an action.
	 *
	 * @param string $action Bare action name.
	 */
	public function create( string $action ): string {
		return wp_create_nonce( $this->namespaced( $action ) );
	}

	/**
	 * Verify a nonce token against an action.
	 *
	 * @param string $nonce  Token to verify.
	 * @param string $action Bare action name.
	 */
	public function verify( string $nonce, string $action ): bool {
		return false !== wp_verify_nonce( $nonce, $this->namespaced( $action ) );
	}

	/**
	 * Render a hidden nonce field for a form.
	 *
	 * @param string $action    Bare action name.
	 * @param string $field     Field name.
	 * @param bool   $referer   Whether to add the referer field.
	 */
	public function field( string $action, string $field = '_kmd_nonce', bool $referer = true ): string {
		return wp_nonce_field( $this->namespaced( $action ), $field, $referer, false );
	}

	/**
	 * Verify a request nonce read from `$_REQUEST`, dying on failure.
	 *
	 * @param string $action Bare action name.
	 * @param string $field  Request field holding the nonce.
	 */
	public function check_admin( string $action, string $field = '_kmd_nonce' ): void {
		check_admin_referer( $this->namespaced( $action ), $field );
	}

	/**
	 * Append a nonce query argument to a URL — for GET-triggered admin
	 * actions (e.g. a list-screen row action link), the URL counterpart to
	 * {@see self::field()}'s hidden form field. `wp_nonce_url()` defaults to
	 * WordPress's own `_wpnonce` query-arg name, which does NOT match {@see
	 * self::check_admin()}'s default `$field` (`_kmd_nonce`) — the explicit
	 * third argument here keeps both ends of every GET-triggered action
	 * agreeing on the same field name without every caller needing to pass
	 * a non-default `$field` to `check_admin()` (M11.1: this mismatch had
	 * silently broken nonce verification for every `url()`-built link in
	 * the plugin — see AI_MEMORY.md D-033).
	 *
	 * @param string $url    URL to append the nonce to.
	 * @param string $action Bare action name.
	 */
	public function url( string $url, string $action ): string {
		return wp_nonce_url( $url, $this->namespaced( $action ), '_kmd_nonce' );
	}

	/**
	 * Prefix a bare action name into the plugin namespace.
	 *
	 * @param string $action Bare action name.
	 */
	private function namespaced( string $action ): string {
		return self::PREFIX . ltrim( $action, '/' );
	}
}
