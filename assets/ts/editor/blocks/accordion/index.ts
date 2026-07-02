/**
 * Accordion block editor (COMPONENT_LIBRARY.md #9) — see `inc/Blocks/AccordionBlock.php`.
 * No attributes of its own; InnerBlocks restricted to
 * {@link "kmd-docs-pro/accordion-item"} children, pre-filled with two items.
 */

import { useBlockProps, useInnerBlocksProps } from '@wordpress/block-editor';
import { registerBlockType } from '@wordpress/blocks';
import { createElement } from '@wordpress/element';
import type { ReactNode } from 'react';

import { saveInnerBlocks } from '../../shared/innerBlocks';
import type { EditProps } from '../../shared/types';

const ALLOWED_BLOCKS = [ 'kmd-docs-pro/accordion-item' ];
const TEMPLATE: Array<[ string, Record<string, unknown> ]> = [
	[ 'kmd-docs-pro/accordion-item', {} ],
	[ 'kmd-docs-pro/accordion-item', {} ],
];

function edit( _props: EditProps<Record<string, never>> ): ReactNode {
	const blockProps = useBlockProps( { className: 'kmd-accordion' } );
	const innerBlocksProps = useInnerBlocksProps( blockProps, {
		allowedBlocks: ALLOWED_BLOCKS,
		template: TEMPLATE,
		templateLock: false,
	} );

	return createElement( 'div', innerBlocksProps );
}

registerBlockType( 'kmd-docs-pro/accordion', {
	edit,
	save: saveInnerBlocks,
} );
