/**
 * Callout block editor (COMPONENT_LIBRARY.md #6) — see `inc/Blocks/CalloutBlock.php`
 * for the PHP/frontend half. `type` is edited via an Inspector `SelectControl`,
 * `title` inline via `RichText` (plain text only), and the body via InnerBlocks
 * so authors can nest any block inside a callout, matching the shortcode's
 * `do_shortcode()`-expanded flexibility.
 *
 * The editor preview intentionally omits the decorative per-type SVG icon
 * the frontend renders (`kmd-callout__icon`, sourced from `assets/icons/sprite.svg`,
 * which is inlined only into the reader's own HTML document — the block
 * editor canvas renders inside a separate iframe the sprite is never loaded
 * into). This is a deliberate scope decision, not an oversight — see
 * KNOWN_LIMITATIONS.md.
 */

import { InspectorControls, RichText, useBlockProps, useInnerBlocksProps } from '@wordpress/block-editor';
import { registerBlockType } from '@wordpress/blocks';
import { PanelBody, SelectControl } from '@wordpress/components';
import { createElement, Fragment } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import type { ReactNode } from 'react';

import { saveInnerBlocks } from '../../shared/innerBlocks';
import type { EditProps } from '../../shared/types';

interface CalloutAttributes {
	type: string;
	title: string;
}

const TYPE_OPTIONS = [
	{ label: __( 'Info', 'kmd-docs-pro' ), value: 'info' },
	{ label: __( 'Success', 'kmd-docs-pro' ), value: 'success' },
	{ label: __( 'Warning', 'kmd-docs-pro' ), value: 'warning' },
	{ label: __( 'Danger', 'kmd-docs-pro' ), value: 'danger' },
	{ label: __( 'Note', 'kmd-docs-pro' ), value: 'note' },
	{ label: __( 'Tip', 'kmd-docs-pro' ), value: 'tip' },
];

function edit( { attributes, setAttributes }: EditProps<CalloutAttributes> ): ReactNode {
	const { type, title } = attributes;
	const blockProps = useBlockProps( { className: `kmd-callout kmd-callout--${ type }` } );
	const innerBlocksProps = useInnerBlocksProps(
		{ className: 'kmd-callout__content' },
		{ templateLock: false }
	);

	return createElement(
		Fragment,
		null,
		createElement(
			InspectorControls,
			null,
			createElement(
				PanelBody,
				{ title: __( 'Callout Settings', 'kmd-docs-pro' ) },
				createElement( SelectControl, {
					label: __( 'Type', 'kmd-docs-pro' ),
					value: type,
					options: TYPE_OPTIONS,
					onChange: ( value: string ) => setAttributes( { type: value } ),
				} )
			)
		),
		createElement(
			'div',
			blockProps,
			createElement( 'div', { className: 'kmd-callout__body' },
				createElement( RichText, {
					tagName: 'p',
					className: 'kmd-callout__title',
					placeholder: __( 'Optional title…', 'kmd-docs-pro' ),
					value: title,
					onChange: ( value: string ) => setAttributes( { title: value } ),
					allowedFormats: [],
				} ),
				createElement( 'div', innerBlocksProps )
			)
		)
	);
}

registerBlockType( 'kmd-docs-pro/callout', {
	edit,
	save: saveInnerBlocks,
} );
