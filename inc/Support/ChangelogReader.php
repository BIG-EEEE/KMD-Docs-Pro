<?php
/**
 * Changelog reader.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Support;

/**
 * Reads the most recent entry from the plugin's own `CHANGELOG.md` — real
 * project data for the Welcome screen's "What's New" section and the
 * Dashboard's "Useful Resources" widget (M12), rather than either page
 * hand-authoring a duplicate summary that inevitably drifts from the real
 * changelog.
 */
final class ChangelogReader {

	private Paths $paths;

	public function __construct( Paths $paths ) {
		$this->paths = $paths;
	}

	/**
	 * The first (most recent) `## [...]` entry, or `null` when the file is
	 * missing/unreadable/empty.
	 *
	 * @return array{heading: string, excerpt: string}|null
	 */
	public function latest(): ?array {
		$file = $this->paths->join( 'CHANGELOG.md' );

		if ( ! is_readable( $file ) ) {
			return null;
		}

		$contents = file_get_contents( $file );

		if ( ! is_string( $contents ) ) {
			return null;
		}

		if ( 1 !== preg_match( '/^##\s+(.+)$/m', $contents, $heading_match, PREG_OFFSET_CAPTURE ) ) {
			return null;
		}

		$heading      = trim( (string) $heading_match[1][0] );
		$body_offset  = (int) $heading_match[0][1] + strlen( (string) $heading_match[0][0] );
		$remainder    = substr( $contents, $body_offset );
		$next_heading = preg_match( '/^##\s+/m', $remainder, $next_match, PREG_OFFSET_CAPTURE )
			? (int) $next_match[0][1]
			: strlen( $remainder );

		$body = trim( substr( $remainder, 0, $next_heading ) );
		$body = trim( (string) preg_replace( '/^###.*$/ms', '', $body ) );
		$body = trim( (string) preg_replace( '/\s+/', ' ', $body ) );

		if ( strlen( $body ) > 320 ) {
			$body = substr( $body, 0, 320 ) . '…';
		}

		return array(
			'heading' => $heading,
			'excerpt' => '' !== $body ? $body : __( 'See the full changelog for details.', 'kmd-docs-pro' ),
		);
	}
}
