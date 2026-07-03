/**
 * Gallery carousel layout enhancement (ROADMAP.md M7): `grid`/`masonry`/
 * `justified` are pure CSS and need no JS at all — only `carousel` gets
 * prev/next buttons here, since horizontal scroll-snap is otherwise
 * mouse-drag/touch-swipe only and keyboard/click users would have no way to
 * advance it. Without this module the carousel still works (native
 * scroll-snap, swipeable on touch) — these buttons are additive.
 */

import { qsa, t } from './dom';

export function initGalleryCarousels(): void {
	qsa<HTMLElement>( '[data-kmd-gallery-layout="carousel"]' ).forEach( ( track ) => {
		if ( null !== track.querySelector( '.kmd-gallery__nav' ) ) {
			return;
		}

		const prev = document.createElement( 'button' );
		prev.type = 'button';
		prev.className = 'kmd-gallery__nav kmd-gallery__nav--prev';
		prev.setAttribute( 'aria-label', t( 'galleryScrollLeft', 'Scroll gallery left' ) );
		prev.innerHTML = '<svg width="18" height="18"><use href="#kmd-icon-chevron-left"></use></svg>';

		const next = document.createElement( 'button' );
		next.type = 'button';
		next.className = 'kmd-gallery__nav kmd-gallery__nav--next';
		next.setAttribute( 'aria-label', t( 'galleryScrollRight', 'Scroll gallery right' ) );
		next.innerHTML = '<svg width="18" height="18"><use href="#kmd-icon-chevron-right"></use></svg>';

		prev.addEventListener( 'click', () => track.scrollBy( { left: -track.clientWidth * 0.8, behavior: 'smooth' } ) );
		next.addEventListener( 'click', () => track.scrollBy( { left: track.clientWidth * 0.8, behavior: 'smooth' } ) );

		track.style.position = 'relative';
		track.appendChild( prev );
		track.appendChild( next );
	} );
}
