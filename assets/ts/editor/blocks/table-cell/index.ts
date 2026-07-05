/**
 * Table Cell block editor — see `inc/Blocks/TableCellBlock.php`. `align` is
 * an Inspector `SelectControl`; the cell body is InnerBlocks content, same
 * shape as the Card block's description area.
 */

import { InspectorControls, useBlockProps, useInnerBlocksProps } from '@wordpress/block-editor';
import { registerBlockType } from '@wordpress/blocks';
import { PanelBody, SelectControl } from '@wordpress/components';
import { createElement, Fragment } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import type { ReactNode } from 'react';

import { saveInnerBlocks } from '../../shared/innerBlocks';
import type { EditProps } from '../../shared/types';

interface TableCellAttributes {
	align: string;
}

const ALIGN_OPTIONS = [
	{ label: __( 'Left', 'kmd-docs-pro' ), value: 'left' },
	{ label: __( 'Center', 'kmd-docs-pro' ), value: 'center' },
	{ label: __( 'Right', 'kmd-docs-pro' ), value: 'right' },
];

function edit( { attributes, setAttributes }: EditProps<TableCellAttributes> ): ReactNode {
	const { align } = attributes;
	const blockProps = useBlockProps( { className: 'kmd-table-cell-editor' } );
	const innerBlocksProps = useInnerBlocksProps( blockProps, { templateLock: false } );

	return createElement(
		Fragment,
		null,
		createElement(
			InspectorControls,
			null,
			createElement(
				PanelBody,
				{ title: __( 'Cell Settings', 'kmd-docs-pro' ) },
				createElement( SelectControl, {
					label: __( 'Alignment', 'kmd-docs-pro' ),
					value: align,
					options: ALIGN_OPTIONS,
					onChange: ( value: string ) => setAttributes( { align: value } ),
				} )
			)
		),
		createElement( 'div', innerBlocksProps )
	);
}

registerBlockType( 'kmd-docs-pro/table-cell', {
	edit,
	save: saveInnerBlocks,
} );
