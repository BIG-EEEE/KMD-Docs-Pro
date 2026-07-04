<?php
/**
 * Search modal (COMPONENT_LIBRARY.md #4, ROADMAP.md M4): UI shell + keyboard
 * shortcut (Ctrl/Cmd+K), wired to the real `/search` REST endpoint by
 * `assets/ts/frontend/search.ts` — debounced, abortable, and rendering
 * grouped, highlighted results client-side (the result markup is built in
 * JS since it's populated per-keystroke from a REST response, not at page
 * render time). A "recent searches" list persisted to `localStorage` is
 * shown when the input is empty.
 *
 * Follows the WAI-ARIA combobox pattern via `role="dialog"` + an
 * `aria-expanded`/`aria-controls`/`aria-activedescendant` input, wired by
 * `search.ts`.
 *
 * @var int  $debounce_ms     Search settings' configured debounce (ms).
 * @var bool $history_enabled Whether recent-search history is enabled.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

use KMD\DocsPro\Support\Icon;
?>
<div class="kmd-search-modal" data-kmd-component="search-modal" data-kmd-search-debounce="<?php echo esc_attr( (string) $debounce_ms ); ?>" data-kmd-search-history="<?php echo esc_attr( $history_enabled ? 'true' : 'false' ); ?>" hidden>
	<div class="kmd-search-modal__backdrop" data-kmd-search-close></div>
	<div class="kmd-search-modal__panel" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Search documentation', 'kmd-docs-pro' ); ?>">
		<div class="kmd-search-modal__field">
			<?php echo Icon::render( 'search', array( 'size' => 18 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static. ?>
			<input
				type="text"
				class="kmd-search-modal__input"
				id="kmd-search-input"
				role="combobox"
				aria-expanded="false"
				aria-controls="kmd-search-results"
				aria-autocomplete="list"
				autocomplete="off"
				spellcheck="false"
				placeholder="<?php esc_attr_e( 'Search documentation…', 'kmd-docs-pro' ); ?>"
			/>
			<span class="kmd-search-modal__spinner" data-kmd-search-loading hidden aria-hidden="true"></span>
			<span class="kmd-visually-hidden" data-kmd-search-status role="status" aria-live="polite" aria-atomic="true"></span>
			<button type="button" class="kmd-search-modal__clear-recent" data-kmd-search-clear-recent hidden>
				<?php esc_html_e( 'Clear', 'kmd-docs-pro' ); ?>
			</button>
			<button type="button" class="kmd-search-modal__close" data-kmd-search-close aria-label="<?php esc_attr_e( 'Close search', 'kmd-docs-pro' ); ?>">
				<kbd>Esc</kbd>
			</button>
		</div>
		<div class="kmd-search-modal__body" id="kmd-search-results" role="listbox" aria-label="<?php esc_attr_e( 'Search results', 'kmd-docs-pro' ); ?>">
			<div class="kmd-search-modal__recent" data-kmd-search-recent role="group" aria-label="<?php esc_attr_e( 'Recent searches', 'kmd-docs-pro' ); ?>">
				<!-- Populated client-side from localStorage, or with live results once a query is typed. -->
			</div>
			<div class="kmd-search-modal__empty" data-kmd-search-empty>
				<?php echo Icon::render( 'search', array( 'size' => 32 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static. ?>
				<p class="kmd-search-modal__empty-title"><?php esc_html_e( 'Search documentation', 'kmd-docs-pro' ); ?></p>
				<p class="kmd-search-modal__empty-body"><?php esc_html_e( 'Start typing to search, or press ↑/↓ to browse recent searches.', 'kmd-docs-pro' ); ?></p>
			</div>
		</div>
		<div class="kmd-search-modal__footer">
			<span class="kmd-search-modal__hint"><kbd>&#8593;</kbd><kbd>&#8595;</kbd> <?php esc_html_e( 'to navigate', 'kmd-docs-pro' ); ?></span>
			<span class="kmd-search-modal__hint"><kbd>&#9166;</kbd> <?php esc_html_e( 'to select', 'kmd-docs-pro' ); ?></span>
			<span class="kmd-search-modal__hint"><kbd>Esc</kbd> <?php esc_html_e( 'to close', 'kmd-docs-pro' ); ?></span>
		</div>
	</div>
</div>
