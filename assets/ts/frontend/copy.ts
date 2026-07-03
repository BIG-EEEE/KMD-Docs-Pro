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

	try {
		await navigator.clipboard.writeText( source.textContent ?? '' );
	} catch {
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
