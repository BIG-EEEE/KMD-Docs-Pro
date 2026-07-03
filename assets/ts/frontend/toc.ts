/**
 * On-page Table of Contents (COMPONENT_LIBRARY.md #4): scroll-spy active
 * state via IntersectionObserver, plus the reading-progress bar and
 * back-to-top button, which are driven by the same scroll position.
 *
 * Anchor smooth-scrolling itself needs no JS — `html { scroll-behavior:
 * smooth; }` (see `_base.scss`) handles native `<a href="#id">` clicks.
 */

import { prefersReducedMotion, qs, qsa } from './dom';

export function initToc(): void {
	initScrollSpy();
	initReadingProgress();
	initBackToTop();
}

function initScrollSpy(): void {
	const nav = qs<HTMLElement>( '[data-kmd-component="toc"]' );

	if ( null !== nav && 'static' === nav.dataset.kmdTocBehavior ) {
		return;
	}

	const links = qsa<HTMLAnchorElement>( '[data-kmd-toc-target]' );

	if ( 0 === links.length ) {
		return;
	}

	const linkByTargetId = new Map<string, HTMLAnchorElement>();

	links.forEach( ( link ) => {
		const targetId = link.dataset.kmdTocTarget;

		if ( undefined !== targetId ) {
			linkByTargetId.set( targetId, link );
		}
	} );

	const headings = qsa<HTMLElement>( '.kmd-prose .kmd-heading' ).filter( ( heading ) => linkByTargetId.has( heading.id ) );

	if ( 0 === headings.length || 'undefined' === typeof IntersectionObserver ) {
		return;
	}

	let activeId = '';

	const setActive = ( id: string ): void => {
		if ( id === activeId ) {
			return;
		}

		activeId = id;

		links.forEach( ( link ) => {
			link.classList.toggle( 'is-active', link.dataset.kmdTocTarget === id );
		} );
	};

	const observer = new IntersectionObserver(
		( entries ) => {
			const visible = entries
				.filter( ( entry ) => entry.isIntersecting )
				.sort( ( a, b ) => a.boundingClientRect.top - b.boundingClientRect.top );

			const first = visible[ 0 ];

			if ( undefined !== first ) {
				setActive( first.target.id );
			}
		},
		{ rootMargin: '-96px 0px -70% 0px', threshold: 0 }
	);

	headings.forEach( ( heading ) => observer.observe( heading ) );
}

function initReadingProgress(): void {
	const bar = qs<HTMLElement>( '.kmd-reading-progress__bar' );
	const article = qs<HTMLElement>( '.kmd-doc' );

	if ( null === bar || null === article ) {
		return;
	}

	let ticking = false;

	const update = (): void => {
		ticking = false;

		const rect = article.getBoundingClientRect();
		const total = rect.height - window.innerHeight;
		const scrolled = Math.min( Math.max( -rect.top, 0 ), Math.max( total, 1 ) );
		const percent = total > 0 ? ( scrolled / total ) * 100 : 0;

		bar.style.width = `${ Math.min( 100, Math.max( 0, percent ) ) }%`;
	};

	window.addEventListener(
		'scroll',
		() => {
			if ( ! ticking ) {
				ticking = true;
				window.requestAnimationFrame( update );
			}
		},
		{ passive: true }
	);

	update();
}

function initBackToTop(): void {
	const button = qs<HTMLButtonElement>( '.kmd-back-to-top' );

	if ( null === button ) {
		return;
	}

	let ticking = false;

	const update = (): void => {
		ticking = false;
		button.classList.toggle( 'is-visible', window.scrollY > window.innerHeight );

		if ( window.scrollY > window.innerHeight ) {
			button.removeAttribute( 'hidden' );
		} else {
			button.setAttribute( 'hidden', '' );
		}
	};

	window.addEventListener(
		'scroll',
		() => {
			if ( ! ticking ) {
				ticking = true;
				window.requestAnimationFrame( update );
			}
		},
		{ passive: true }
	);

	button.addEventListener( 'click', () => {
		window.scrollTo( { top: 0, behavior: prefersReducedMotion() ? 'auto' : 'smooth' } );
	} );

	update();
}
