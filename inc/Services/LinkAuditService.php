<?php
/**
 * Link audit service.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services;

use KMD\DocsPro\Repositories\DocumentRepository;

/**
 * Broken-link diagnostics (ROADMAP.md M8 "Broken Link Detector"): scans
 * every published document's raw content for internal links that no longer
 * resolve to a post, and for `[kmd_download]`/`[kmd_file]`/`[kmd_image]`/
 * `[kmd_gallery_item]`/`[kmd_asset]` shortcode attachment references whose
 * target attachment no longer exists.
 *
 * External link rot (a link to a third-party site that's gone offline) is
 * deliberately out of scope — verifying it would mean an HTTP request per
 * link, which doesn't scale to a scan spanning thousands of documents in
 * one admin-triggered request (see KNOWN_LIMITATIONS.md). Internal links
 * and attachment references are checked with cheap, local DB lookups only.
 *
 * A scan is admin-triggered (like the M6 Tools page's actions) and its
 * results are cached via {@see Transients} rather than re-computed on every
 * page load — scanning is O(documents), not something to run per-request.
 */
final class LinkAuditService {

	private const CACHE_KEY = 'link_audit_results';

	private const CACHE_TTL = 86400; // 24 hours — a scan is a deliberate admin action, not something that needs to be perpetually fresh.

	private const BATCH_SIZE = 200;

	/**
	 * Shortcode tags whose `id` attribute references a Media Library
	 * attachment.
	 *
	 * @var list<string>
	 */
	private const ATTACHMENT_SHORTCODES = array( 'kmd_download', 'kmd_file', 'kmd_image', 'kmd_gallery_item', 'kmd_asset' );

	private DocumentRepository $documents;

	private Transients $transients;

	public function __construct( DocumentRepository $documents, Transients $transients ) {
		$this->documents  = $documents;
		$this->transients = $transients;
	}

	/**
	 * The most recently cached scan results, or null if a scan has never run.
	 *
	 * @return array<string, mixed>|null Shaped like {@see self::scan()}'s return value.
	 */
	public function cached_results(): ?array {
		$cached = $this->transients->get( self::CACHE_KEY );

		return is_array( $cached ) ? $cached : null;
	}

	/**
	 * Run a fresh scan across every published document and cache the result.
	 *
	 * @return array{scanned_at: string, checked: int, broken_links: list<array<string, mixed>>, broken_attachments: list<array<string, mixed>>}
	 */
	public function scan(): array {
		$home_host          = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$broken_links       = array();
		$broken_attachments = array();
		$checked            = 0;
		$page               = 1;
		$batch_count        = self::BATCH_SIZE;

		while ( self::BATCH_SIZE === $batch_count ) {
			$batch = $this->documents->query(
				array(
					'status'   => 'publish',
					'per_page' => self::BATCH_SIZE,
					'page'     => $page,
				)
			);

			foreach ( $batch['items'] as $document ) {
				++$checked;

				foreach ( $this->find_broken_links( $document->content(), $home_host ) as $url ) {
					$broken_links[] = array(
						'doc_id'    => $document->id(),
						'doc_title' => $document->title(),
						'edit_link' => get_edit_post_link( $document->id(), '' ),
						'url'       => $url,
					);
				}

				foreach ( $this->find_broken_attachments( $document->content() ) as $found ) {
					$broken_attachments[] = array_merge(
						array(
							'doc_id'    => $document->id(),
							'doc_title' => $document->title(),
							'edit_link' => get_edit_post_link( $document->id(), '' ),
						),
						$found
					);
				}
			}

			$batch_count = count( $batch['items'] );
			++$page;
		}

		$results = array(
			'scanned_at'         => gmdate( 'c' ),
			'checked'            => $checked,
			'broken_links'       => $broken_links,
			'broken_attachments' => $broken_attachments,
		);

		$this->transients->set( self::CACHE_KEY, $results, self::CACHE_TTL );

		return $results;
	}

	/**
	 * Internal `<a href>` targets in `$content` that don't resolve to a
	 * real post — external links (a different host) are skipped entirely
	 * (see class docblock).
	 *
	 * @return list<string>
	 */
	private function find_broken_links( string $content, string $home_host ): array {
		if ( ! preg_match_all( '/<a\s[^>]*href=["\']([^"\']+)["\']/i', $content, $matches ) ) {
			return array();
		}

		$broken = array();

		foreach ( array_unique( $matches[1] ) as $href ) {
			$href = html_entity_decode( $href, ENT_QUOTES );
			$host = (string) wp_parse_url( $href, PHP_URL_HOST );

			// A relative path (no host) is always internal; an absolute URL only counts as internal when its host matches this site.
			if ( '' !== $host && $host !== $home_host ) {
				continue;
			}

			if ( str_starts_with( $href, '#' ) || str_starts_with( $href, 'mailto:' ) || str_starts_with( $href, 'tel:' ) ) {
				continue;
			}

			if ( 0 === url_to_postid( $href ) ) {
				$broken[] = $href;
			}
		}

		return $broken;
	}

	/**
	 * `id="123"` attachment references inside Media Framework shortcodes
	 * whose target attachment no longer exists.
	 *
	 * @return list<array{shortcode: string, attachment_id: int}>
	 */
	private function find_broken_attachments( string $content ): array {
		$tag_pattern = implode( '|', array_map( 'preg_quote', self::ATTACHMENT_SHORTCODES ) );

		if ( ! preg_match_all( '/\[(' . $tag_pattern . ')\b[^\]]*\bid=["\']?(\d+)["\']?[^\]]*\]/i', $content, $matches, PREG_SET_ORDER ) ) {
			return array();
		}

		$broken = array();

		foreach ( $matches as $match ) {
			$attachment_id = (int) $match[2];

			if ( $attachment_id <= 0 || false !== get_post_status( $attachment_id ) ) {
				continue;
			}

			$broken[] = array(
				'shortcode'     => $match[1],
				'attachment_id' => $attachment_id,
			);
		}

		return $broken;
	}
}
