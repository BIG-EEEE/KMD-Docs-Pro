/**
 * Divider block editor (M5) — see `inc/Blocks/DividerBlock.php`. No content
 * at all, just two Inspector `SelectControl`s; the canvas preview is the
 * exact `<hr>` markup the frontend renders (same `kmd-divider` classes,
 * same `frontend-style` handle loaded into the editor iframe).
 */

import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { registerBlockType } from '@wordpress/blocks';
import { PanelBody, SelectControl } from '@wordpress/components';
import { createElement, Fragment } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import type { ReactNode } from 'react';

import type { EditProps } from '../../shared/types';

interface DividerAttributes {
	style: string;
	spacing: string;
}

const STYLE_OPTIONS = [
	{ label: __( 'Solid', 'kmd-docs-pro' ), value: 'solid' },
	{ label: __( 'Dashed', 'kmd-docs-pro' ), value: 'dashed' },
	{ label: __( 'Dotted', 'kmd-docs-pro' ), value: 'dotted' },
];

const SPACING_OPTIONS = [
	{ label: __( 'Small', 'kmd-docs-pro' ), value: 'sm' },
	{ label: __( 'Medium', 'kmd-docs-pro' ), value: 'md' },
	{ label: __( 'Large', 'kmd-docs-pro' ), value: 'lg' },
];

function edit( { attributes, setAttributes }: EditProps<DividerAttributes> ): ReactNode {
	const { style, spacing } = attributes;
	const blockProps = useBlockProps( { className: `kmd-divider kmd-divider--${ style } kmd-divider--${ spacing }` } );

	return createElement(
		Fragment,
		null,
		createElement(
			InspectorControls,
			null,
			createElement(
				PanelBody,
				{ title: __( 'Divider Settings', 'kmd-docs-pro' ) },
				createElement( SelectControl, {
					label: __( 'Style', 'kmd-docs-pro' ),
					value: style,
					options: STYLE_OPTIONS,
					onChange: ( value: string ) => setAttributes( { style: value } ),
				} ),
				createElement( SelectControl, {
					label: __( 'Spacing', 'kmd-docs-pro' ),
					value: spacing,
					options: SPACING_OPTIONS,
					onChange: ( value: string ) => setAttributes( { spacing: value } ),
				} )
			)
		),
		createElement( 'hr', blockProps )
	);
}

registerBlockType( 'kmd-docs-pro/divider', {
	edit,
	save: () => null,
} );
