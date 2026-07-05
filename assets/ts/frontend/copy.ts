/**
 * Copy-to-clipboard for code blocks (COMPONENT_LIBRARY.md #7): live-region
 * confirmation via the button's own label swapping to "Copied".
 */

import { qs, qsa, t } from './dom';

export function initCopyButtons(): void {
	qsa<HTMLButtonElement>( '[data-kmd-copy-target]' ).forEach( ( button ) => {
		button.addEventListener( 'click', () => {
			void handleCopy( button );
		} );
	} );
}

/**
 * `navigator.clipboard` is unavailable in some contexts (plain `http://`,
 * older browsers) — falls back to the classic `execCommand('copy')` dance via
 * a temporary off-screen `<textarea>`. Returns whether the copy succeeded.
 */
async function copyText( text: string ): Promise<boolean> {
	if ( undefined !== navigator.clipboard ) {
		try {
			await navigator.clipboard.writeText( text );

			return true;
		} catch {
			// Fall through to the execCommand fallback below.
		}
	}

	const textarea = document.createElement( 'textarea' );
	textarea.value = text;
	textarea.style.position = 'fixed';
	textarea.style.opacity = '0';
	document.body.appendChild( textarea );
	textarea.select();

	let succeeded = false;

	try {
		succeeded = document.execCommand( 'copy' );
	} catch {
		succeeded = false;
	}

	document.body.removeChild( textarea );

	return succeeded;
}

async function handleCopy( button: HTMLButtonElement ): Promise<void> {
	const targetId = button.dataset.kmdCopyTarget;

	if ( undefined === targetId ) {
		return;
	}

	const source = qs<HTMLElement>( `#${ targetId } [data-kmd-copy-source]` );
	const label = qs<HTMLElement>( '.kmd-code__copy-label', button );

	if ( null === source ) {
		return;
	}

	const text = source.textContent ?? '';

	if ( ! ( await copyText( text ) ) ) {
		return;
	}

	button.classList.add( 'is-copied' );

	const originalText = label?.textContent ?? '';

	if ( null !== label ) {
		label.textContent = t( 'copied', 'Copied' );
	}

	window.setTimeout( () => {
		button.classList.remove( 'is-copied' );

		if ( null !== label ) {
			label.textContent = originalText;
		}
	}, 2000 );
}
