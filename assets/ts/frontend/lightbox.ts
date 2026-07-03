/**
 * Image lightbox (ROADMAP.md M7): progressive enhancement over any image
 * carrying `data-kmd-lightbox="true"` (Gallery items, Image Card — see
 * `Services\Media\LightboxService`). Fully optional — a page with the Media
 * setting `lightbox_enabled` off simply never gets these attributes, so this
 * module finds nothing and does nothing.
 *
 * One overlay is built lazily on first open and reused. Images are grouped
 * by their nearest `[data-kmd-component="gallery"]` ancestor (or treated as
 * a standalone group of one, e.g. Image Card) so arrow-key/swipe navigation
 * only ever moves within the same gallery.
 */

import { qs, qsa, t, trapFocus } from './dom';

interface LightboxItem {
	src: string;
	caption: string;
	alt: string;
}

let overlay: HTMLDivElement | null = null;
let group: LightboxItem[] = [];
let index = 0;
let zoomed = false;
let lastFocused: HTMLElement | null = null;

export function initLightbox(): void {
	const groups = new Map<Element, LightboxItem[]>();

	qsa<HTMLImageElement>( '[data-kmd-lightbox="true"]' ).forEach( ( image ) => {
		const container = image.closest( '[data-kmd-component="gallery"]' ) ?? image;
		const item: LightboxItem = {
			src: image.dataset.kmdLightboxSrc ?? image.src,
			caption: image.dataset.kmdLightboxCaption ?? '',
			alt: image.dataset.kmdLightboxAlt ?? image.alt,
		};

		const existing = groups.get( container ) ?? [];
		existing.push( item );
		groups.set( container, existing );

		image.addEventListener( 'click', () => {
			open( groups.get( container ) ?? [ item ], ( groups.get( container ) ?? [ item ] ).indexOf( item ), image );
		} );
	} );
}

function build(): HTMLDivElement {
	if ( null !== overlay ) {
		return overlay;
	}

	const el = document.createElement( 'div' );
	el.className = 'kmd-lightbox';
	el.hidden = true;
	el.innerHTML = `
		<figure class="kmd-lightbox__figure">
			<img class="kmd-lightbox__image" alt="" />
			<figcaption class="kmd-lightbox__caption"></figcaption>
		</figure>
		<button type="button" class="kmd-lightbox__nav kmd-lightbox__nav--prev" aria-label="${ t( 'lightboxPrevious', 'Previous image' ) }">
			<svg width="20" height="20"><use href="#kmd-icon-chevron-left"></use></svg>
		</button>
		<button type="button" class="kmd-lightbox__nav kmd-lightbox__nav--next" aria-label="${ t( 'lightboxNext', 'Next image' ) }">
			<svg width="20" height="20"><use href="#kmd-icon-chevron-right"></use></svg>
		</button>
		<button type="button" class="kmd-lightbox__zoom" aria-label="${ t( 'lightboxToggleZoom', 'Toggle zoom' ) }">
			<svg width="20" height="20"><use href="#kmd-icon-zoom-in"></use></svg>
		</button>
		<button type="button" class="kmd-lightbox__fullscreen" aria-label="${ t( 'lightboxToggleFullscreen', 'Toggle fullscreen' ) }">
			<svg width="20" height="20"><use href="#kmd-icon-expand"></use></svg>
		</button>
		<button type="button" class="kmd-lightbox__close" aria-label="${ t( 'lightboxClose', 'Close' ) }">
			<svg width="20" height="20"><use href="#kmd-icon-x"></use></svg>
		</button>
		<div class="kmd-lightbox__thumbs"></div>
	`;

	el.setAttribute( 'role', 'dialog' );
	el.setAttribute( 'aria-modal', 'true' );
	el.setAttribute( 'aria-label', t( 'lightboxViewer', 'Image viewer' ) );

	qs<HTMLButtonElement>( '.kmd-lightbox__close', el )?.addEventListener( 'click', close );
	qs<HTMLButtonElement>( '.kmd-lightbox__nav--prev', el )?.addEventListener( 'click', () => show( index - 1 ) );
	qs<HTMLButtonElement>( '.kmd-lightbox__nav--next', el )?.addEventListener( 'click', () => show( index + 1 ) );
	qs<HTMLButtonElement>( '.kmd-lightbox__zoom', el )?.addEventListener( 'click', toggleZoom );
	qs<HTMLButtonElement>( '.kmd-lightbox__fullscreen', el )?.addEventListener( 'click', () => toggleFullscreen( el ) );
	qs<HTMLImageElement>( '.kmd-lightbox__image', el )?.addEventListener( 'click', toggleZoom );

	el.addEventListener( 'click', ( event ) => {
		if ( event.target === el ) {
			close();
		}
	} );

	let touchStartX = 0;

	el.addEventListener( 'touchstart', ( event ) => {
		touchStartX = event.touches[ 0 ]?.clientX ?? 0;
	}, { passive: true } );

	el.addEventListener( 'touchend', ( event ) => {
		const delta = ( event.changedTouches[ 0 ]?.clientX ?? touchStartX ) - touchStartX;

		if ( Math.abs( delta ) > 50 ) {
			show( delta > 0 ? index - 1 : index + 1 );
		}
	}, { passive: true } );

	document.body.appendChild( el );
	overlay = el;

	return el;
}

function open( items: LightboxItem[], startIndex: number, trigger: HTMLElement ): void {
	group = items;
	lastFocused = trigger;

	const el = build();
	el.hidden = false;
	document.body.style.overflow = 'hidden';

	show( startIndex );

	qs<HTMLButtonElement>( '.kmd-lightbox__close', el )?.focus();

	document.addEventListener( 'keydown', onKeydown );
}

function close(): void {
	if ( null === overlay ) {
		return;
	}

	overlay.hidden = true;
	overlay.classList.remove( 'kmd-lightbox--zoomed' );
	zoomed = false;
	document.body.style.overflow = '';
	document.removeEventListener( 'keydown', onKeydown );
	lastFocused?.focus();
}

function show( nextIndex: number ): void {
	if ( 0 === group.length ) {
		return;
	}

	index = ( ( nextIndex % group.length ) + group.length ) % group.length;

	const item = group[ index ];
	const el = build();
	const image = qs<HTMLImageElement>( '.kmd-lightbox__image', el );
	const caption = qs<HTMLElement>( '.kmd-lightbox__caption', el );

	if ( undefined === item || null === image || null === caption ) {
		return;
	}

	image.src = item.src;
	image.alt = item.alt;
	caption.textContent = item.caption;
	caption.hidden = '' === item.caption;

	overlay?.classList.remove( 'kmd-lightbox--zoomed' );
	zoomed = false;

	renderThumbs( el );
	preloadNext();

	const multi = group.length > 1;

	qs<HTMLElement>( '.kmd-lightbox__nav--prev', el )?.toggleAttribute( 'hidden', ! multi );
	qs<HTMLElement>( '.kmd-lightbox__nav--next', el )?.toggleAttribute( 'hidden', ! multi );
}

function renderThumbs( el: HTMLDivElement ): void {
	const rail = qs<HTMLElement>( '.kmd-lightbox__thumbs', el );

	if ( null === rail ) {
		return;
	}

	if ( group.length < 2 ) {
		rail.innerHTML = '';
		return;
	}

	const thumbLabel = t( 'lightboxGoToImage', 'Go to image %d' );

	rail.innerHTML = group
		.map(
			( item, i ) =>
				`<button type="button" class="kmd-lightbox__thumb${ i === index ? ' is-active' : '' }" data-index="${ i }" aria-label="${ thumbLabel.replace( '%d', String( i + 1 ) ) }"><img src="${ item.src }" alt="" /></button>`
		)
		.join( '' );

	qsa<HTMLButtonElement>( '.kmd-lightbox__thumb', rail ).forEach( ( thumb, i ) => {
		thumb.addEventListener( 'click', () => show( i ) );
	} );
}

function preloadNext(): void {
	if ( group.length < 2 ) {
		return;
	}

	const next = group[ ( index + 1 ) % group.length ];

	if ( undefined !== next ) {
		new Image().src = next.src;
	}
}

function toggleZoom(): void {
	if ( null === overlay ) {
		return;
	}

	zoomed = ! zoomed;
	overlay.classList.toggle( 'kmd-lightbox--zoomed', zoomed );
}

function toggleFullscreen( el: HTMLDivElement ): void {
	if ( null === document.fullscreenElement ) {
		el.requestFullscreen?.().catch( () => undefined );
	} else {
		document.exitFullscreen?.().catch( () => undefined );
	}
}

function onKeydown( event: KeyboardEvent ): void {
	if ( null === overlay || overlay.hidden ) {
		return;
	}

	if ( 'Escape' === event.key ) {
		close();
	} else if ( 'ArrowLeft' === event.key ) {
		show( index - 1 );
	} else if ( 'ArrowRight' === event.key ) {
		show( index + 1 );
	} else if ( 'Tab' === event.key ) {
		trapFocus( event, overlay );
	}
}
