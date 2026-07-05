/**
 * Table block editor — see `inc/Blocks/TableBlock.php`. Header labels are
 * edited as one pipe-separated text field (`Name|Type|Default`), mirroring
 * the `[kmd_table headers="Name|Type|Default"]` shortcode's own convention
 * rather than inventing a separate repeatable-field UI. Caption and the
 * striped/sticky-header toggles are plain Inspector controls; InnerBlocks
 * is restricted to {@link "kmd-docs-pro/table-row"} children.
 */

import { InspectorControls, useBlockProps, useInnerBlocksProps } from '@wordpress/block-editor';
import { registerBlockType } from '@wordpress/blocks';
import { PanelBody, TextControl, ToggleControl } from '@wordpress/components';
import { createElement, Fragment } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import type { ReactNode } from 'react';

import { saveInnerBlocks } from '../../shared/innerBlocks';
import type { EditProps } from '../../shared/types';

interface TableAttributes {
	headers: string[];
	caption: string;
	striped: boolean;
	stickyHeader: boolean;
}

const ALLOWED_BLOCKS = [ 'kmd-docs-pro/table-row' ];
const TEMPLATE: Array<[ string, Record<string, unknown> ]> = [ [ 'kmd-docs-pro/table-row', {} ] ];

function edit( { attributes, setAttributes }: EditProps<TableAttributes> ): ReactNode {
	const { headers, caption, striped, stickyHeader } = attributes;
	const blockProps = useBlockProps( { className: 'kmd-table' } );
	const innerBlocksProps = useInnerBlocksProps(
		{ className: 'kmd-table-wrap' },
		{
			allowedBlocks: ALLOWED_BLOCKS,
			template: TEMPLATE,
			templateLock: false,
		}
	);

	return createElement(
		Fragment,
		null,
		createElement(
			InspectorControls,
			null,
			createElement(
				PanelBody,
				{ title: __( 'Table Settings', 'kmd-docs-pro' ) },
				createElement( TextControl, {
					label: __( 'Header labels (pipe-separated)', 'kmd-docs-pro' ),
					value: headers.join( '|' ),
					placeholder: __( 'Name|Type|Default', 'kmd-docs-pro' ),
					onChange: ( value: string ) =>
						setAttributes( {
							headers: value
								.split( '|' )
								.map( ( label ) => label.trim() )
								.filter( ( label ) => '' !== label ),
						} ),
				} ),
				createElement( TextControl, {
					label: __( 'Caption', 'kmd-docs-pro' ),
					value: caption,
					onChange: ( value: string ) => setAttributes( { caption: value } ),
				} ),
				createElement( ToggleControl, {
					label: __( 'Striped rows', 'kmd-docs-pro' ),
					checked: striped,
					onChange: ( value: boolean ) => setAttributes( { striped: value } ),
				} ),
				createElement( ToggleControl, {
					label: __( 'Sticky header', 'kmd-docs-pro' ),
					checked: stickyHeader,
					onChange: ( value: boolean ) => setAttributes( { stickyHeader: value } ),
				} )
			)
		),
		createElement(
			'figure',
			blockProps,
			headers.length > 0
				? createElement( 'div', { className: 'kmd-table-headers-preview' }, headers.join( ' | ' ) )
				: null,
			createElement( 'div', innerBlocksProps )
		)
	);
}

registerBlockType( 'kmd-docs-pro/table', {
	edit,
	save: saveInnerBlocks,
} );
