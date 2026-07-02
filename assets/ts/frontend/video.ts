/**
 * Video embed facade: swaps the click-to-load placeholder for the real
 * `<iframe>`/`<video>` only on click, so an embedded video makes no network
 * request until the visitor opts in (see `templates/partials/components/video.php`).
 */

import { qsa } from './dom';

export function initVideoFacades(): void {
	qsa<HTMLElement>( '[data-kmd-component="video"]' ).forEach( ( container ) => {
		const button = container.querySelector<HTMLButtonElement>( '.kmd-video__facade' );

		button?.addEventListener( 'click', () => load( container ), { once: true } );
	} );
}

function load( container: HTMLElement ): void {
	const url = container.dataset.kmdVideoUrl;
	const provider = container.dataset.kmdVideoProvider;
	const autoplayMuted = 'true' === container.dataset.kmdVideoAutoplayMuted;

	if ( undefined === url ) {
		return;
	}

	container.innerHTML = '';

	if ( 'file' === provider ) {
		const video = document.createElement( 'video' );
		video.src = url;
		video.controls = true;
		video.autoplay = true;
		video.muted = autoplayMuted;
		container.appendChild( video );
		return;
	}

	const iframe = document.createElement( 'iframe' );
	iframe.src = embedUrl( url, provider, autoplayMuted );
	iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture';
	iframe.allowFullscreen = true;
	iframe.title = 'Embedded video';
	container.appendChild( iframe );
}

function embedUrl( url: string, provider: string | undefined, autoplayMuted: boolean ): string {
	try {
		const parsed = new URL( url );

		if ( 'youtube' === provider ) {
			const id = parsed.searchParams.get( 'v' ) ?? parsed.pathname.replace( '/', '' );

			return `https://www.youtube-nocookie.com/embed/${ id }?autoplay=1${ autoplayMuted ? '&mute=1' : '' }`;
		}

		if ( 'vimeo' === provider ) {
			const id = parsed.pathname.replace( '/', '' );

			return `https://player.vimeo.com/video/${ id }?autoplay=1${ autoplayMuted ? '&muted=1' : '' }`;
		}
	} catch {
		// Fall through to the raw URL below.
	}

	return url;
}
