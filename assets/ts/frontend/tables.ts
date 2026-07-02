/**
 * Wraps every content `<table>` in a horizontally scrollable container so
 * wide tables never overflow the reading column (see `.kmd-table-wrap` in
 * `_prose.scss`). Done client-side rather than server-side to avoid a
 * DOMDocument pass over every table on every render.
 */

import { qsa } from './dom';

export function initResponsiveTables(): void {
	qsa<HTMLTableElement>( '.kmd-prose table' ).forEach( ( table ) => {
		if ( table.parentElement?.classList.contains( 'kmd-table-wrap' ) ) {
			return;
		}

		const wrapper = document.createElement( 'div' );
		wrapper.className = 'kmd-table-wrap';
		table.parentElement?.insertBefore( wrapper, table );
		wrapper.appendChild( table );
	} );
}
