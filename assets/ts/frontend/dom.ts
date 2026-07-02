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
