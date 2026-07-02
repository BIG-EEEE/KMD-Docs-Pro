<?php
/**
 * Search modal foundation (COMPONENT_LIBRARY.md #3): UI shell + keyboard
 * shortcut (Ctrl/Cmd+K) + a "recent searches" foundation persisted to
 * `localStorage` by `assets/ts/frontend/search.ts`. No search engine is
 * wired yet (ROADMAP.md M4); the empty/pending state below is a real,
 * designed state, not a placeholder.
 *
 * Follows the WAI-ARIA combobox pattern via `role="dialog"` + an
 * `aria-expanded`/`aria-controls`/`aria-activedescendant` input, wired by
 * `search.ts`.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);
?>
<div class="kmd-search-modal" data-kmd-component="search-modal" hidden>
	<div class="kmd-search-modal__backdrop" data-kmd-search-close></div>
	<div class="kmd-search-modal__panel" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Search documentation', 'kmd-docs-pro' ); ?>">
		<div class="kmd-search-modal__field">
			<svg width="18" height="18" aria-hidden="true"><use href="#kmd-icon-search"></use></svg>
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
			<button type="button" class="kmd-search-modal__close" data-kmd-search-close aria-label="<?php esc_attr_e( 'Close search', 'kmd-docs-pro' ); ?>">
				<kbd>Esc</kbd>
			</button>
		</div>
		<div class="kmd-search-modal__body" id="kmd-search-results" role="listbox" aria-label="<?php esc_attr_e( 'Search results', 'kmd-docs-pro' ); ?>">
			<div class="kmd-search-modal__recent" data-kmd-search-recent>
				<!-- Populated client-side from localStorage; empty when there is no history. -->
			</div>
			<div class="kmd-search-modal__empty" data-kmd-search-empty>
				<svg width="32" height="32" aria-hidden="true"><use href="#kmd-icon-search"></use></svg>
				<p class="kmd-search-modal__empty-title"><?php esc_html_e( 'Full-text search is coming soon', 'kmd-docs-pro' ); ?></p>
				<p class="kmd-search-modal__empty-body"><?php esc_html_e( 'This search box is ready to go — the search index just isn’t wired up yet.', 'kmd-docs-pro' ); ?></p>
			</div>
		</div>
		<div class="kmd-search-modal__footer">
			<span class="kmd-search-modal__hint"><kbd>&#8593;</kbd><kbd>&#8595;</kbd> <?php esc_html_e( 'to navigate', 'kmd-docs-pro' ); ?></span>
			<span class="kmd-search-modal__hint"><kbd>&#9166;</kbd> <?php esc_html_e( 'to select', 'kmd-docs-pro' ); ?></span>
			<span class="kmd-search-modal__hint"><kbd>Esc</kbd> <?php esc_html_e( 'to close', 'kmd-docs-pro' ); ?></span>
		</div>
	</div>
</div>
