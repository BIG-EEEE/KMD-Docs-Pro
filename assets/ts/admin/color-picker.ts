/**
 * Color settings field (Admin\SettingsPage's `color` field type, M6): syncs
 * the native `<input type="color">` swatch with the hidden text input that
 * actually gets submitted, and a "Clear" button that resets both to '' —
 * representing "use the theme default" rather than a specific hex value,
 * which a bare `<input type="color">` can't express on its own (it always
 * shows *some* color).
 */

import { qsa } from '../frontend/dom';

export function initColorFields(): void {
	qsa<HTMLElement>( '[data-kmd-color-field]' ).forEach( ( field ) => {
		const colorInput = field.querySelector<HTMLInputElement>( '[data-kmd-color-input]' );
		const valueInput = field.querySelector<HTMLInputElement>( '[data-kmd-color-value]' );
		const clearButton = field.querySelector<HTMLButtonElement>( '[data-kmd-color-clear]' );

		if ( null === colorInput || null === valueInput ) {
			return;
		}

		colorInput.addEventListener( 'input', () => {
			valueInput.value = colorInput.value;
		} );

		clearButton?.addEventListener( 'click', () => {
			valueInput.value = '';
			colorInput.value = '#2f6bff';
		} );
	} );
}
