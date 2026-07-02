/**
 * Accordion Item block editor — see `inc/Blocks/AccordionItemBlock.php`.
 * `title` inline via `RichText`, `open` via an Inspector `ToggleControl`,
 * body via InnerBlocks. Renders as a real `<details>` in the canvas too, so
 * the "starts expanded" toggle is genuinely previewable while editing.
 */

import { InspectorControls, RichText, useBlockProps, useInnerBlocksProps } from '@wordpress/block-editor';
import { registerBlockType } from '@wordpress/blocks';
import { PanelBody, ToggleControl } from '@wordpress/components';
import { createElement, Fragment } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import type { ReactNode } from 'react';

import { saveInnerBlocks } from '../../shared/innerBlocks';
import type { EditProps } from '../../shared/types';

interface AccordionItemAttributes {
	title: string;
	open: boolean;
}

function edit( { attributes, setAttributes }: EditProps<AccordionItemAttributes> ): ReactNode {
	const { title, open } = attributes;
	const blockProps = useBlockProps( { className: 'kmd-accordion__item' } );
	const innerBlocksProps = useInnerBlocksProps(
		{ className: 'kmd-accordion__content' },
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
				{ title: __( 'Accordion Item Settings', 'kmd-docs-pro' ) },
				createElement( ToggleControl, {
					label: __( 'Start expanded', 'kmd-docs-pro' ),
					checked: open,
					onChange: ( value: boolean ) => setAttributes( { open: value } ),
				} )
			)
		),
		createElement(
			'details',
			// Always rendered open in the canvas regardless of the `open`
			// attribute — an author needs to see/edit the content either way;
			// the attribute only controls the frontend's initial state.
			{ ...blockProps, open: true },
			createElement(
				'summary',
				{ className: 'kmd-accordion__trigger' },
				createElement( RichText, {
					tagName: 'span',
					className: 'kmd-accordion__title',
					placeholder: __( 'Section title…', 'kmd-docs-pro' ),
					value: title,
					onChange: ( value: string ) => setAttributes( { title: value } ),
					allowedFormats: [],
				} )
			),
			createElement( 'div', innerBlocksProps )
		)
	);
}

registerBlockType( 'kmd-docs-pro/accordion-item', {
	edit,
	save: saveInnerBlocks,
} );
