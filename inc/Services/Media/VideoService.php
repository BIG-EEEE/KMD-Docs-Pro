<?php
/**
 * Video service.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services\Media;

/**
 * Video-embed concerns (ROADMAP.md M7 "Video System"): provider detection
 * (moved here from `Services\ShortcodeService`, which now delegates to it —
 * the exact same logic, just no longer duplicated once a second caller
 * needed it), and chapter-marker parsing.
 *
 * Chapters are scoped to self-hosted `file` videos only: seeking a
 * `<video>` element to a timestamp is a one-line native browser API
 * (`video.currentTime = n`); seeking a YouTube/Vimeo `<iframe>` requires
 * each provider's own JS SDK (`postMessage` protocol), which would mean
 * loading and depending on a third-party embed API just for chapter
 * markers — out of scope for what the brief calls a "foundation."
 * Transcript support is a plain content slot (an already-authored HTML
 * string shown in a collapsed `<details>`), not a synchronized/auto-scroll
 * transcript — see KNOWN_LIMITATIONS.md for the full scope statement.
 */
final class VideoService {

	/**
	 * Best-effort provider detection for the video facade's embed/thumbnail
	 * strategy.
	 */
	public function detect_provider( string $url ): string {
		$host = (string) wp_parse_url( $url, PHP_URL_HOST );

		if ( str_contains( $host, 'youtube' ) || str_contains( $host, 'youtu.be' ) ) {
			return 'youtube';
		}

		if ( str_contains( $host, 'vimeo' ) ) {
			return 'vimeo';
		}

		return 'file';
	}

	/**
	 * Parse a `"0:00 Intro|1:30 Setup|4:00 Demo"`-style chapters string into
	 * a list of `{seconds, label}` entries, sorted by time. Malformed
	 * segments are silently dropped — chapters are a cosmetic navigation
	 * aid, never a security-sensitive value.
	 *
	 * @return list<array{seconds: int, label: string}>
	 */
	public function parse_chapters( string $raw ): array {
		if ( '' === trim( $raw ) ) {
			return array();
		}

		$chapters = array();

		foreach ( explode( '|', $raw ) as $segment ) {
			$segment = trim( $segment );

			if ( ! preg_match( '/^(\d{1,2}:)?(\d{1,2}):(\d{2})\s+(.+)$/', $segment, $match ) ) {
				continue;
			}

			$hours   = '' !== $match[1] ? (int) rtrim( $match[1], ':' ) : 0;
			$minutes = (int) $match[2];
			$seconds = (int) $match[3];
			$label   = trim( $match[4] );

			if ( '' === $label ) {
				continue;
			}

			$chapters[] = array(
				'seconds' => ( $hours * 3600 ) + ( $minutes * 60 ) + $seconds,
				'label'   => $label,
			);
		}

		usort( $chapters, static fn ( array $a, array $b ): int => $a['seconds'] <=> $b['seconds'] );

		return $chapters;
	}

	/**
	 * Format a chapter's seconds as `h:mm:ss`/`m:ss` for display.
	 */
	public function format_timestamp( int $seconds ): string {
		$hours   = intdiv( $seconds, 3600 );
		$minutes = intdiv( $seconds % 3600, 60 );
		$secs    = $seconds % 60;

		return $hours > 0
			? sprintf( '%d:%02d:%02d', $hours, $minutes, $secs )
			: sprintf( '%d:%02d', $minutes, $secs );
	}
}
