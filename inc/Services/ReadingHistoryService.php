<?php
/**
 * Reading-history service.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services;

/**
 * The server-side half of Reading History / Continue Reading (ROADMAP.md M8
 * "Reading Experience"): a settings gate only. The actual history — which
 * documents a visitor recently viewed, and how far they read — is tracked
 * entirely client-side (`assets/ts/frontend/reading-history.ts`, a
 * `localStorage` list keyed per browser), the same "client-side for
 * anonymous visitors" pattern the M4 recent-searches feature already
 * established (`assets/ts/frontend/search.ts`). There is no per-visitor
 * server-side storage to build here — WordPress has no concept of an
 * anonymous visitor's identity to key it against, and requiring a login
 * would exclude most documentation readers.
 */
final class ReadingHistoryService {

	private SettingsService $settings;

	public function __construct( SettingsService $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Whether "recently viewed" tracking is enabled.
	 */
	public function is_enabled(): bool {
		return (bool) $this->settings->get( 'reading_history_enabled', true );
	}

	/**
	 * Whether the "Continue reading" prompt is enabled.
	 */
	public function continue_reading_enabled(): bool {
		return (bool) $this->settings->get( 'continue_reading_enabled', true );
	}
}
