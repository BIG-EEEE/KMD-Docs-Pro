/**
 * Logo/dark-logo/favicon media picker (Admin\SettingsPage's `attachment`
 * field type, M6) — wraps WordPress core's own media library frame
 * (`wp.media()`, enqueued via `wp_enqueue_media()` only on the Settings
 * screen, see `Core\Providers\AdminProvider`). No third-party media picker
 * is added; this is a thin wiring layer over WordPress's own JS API.
 *
 * `wp.media` ships no bundled TypeScript types, so this file declares the
 * minimal ambient shape this module actually calls — the same "usage-scoped
 * ambient declaration" approach the M5 block editor build used for
 * `@wordpress/blocks`/`@wordpress/block-editor` (see AI_MEMORY.md D-026).
 */

import { qs, qsa, ta } from '../frontend/dom';

interface WpMediaAttachment {
	id: number;
	url: string;
	sizes?: Record<string, { url: string }>;
}

interface WpMediaSelection {
	first(): { toJSON(): WpMediaAttachment };
}

interface WpMediaFrame {
	open(): void;
	on( event: 'select', callback: () => void ): void;
	state(): { get( key: 'selection' ): WpMediaSelection };
}

interface WpMediaOptions {
	title: string;
	button: { text: string };
	multiple: boolean;
	library: { type: string };
}

declare global {
	interface Window {
		wp?: {
			media?: ( options: WpMediaOptions ) => WpMediaFrame;
		};
	}
}

export function initMediaPickers(): void {
	qsa<HTMLElement>( '[data-kmd-media-picker]' ).forEach( ( picker ) => {
		const input = qs<HTMLInputElement>( '[data-kmd-media-input]', picker );
		const preview = qs<HTMLElement>( '.kmd-media-picker__preview', picker );
		const selectButton = qs<HTMLButtonElement>( '[data-kmd-media-select]', picker );
		const removeButton = qs<HTMLButtonElement>( '[data-kmd-media-remove]', picker );

		if ( null === input || null === preview || null === selectButton ) {
			return;
		}

		let frame: WpMediaFrame | null = null;

		const setPreview = ( url: string ): void => {
			preview.innerHTML = '';

			if ( '' === url ) {
				preview.setAttribute( 'hidden', '' );
				removeButton?.setAttribute( 'hidden', '' );
				return;
			}

			const img = document.createElement( 'img' );
			img.src = url;
			img.alt = '';
			preview.appendChild( img );
			preview.removeAttribute( 'hidden' );
			removeButton?.removeAttribute( 'hidden' );
		};

		selectButton.addEventListener( 'click', () => {
			const media = window.wp?.media;

			if ( undefined === media ) {
				return;
			}

			if ( null === frame ) {
				frame = media( {
					title: ta( 'selectAnImage', 'Select an image' ),
					button: { text: ta( 'useThisImage', 'Use this image' ) },
					multiple: false,
					library: { type: 'image' },
				} );

				frame.on( 'select', () => {
					if ( null === frame ) {
						return;
					}

					const attachment = frame.state().get( 'selection' ).first().toJSON();
					input.value = String( attachment.id );
					setPreview( attachment.sizes?.medium?.url ?? attachment.url );
				} );
			}

			frame.open();
		} );

		removeButton?.addEventListener( 'click', () => {
			input.value = '0';
			setPreview( '' );
		} );
	} );
}
