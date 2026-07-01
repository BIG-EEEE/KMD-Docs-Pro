<?php
/**
 * Capabilities & permissions manager.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Security;

/**
 * Owns the plugin's custom capabilities and the role → capability grants.
 *
 * "Permissions" in this plugin are expressed purely as WordPress capabilities,
 * so authorization checks (the "permissions manager" role) and capability
 * definition live together here rather than in two overlapping classes. The
 * grant map is applied at activation and revoked on uninstall.
 */
final class Capabilities {

	public const EDIT_DOCS       = 'edit_kmd_docs';
	public const DELETE_DOCS     = 'delete_kmd_docs';
	public const MANAGE_SETTINGS = 'manage_kmd_docs_settings';

	/**
	 * Default grants: role slug → list of capabilities.
	 *
	 * @var array<string, list<string>>
	 */
	private const GRANTS = array(
		'administrator' => array( self::EDIT_DOCS, self::DELETE_DOCS, self::MANAGE_SETTINGS ),
		'editor'        => array( self::EDIT_DOCS, self::DELETE_DOCS ),
	);

	/**
	 * Every capability this plugin defines.
	 *
	 * @return list<string>
	 */
	public static function all(): array {
		return array( self::EDIT_DOCS, self::DELETE_DOCS, self::MANAGE_SETTINGS );
	}

	/**
	 * Add the plugin capabilities to the appropriate roles.
	 *
	 * Called from activation. Idempotent — WordPress ignores duplicate grants.
	 */
	public function install(): void {
		foreach ( self::GRANTS as $role_slug => $capabilities ) {
			$role = get_role( $role_slug );
			if ( null === $role ) {
				continue;
			}

			foreach ( $capabilities as $capability ) {
				$role->add_cap( $capability );
			}
		}
	}

	/**
	 * Remove every plugin capability from every role.
	 *
	 * Called on uninstall (and defensively on deactivation is avoided so admins
	 * do not lose access on a routine deactivate).
	 */
	public function uninstall(): void {
		$roles = wp_roles();

		foreach ( array_keys( $roles->roles ) as $role_slug ) {
			$role = get_role( $role_slug );
			if ( null === $role ) {
				continue;
			}

			foreach ( self::all() as $capability ) {
				$role->remove_cap( $capability );
			}
		}
	}

	/**
	 * Whether the current user has a capability.
	 *
	 * @param string $capability Capability to check.
	 * @param mixed  ...$args    Extra args (e.g. an object ID) passed to `current_user_can()`.
	 */
	public function current_user_can( string $capability, mixed ...$args ): bool {
		return current_user_can( $capability, ...$args );
	}

	/**
	 * Assert a capability, throwing a WordPress permission failure otherwise.
	 *
	 * @param string $capability Capability to require.
	 * @param string $message    Message shown on failure.
	 */
	public function require_capability( string $capability, string $message = '' ): void {
		if ( $this->current_user_can( $capability ) ) {
			return;
		}

		wp_die(
			esc_html( '' !== $message ? $message : __( 'You are not allowed to perform this action.', 'kmd-docs-pro' ) ),
			esc_html__( 'Insufficient permissions', 'kmd-docs-pro' ),
			array( 'response' => 403 )
		);
	}
}
