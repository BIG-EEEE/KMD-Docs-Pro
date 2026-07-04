/**
 * Wraps every content `<table>` in a horizontally scrollable container so
 * wide tables never overflow the reading column (see `.kmd-table-wrap` in
 * `_prose.scss`), and swaps a boolean-looking cell's plain text (`true`,
 * `yes`, `✓`, etc.) for a check-circle/x-circle icon — a documentation
 * table's "Required" column reads far faster as an icon than as literal
 * text. Done client-side rather than server-side to avoid a DOMDocument
 * pass over every table on every render.
 */

import { iconMarkup, type IconName } from '../shared/icons';

import { qsa, t } from './dom';

const BOOLEAN_CELL_ICONS: Record<string, { icon: IconName; variant: 'true' | 'false' }> = {
	true: { icon: 'check-circle', variant: 'true' },
	yes: { icon: 'check-circle', variant: 'true' },
	'✓': { icon: 'check-circle', variant: 'true' },
	'✔': { icon: 'check-circle', variant: 'true' },
	false: { icon: 'x-circle', variant: 'false' },
	no: { icon: 'x-circle', variant: 'false' },
	'✗': { icon: 'x-circle', variant: 'false' },
	'✘': { icon: 'x-circle', variant: 'false' },
};

function enhanceBooleanCells( table: HTMLTableElement ): void {
	qsa<HTMLTableCellElement>( 'td', table ).forEach( ( cell ) => {
		if ( cell.children.length > 0 || cell.dataset.kmdBoolEnhanced ) {
			return;
		}

		const key = cell.textContent?.trim().toLowerCase() ?? '';
		const match = BOOLEAN_CELL_ICONS[ key ];

		if ( ! match ) {
			return;
		}

		const label = 'true' === match.variant ? t( 'tableBoolYes', 'Yes' ) : t( 'tableBoolNo', 'No' );

		cell.dataset.kmdBoolEnhanced = 'true';
		cell.innerHTML = `<span class="kmd-table-bool kmd-table-bool--${ match.variant }">${ iconMarkup( match.icon, { size: 16 } ) }<span class="kmd-visually-hidden">${ label }</span></span>`;
	} );
}

export function initResponsiveTables(): void {
	qsa<HTMLTableElement>( '.kmd-prose table' ).forEach( ( table ) => {
		enhanceBooleanCells( table );

		if ( table.parentElement?.classList.contains( 'kmd-table-wrap' ) ) {
			return;
		}

		const wrapper = document.createElement( 'div' );
		wrapper.className = 'kmd-table-wrap';
		table.parentElement?.insertBefore( wrapper, table );
		wrapper.appendChild( table );
	} );
}
