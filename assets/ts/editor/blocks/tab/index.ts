/**
 * Tab block editor — see `inc/Blocks/TabBlock.php`. `title` inline via
 * `RichText`, body via InnerBlocks.
 */

import { RichText, useBlockProps, useInnerBlocksProps } from '@wordpress/block-editor';
import { registerBlockType } from '@wordpress/blocks';
import { createElement } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import type { ReactNode } from 'react';

import { saveInnerBlocks } from '../../shared/innerBlocks';
import type { EditProps } from '../../shared/types';

interface TabAttributes {
	title: string;
}

function edit( { attributes, setAttributes }: EditProps<TabAttributes> ): ReactNode {
	const { title } = attributes;
	const blockProps = useBlockProps( { className: 'kmd-tab' } );
	const innerBlocksProps = useInnerBlocksProps(
		{ className: 'kmd-tab__content' },
		{ templateLock: false }
	);

	return createElement(
		'div',
		blockProps,
		createElement( RichText, {
			tagName: 'p',
			className: 'kmd-tab__title-editor',
			placeholder: __( 'Tab title…', 'kmd-docs-pro' ),
			value: title,
			onChange: ( value: string ) => setAttributes( { title: value } ),
			allowedFormats: [],
		} ),
		createElement( 'div', innerBlocksProps )
	);
}

registerBlockType( 'kmd-docs-pro/tab', {
	edit,
	save: saveInnerBlocks,
} );
