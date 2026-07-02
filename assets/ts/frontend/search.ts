/**
 * Search modal shell (COMPONENT_LIBRARY.md #3): Ctrl/Cmd+K + trigger
 * buttons open it, a "recent searches" list is persisted to `localStorage`.
 * No search engine is wired yet (ROADMAP.md M4) — submitting a query only
 * records it as a "recent search"; there are no results to show yet.
 */

import { qs, qsa } from './dom';

const STORAGE_KEY = 'kmd-docs-pro-recent-searches';
const MAX_RECENT = 5;

function readRecent(): string[] {
	try {
		const raw = localStorage.getItem( STORAGE_KEY );
		const parsed: unknown = null !== raw ? JSON.parse( raw ) : [];

		return Array.isArray( parsed ) ? parsed.filter( ( item ): item is string => 'string' === typeof item ) : [];
	} catch {
		return [];
	}
}

function writeRecent( terms: string[] ): void {
	try {
		localStorage.setItem( STORAGE_KEY, JSON.stringify( terms.slice( 0, MAX_RECENT ) ) );
	} catch {
		// Storage unavailable (private browsing, quota) — recent searches simply won't persist.
	}
}

export function initSearch(): void {
	const modal = qs<HTMLElement>( '[data-kmd-component="search-modal"]' );
	const input = qs<HTMLInputElement>( '#kmd-search-input' );
	const recentContainer = qs<HTMLElement>( '[data-kmd-search-recent]' );
	const emptyState = qs<HTMLElement>( '[data-kmd-search-empty]' );
	const openTriggers = qsa<HTMLElement>( '[data-kmd-search-open]' );
	const closeTriggers = qsa<HTMLElement>( '[data-kmd-search-close]' );

	if ( null === modal || null === input ) {
		return;
	}

	let lastFocused: HTMLElement | null = null;

	const renderRecent = (): void => {
		if ( null === recentContainer ) {
			return;
		}

		const terms = readRecent();

		recentContainer.innerHTML = '';

		if ( 0 === terms.length ) {
			emptyState?.removeAttribute( 'hidden' );
			return;
		}

		emptyState?.setAttribute( 'hidden', '' );

		const label = document.createElement( 'p' );
		label.className = 'kmd-toc__title';
		label.textContent = 'Recent searches';
		recentContainer.appendChild( label );

		terms.forEach( ( term ) => {
			const button = document.createElement( 'button' );
			button.type = 'button';
			button.className = 'kmd-search-result';
			button.setAttribute( 'role', 'option' );
			button.textContent = term;
			button.addEventListener( 'click', () => {
				input.value = term;
				input.focus();
			} );
			recentContainer.appendChild( button );
		} );
	};

	const open = (): void => {
		lastFocused = document.activeElement instanceof HTMLElement ? document.activeElement : null;
		modal.removeAttribute( 'hidden' );
		renderRecent();
		input.value = '';
		input.focus();
	};

	const close = (): void => {
		modal.setAttribute( 'hidden', '' );
		lastFocused?.focus();
	};

	openTriggers.forEach( ( trigger ) => trigger.addEventListener( 'click', open ) );
	closeTriggers.forEach( ( trigger ) => trigger.addEventListener( 'click', close ) );

	document.addEventListener( 'keydown', ( event: KeyboardEvent ) => {
		const isOpen = ! modal.hasAttribute( 'hidden' );

		if ( ( event.metaKey || event.ctrlKey ) && 'k' === event.key.toLowerCase() ) {
			event.preventDefault();

			if ( isOpen ) {
				close();
			} else {
				open();
			}

			return;
		}

		if ( isOpen && 'Escape' === event.key ) {
			close();
		}
	} );

	input.addEventListener( 'keydown', ( event: KeyboardEvent ) => {
		if ( 'Enter' !== event.key ) {
			return;
		}

		const term = input.value.trim();

		if ( '' === term ) {
			return;
		}

		const terms = [ term, ...readRecent().filter( ( existing ) => existing !== term ) ];
		writeRecent( terms );
		renderRecent();
	} );
}
