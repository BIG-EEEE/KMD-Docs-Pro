/**
 * Theme toggle (COMPONENT_LIBRARY.md #14): light/dark/system, persisted to
 * `localStorage`, announced via `aria-pressed`.
 *
 * The storage key and the `<html>` attribute name are shared with the
 * server-rendered FOUC-prevention script (`Services\ThemeService::bootstrap_script()`)
 * — keep both in sync if either changes.
 */

import { qsa } from './dom';

const STORAGE_KEY = 'kmd-docs-pro-theme';
const HTML_ATTRIBUTE = 'data-kmd-theme';

type ThemeMode = 'light' | 'dark' | 'system';

function isThemeMode( value: string | null | undefined ): value is ThemeMode {
	return 'light' === value || 'dark' === value || 'system' === value;
}

function systemPrefersDark(): boolean {
	return window.matchMedia( '(prefers-color-scheme: dark)' ).matches;
}

function resolvedMode(): ThemeMode {
	const stored = localStorage.getItem( STORAGE_KEY );

	return isThemeMode( stored ) ? stored : 'system';
}

function applyTheme( mode: ThemeMode ): void {
	const isDark = 'dark' === mode || ( 'system' === mode && systemPrefersDark() );

	document.documentElement.setAttribute( HTML_ATTRIBUTE, isDark ? 'dark' : 'light' );

	qsa<HTMLButtonElement>( '[data-kmd-theme-option]' ).forEach( ( button ) => {
		button.setAttribute( 'aria-pressed', button.dataset.kmdThemeOption === mode ? 'true' : 'false' );
	} );
}

export function initTheme(): void {
	let mode = resolvedMode();

	applyTheme( mode );

	qsa<HTMLButtonElement>( '[data-kmd-theme-option]' ).forEach( ( button ) => {
		button.addEventListener( 'click', () => {
			const next = button.dataset.kmdThemeOption;

			if ( ! isThemeMode( next ) ) {
				return;
			}

			mode = next;

			if ( 'system' === next ) {
				localStorage.removeItem( STORAGE_KEY );
			} else {
				localStorage.setItem( STORAGE_KEY, next );
			}

			applyTheme( next );
		} );
	} );

	window.matchMedia( '(prefers-color-scheme: dark)' ).addEventListener( 'change', () => {
		if ( 'system' === mode ) {
			applyTheme( 'system' );
		}
	} );
}
