/**
 * Table Row block editor — see `inc/Blocks/TableRowBlock.php`. No attributes
 * of its own; InnerBlocks is restricted to {@link "kmd-docs-pro/table-cell"}
 * children and pre-fills three empty cells on insert, matching the Card
 * Grid block's "start writing immediately" default.
 */

import { useBlockProps, useInnerBlocksProps } from '@wordpress/block-editor';
import { registerBlockType } from '@wordpress/blocks';
import { createElement } from '@wordpress/element';
import type { ReactNode } from 'react';

import { saveInnerBlocks } from '../../shared/innerBlocks';

const ALLOWED_BLOCKS = [ 'kmd-docs-pro/table-cell' ];
const TEMPLATE: Array<[ string, Record<string, unknown> ]> = [
	[ 'kmd-docs-pro/table-cell', {} ],
	[ 'kmd-docs-pro/table-cell', {} ],
	[ 'kmd-docs-pro/table-cell', {} ],
];

function edit(): ReactNode {
	const blockProps = useBlockProps( { className: 'kmd-table-row-editor' } );
	const innerBlocksProps = useInnerBlocksProps( blockProps, {
		allowedBlocks: ALLOWED_BLOCKS,
		template: TEMPLATE,
		templateLock: false,
		orientation: 'horizontal',
	} );

	return createElement( 'div', innerBlocksProps );
}

registerBlockType( 'kmd-docs-pro/table-row', {
	edit,
	save: saveInnerBlocks,
} );
