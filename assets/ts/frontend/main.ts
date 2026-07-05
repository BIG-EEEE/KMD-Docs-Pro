/**
 * Reader Frontend entry point (ROADMAP.md M3).
 *
 * Every module here is a small, focused progressive enhancement over
 * server-rendered, fully-functional-without-JS markup — see each module's
 * own docblock. Imported as a single ES module bundle (see vite.config.js);
 * `AssetProvider` marks it `type="module"` and `FrontendProvider` only
 * enqueues it on reader pages.
 */

import { initImageCompare } from './compare';
import { initCopyButtons } from './copy';
import { initFeedback } from './feedback';
import { initGalleryCarousels } from './gallery';
import { initHighlighting } from './highlight';
import { initLightbox } from './lightbox';
import { initReadingHistory } from './reading-history';
import { initSearch } from './search';
import { initSidebar } from './sidebar';
import { initResponsiveTables } from './tables';
import { initTabs } from './tabs';
import { initTheme } from './theme';
import { initToc } from './toc';
import { initVersionSelector } from './version-selector';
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
	initGalleryCarousels();
	initLightbox();
	initImageCompare();
	initVersionSelector();
	initReadingHistory();
	initFeedback();
}

if ( 'loading' === document.readyState ) {
	document.addEventListener( 'DOMContentLoaded', init );
} else {
	init();
}
