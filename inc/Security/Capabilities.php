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

	public const EDIT_DOCS             = 'edit_kmd_docs';
	public const EDIT_OTHERS_DOCS      = 'edit_others_kmd_docs';
	public const EDIT_PRIVATE_DOCS     = 'edit_private_kmd_docs';
	public const EDIT_PUBLISHED_DOCS   = 'edit_published_kmd_docs';
	public const PUBLISH_DOCS          = 'publish_kmd_docs';
	public const READ_PRIVATE_DOCS     = 'read_private_kmd_docs';
	public const DELETE_DOCS           = 'delete_kmd_docs';
	public const DELETE_OTHERS_DOCS    = 'delete_others_kmd_docs';
	public const DELETE_PRIVATE_DOCS   = 'delete_private_kmd_docs';
	public const DELETE_PUBLISHED_DOCS = 'delete_published_kmd_docs';
	public const MANAGE_CATEGORIES     = 'manage_kmd_docs_categories';
	public const MANAGE_SETTINGS       = 'manage_kmd_docs_settings';

	/**
	 * Default grants: role slug → list of capabilities.
	 *
	 * Mirrors WordPress core's own `editor` vs `administrator` split for the
	 * built-in `post` type: editors get every document capability except the
	 * plugin-wide settings capability, which is administrator-only.
	 *
	 * @var array<string, list<string>>
	 */
	private const GRANTS = array(
		'administrator' => array(
			self::EDIT_DOCS,
			self::EDIT_OTHERS_DOCS,
			self::EDIT_PRIVATE_DOCS,
			self::EDIT_PUBLISHED_DOCS,
			self::PUBLISH_DOCS,
			self::READ_PRIVATE_DOCS,
			self::DELETE_DOCS,
			self::DELETE_OTHERS_DOCS,
			self::DELETE_PRIVATE_DOCS,
			self::DELETE_PUBLISHED_DOCS,
			self::MANAGE_CATEGORIES,
			self::MANAGE_SETTINGS,
		),
		'editor'        => array(
			self::EDIT_DOCS,
			self::EDIT_OTHERS_DOCS,
			self::EDIT_PRIVATE_DOCS,
			self::EDIT_PUBLISHED_DOCS,
			self::PUBLISH_DOCS,
			self::READ_PRIVATE_DOCS,
			self::DELETE_DOCS,
			self::DELETE_OTHERS_DOCS,
			self::DELETE_PRIVATE_DOCS,
			self::DELETE_PUBLISHED_DOCS,
			self::MANAGE_CATEGORIES,
		),
	);

	/**
	 * Every capability this plugin defines.
	 *
	 * Singular meta capabilities (`edit_kmd_doc`, `delete_kmd_doc`,
	 * `read_kmd_doc`) are intentionally absent: WordPress core's
	 * `map_meta_cap()` derives them from `capability_type` at runtime (see
	 * Database\Schema::post_type_args()) and they are never granted to a role
	 * directly.
	 *
	 * @return list<string>
	 */
	public static function all(): array {
		return array(
			self::EDIT_DOCS,
			self::EDIT_OTHERS_DOCS,
			self::EDIT_PRIVATE_DOCS,
			self::EDIT_PUBLISHED_DOCS,
			self::PUBLISH_DOCS,
			self::READ_PRIVATE_DOCS,
			self::DELETE_DOCS,
			self::DELETE_OTHERS_DOCS,
			self::DELETE_PRIVATE_DOCS,
			self::DELETE_PUBLISHED_DOCS,
			self::MANAGE_CATEGORIES,
			self::MANAGE_SETTINGS,
		);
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
