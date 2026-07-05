/**
 * Version selector (ROADMAP.md M8): a real `<select>` populated by
 * `templates/partials/topbar.php` with every non-archived version group.
 * Switching versions navigates to the documentation home with a
 * `?kmd_version=slug` query var, which `Core\Providers\RenderingProvider`
 * reads (via the `kmd_version` query var {@see \KMD\DocsPro\Core\Providers\NavigationProvider}
 * registers) to decide which version's tree to render on the archive page.
 * A single document's own version is always determined by that document
 * itself, not this selector — switching versions while reading a document
 * takes the visitor to that version's home rather than guessing at an
 * equivalent page in the other version (see KNOWN_LIMITATIONS.md).
 *
 * M11.6: wires up every matching instance, not just the first — the top bar
 * renders one, and `partials/header-actions.php` renders a second copy into
 * the mobile drawer for `≤767px` (`_topbar.scss` hides the top bar's own
 * copy at that width), and only one of the two is ever visible at a time.
 */

import { qsa } from './dom';

export function initVersionSelector(): void {
	qsa<HTMLElement>( '[data-kmd-component="version-selector"]' ).forEach( ( wrap ) => {
		const select = wrap.querySelector<HTMLSelectElement>( '[data-kmd-version-select]' );

		if ( null === select ) {
			return;
		}

		const homeUrl = wrap.dataset.kmdVersionHome ?? '';

		select.addEventListener( 'change', () => {
			if ( '' === homeUrl ) {
				return;
			}

			const url = new URL( homeUrl );

			if ( '' !== select.value ) {
				url.searchParams.set( 'kmd_version', select.value );
			}

			window.location.href = url.toString();
		} );
	} );
}
