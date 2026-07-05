/**
 * Sidebar navigation: collapsible sections + the mobile drawer.
 *
 * One markup tree serves both the desktop column and the mobile drawer
 * (see templates/partials/sidebar.php); this module only toggles classes,
 * `aria-expanded`, and `hidden`, plus a focus trap while the drawer is open.
 */

import { qs, qsa, trapFocus } from './dom';

const OPEN_CLASS = 'kmd-sidebar-is-open';

export function initSidebar(): void {
	const shell = qs<HTMLDivElement>( '.kmd-shell' );
	const sidebar = qs<HTMLElement>( '.kmd-sidebar' );
	const toggle = qs<HTMLButtonElement>( '[data-kmd-sidebar-toggle]' );
	const closeButton = qs<HTMLButtonElement>( '[data-kmd-sidebar-close]' );
	const overlay = qs<HTMLElement>( '[data-kmd-sidebar-overlay]' );

	if ( null === shell || null === sidebar || null === toggle ) {
		return;
	}

	const open = (): void => {
		shell.classList.add( OPEN_CLASS );
		toggle.setAttribute( 'aria-expanded', 'true' );
		overlay?.removeAttribute( 'hidden' );
		const firstLink = qs<HTMLElement>( '.kmd-sidebar__link, .kmd-sidebar__close', sidebar );
		firstLink?.focus();
	};

	const close = (): void => {
		shell.classList.remove( OPEN_CLASS );
		toggle.setAttribute( 'aria-expanded', 'false' );
		overlay?.setAttribute( 'hidden', '' );
		toggle.focus();
	};

	toggle.addEventListener( 'click', () => {
		if ( shell.classList.contains( OPEN_CLASS ) ) {
			close();
		} else {
			open();
		}
	} );

	closeButton?.addEventListener( 'click', close );
	overlay?.addEventListener( 'click', close );

	document.addEventListener( 'keydown', ( event: KeyboardEvent ) => {
		if ( 'Escape' === event.key && shell.classList.contains( OPEN_CLASS ) ) {
			close();
			return;
		}

		if ( 'Tab' === event.key && shell.classList.contains( OPEN_CLASS ) ) {
			trapFocus( event, sidebar );
		}
	} );

	initCollapsibleGroups( sidebar );
}

const CHILDREN_OPEN_CLASS = 'kmd-sidebar__children--open';

/**
 * Wire each parent item's toggle button to expand/collapse its children.
 *
 * Visibility is driven by `CHILDREN_OPEN_CLASS` (a CSS grid-template-rows
 * transition, see `_sidebar.scss`) rather than the `hidden` attribute, so
 * every nesting level animates independently. `hidden` is only the
 * server-rendered no-JS fallback — stripped once here on init so it never
 * fights the CSS-driven state afterward.
 *
 * A collapsed group is still visually present at 0 height during its
 * closing transition (`grid-template-rows`, not `display: none`), so its
 * links stay focusable/AT-reachable unless something else excludes them —
 * `inert` does exactly that (removes the subtree from the tab order and
 * accessibility tree) without touching layout, so it composes cleanly with
 * the animation, unlike `hidden`/`display: none` which would skip the
 * transition entirely.
 */
function initCollapsibleGroups( sidebar: HTMLElement ): void {
	qsa<HTMLElement>( '.kmd-sidebar__children', sidebar ).forEach( ( children ) => {
		const wasExpanded = ! children.hasAttribute( 'hidden' );

		children.removeAttribute( 'hidden' );
		children.classList.toggle( CHILDREN_OPEN_CLASS, wasExpanded );
		children.toggleAttribute( 'inert', ! wasExpanded );
	} );

	qsa<HTMLButtonElement>( '.kmd-sidebar__toggle', sidebar ).forEach( ( button ) => {
		button.addEventListener( 'click', () => {
			const controlsId = button.getAttribute( 'aria-controls' );

			if ( null === controlsId ) {
				return;
			}

			const group = document.getElementById( controlsId );

			if ( null === group ) {
				return;
			}

			const expanded = 'true' === button.getAttribute( 'aria-expanded' );

			button.setAttribute( 'aria-expanded', expanded ? 'false' : 'true' );
			group.classList.toggle( CHILDREN_OPEN_CLASS, ! expanded );
			group.toggleAttribute( 'inert', expanded );
		} );
	} );
}
