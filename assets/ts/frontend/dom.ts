/**
 * Small, typed DOM query helpers shared by every reader module.
 */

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
