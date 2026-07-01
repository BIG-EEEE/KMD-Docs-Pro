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
	 * Prefix a bare action name into the plugin namespace.
	 *
	 * @param string $action Bare action name.
	 */
	private function namespaced( string $action ): string {
		return self::PREFIX . ltrim( $action, '/' );
	}
}
