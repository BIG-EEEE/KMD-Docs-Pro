/**
 * Button block editor — see `inc/Blocks/ButtonBlock.php`. A simple leaf
 * block (no InnerBlocks, matching the Divider block's shape): `label` is
 * edited inline via `RichText` (plain text only), everything else is an
 * Inspector control.
 */

import { InspectorControls, RichText, useBlockProps } from '@wordpress/block-editor';
import { registerBlockType } from '@wordpress/blocks';
import { PanelBody, SelectControl, TextControl, ToggleControl } from '@wordpress/components';
import { createElement, Fragment } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import type { ReactNode } from 'react';

import type { EditProps } from '../../shared/types';

interface ButtonAttributes {
	url: string;
	label: string;
	variant: string;
	size: string;
	icon: string;
	target: boolean;
}

const VARIANT_OPTIONS = [
	{ label: __( 'Primary', 'kmd-docs-pro' ), value: 'primary' },
	{ label: __( 'Secondary', 'kmd-docs-pro' ), value: 'secondary' },
	{ label: __( 'Ghost', 'kmd-docs-pro' ), value: 'ghost' },
];

const SIZE_OPTIONS = [
	{ label: __( 'Medium', 'kmd-docs-pro' ), value: 'md' },
	{ label: __( 'Small', 'kmd-docs-pro' ), value: 'sm' },
];

function edit( { attributes, setAttributes }: EditProps<ButtonAttributes> ): ReactNode {
	const { url, label, variant, size, icon, target } = attributes;
	const blockProps = useBlockProps( {
		className: `kmd-button kmd-button--${ variant } kmd-button--${ size }`,
	} );

	return createElement(
		Fragment,
		null,
		createElement(
			InspectorControls,
			null,
			createElement(
				PanelBody,
				{ title: __( 'Button Settings', 'kmd-docs-pro' ) },
				createElement( TextControl, {
					label: __( 'Link URL', 'kmd-docs-pro' ),
					type: 'url',
					value: url,
					onChange: ( value: string ) => setAttributes( { url: value } ),
				} ),
				createElement( SelectControl, {
					label: __( 'Variant', 'kmd-docs-pro' ),
					value: variant,
					options: VARIANT_OPTIONS,
					onChange: ( value: string ) => setAttributes( { variant: value } ),
				} ),
				createElement( SelectControl, {
					label: __( 'Size', 'kmd-docs-pro' ),
					value: size,
					options: SIZE_OPTIONS,
					onChange: ( value: string ) => setAttributes( { size: value } ),
				} ),
				createElement( TextControl, {
					label: __( 'Icon (icon name)', 'kmd-docs-pro' ),
					value: icon,
					onChange: ( value: string ) => setAttributes( { icon: value } ),
				} ),
				createElement( ToggleControl, {
					label: __( 'Open in new tab', 'kmd-docs-pro' ),
					checked: target,
					onChange: ( value: boolean ) => setAttributes( { target: value } ),
				} )
			)
		),
		createElement(
			'a',
			blockProps,
			createElement( RichText, {
				tagName: 'span',
				placeholder: __( 'Button label…', 'kmd-docs-pro' ),
				value: label,
				onChange: ( value: string ) => setAttributes( { label: value } ),
				allowedFormats: [],
			} )
		)
	);
}

registerBlockType( 'kmd-docs-pro/button', {
	edit,
	save: () => null,
} );
