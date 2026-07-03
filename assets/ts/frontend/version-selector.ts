/**
 * Sidebar version selector (ROADMAP.md M8): a real `<select>` populated by
 * `templates/partials/sidebar.php` with every non-archived version group.
 * Switching versions navigates to the documentation home with a
 * `?kmd_version=slug` query var, which `Core\Providers\RenderingProvider`
 * reads (via the `kmd_version` query var {@see \KMD\DocsPro\Core\Providers\NavigationProvider}
 * registers) to decide which version's tree to render on the archive page.
 * A single document's own version is always determined by that document
 * itself, not this selector — switching versions while reading a document
 * takes the visitor to that version's home rather than guessing at an
 * equivalent page in the other version (see KNOWN_LIMITATIONS.md).
 */

import { qs } from './dom';

export function initVersionSelector(): void {
	const wrap = qs<HTMLElement>( '[data-kmd-component="version-selector"]' );
	const select = qs<HTMLSelectElement>( '[data-kmd-version-select]', wrap ?? undefined );

	if ( null === wrap || null === select ) {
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
}
