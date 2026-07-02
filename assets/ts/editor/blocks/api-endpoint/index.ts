/**
 * API Endpoint block editor (COMPONENT_LIBRARY.md #22) — see `inc/Blocks/ApiEndpointBlock.php`.
 * `method`/`path`/`auth` are Inspector controls; the body is unrestricted
 * InnerBlocks content — compose headers/parameters/request/response/status
 * codes from a Code Group, a table, and paragraphs, rather than dedicated
 * structured sub-fields (see the PHP class's docblock for why).
 */

import { InspectorControls, useBlockProps, useInnerBlocksProps } from '@wordpress/block-editor';
import { registerBlockType } from '@wordpress/blocks';
import { PanelBody, SelectControl, TextControl } from '@wordpress/components';
import { createElement, Fragment } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import type { ReactNode } from 'react';

import { saveInnerBlocks } from '../../shared/innerBlocks';
import type { EditProps } from '../../shared/types';

interface ApiEndpointAttributes {
	method: string;
	path: string;
	auth: string;
}

const METHOD_OPTIONS = [ 'GET', 'POST', 'PUT', 'PATCH', 'DELETE' ].map( ( method ) => ( { label: method, value: method } ) );

function edit( { attributes, setAttributes }: EditProps<ApiEndpointAttributes> ): ReactNode {
	const { method, path, auth } = attributes;
	const blockProps = useBlockProps( { className: 'kmd-api' } );
	const innerBlocksProps = useInnerBlocksProps(
		{ className: 'kmd-api__content' },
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
				{ title: __( 'API Endpoint Settings', 'kmd-docs-pro' ) },
				createElement( SelectControl, {
					label: __( 'Method', 'kmd-docs-pro' ),
					value: method,
					options: METHOD_OPTIONS,
					onChange: ( value: string ) => setAttributes( { method: value } ),
				} ),
				createElement( TextControl, {
					label: __( 'Path', 'kmd-docs-pro' ),
					value: path,
					placeholder: '/api/v1/documents',
					onChange: ( value: string ) => setAttributes( { path: value } ),
				} ),
				createElement( TextControl, {
					label: __( 'Auth label', 'kmd-docs-pro' ),
					value: auth,
					placeholder: __( 'e.g. Bearer token', 'kmd-docs-pro' ),
					onChange: ( value: string ) => setAttributes( { auth: value } ),
				} )
			)
		),
		createElement(
			'div',
			blockProps,
			createElement(
				'div',
				{ className: 'kmd-api__row' },
				createElement( 'span', { className: `kmd-api__method kmd-api__method--${ method.toLowerCase() }` }, method ),
				createElement( 'code', { className: 'kmd-api__path' }, path || __( '/path', 'kmd-docs-pro' ) )
			),
			createElement( 'div', innerBlocksProps )
		)
	);
}

registerBlockType( 'kmd-docs-pro/api-endpoint', {
	edit,
	save: saveInnerBlocks,
} );
