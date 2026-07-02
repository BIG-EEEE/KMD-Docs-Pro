/**
 * Code block editor (COMPONENT_LIBRARY.md #13) — see `inc/Blocks/CodeBlock.php`.
 * A leaf block: `lang`/`label`/`showLineNumbers`/`highlightLines`/`wrap` are
 * Inspector controls, `code` is edited via `@wordpress/block-editor`'s
 * `PlainText` — the same component core's own `core/code` block uses for
 * exactly this reason: it preserves whitespace/newlines verbatim and never
 * applies rich-text formatting, unlike `RichText`.
 *
 * The language list matches exactly what `assets/ts/frontend/highlight.ts`
 * imports (plus `markup`/`css`/`javascript`/`clike`, bundled into Prism's
 * base package entry — see AI_MEMORY.md D-026).
 */

import { InspectorControls, PlainText, useBlockProps } from '@wordpress/block-editor';
import { registerBlockType } from '@wordpress/blocks';
import { PanelBody, SelectControl, TextControl, ToggleControl } from '@wordpress/components';
import { createElement, Fragment } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import type { ReactNode } from 'react';

import type { EditProps } from '../../shared/types';

interface CodeAttributes {
	lang: string;
	label: string;
	code: string;
	showLineNumbers: boolean;
	highlightLines: string;
	wrap: boolean;
}

const LANGUAGE_OPTIONS = [
	{ label: __( 'Plain Text', 'kmd-docs-pro' ), value: 'text' },
	{ label: 'Bash / Shell', value: 'bash' },
	{ label: 'CSS', value: 'css' },
	{ label: 'Diff', value: 'diff' },
	{ label: 'HTML / XML', value: 'markup' },
	{ label: 'JavaScript', value: 'javascript' },
	{ label: 'JSON', value: 'json' },
	{ label: 'JSX', value: 'jsx' },
	{ label: 'Markdown', value: 'markdown' },
	{ label: 'PHP', value: 'php' },
	{ label: 'Python', value: 'python' },
	{ label: 'SQL', value: 'sql' },
	{ label: 'TSX', value: 'tsx' },
	{ label: 'TypeScript', value: 'typescript' },
	{ label: 'YAML', value: 'yaml' },
];

function edit( { attributes, setAttributes }: EditProps<CodeAttributes> ): ReactNode {
	const { lang, label, code, showLineNumbers, highlightLines, wrap } = attributes;
	const blockProps = useBlockProps( { className: 'kmd-code' } );

	return createElement(
		Fragment,
		null,
		createElement(
			InspectorControls,
			null,
			createElement(
				PanelBody,
				{ title: __( 'Code Settings', 'kmd-docs-pro' ) },
				createElement( SelectControl, {
					label: __( 'Language', 'kmd-docs-pro' ),
					value: lang,
					options: LANGUAGE_OPTIONS,
					onChange: ( value: string ) => setAttributes( { lang: value } ),
				} ),
				createElement( TextControl, {
					label: __( 'Filename / label', 'kmd-docs-pro' ),
					value: label,
					onChange: ( value: string ) => setAttributes( { label: value } ),
				} ),
				createElement( ToggleControl, {
					label: __( 'Show line numbers', 'kmd-docs-pro' ),
					checked: showLineNumbers,
					onChange: ( value: boolean ) => setAttributes( { showLineNumbers: value } ),
				} ),
				createElement( TextControl, {
					label: __( 'Highlighted lines', 'kmd-docs-pro' ),
					help: __( 'e.g. 1,3-5', 'kmd-docs-pro' ),
					value: highlightLines,
					onChange: ( value: string ) => setAttributes( { highlightLines: value } ),
				} ),
				createElement( ToggleControl, {
					label: __( 'Wrap long lines', 'kmd-docs-pro' ),
					checked: wrap,
					onChange: ( value: boolean ) => setAttributes( { wrap: value } ),
				} )
			)
		),
		createElement(
			'div',
			blockProps,
			createElement(
				'div',
				{ className: 'kmd-code__toolbar' },
				createElement( 'span', { className: 'kmd-code__lang' }, lang )
			),
			createElement(
				'div',
				{ className: 'kmd-code__scroll' },
				createElement( PlainText, {
					className: 'kmd-code__pre kmd-code__editor-textarea',
					placeholder: __( 'Paste or type code…', 'kmd-docs-pro' ),
					value: code,
					onChange: ( value: string ) => setAttributes( { code: value } ),
				} )
			)
		)
	);
}

registerBlockType( 'kmd-docs-pro/code', {
	edit,
	save: () => null,
} );
