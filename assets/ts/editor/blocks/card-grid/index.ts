/**
 * Card Grid block editor (COMPONENT_LIBRARY.md #17) — see `inc/Blocks/CardGridBlock.php`.
 * `columns` via an Inspector `RangeControl`; InnerBlocks is restricted to
 * {@link "kmd-docs-pro/card"} children (matching the shortcode's implicit
 * `[kmd_card]`-only contract) and pre-fills three empty Card blocks on
 * insert — a "start writing immediately" default that feels closer to
 * Notion/GitBook than an empty canvas.
 */

import { InspectorControls, useBlockProps, useInnerBlocksProps } from '@wordpress/block-editor';
import { registerBlockType } from '@wordpress/blocks';
import { PanelBody, RangeControl } from '@wordpress/components';
import { createElement, Fragment } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import type { ReactNode } from 'react';

import { saveInnerBlocks } from '../../shared/innerBlocks';
import type { EditProps } from '../../shared/types';

interface CardGridAttributes {
	columns: number;
}

const ALLOWED_BLOCKS = [ 'kmd-docs-pro/card' ];
const TEMPLATE: Array<[ string, Record<string, unknown> ]> = [
	[ 'kmd-docs-pro/card', {} ],
	[ 'kmd-docs-pro/card', {} ],
	[ 'kmd-docs-pro/card', {} ],
];

function edit( { attributes, setAttributes }: EditProps<CardGridAttributes> ): ReactNode {
	const { columns } = attributes;
	const blockProps = useBlockProps( { className: `kmd-cardgrid kmd-cardgrid--cols-${ columns }` } );
	const innerBlocksProps = useInnerBlocksProps( blockProps, {
		allowedBlocks: ALLOWED_BLOCKS,
		template: TEMPLATE,
		templateLock: false,
		orientation: 'horizontal',
	} );

	return createElement(
		Fragment,
		null,
		createElement(
			InspectorControls,
			null,
			createElement(
				PanelBody,
				{ title: __( 'Card Grid Settings', 'kmd-docs-pro' ) },
				createElement( RangeControl, {
					label: __( 'Columns', 'kmd-docs-pro' ),
					value: columns,
					min: 2,
					max: 4,
					onChange: ( value: number | undefined ) => setAttributes( { columns: value ?? 3 } ),
				} )
			)
		),
		createElement( 'div', innerBlocksProps )
	);
}

registerBlockType( 'kmd-docs-pro/card-grid', {
	edit,
	save: saveInnerBlocks,
} );
