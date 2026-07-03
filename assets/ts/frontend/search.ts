/**
 * Search modal (COMPONENT_LIBRARY.md #4, ROADMAP.md M4): Ctrl/Cmd+K opens a
 * focus-trapped overlay wired to the real `/search` REST endpoint —
 * debounced, abortable, keyboard-navigable (arrows/enter/escape) via the
 * WAI-ARIA combobox `aria-activedescendant` pattern, with grouped,
 * highlighted results plus a `localStorage` "recent searches" list for
 * anonymous visitors (the server keeps its own recent-search history per
 * logged-in user — see `Services\SearchService::recent_searches()` — this is
 * the client-side complement for everyone else).
 */

import { qs, qsa, t, trapFocus } from './dom';

interface SearchHit {
	id: number;
	title: string;
	url: string;
	snippet: string;
	score: number;
	breadcrumb: string[];
	category: string;
	reading_time: number;
	date_modified: string;
	version_group: string;
	difficulty: string;
}

interface SearchResponse {
	query: string;
	total: number;
	results: SearchHit[];
}

const STORAGE_KEY = 'kmd-docs-pro-recent-searches';
const MAX_RECENT = 5;
const DEFAULT_DEBOUNCE_MS = 250;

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

function formatDate( iso: string ): string {
	if ( '' === iso ) {
		return '';
	}

	const date = new Date( iso );

	return Number.isNaN( date.getTime() ) ? '' : date.toLocaleDateString( undefined, { month: 'short', day: 'numeric', year: 'numeric' } );
}

export function initSearch(): void {
	const modal = qs<HTMLElement>( '[data-kmd-component="search-modal"]' );
	const input = qs<HTMLInputElement>( '#kmd-search-input' );
	const resultsContainer = qs<HTMLElement>( '#kmd-search-results' );
	const recentContainer = qs<HTMLElement>( '[data-kmd-search-recent]' );
	const emptyState = qs<HTMLElement>( '[data-kmd-search-empty]' );
	const emptyTitle = qs<HTMLElement>( '.kmd-search-modal__empty-title', emptyState ?? undefined );
	const emptyBody = qs<HTMLElement>( '.kmd-search-modal__empty-body', emptyState ?? undefined );
	const loadingState = qs<HTMLElement>( '[data-kmd-search-loading]' );
	const statusRegion = qs<HTMLElement>( '[data-kmd-search-status]' );
	const openTriggers = qsa<HTMLElement>( '[data-kmd-search-open]' );
	const closeTriggers = qsa<HTMLElement>( '[data-kmd-search-close]' );
	const clearRecentTrigger = qs<HTMLElement>( '[data-kmd-search-clear-recent]' );

	if ( null === modal || null === input || null === resultsContainer ) {
		return;
	}

	const restUrl = window.kmdDocsPro?.restUrl ?? '';
	const nonce = window.kmdDocsPro?.nonce ?? '';
	const parsedDebounce = Number.parseInt( modal.dataset.kmdSearchDebounce ?? '', 10 );
	const debounceMs = Number.isFinite( parsedDebounce ) && parsedDebounce > 0 ? parsedDebounce : DEFAULT_DEBOUNCE_MS;
	const historyEnabled = 'false' !== modal.dataset.kmdSearchHistory;

	let lastFocused: HTMLElement | null = null;
	let debounceTimer: number | undefined;
	let activeController: AbortController | null = null;
	let currentOptions: HTMLElement[] = [];
	let activeIndex = -1;

	const announce = ( message: string ): void => {
		if ( null !== statusRegion ) {
			statusRegion.textContent = message;
		}
	};

	const setLoading = ( loading: boolean ): void => {
		loadingState?.toggleAttribute( 'hidden', ! loading );

		if ( loading ) {
			announce( t( 'searching', 'Searching…' ) );
		}
	};

	const setEmpty = ( visible: boolean, title?: string, body?: string ): void => {
		if ( null === emptyState ) {
			return;
		}

		emptyState.toggleAttribute( 'hidden', ! visible );

		if ( visible && undefined !== title && null !== emptyTitle ) {
			emptyTitle.textContent = title;
		}

		if ( visible && undefined !== body && null !== emptyBody ) {
			emptyBody.textContent = body;
		}
	};

	const refreshOptions = (): void => {
		currentOptions = qsa<HTMLElement>( '[role="option"]', resultsContainer );
		activeIndex = -1;
		updateActiveDescendant();
	};

	const updateActiveDescendant = (): void => {
		currentOptions.forEach( ( option, index ) => {
			option.classList.toggle( 'is-active', index === activeIndex );
		} );

		const active = activeIndex >= 0 ? currentOptions[ activeIndex ] : undefined;

		if ( undefined !== active ) {
			if ( '' === active.id ) {
				active.id = `kmd-search-option-${ activeIndex }`;
			}

			input.setAttribute( 'aria-activedescendant', active.id );
			active.scrollIntoView( { block: 'nearest' } );
		} else {
			input.removeAttribute( 'aria-activedescendant' );
		}
	};

	const moveActive = ( delta: number ): void => {
		if ( 0 === currentOptions.length ) {
			return;
		}

		const next = activeIndex + delta;
		activeIndex = ( ( next % currentOptions.length ) + currentOptions.length ) % currentOptions.length;
		updateActiveDescendant();
	};

	const selectActive = (): void => {
		const option = currentOptions[ activeIndex >= 0 ? activeIndex : 0 ];
		option?.click();
	};

	const clearResultGroups = (): void => {
		qsa<HTMLElement>( '[data-kmd-search-result-group]', resultsContainer ).forEach( ( group ) => group.remove() );
	};

	const renderRecent = (): void => {
		if ( null === recentContainer ) {
			return;
		}

		const terms = historyEnabled ? readRecent() : [];

		recentContainer.innerHTML = '';
		clearRecentTrigger?.toggleAttribute( 'hidden', 0 === terms.length );

		if ( 0 === terms.length ) {
			setEmpty(
				true,
				t( 'searchDocumentation', 'Search documentation' ),
				t( 'searchEmptyHint', 'Start typing to search, or press ↑/↓ to browse recent searches.' )
			);
			refreshOptions();
			return;
		}

		setEmpty( false );

		// The container itself already carries `role="group"`/`aria-label="Recent searches"`
		// (templates/partials/search-modal.php) — this visible label is redundant for
		// assistive tech, so it's hidden from the accessibility tree rather than
		// exposed as a second, un-owned text node inside the `listbox`.
		const label = document.createElement( 'p' );
		label.className = 'kmd-search-modal__group-label';
		label.setAttribute( 'aria-hidden', 'true' );
		label.textContent = t( 'recentSearches', 'Recent searches' );
		recentContainer.appendChild( label );

		terms.forEach( ( term ) => {
			const button = document.createElement( 'button' );
			button.type = 'button';
			button.className = 'kmd-search-result';
			button.setAttribute( 'role', 'option' );

			const icon = document.createElementNS( 'http://www.w3.org/2000/svg', 'svg' );
			icon.setAttribute( 'width', '16' );
			icon.setAttribute( 'height', '16' );
			icon.setAttribute( 'aria-hidden', 'true' );
			const use = document.createElementNS( 'http://www.w3.org/2000/svg', 'use' );
			use.setAttribute( 'href', '#kmd-icon-clock' );
			icon.appendChild( use );
			button.appendChild( icon );

			const termLabel = document.createElement( 'span' );
			termLabel.textContent = term;
			button.appendChild( termLabel );

			button.addEventListener( 'click', () => {
				input.value = term;
				performSearch( term );
			} );

			recentContainer.appendChild( button );
		} );

		refreshOptions();
	};

	const renderResults = ( hits: SearchHit[] ): void => {
		clearResultGroups();

		if ( null !== recentContainer ) {
			recentContainer.innerHTML = '';
		}

		clearRecentTrigger?.setAttribute( 'hidden', '' );

		if ( 0 === hits.length ) {
			setEmpty( true, t( 'noResultsFound', 'No results found' ), t( 'noResultsHint', 'Try a different search term, or check your spelling.' ) );
			announce( t( 'noResultsFound', 'No results found' ) );
			refreshOptions();
			return;
		}

		setEmpty( false );

		const groups = new Map<string, SearchHit[]>();
		const fallbackCategory = t( 'documentationCategory', 'Documentation' );

		hits.forEach( ( hit ) => {
			const key = '' !== hit.category ? hit.category : fallbackCategory;
			const group = groups.get( key ) ?? [];
			group.push( hit );
			groups.set( key, group );
		} );

		groups.forEach( ( groupHits, category ) => {
			const groupEl = document.createElement( 'div' );
			groupEl.setAttribute( 'data-kmd-search-result-group', '' );
			// `role="group"` (rather than a bare `<div>`) is a listbox-owned element
			// the ARIA APG explicitly allows nesting inside `role="listbox"`, unlike
			// a plain, un-owned wrapper — the visible label below is redundant once
			// the group itself has this accessible name, so it's hidden from AT.
			groupEl.setAttribute( 'role', 'group' );
			groupEl.setAttribute( 'aria-label', category );

			const label = document.createElement( 'p' );
			label.className = 'kmd-search-modal__group-label';
			label.setAttribute( 'aria-hidden', 'true' );
			label.textContent = category;
			groupEl.appendChild( label );

			groupHits.forEach( ( hit ) => groupEl.appendChild( buildResultLink( hit ) ) );
			resultsContainer.appendChild( groupEl );
		} );

		announce(
			1 === hits.length
				? t( 'resultsFoundOne', '1 result found' )
				: t( 'resultsFoundMany', '%d results found' ).replace( '%d', String( hits.length ) )
		);

		refreshOptions();
	};

	const buildResultLink = ( hit: SearchHit ): HTMLAnchorElement => {
		const link = document.createElement( 'a' );
		link.href = hit.url;
		link.className = 'kmd-search-result kmd-search-result--doc';
		link.setAttribute( 'role', 'option' );

		const icon = document.createElementNS( 'http://www.w3.org/2000/svg', 'svg' );
		icon.setAttribute( 'width', '16' );
		icon.setAttribute( 'height', '16' );
		icon.setAttribute( 'aria-hidden', 'true' );
		const use = document.createElementNS( 'http://www.w3.org/2000/svg', 'use' );
		use.setAttribute( 'href', '#kmd-icon-file-text' );
		icon.appendChild( use );
		link.appendChild( icon );

		const content = document.createElement( 'span' );
		content.className = 'kmd-search-result__content';

		const titleRow = document.createElement( 'span' );
		titleRow.className = 'kmd-search-result__title-row';

		const titleEl = document.createElement( 'span' );
		titleEl.className = 'kmd-search-result__title';
		titleEl.textContent = hit.title;
		titleRow.appendChild( titleEl );

		if ( '' !== hit.difficulty ) {
			const difficultyEl = document.createElement( 'span' );
			difficultyEl.className = `kmd-badge kmd-badge--${ hit.difficulty } kmd-search-result__badge`;
			difficultyEl.textContent = hit.difficulty;
			titleRow.appendChild( difficultyEl );
		}

		if ( '' !== hit.version_group ) {
			const versionEl = document.createElement( 'span' );
			versionEl.className = 'kmd-badge kmd-search-result__badge';
			versionEl.textContent = hit.version_group;
			titleRow.appendChild( versionEl );
		}

		content.appendChild( titleRow );

		if ( hit.breadcrumb.length > 0 ) {
			const crumbEl = document.createElement( 'span' );
			crumbEl.className = 'kmd-search-result__breadcrumb';
			crumbEl.textContent = hit.breadcrumb.join( ' / ' );
			content.appendChild( crumbEl );
		}

		if ( '' !== hit.snippet ) {
			const snippetEl = document.createElement( 'span' );
			snippetEl.className = 'kmd-search-result__snippet';
			// Safe: the server escapes the entire snippet with esc_html() before
			// wrapping matched terms in literal <mark> tags — see SearchService::snippet().
			snippetEl.innerHTML = hit.snippet;
			content.appendChild( snippetEl );
		}

		const metaParts: string[] = [];

		if ( hit.reading_time > 0 ) {
			metaParts.push( `${ hit.reading_time } min read` );
		}

		const modified = formatDate( hit.date_modified );

		if ( '' !== modified ) {
			metaParts.push( `Updated ${ modified }` );
		}

		if ( metaParts.length > 0 ) {
			const meta = document.createElement( 'span' );
			meta.className = 'kmd-search-result__meta';
			meta.textContent = metaParts.join( ' · ' );
			content.appendChild( meta );
		}

		link.appendChild( content );

		return link;
	};

	const performSearch = ( query: string ): void => {
		if ( '' === restUrl ) {
			return;
		}

		activeController?.abort();
		const controller = new AbortController();
		activeController = controller;

		setLoading( true );
		setEmpty( false );

		fetch( `${ restUrl }/search?q=${ encodeURIComponent( query ) }&limit=20`, {
			headers: { 'X-WP-Nonce': nonce },
			signal: controller.signal,
		} )
			.then( ( response ) => {
				if ( ! response.ok ) {
					throw new Error( `Search request failed: ${ response.status }` );
				}

				return response.json() as Promise<SearchResponse>;
			} )
			.then( ( data ) => {
				setLoading( false );
				renderResults( data.results );

				if ( historyEnabled ) {
					const terms = [ query, ...readRecent().filter( ( existing ) => existing !== query ) ];
					writeRecent( terms );
				}
			} )
			.catch( ( error: unknown ) => {
				if ( error instanceof DOMException && 'AbortError' === error.name ) {
					return;
				}

				setLoading( false );
				setEmpty( true, t( 'searchErrorTitle', 'Something went wrong' ), t( 'searchErrorHint', 'Please try your search again.' ) );
				announce( t( 'searchErrorTitle', 'Something went wrong' ) );
			} );
	};

	const handleInput = (): void => {
		const query = input.value.trim();

		window.clearTimeout( debounceTimer );
		activeController?.abort();

		if ( '' === query ) {
			clearResultGroups();
			setLoading( false );
			renderRecent();
			return;
		}

		debounceTimer = window.setTimeout( () => performSearch( query ), debounceMs );
	};

	const open = (): void => {
		lastFocused = document.activeElement instanceof HTMLElement ? document.activeElement : null;
		modal.removeAttribute( 'hidden' );
		input.value = '';
		clearResultGroups();
		renderRecent();
		input.focus();
	};

	const close = (): void => {
		modal.setAttribute( 'hidden', '' );
		activeController?.abort();
		window.clearTimeout( debounceTimer );
		lastFocused?.focus();
	};

	openTriggers.forEach( ( trigger ) => trigger.addEventListener( 'click', open ) );
	closeTriggers.forEach( ( trigger ) => trigger.addEventListener( 'click', close ) );

	clearRecentTrigger?.addEventListener( 'click', () => {
		writeRecent( [] );
		renderRecent();
	} );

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

		if ( ! isOpen ) {
			return;
		}

		if ( 'Escape' === event.key ) {
			close();
			return;
		}

		if ( 'Tab' === event.key ) {
			trapFocus( event, modal );
		}
	} );

	input.addEventListener( 'input', handleInput );

	input.addEventListener( 'keydown', ( event: KeyboardEvent ) => {
		if ( 'ArrowDown' === event.key ) {
			event.preventDefault();
			moveActive( 1 );
		} else if ( 'ArrowUp' === event.key ) {
			event.preventDefault();
			moveActive( -1 );
		} else if ( 'Enter' === event.key ) {
			event.preventDefault();
			selectActive();
		}
	} );
}
