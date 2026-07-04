/**
 * Inline SVG icon markup for the handful of icons built client-side
 * (drag/move/delete controls, lightbox/gallery nav, recent-search rows,
 * boolean table cells) — the TypeScript counterpart to `Support\Icon`'s PHP
 * icon library. No `<symbol>`/`<use>`/sprite file: every caller gets a
 * fully self-contained `<svg>` string, same rationale as the PHP side
 * (ROADMAP.md M11.4 "Replace the SVG Sprite System").
 *
 * Path data is copied verbatim from `Support\Icon::PATHS` for each name
 * below — keep the two in sync if an icon's artwork ever changes.
 */

export type IconName =
	| 'clock'
	| 'file-text'
	| 'grip'
	| 'chevron-left'
	| 'chevron-right'
	| 'trash'
	| 'zoom-in'
	| 'expand'
	| 'x'
	| 'check-circle'
	| 'x-circle';

const PATHS: Record<IconName, string> = {
	clock: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/>',
	'file-text': '<path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5"/><path d="M10 13h5M10 17h5"/>',
	grip: '<circle cx="8" cy="6" r="1.6"/><circle cx="16" cy="6" r="1.6"/><circle cx="8" cy="12" r="1.6"/><circle cx="16" cy="12" r="1.6"/><circle cx="8" cy="18" r="1.6"/><circle cx="16" cy="18" r="1.6"/>',
	'chevron-left': '<path d="M15 6l-6 6 6 6"/>',
	'chevron-right': '<path d="M9 6l6 6-6 6"/>',
	trash: '<path d="M4 7h16M9 7V4.5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1V7"/><path d="M6 7l1 12.5a1.5 1.5 0 0 0 1.5 1.5h7a1.5 1.5 0 0 0 1.5-1.5L18 7"/><path d="M10 11v6M14 11v6"/>',
	'zoom-in': '<circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/><path d="M11 8v6M8 11h6"/>',
	expand: '<path d="M9 4H4v5M15 4h5v5M9 20H4v-5M15 20h5v-5"/>',
	x: '<path d="M6 6l12 12M18 6L6 18"/>',
	'check-circle': '<circle cx="12" cy="12" r="9"/><path d="M8.5 12.5l2.5 2.5 5-5"/>',
	'x-circle': '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5l5 5M14.5 9.5l-5 5"/>',
};

const SOLID: readonly IconName[] = [ 'grip' ];
const HEAVY_STROKE: readonly IconName[] = [ 'chevron-left', 'chevron-right', 'x' ];

interface IconOptions {
	class?: string;
	size?: number;
	style?: string;
}

/** Self-contained `<svg>` markup for one icon — the TS equivalent of `Icon::render()`. */
export function iconMarkup( name: IconName, options: IconOptions = {} ): string {
	const size = options.size ?? 16;
	const classes = `kmd-icon${ options.class ? ` ${ options.class }` : '' }`;
	const isSolid = SOLID.includes( name );
	const fill = isSolid ? 'currentColor' : 'none';
	const strokeAttrs = isSolid
		? ''
		: ` stroke="currentColor" stroke-width="${ HEAVY_STROKE.includes( name ) ? '1.75' : '1.5' }" stroke-linecap="round" stroke-linejoin="round"`;
	const styleAttr = options.style ? ` style="${ options.style }"` : '';

	return `<svg class="${ classes }" width="${ size }" height="${ size }" viewBox="0 0 24 24" fill="${ fill }"${ strokeAttrs } aria-hidden="true"${ styleAttr }>${ PATHS[ name ] }</svg>`;
}

/** Builds the icon as a real SVG element (for DOM APIs rather than innerHTML strings). */
export function createIconElement( name: IconName, options: IconOptions = {} ): SVGSVGElement {
	const template = document.createElement( 'template' );
	template.innerHTML = iconMarkup( name, options );

	return template.content.firstElementChild as SVGSVGElement;
}
