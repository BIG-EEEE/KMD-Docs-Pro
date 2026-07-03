<?php
/**
 * Redirect service.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services;

use KMD\DocsPro\Database\Schema;
use KMD\DocsPro\Models\Redirect;
use KMD\DocsPro\Repositories\RedirectRepository;
use KMD\DocsPro\Support\Sanitizer;
use WP_Error;

/**
 * Redirect management (ROADMAP.md M8 "Redirect Manager"): prevents broken
 * links when a document moves, its slug changes, or a version is renamed —
 * every redirect stores its target as either a `kmd_doc` post ID (resolved
 * fresh via `get_permalink()` on every hit, so it keeps working even if that
 * document's slug changes *again* later) or an arbitrary URL.
 */
final class RedirectService {

	private RedirectRepository $repository;

	private Sanitizer $sanitizer;

	public function __construct( RedirectRepository $repository, Sanitizer $sanitizer ) {
		$this->repository = $repository;
		$this->sanitizer  = $sanitizer;
	}

	public function find( int $id ): ?Redirect {
		return $this->repository->find( $id );
	}

	/**
	 * Look up a redirect for a request path (normalized the same way
	 * {@see self::normalize_path()} normalizes a stored source path).
	 */
	public function find_for_path( string $request_path ): ?Redirect {
		return $this->repository->find_by_source( $this->normalize_path( $request_path ) );
	}

	/**
	 * Resolve a redirect's live target URL — a `post`-type target is
	 * resolved fresh via `get_permalink()` on every call, not cached at
	 * creation time, so the redirect keeps working even if that document's
	 * slug changes again after this redirect was created.
	 */
	public function resolve_target_url( Redirect $redirect ): string {
		if ( 'post' === $redirect->target_type() ) {
			$post_id = (int) $redirect->target_value();

			if ( $post_id <= 0 || 'publish' !== get_post_status( $post_id ) ) {
				return '';
			}

			$permalink = get_permalink( $post_id );

			return is_string( $permalink ) ? $permalink : '';
		}

		return $redirect->target_value();
	}

	/**
	 * Record that a redirect was actually followed (Redirect Manager list
	 * screen shows this as a per-redirect hit count).
	 */
	public function record_hit( int $id ): void {
		$this->repository->increment_hits( $id );
	}

	/**
	 * @return array{items: list<Redirect>, total: int}
	 */
	public function list( int $per_page = 50, int $page = 1 ): array {
		return $this->repository->all( $per_page, $page );
	}

	/**
	 * Create a redirect from raw admin input.
	 *
	 * @param array<string, mixed> $input Raw input: source_path, target_type, target_value, status_code.
	 */
	public function create( array $input ): Redirect|WP_Error {
		$source = $this->normalize_path( $this->sanitizer->text( $input['source_path'] ?? '' ) );

		if ( '' === $source || '/' === $source ) {
			return new WP_Error( 'kmd_docs_pro_missing_source', __( 'A source path is required.', 'kmd-docs-pro' ) );
		}

		if ( null !== $this->repository->find_by_source( $source ) ) {
			return new WP_Error( 'kmd_docs_pro_duplicate_source', __( 'A redirect already exists for this source path.', 'kmd-docs-pro' ) );
		}

		$target = $this->validate_target( $input );

		if ( $target instanceof WP_Error ) {
			return $target;
		}

		$status_code = in_array( (int) ( $input['status_code'] ?? 301 ), array( 301, 302 ), true ) ? (int) $input['status_code'] : 301;

		$id = $this->repository->create( $source, $target['type'], $target['value'], $status_code );

		if ( 0 === $id ) {
			return new WP_Error( 'kmd_docs_pro_create_failed', __( 'The redirect could not be created.', 'kmd-docs-pro' ) );
		}

		return $this->repository->find( $id ) ?? new WP_Error( 'kmd_docs_pro_create_failed', __( 'The redirect could not be reloaded after creation.', 'kmd-docs-pro' ) );
	}

	/**
	 * Update a redirect's target/status from raw admin input.
	 *
	 * @param array<string, mixed> $input Raw input.
	 */
	public function update( int $id, array $input ): Redirect|WP_Error {
		$existing = $this->repository->find( $id );

		if ( null === $existing ) {
			return new WP_Error( 'kmd_docs_pro_not_found', __( 'Redirect not found.', 'kmd-docs-pro' ) );
		}

		$fields = array();

		if ( array_key_exists( 'target_type', $input ) || array_key_exists( 'target_value', $input ) ) {
			$target = $this->validate_target(
				array(
					'target_type'  => $input['target_type'] ?? $existing->target_type(),
					'target_value' => $input['target_value'] ?? $existing->target_value(),
				)
			);

			if ( $target instanceof WP_Error ) {
				return $target;
			}

			$fields['target_type']  = $target['type'];
			$fields['target_value'] = $target['value'];
		}

		if ( array_key_exists( 'status_code', $input ) ) {
			$fields['status_code'] = in_array( (int) $input['status_code'], array( 301, 302 ), true ) ? (int) $input['status_code'] : 301;
		}

		if ( array() === $fields ) {
			return $existing;
		}

		$this->repository->update( $id, $fields );

		return $this->repository->find( $id ) ?? $existing;
	}

	public function delete( int $id ): bool {
		return $this->repository->delete( $id );
	}

	/**
	 * Automatically record a redirect for a document whose permalink just
	 * changed (a slug or hierarchy move) — called by {@see DocumentService::update()}.
	 * A no-op when the path didn't actually change, or when the old path
	 * would collide with an existing redirect for a *different* target
	 * (never silently overwrite someone else's manually configured redirect).
	 */
	public function record_slug_change( int $doc_id, string $old_url, string $new_url ): void {
		$old_path = $this->normalize_path( (string) wp_parse_url( $old_url, PHP_URL_PATH ) );
		$new_path = $this->normalize_path( (string) wp_parse_url( $new_url, PHP_URL_PATH ) );

		if ( '' === $old_path || $old_path === $new_path ) {
			return;
		}

		if ( null !== $this->repository->find_by_source( $old_path ) ) {
			return;
		}

		$this->repository->create( $old_path, 'post', (string) $doc_id, 301 );
	}

	/**
	 * Validate a target_type/target_value pair.
	 *
	 * @param array<string, mixed> $input Raw input carrying target_type/target_value.
	 * @return array{type: string, value: string}|WP_Error
	 */
	private function validate_target( array $input ): array|WP_Error {
		$type = is_string( $input['target_type'] ?? null ) && in_array( $input['target_type'], Schema::REDIRECT_TARGET_TYPES, true )
			? $input['target_type']
			: 'post';

		if ( 'post' === $type ) {
			$post_id = $this->sanitizer->int( $input['target_value'] ?? 0 );

			if ( $post_id <= 0 || false === get_post_status( $post_id ) ) {
				return new WP_Error( 'kmd_docs_pro_invalid_target', __( 'The target document does not exist.', 'kmd-docs-pro' ) );
			}

			return array(
				'type'  => 'post',
				'value' => (string) $post_id,
			);
		}

		$url = $this->sanitizer->url( $input['target_value'] ?? '' );

		if ( '' === $url ) {
			return new WP_Error( 'kmd_docs_pro_invalid_target', __( 'A valid target URL is required.', 'kmd-docs-pro' ) );
		}

		return array(
			'type'  => 'url',
			'value' => $url,
		);
	}

	/**
	 * Normalize a path: strip scheme/host/query/fragment, collapse to a
	 * leading-slash relative path with no trailing slash (except the root).
	 */
	private function normalize_path( string $path ): string {
		$path = (string) wp_parse_url( $path, PHP_URL_PATH );
		$path = '/' . ltrim( $path, '/' );
		$path = rtrim( $path, '/' );

		return '' === $path ? '/' : $path;
	}
}
