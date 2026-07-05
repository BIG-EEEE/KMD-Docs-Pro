/**
 * Small, typed DOM query helpers shared by every reader module.
 */

/**
 * Reader-bundle globals localized by `Core\Providers\FrontendProvider` via
 * `wp_localize_script()` — `i18n` (M10) carries every user-facing string a
 * frontend TS module needs, since a `.ts` file has no PHP `__()` pipeline of
 * its own. {@see t()} is the read side; each key's English default lives at
 * its call site as the fallback, so a site with no matching translation (or
 * a build predating this localization) still renders correct English.
 */
export interface KmdDocsProGlobals {
	restUrl: string;
	nonce: string;
	i18n?: Record<string, string>;
}

declare global {
	interface Window {
		kmdDocsPro?: KmdDocsProGlobals;
	}
}

/**
 * Look up a localized string by key, falling back to the given English
 * default when no translation payload is present for it.
 */
export function t( key: string, fallback: string ): string {
	return window.kmdDocsPro?.i18n?.[ key ] ?? fallback;
}

/**
 * Admin-bundle counterpart of {@see t()}, backed by a separate global
 * (`Core\Providers\AdminProvider`'s own `wp_localize_script()` call) — kept
 * distinct from the reader-bundle payload since the two bundles never load
 * on the same page but have unrelated string sets.
 */
export interface KmdDocsProAdminGlobals {
	i18n?: Record<string, string>;
}

declare global {
	interface Window {
		kmdDocsProAdmin?: KmdDocsProAdminGlobals;
	}
}

export function ta( key: string, fallback: string ): string {
	return window.kmdDocsProAdmin?.i18n?.[ key ] ?? fallback;
}

/**
 * Build a REST request URL from `window.kmdDocsPro.restUrl` that's correct
 * under both permalink structures — a naive `` `${restUrl}/${path}` ``
 * concatenation only works when pretty permalinks give a clean path-based
 * `restUrl` (e.g. `https://example.com/wp-json/kmd-docs-pro/v1`). On a
 * *plain*-permalink site `rest_url()` instead returns a query-string form
 * (`https://example.com/index.php?rest_route=/kmd-docs-pro/v1`), and naive
 * concatenation produces a second, invalid `?` in the URL — WordPress then
 * 404s with `rest_no_route` because the route path and every query param
 * after it get swallowed into the `rest_route` value instead of being parsed
 * separately. Handles both forms by using `URLSearchParams` rather than
 * string-splicing.
 */
export function buildRestUrl( restUrl: string, path: string, params: Record<string, string> ): string {
	const url = new URL( restUrl );

	if ( url.searchParams.has( 'rest_route' ) ) {
		const route = url.searchParams.get( 'rest_route' ) ?? '';
		url.searchParams.set( 'rest_route', route.replace( /\/$/, '' ) + path );
	} else {
		url.pathname = url.pathname.replace( /\/$/, '' ) + path;
	}

	Object.entries( params ).forEach( ( [ key, value ] ) => url.searchParams.set( key, value ) );

	return url.toString();
}

export function qs<T extends Element = HTMLElement>( selector: string, root: ParentNode = document ): T | null {
	return root.querySelector<T>( selector );
}

export function qsa<T extends Element = HTMLElement>( selector: string, root: ParentNode = document ): T[] {
	return Array.from( root.querySelectorAll<T>( selector ) );
}

export function prefersReducedMotion(): boolean {
	return window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
}

/**
 * Keep Tab/Shift+Tab focus cycling within a container while it's the active
 * modal/drawer — shared by every module that needs a focus trap (the mobile
 * sidebar drawer, the search modal) so there is exactly one implementation.
 */
export function trapFocus( event: KeyboardEvent, container: HTMLElement ): void {
	const focusable = qsa<HTMLElement>( 'a[href], button:not([disabled]), input:not([disabled])', container ).filter(
		( el ) => el.offsetParent !== null
	);

	if ( 0 === focusable.length ) {
		return;
	}

	const first = focusable[ 0 ];
	const last = focusable[ focusable.length - 1 ];

	if ( undefined === first || undefined === last ) {
		return;
	}

	if ( event.shiftKey && document.activeElement === first ) {
		event.preventDefault();
		last.focus();
	} else if ( ! event.shiftKey && document.activeElement === last ) {
		event.preventDefault();
		first.focus();
	}
}
