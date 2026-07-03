/**
 * Card block editor (COMPONENT_LIBRARY.md #17) — see `inc/Blocks/CardBlock.php`.
 * `title`/`url` are Inspector `TextControl`s; `icon` is a plain sprite-icon-name
 * text field (rendered via `Support\IconHelper` against the plugin's own SVG
 * sprite, ROADMAP.md M11 "Icons"), matching the same UX `Admin\DocumentMetaBox`
 * already uses elsewhere in this plugin, rather than inventing a separate
 * icon-picker convention. The description is InnerBlocks content.
 */

import { InspectorControls, useBlockProps, useInnerBlocksProps } from '@wordpress/block-editor';
import { registerBlockType } from '@wordpress/blocks';
import { PanelBody, TextControl } from '@wordpress/components';
import { createElement, Fragment } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import type { ReactNode } from 'react';

import { saveInnerBlocks } from '../../shared/innerBlocks';
import type { EditProps } from '../../shared/types';

interface CardAttributes {
	title: string;
	icon: string;
	url: string;
}

function edit( { attributes, setAttributes }: EditProps<CardAttributes> ): ReactNode {
	const { title, icon, url } = attributes;
	const blockProps = useBlockProps( { className: 'kmd-card' } );
	const innerBlocksProps = useInnerBlocksProps(
		{ className: 'kmd-card__content' },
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
				{ title: __( 'Card Settings', 'kmd-docs-pro' ) },
				createElement( TextControl, {
					label: __( 'Title', 'kmd-docs-pro' ),
					value: title,
					onChange: ( value: string ) => setAttributes( { title: value } ),
				} ),
				createElement( TextControl, {
					label: __( 'Icon (sprite icon name)', 'kmd-docs-pro' ),
					value: icon,
					onChange: ( value: string ) => setAttributes( { icon: value } ),
				} ),
				createElement( TextControl, {
					label: __( 'Link URL', 'kmd-docs-pro' ),
					type: 'url',
					value: url,
					onChange: ( value: string ) => setAttributes( { url: value } ),
				} )
			)
		),
		createElement(
			'div',
			blockProps,
			title
				? createElement( 'p', { className: 'kmd-card__title' }, title )
				: null,
			createElement( 'div', innerBlocksProps )
		)
	);
}

registerBlockType( 'kmd-docs-pro/card', {
	edit,
	save: saveInnerBlocks,
} );
