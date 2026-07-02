/**
 * Badge block editor (COMPONENT_LIBRARY.md #21) — see `inc/Blocks/BadgeBlock.php`.
 * A leaf block: `type` via an Inspector `SelectControl`, `label` inline via
 * `RichText` (plain text only, matching the shortcode's `wp_strip_all_tags()`
 * behavior on the server).
 */

import { InspectorControls, RichText, useBlockProps } from '@wordpress/block-editor';
import { registerBlockType } from '@wordpress/blocks';
import { PanelBody, SelectControl } from '@wordpress/components';
import { createElement, Fragment } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import type { ReactNode } from 'react';

import type { EditProps } from '../../shared/types';

interface BadgeAttributes {
	type: string;
	label: string;
}

const TYPE_OPTIONS = [
	{ label: __( 'Default', 'kmd-docs-pro' ), value: 'default' },
	{ label: __( 'New', 'kmd-docs-pro' ), value: 'new' },
	{ label: __( 'Beta', 'kmd-docs-pro' ), value: 'beta' },
	{ label: __( 'Deprecated', 'kmd-docs-pro' ), value: 'deprecated' },
	{ label: __( 'Success', 'kmd-docs-pro' ), value: 'success' },
	{ label: __( 'Warning', 'kmd-docs-pro' ), value: 'warning' },
	{ label: __( 'Danger', 'kmd-docs-pro' ), value: 'danger' },
];

function edit( { attributes, setAttributes }: EditProps<BadgeAttributes> ): ReactNode {
	const { type, label } = attributes;
	const blockProps = useBlockProps( { className: `kmd-badge kmd-badge--${ type }` } );

	return createElement(
		Fragment,
		null,
		createElement(
			InspectorControls,
			null,
			createElement(
				PanelBody,
				{ title: __( 'Badge Settings', 'kmd-docs-pro' ) },
				createElement( SelectControl, {
					label: __( 'Type', 'kmd-docs-pro' ),
					value: type,
					options: TYPE_OPTIONS,
					onChange: ( value: string ) => setAttributes( { type: value } ),
				} )
			)
		),
		createElement( RichText, {
			...blockProps,
			tagName: 'span',
			placeholder: __( 'Badge text…', 'kmd-docs-pro' ),
			value: label,
			onChange: ( value: string ) => setAttributes( { label: value } ),
			allowedFormats: [],
		} )
	);
}

registerBlockType( 'kmd-docs-pro/badge', {
	edit,
	save: () => null,
} );
