<?php
/**
 * Elementor integration — File Attachment widget.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Integrations\Elementor\Widgets;

/**
 * The Elementor equivalent of `[kmd_file]` — a File Attachment with, for
 * PDFs, an inline page-count preview. Extends {@see DownloadCardWidget} to
 * reuse its controls and `resolve_view_model()` rather than duplicating
 * them; only the target partial and the PDF page-count lookup differ from
 * Download Card (mirroring `ShortcodeService::render_file()`'s relationship
 * to `render_download()`).
 */
final class FileAttachmentWidget extends DownloadCardWidget {

	public function get_name(): string {
		return 'kmd-file-attachment';
	}

	public function get_title(): string {
		return __( 'File Attachment', 'kmd-docs-pro' );
	}

	public function get_icon(): string {
		return 'eicon-file-download';
	}

	protected function render(): void {
		$view_model = $this->resolve_view_model( $this->get_settings_for_display() );

		if ( '' === $view_model['url'] ) {
			return;
		}

		$attachment_id = (int) ( $this->get_settings_for_display( 'file' )['id'] ?? 0 );

		$view_model['page_count'] = $view_model['is_pdf'] && $attachment_id > 0
			? $this->download()->pdf_page_count( $attachment_id )
			: null;

		$this->render_via( 'file-attachment', $view_model );
	}
}
