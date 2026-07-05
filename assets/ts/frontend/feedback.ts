/**
 * "Was this helpful?" widget (`templates/partials/toc-rail.php`): purely
 * client-side choice + thanks-message reveal, no persistence — the same
 * non-persistent behavior the reference documentation template's own
 * feedback box uses. A REST-backed vote is a later milestone (see the
 * partial's own docblock); this module only wires the markup that already
 * exists.
 */

import { qs, qsa } from './dom';

// Reuses the `is-selected` modifier already defined in `_components.scss`
// (prepared for this exact interaction, previously unwired to any JS).
const CHOICE_SELECTED_CLASS = 'is-selected';

export function initFeedback(): void {
	qsa<HTMLElement>( '[data-kmd-component="feedback"]' ).forEach( ( box ) => {
		const choices = qsa<HTMLButtonElement>( '[data-kmd-feedback]', box );
		const thanks = qs<HTMLElement>( '.kmd-feedback__thanks', box );

		choices.forEach( ( button ) => {
			button.addEventListener( 'click', () => {
				choices.forEach( ( other ) => other.classList.remove( CHOICE_SELECTED_CLASS ) );
				button.classList.add( CHOICE_SELECTED_CLASS );
				thanks?.removeAttribute( 'hidden' );
			} );
		} );
	} );
}
