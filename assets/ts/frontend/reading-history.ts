/**
 * Reading History / Continue Reading (ROADMAP.md M8 "Reading Experience"):
 * a `localStorage` list of recently-viewed documents (the same
 * client-side-for-anonymous-visitors pattern `search.ts`'s recent-searches
 * feature already established), a reading-completion indicator (an
 * `IntersectionObserver` on the end of the article), and a "Continue
 * reading" prompt rendered into an optional `[data-kmd-component="continue-reading"]`
 * slot (present on the documentation archive page).
 */

import { qs } from './dom';

interface HistoryEntry {
	id: number;
	title: string;
	url: string;
	viewedAt: number;
	completed: boolean;
}

const STORAGE_KEY = 'kmd-docs-pro-reading-history';
const MAX_ENTRIES = 8;

function readHistory(): HistoryEntry[] {
	try {
		const raw = localStorage.getItem( STORAGE_KEY );
		const parsed: unknown = null !== raw ? JSON.parse( raw ) : [];

		return Array.isArray( parsed ) ? parsed.filter( isHistoryEntry ) : [];
	} catch {
		return [];
	}
}

function writeHistory( entries: HistoryEntry[] ): void {
	try {
		localStorage.setItem( STORAGE_KEY, JSON.stringify( entries.slice( 0, MAX_ENTRIES ) ) );
	} catch {
		// Storage unavailable (private browsing, quota) — history simply won't persist.
	}
}

function isHistoryEntry( value: unknown ): value is HistoryEntry {
	if ( null === value || 'object' !== typeof value ) {
		return false;
	}

	const candidate = value as Record<string, unknown>;

	return 'number' === typeof candidate.id && 'string' === typeof candidate.title && 'string' === typeof candidate.url;
}

/**
 * Record the current document as viewed, moving it to the front of the
 * list (deduplicated by ID) and returning its entry.
 */
function recordView( id: number, title: string, url: string ): HistoryEntry {
	const existing = readHistory().filter( ( entry ) => entry.id !== id );
	const entry: HistoryEntry = { id, title, url, viewedAt: Date.now(), completed: false };

	writeHistory( [ entry, ...existing ] );

	return entry;
}

function markCompleted( id: number ): void {
	const history = readHistory();
	const index = history.findIndex( ( entry ) => entry.id === id );

	if ( -1 === index ) {
		return;
	}

	const target = history[ index ];

	if ( undefined === target || target.completed ) {
		return;
	}

	target.completed = true;
	writeHistory( history );

	qs<HTMLElement>( '[data-kmd-reading-complete]' )?.removeAttribute( 'hidden' );
}

function trackCompletion( id: number ): void {
	const article = qs<HTMLElement>( '.kmd-prose' );

	if ( null === article || 'undefined' === typeof IntersectionObserver ) {
		return;
	}

	const observer = new IntersectionObserver(
		( entries ) => {
			entries.forEach( ( entry ) => {
				if ( entry.isIntersecting ) {
					markCompleted( id );
					observer.disconnect();
				}
			} );
		},
		{ threshold: 0.1 }
	);

	observer.observe( article );
}

function renderContinueReading( currentId: number ): void {
	const container = qs<HTMLElement>( '[data-kmd-component="continue-reading"]' );

	if ( null === container ) {
		return;
	}

	const [ mostRecent ] = readHistory().filter( ( entry ) => entry.id !== currentId );

	if ( undefined === mostRecent ) {
		container.setAttribute( 'hidden', '' );
		return;
	}

	const link = qs<HTMLAnchorElement>( '[data-kmd-continue-reading-link]', container );
	const title = qs<HTMLElement>( '[data-kmd-continue-reading-title]', container );

	if ( null === link || null === title ) {
		return;
	}

	link.href = mostRecent.url;
	title.textContent = mostRecent.title;
	container.removeAttribute( 'hidden' );
}

export function initReadingHistory(): void {
	const documentRoot = qs<HTMLElement>( '[data-kmd-component="doc"]' );
	const docId = Number.parseInt( documentRoot?.dataset.kmdDocId ?? '', 10 );

	if ( Number.isFinite( docId ) && docId > 0 ) {
		recordView( docId, document.title, window.location.href );
		trackCompletion( docId );
		renderContinueReading( docId );
		return;
	}

	// Not a single document view (e.g. the archive/homepage) — still offer "Continue reading" there.
	renderContinueReading( 0 );
}
