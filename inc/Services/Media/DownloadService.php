<?php
/**
 * Download service.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services\Media;

use KMD\DocsPro\Services\SettingsService;

/**
 * Resolves the Download Card / File Attachment view-model (ROADMAP.md M7
 * "Download System"/"File Manager"): either from a WordPress attachment ID
 * (real Media Library metadata via {@see MediaService}) or from free-text
 * `url`/`label`/`size`/`type` shortcode attributes (the original M3
 * `[kmd_download]` contract, kept working unchanged for existing content).
 *
 * Download counts and PDF page counts are real, hookable seams with no
 * bundled backend — the same "honest empty state over a bundled tracker"
 * pattern {@see \KMD\DocsPro\Services\Analytics} established in M6, per
 * this milestone's own "download count foundation"/"page count foundation"
 * wording.
 */
final class DownloadService {

	private MediaService $media;

	private SettingsService $settings;

	public function __construct( MediaService $media, SettingsService $settings ) {
		$this->media    = $media;
		$this->settings = $settings;
	}

	/**
	 * The configured Download Card layout (Media setting `download_layout`).
	 */
	public function layout(): string {
		$configured = (string) $this->settings->get( 'download_layout', 'card' );

		return in_array( $configured, array( 'card', 'list', 'compact' ), true ) ? $configured : 'card';
	}

	/**
	 * Build a unified download view-model from either an attachment ID or
	 * free-text fields.
	 *
	 * @param array{id?: int, url?: string, label?: string, size?: string, type?: string, version?: string, description?: string} $args
	 * @return array{url: string, label: string, size: string, type: string, version: string, description: string, updated: string, download_count: int|null, is_pdf: bool, layout: string}
	 */
	public function resolve( array $args ): array {
		$attachment_id = (int) ( $args['id'] ?? 0 );

		if ( $attachment_id > 0 ) {
			$meta = $this->media->file_meta( $attachment_id );

			return array(
				'url'            => $meta['url'],
				'label'          => '' !== ( $args['label'] ?? '' ) ? (string) $args['label'] : $meta['filename'],
				'size'           => $meta['size_human'],
				'type'           => $meta['type_label'],
				'version'        => (string) ( $args['version'] ?? '' ),
				'description'    => (string) ( $args['description'] ?? '' ),
				'updated'        => $meta['modified'],
				'download_count' => $this->download_count( $attachment_id ),
				'is_pdf'         => 'application/pdf' === $meta['mime'],
				'layout'         => $this->layout(),
			);
		}

		$url = (string) ( $args['url'] ?? '' );

		return array(
			'url'            => $url,
			'label'          => (string) ( $args['label'] ?? '' ),
			'size'           => (string) ( $args['size'] ?? '' ),
			'type'           => (string) ( $args['type'] ?? '' ),
			'version'        => (string) ( $args['version'] ?? '' ),
			'description'    => (string) ( $args['description'] ?? '' ),
			'updated'        => '',
			'download_count' => null,
			'is_pdf'         => str_ends_with( strtolower( $url ), '.pdf' ),
			'layout'         => $this->layout(),
		);
	}

	/**
	 * Number of times an attachment has been downloaded, if a tracking
	 * integration supplies it.
	 */
	public function download_count( int $attachment_id ): ?int {
		/**
		 * Filters an attachment's download count shown on Download Card/File
		 * Attachment components.
		 *
		 * No download-tracking backend ships with the plugin itself (see
		 * KNOWN_LIMITATIONS.md) — an integration supplies this count.
		 *
		 * @param int|null $count         Null until a tracker is hooked.
		 * @param int      $attachment_id The attachment being displayed.
		 */
		$count = apply_filters( 'kmd_docs_pro/media/download_count', null, $attachment_id );

		return is_int( $count ) ? $count : null;
	}

	/**
	 * A PDF's page count, if a tracking/metadata integration supplies it
	 * (WordPress core does not expose this without Imagick's PDF delegate,
	 * which isn't guaranteed present).
	 */
	public function pdf_page_count( int $attachment_id ): ?int {
		/**
		 * Filters a PDF attachment's page count shown on its preview.
		 *
		 * @param int|null $count         Null until an integration supplies it.
		 * @param int      $attachment_id The attachment being displayed.
		 */
		$count = apply_filters( 'kmd_docs_pro/media/pdf_page_count', null, $attachment_id );

		return is_int( $count ) ? $count : null;
	}
}
