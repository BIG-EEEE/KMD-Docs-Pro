/**
 * Minimal, self-authored ambient type declarations for `@wordpress/blocks`
 * and `@wordpress/block-editor` — both ship with no bundled `.d.ts` files at
 * the versions this project installs (verified: neither package's
 * `package.json` declares a `types` field, and no DefinitelyTyped
 * `@types/wordpress__*` package is known to exist for them either).
 *
 * Rather than depending on an unverified third-party types package, this
 * declares EXACTLY the symbols `assets/ts/editor/**` actually imports, typed
 * to match this project's own usage — narrower than the real packages'
 * runtime surface, but honest and fully accurate for what this codebase
 * calls. Component-shaped exports return React's `ReactNode` (matching
 * `@wordpress/element`'s own bundled types, which alias React's real
 * `createElement` — `@types/react` is transitively installed, so this
 * resolves for real, not a guess), referenced via the inline `import('react')`
 * type form rather than a top-level `import` statement — this file must stay
 * free of top-level imports/exports, since adding one turns these
 * `declare module` blocks from fresh ambient module declarations into module
 * *augmentations* (which fail for a module with no other declaration to
 * augment). Extend this file (never widen with `any`) if a future block
 * needs another symbol from either package.
 *
 * `@wordpress/element`, `@wordpress/components`, and `@wordpress/i18n` DO
 * ship their own types at the installed versions, so they need no shim here.
 */

declare module '@wordpress/blocks' {
	export interface BlockEditPropsShape<Attributes> {
		attributes: Attributes;
		setAttributes: ( attributes: Partial<Attributes> ) => void;
		clientId: string;
	}

	export interface BlockConfiguration<Attributes = Record<string, unknown>> {
		edit?: ( props: BlockEditPropsShape<Attributes> ) => import( 'react' ).ReactNode;
		save?: ( props: { attributes: Attributes } ) => import( 'react' ).ReactNode;
	}

	export function registerBlockType<Attributes = Record<string, unknown>>(
		name: string,
		settings: BlockConfiguration<Attributes>
	): unknown;
}

declare module '@wordpress/block-editor' {
	export interface BlockPropsInput {
		className?: string;
		[ key: string ]: unknown;
	}

	export type BlockProps = Record<string, unknown>;

	export function useBlockProps( props?: BlockPropsInput ): BlockProps;

	export interface InnerBlocksTemplateItem extends Array<unknown> {
		0: string;
		1: Record<string, unknown>;
	}

	export interface InnerBlocksOptions {
		allowedBlocks?: string[];
		template?: InnerBlocksTemplateItem[];
		templateLock?: false | 'all' | 'insert' | 'contentOnly';
		orientation?: 'horizontal' | 'vertical';
	}

	export function useInnerBlocksProps( props?: BlockPropsInput | BlockProps, options?: InnerBlocksOptions ): BlockProps;

	export interface InnerBlocksComponent {
		( props?: InnerBlocksOptions ): import( 'react' ).ReactNode;
		Content: () => import( 'react' ).ReactNode;
	}

	export const InnerBlocks: InnerBlocksComponent;

	export function InspectorControls( props: { children?: import( 'react' ).ReactNode } ): import( 'react' ).ReactNode;

	export interface RichTextProps {
		tagName?: string;
		className?: string;
		value: string;
		onChange: ( value: string ) => void;
		placeholder?: string;
		allowedFormats?: string[];
		[ key: string ]: unknown;
	}

	export function RichText( props: RichTextProps ): import( 'react' ).ReactNode;

	export interface PlainTextProps {
		className?: string;
		value: string;
		onChange: ( value: string ) => void;
		placeholder?: string;
		[ key: string ]: unknown;
	}

	export function PlainText( props: PlainTextProps ): import( 'react' ).ReactNode;
}
