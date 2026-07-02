/**
 * Reader Frontend entry point (ROADMAP.md M3).
 *
 * Every module here is a small, focused progressive enhancement over
 * server-rendered, fully-functional-without-JS markup — see each module's
 * own docblock. Imported as a single ES module bundle (see vite.config.js);
 * `AssetProvider` marks it `type="module"` and `FrontendProvider` only
 * enqueues it on reader pages.
 */

import { initCopyButtons } from './copy';
import { initHighlighting } from './highlight';
import { initSearch } from './search';
import { initSidebar } from './sidebar';
import { initResponsiveTables } from './tables';
import { initTabs } from './tabs';
import { initTheme } from './theme';
import { initToc } from './toc';
import { initVideoFacades } from './video';

function init(): void {
	initTheme();
	initSidebar();
	initToc();
	initSearch();
	initTabs();
	initCopyButtons();
	initHighlighting();
	initResponsiveTables();
	initVideoFacades();
}

if ( 'loading' === document.readyState ) {
	document.addEventListener( 'DOMContentLoaded', init );
} else {
	init();
}
