/**
 * Syntax highlighting for `.kmd-code__pre code[class*="language-"]` blocks.
 *
 * Prism.js is self-hosted via this bundle (no CDN, no runtime network
 * request — PRODUCT_REQUIREMENTS.md NFR-6) with a curated set of grammars
 * covering the languages a documentation site actually needs. Prism only
 * ever rewrites the `<code>` element's inner markup; the line-number
 * sidebar rendered by `templates/partials/components/code.php` is a
 * separate sibling element it never touches.
 */

import Prism from 'prismjs';
import 'prismjs/components/prism-markup-templating';
import 'prismjs/components/prism-json';
import 'prismjs/components/prism-bash';
import 'prismjs/components/prism-typescript';
import 'prismjs/components/prism-jsx';
import 'prismjs/components/prism-tsx';
import 'prismjs/components/prism-php';
import 'prismjs/components/prism-python';
import 'prismjs/components/prism-sql';
import 'prismjs/components/prism-yaml';
import 'prismjs/components/prism-markdown';
import 'prismjs/components/prism-diff';

import { qsa } from './dom';

export function initHighlighting(): void {
	const blocks = qsa<HTMLElement>( '.kmd-code__pre code[class*="language-"]' );

	if ( 0 === blocks.length ) {
		return;
	}

	Prism.highlightAllUnder( document.body );
}
