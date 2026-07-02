/**
 * Code Group block editor (COMPONENT_LIBRARY.md #14) — see `inc/Blocks/CodeGroupBlock.php`.
 * InnerBlocks restricted to {@link "kmd-docs-pro/code"} children, pre-filled
 * with two Code blocks. Same stacked-sections editor-preview rationale as
 * Tabs (see `assets/ts/editor/blocks/tabs/index.ts`).
 */

import { useBlockProps, useInnerBlocksProps } from '@wordpress/block-editor';
import { registerBlockType } from '@wordpress/blocks';
import { createElement } from '@wordpress/element';
import type { ReactNode } from 'react';

import { saveInnerBlocks } from '../../shared/innerBlocks';
import type { EditProps } from '../../shared/types';

const ALLOWED_BLOCKS = [ 'kmd-docs-pro/code' ];
const TEMPLATE: Array<[ string, Record<string, unknown> ]> = [
	[ 'kmd-docs-pro/code', { lang: 'bash', label: 'npm' } ],
	[ 'kmd-docs-pro/code', { lang: 'bash', label: 'yarn' } ],
];

function edit( _props: EditProps<Record<string, never>> ): ReactNode {
	const blockProps = useBlockProps( { className: 'kmd-codegroup' } );
	const innerBlocksProps = useInnerBlocksProps( blockProps, {
		allowedBlocks: ALLOWED_BLOCKS,
		template: TEMPLATE,
		templateLock: false,
	} );

	return createElement( 'div', innerBlocksProps );
}

registerBlockType( 'kmd-docs-pro/code-group', {
	edit,
	save: saveInnerBlocks,
} );
