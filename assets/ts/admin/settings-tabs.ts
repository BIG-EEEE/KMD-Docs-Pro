/**
 * Settings page tab switching (Admin\SettingsPage, M6).
 *
 * Every section's fields already render into the DOM in one `<form>` (see
 * SettingsPage's docblock for why); this module only toggles which panel is
 * visible and keeps the URL's `?tab=` query arg and the hidden `active_tab`
 * submit value in sync, so refreshing or bookmarking a tab lands back on it
 * and saving redirects back to the same tab.
 */

import { qs, qsa } from '../frontend/dom';

export function initSettingsTabs(): void {
	const root = qs<HTMLElement>( '[data-kmd-component="settings-tabs"]' );

	if ( null === root ) {
		return;
	}

	const tabs = qsa<HTMLButtonElement>( '[data-kmd-tab]', root );
	const panels = qsa<HTMLElement>( '[data-kmd-panel]', root );
	const activeTabInput = qs<HTMLInputElement>( '[data-kmd-active-tab-input]', root );

	if ( 0 === tabs.length ) {
		return;
	}

	const activate = ( slug: string ): void => {
		tabs.forEach( ( tab ) => {
			const isActive = tab.dataset.kmdTab === slug;
			tab.classList.toggle( 'is-active', isActive );
			tab.setAttribute( 'aria-selected', isActive ? 'true' : 'false' );
		} );

		panels.forEach( ( panel ) => {
			const isActive = panel.dataset.kmdPanel === slug;
			panel.classList.toggle( 'is-active', isActive );
			panel.toggleAttribute( 'hidden', ! isActive );
		} );

		if ( null !== activeTabInput ) {
			activeTabInput.value = slug;
		}

		const url = new URL( window.location.href );
		url.searchParams.set( 'tab', slug );
		window.history.replaceState( {}, '', url.toString() );
	};

	tabs.forEach( ( tab ) => {
		tab.addEventListener( 'click', () => {
			const slug = tab.dataset.kmdTab;

			if ( undefined !== slug ) {
				activate( slug );
			}
		} );
	} );
}
