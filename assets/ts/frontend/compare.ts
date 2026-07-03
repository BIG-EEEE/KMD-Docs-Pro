/**
 * Image Comparison drag handle (ROADMAP.md M7): moves the "before" image's
 * clip line to follow the pointer/touch/keyboard. Without JS both images
 * still render — the "before" clip-path defaults to 50% in CSS, so it
 * degrades to a static side-by-side split, never a broken layout.
 */

import { qsa } from './dom';

export function initImageCompare(): void {
	qsa<HTMLElement>( '[data-kmd-component="image-compare"]' ).forEach( ( root ) => {
		const frame = root.querySelector<HTMLElement>( '.kmd-compare__frame' );
		const clip = root.querySelector<HTMLElement>( '.kmd-compare__before-clip' );
		const handle = root.querySelector<HTMLElement>( '.kmd-compare__handle' );

		if ( null === frame || null === clip || null === handle ) {
			return;
		}

		const setPosition = ( percent: number ): void => {
			const clamped = Math.min( 100, Math.max( 0, percent ) );
			clip.style.clipPath = `inset(0 ${ 100 - clamped }% 0 0)`;
			handle.style.left = `${ clamped }%`;
			handle.setAttribute( 'aria-valuenow', String( Math.round( clamped ) ) );
		};

		const percentFromClientX = ( clientX: number ): number => {
			const rect = frame.getBoundingClientRect();

			return ( ( clientX - rect.left ) / rect.width ) * 100;
		};

		let dragging = false;

		const onPointerMove = ( event: PointerEvent ): void => {
			if ( ! dragging ) {
				return;
			}

			setPosition( percentFromClientX( event.clientX ) );
		};

		const stopDragging = (): void => {
			dragging = false;
			document.removeEventListener( 'pointermove', onPointerMove );
			document.removeEventListener( 'pointerup', stopDragging );
		};

		handle.addEventListener( 'pointerdown', ( event ) => {
			dragging = true;
			event.preventDefault();
			document.addEventListener( 'pointermove', onPointerMove );
			document.addEventListener( 'pointerup', stopDragging );
		} );

		frame.addEventListener( 'pointerdown', ( event ) => {
			if ( event.target === handle ) {
				return;
			}

			setPosition( percentFromClientX( event.clientX ) );
		} );

		handle.addEventListener( 'keydown', ( event ) => {
			const current = parseFloat( handle.style.left || '50' );

			if ( 'ArrowLeft' === event.key ) {
				setPosition( current - 5 );
			} else if ( 'ArrowRight' === event.key ) {
				setPosition( current + 5 );
			}
		} );
	} );
}
