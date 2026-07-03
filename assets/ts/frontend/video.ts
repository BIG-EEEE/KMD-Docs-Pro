/**
 * Video embed facade: swaps the click-to-load placeholder for the real
 * `<iframe>`/`<video>` only on click, so an embedded video makes no network
 * request until the visitor opts in (see `templates/partials/components/video.php`).
 *
 * Chapter markers (self-hosted videos only — see `Services\Media\VideoService`)
 * seek the loaded `<video>` element; they're inert until then, since there's
 * nothing to seek before the visitor opts into loading the video.
 */

import { qsa, t } from './dom';

export function initVideoFacades(): void {
	qsa<HTMLElement>( '.kmd-video__player' ).forEach( ( player ) => {
		const button = player.querySelector<HTMLButtonElement>( '.kmd-video__facade' );

		button?.addEventListener( 'click', () => load( player ), { once: true } );
	} );
}

function load( player: HTMLElement ): void {
	const url = player.dataset.kmdVideoUrl;
	const provider = player.dataset.kmdVideoProvider;
	const autoplayMuted = 'true' === player.dataset.kmdVideoAutoplayMuted;
	const captions = player.dataset.kmdVideoCaptions;

	if ( undefined === url ) {
		return;
	}

	const facade = player.querySelector( '.kmd-video__facade' );
	facade?.remove();

	if ( 'file' === provider ) {
		const video = document.createElement( 'video' );
		video.src = url;
		video.controls = true;
		video.autoplay = true;
		video.muted = autoplayMuted;

		if ( undefined !== captions && '' !== captions ) {
			const track = document.createElement( 'track' );
			track.kind = 'captions';
			track.src = captions;
			track.default = true;
			video.appendChild( track );
		}

		player.prepend( video );
		wireChapters( player, video );
		return;
	}

	const iframe = document.createElement( 'iframe' );
	iframe.src = embedUrl( url, provider, autoplayMuted );
	iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture';
	iframe.allowFullscreen = true;
	iframe.title = t( 'embeddedVideo', 'Embedded video' );
	player.prepend( iframe );
}

function wireChapters( player: HTMLElement, video: HTMLVideoElement ): void {
	qsa<HTMLButtonElement>( '.kmd-video__chapter', player ).forEach( ( item ) => {
		item.addEventListener( 'click', () => {
			const seconds = Number( item.dataset.kmdVideoSeek ?? '0' );
			video.currentTime = seconds;
			void video.play();
		} );
	} );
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
