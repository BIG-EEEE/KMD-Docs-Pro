/**
 * Setup Wizard — step navigation + starter content import (M12/M13).
 *
 * Two independent controllers share this file because they share a page:
 *
 * - {@see initWizardNav} drives step-to-step navigation. Every step is still
 *   a plain `<form class="kmd-wizard__form">` posting to the exact same
 *   `admin-post.php` handler ({@see \KMD\DocsPro\Admin\Onboarding\SetupWizardPage::handle_step}) —
 *   this controller only intercepts the submit, adds an `ajax=1` marker, and
 *   swaps the returned HTML fragment into the page instead of letting the
 *   browser navigate. No backend state logic lives here; the server still
 *   decides what happens and what the next step's markup is.
 * - {@see initImportStepper} (M12, unchanged) drives the Import step's own
 *   progress UI against {@see \KMD\DocsPro\Rest\OnboardingController}'s REST
 *   routes — it already didn't reload the page, so M13 leaves it as-is.
 */

import { buildRestUrl, prefersReducedMotion, qs, ta } from '../frontend/dom';

const TRANSITION_MS = 200;

export function initWizardStepper(): void {
	initWizardNav();
	initImportStepper();
}

// ---------------------------------------------------------------------------
// Step navigation (M13)
// ---------------------------------------------------------------------------

interface WizardStepResult {
	action: 'step';
	step: string;
	html: string;
}

interface WizardRedirectResult {
	action: 'redirect';
	url: string;
}

interface WizardCompleteResult {
	action: 'complete';
	html: string;
}

type WizardAjaxData = WizardStepResult | WizardRedirectResult | WizardCompleteResult;

interface WizardAjaxResponse {
	success: boolean;
	data: WizardAjaxData;
}

function initWizardNav(): void {
	const root = qs<HTMLElement>( '[data-kmd-component="wizard-nav"]' );

	if ( null === root ) {
		return;
	}

	const ajaxUrl = root.dataset.kmdAjaxUrl ?? '';
	const body = qs<HTMLElement>( '.kmd-wizard__body', root );

	if ( '' === ajaxUrl || null === body ) {
		return;
	}

	root.addEventListener( 'submit', ( event: SubmitEvent ) => {
		const form = event.target;

		if ( ! ( form instanceof HTMLFormElement ) || ! form.classList.contains( 'kmd-wizard__form' ) ) {
			return;
		}

		event.preventDefault();
		void submitStep( form, event.submitter, ajaxUrl, body );
	} );
}

async function submitStep(
	form: HTMLFormElement,
	submitter: Element | null,
	ajaxUrl: string,
	body: HTMLElement
): Promise<void> {
	const formData = new FormData( form );
	formData.set( 'ajax', '1' );

	if ( submitter instanceof HTMLButtonElement && '' !== submitter.name ) {
		formData.set( submitter.name, submitter.value );
	}

	setBusy( form, true );

	try {
		const response = await fetch( ajaxUrl, {
			method: 'POST',
			body: formData,
			credentials: 'same-origin',
		} );

		const payload = ( await response.json() ) as WizardAjaxResponse;

		if ( ! response.ok || ! payload.success ) {
			throw new Error( 'kmd-docs-pro: wizard step save failed' );
		}

		handleStepResponse( payload.data, body );
	} catch ( error: unknown ) {
		setBusy( form, false );
		showStepError( body );
		// eslint-disable-next-line no-console -- warn/error only, per the project's console-usage rule.
		console.error( error );
	}
}

function handleStepResponse( data: WizardAjaxData, body: HTMLElement ): void {
	if ( 'redirect' === data.action ) {
		window.location.href = data.url;
		return;
	}

	swapContent( body, data.html );
}

function swapContent( body: HTMLElement, html: string ): void {
	if ( prefersReducedMotion() ) {
		body.innerHTML = html;
		focusStepHeading( body );
		return;
	}

	body.classList.add( 'kmd-wizard__body--leaving' );

	window.setTimeout( () => {
		body.innerHTML = html;
		body.classList.remove( 'kmd-wizard__body--leaving' );
		body.classList.add( 'kmd-wizard__body--entering' );

		// Force a reflow so the class removal below actually starts a transition
		// rather than being coalesced with the class addition above.
		void body.offsetWidth;

		body.classList.remove( 'kmd-wizard__body--entering' );
		focusStepHeading( body );
	}, TRANSITION_MS );
}

function focusStepHeading( body: HTMLElement ): void {
	const heading = qs<HTMLElement>( 'h2', body );

	if ( null === heading ) {
		return;
	}

	heading.setAttribute( 'tabindex', '-1' );
	heading.focus();
}

function setBusy( form: HTMLFormElement, busy: boolean ): void {
	form.querySelectorAll( 'button' ).forEach( ( button ) => {
		( button as HTMLButtonElement ).disabled = busy;
	} );
	form.setAttribute( 'aria-busy', busy ? 'true' : 'false' );
}

function showStepError( body: HTMLElement ): void {
	let banner = qs<HTMLElement>( '.kmd-wizard__error', body );

	if ( null === banner ) {
		banner = document.createElement( 'p' );
		banner.className = 'kmd-wizard__error';
		body.prepend( banner );
	}

	banner.textContent = ta( 'stepSaveFailed', 'Something went wrong saving that step. Please try again.' );
}

// ---------------------------------------------------------------------------
// Starter content import (M12, unchanged)
// ---------------------------------------------------------------------------

interface StartResponse {
	run_id: string;
	phases: string[];
	total_nodes: number;
}

interface StepProgress {
	categories_created: number;
	documents_created: number;
	documents_skipped: number;
	navigation_items: number;
	indexed_rows: number;
	percent_complete: number;
	duration: number;
}

function initImportStepper(): void {
	const root = qs<HTMLElement>( '[data-kmd-component="wizard-stepper"]' );

	if ( null === root ) {
		return;
	}

	const templateId = root.dataset.kmdTemplateId ?? '';
	const restUrl = root.dataset.kmdRestUrl ?? '';
	const nonce = root.dataset.kmdNonce ?? '';

	if ( '' === templateId || '' === restUrl ) {
		return;
	}

	const startButton = document.createElement( 'button' );
	startButton.type = 'button';
	startButton.className = 'kmd-btn kmd-btn--primary kmd-wizard__import-start';
	startButton.textContent = ta( 'startImport', 'Import Starter Content' );

	const progress = document.createElement( 'p' );
	progress.className = 'kmd-wizard__import-progress';
	progress.hidden = true;

	root.appendChild( startButton );
	root.appendChild( progress );

	startButton.addEventListener( 'click', () => {
		startButton.disabled = true;
		progress.hidden = false;
		progress.textContent = ta( 'importStarting', 'Starting…' );

		void runImport( restUrl, nonce, templateId, progress, startButton );
	} );
}

async function runImport(
	restUrl: string,
	nonce: string,
	templateId: string,
	progress: HTMLElement,
	startButton: HTMLButtonElement
): Promise<void> {
	let runId = '';

	try {
		const started = await postJson<StartResponse>( restUrl, '/start', nonce, { template_id: templateId } );
		runId = started.run_id;

		for ( const phase of started.phases ) {
			const step = await postJson<StepProgress>( restUrl, '/step', nonce, {
				template_id: templateId,
				run_id: runId,
				phase,
			} );

			renderProgress( progress, step );
		}

		startButton.textContent = ta( 'importComplete', 'Import Complete' );
	} catch ( error: unknown ) {
		if ( '' !== runId ) {
			await postJson( restUrl, '/rollback', nonce, { run_id: runId } ).catch( () => undefined );
		}

		progress.textContent = ta( 'importFailed', 'Import failed. Nothing was changed — you can try again.' );
		startButton.disabled = false;
		startButton.textContent = ta( 'retryImport', 'Retry Import' );

		// eslint-disable-next-line no-console -- warn/error only, per the project's console-usage rule.
		console.error( error );
	}
}

/**
 * `buildRestUrl()` (the same plain-permalink-safe URL builder the frontend
 * search box uses, M11.5) handles both permalink structures correctly — a
 * naive `` `${restUrl}${path}` `` concatenation only works on a site with
 * pretty permalinks.
 */
async function postJson<T>( restUrl: string, path: string, nonce: string, body: Record<string, string> ): Promise<T> {
	const response = await fetch( buildRestUrl( restUrl, path, {} ), {
		method: 'POST',
		headers: {
			'Content-Type': 'application/json',
			'X-WP-Nonce': nonce,
		},
		body: JSON.stringify( body ),
	} );

	if ( ! response.ok ) {
		throw new Error( `Request to ${ restUrl }${ path } failed: ${ response.status }` );
	}

	return response.json() as Promise<T>;
}

function renderProgress( progress: HTMLElement, data: StepProgress ): void {
	progress.textContent = `${ data.percent_complete }% — ${ data.documents_created } ${ ta(
		'documentsImported',
		'documents imported'
	) }, ${ data.categories_created } ${ ta( 'categoriesCreated', 'categories created' ) }, ${
		data.navigation_items
	} ${ ta( 'navigationItems', 'navigation items' ) }.`;
}
