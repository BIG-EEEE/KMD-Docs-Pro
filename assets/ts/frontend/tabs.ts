/**
 * Progressively enhances `[data-kmd-component="tabs"]` and `[data-kmd-component="codegroup"]`
 * containers (server-rendered as plain stacked sections) into a WAI-ARIA
 * tablist (COMPONENT_LIBRARY.md #8): builds the tab button row, wires
 * `role="tab"`/`role="tabpanel"`, and arrow-key navigation.
 */

import { qsa } from './dom';

export function initTabs(): void {
	qsa<HTMLElement>( '[data-kmd-component="tabs"], [data-kmd-component="codegroup"]' ).forEach( enhanceGroup );
}

function enhanceGroup( container: HTMLElement ): void {
	const isCodeGroup = 'codegroup' === container.dataset.kmdComponent;
	const panelSelector = isCodeGroup ? ':scope > .kmd-code' : ':scope > .kmd-tab';
	const panels = qsa<HTMLElement>( panelSelector, container );

	if ( panels.length < 2 ) {
		return;
	}

	const listClass = isCodeGroup ? 'kmd-codegroup__tablist' : 'kmd-tabs__tablist';
	const tabClass = isCodeGroup ? 'kmd-codegroup__tab' : 'kmd-tabs__tab';

	const tablist = document.createElement( 'div' );
	tablist.className = listClass;
	tablist.setAttribute( 'role', 'tablist' );

	const buttons: HTMLButtonElement[] = [];

	panels.forEach( ( panel, index ) => {
		const title = panel.dataset.kmdTabTitle ?? `Tab ${ index + 1 }`;
		const panelId = panel.id || `${ container.id || 'kmd-group' }-panel-${ index }`;
		const buttonId = `${ panelId }-tab`;

		panel.id = panelId;
		panel.setAttribute( 'role', 'tabpanel' );
		panel.setAttribute( 'aria-labelledby', buttonId );
		panel.setAttribute( 'tabindex', '0' );

		if ( 0 !== index ) {
			panel.setAttribute( 'hidden', '' );
		}

		const button = document.createElement( 'button' );
		button.type = 'button';
		button.id = buttonId;
		button.className = tabClass;
		button.setAttribute( 'role', 'tab' );
		button.setAttribute( 'aria-controls', panelId );
		button.setAttribute( 'aria-selected', 0 === index ? 'true' : 'false' );
		button.tabIndex = 0 === index ? 0 : -1;
		button.textContent = title;

		button.addEventListener( 'click', () => activate( index ) );

		tablist.appendChild( button );
		buttons.push( button );
	} );

	function activate( index: number ): void {
		panels.forEach( ( panel, i ) => {
			panel.toggleAttribute( 'hidden', i !== index );
		} );

		buttons.forEach( ( button, i ) => {
			button.setAttribute( 'aria-selected', i === index ? 'true' : 'false' );
			button.tabIndex = i === index ? 0 : -1;
		} );

		buttons[ index ]?.focus();
	}

	tablist.addEventListener( 'keydown', ( event: KeyboardEvent ) => {
		const current = buttons.findIndex( ( button ) => button === document.activeElement );

		if ( -1 === current ) {
			return;
		}

		if ( 'ArrowRight' === event.key || 'ArrowDown' === event.key ) {
			event.preventDefault();
			activate( ( current + 1 ) % buttons.length );
		} else if ( 'ArrowLeft' === event.key || 'ArrowUp' === event.key ) {
			event.preventDefault();
			activate( ( current - 1 + buttons.length ) % buttons.length );
		} else if ( 'Home' === event.key ) {
			event.preventDefault();
			activate( 0 );
		} else if ( 'End' === event.key ) {
			event.preventDefault();
			activate( buttons.length - 1 );
		}
	} );

	container.insertBefore( tablist, container.firstChild );
}
