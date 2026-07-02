/**
 * Tabs block editor (COMPONENT_LIBRARY.md #15) — see `inc/Blocks/TabsBlock.php`.
 * No attributes; InnerBlocks restricted to {@link "kmd-docs-pro/tab"} children.
 *
 * The canvas preview renders tabs as plain stacked sections — the exact
 * same server-rendered, no-JS fallback the frontend starts from before
 * `assets/ts/frontend/tabs.ts` progressively enhances it into a tablist.
 * That enhancement script is frontend-only (never loaded into the editor),
 * so reimplementing the same tablist behavior a second time in React purely
 * for editor-preview cosmetics would duplicate real logic across two UI
 * frameworks for little practical gain — an author editing tab content
 * needs to see and edit every tab's content anyway, which stacked sections
 * already do.
 */

import { useBlockProps, useInnerBlocksProps } from '@wordpress/block-editor';
import { registerBlockType } from '@wordpress/blocks';
import { createElement } from '@wordpress/element';
import type { ReactNode } from 'react';

import { saveInnerBlocks } from '../../shared/innerBlocks';
import type { EditProps } from '../../shared/types';

const ALLOWED_BLOCKS = [ 'kmd-docs-pro/tab' ];
const TEMPLATE: Array<[ string, Record<string, unknown> ]> = [
	[ 'kmd-docs-pro/tab', {} ],
	[ 'kmd-docs-pro/tab', {} ],
];

function edit( _props: EditProps<Record<string, never>> ): ReactNode {
	const blockProps = useBlockProps( { className: 'kmd-tabs' } );
	const innerBlocksProps = useInnerBlocksProps( blockProps, {
		allowedBlocks: ALLOWED_BLOCKS,
		template: TEMPLATE,
		templateLock: false,
	} );

	return createElement( 'div', innerBlocksProps );
}

registerBlockType( 'kmd-docs-pro/tabs', {
	edit,
	save: saveInnerBlocks,
} );
