/**
 * Minimal, self-contained typing for a block's `edit()` props — deliberately
 * NOT imported from `@wordpress/blocks`'s own (much wider) `BlockEditProps`
 * generic: every real edit-prop object WordPress passes in has at least
 * these fields, and TypeScript's structural typing accepts a wider real
 * object wherever this narrower shape is declared, so this stays accurate
 * without depending on the exact shape of third-party generic types this
 * project doesn't control.
 */

export interface EditProps<Attributes> {
	attributes: Attributes;
	setAttributes: ( attributes: Partial<Attributes> ) => void;
	clientId: string;
}
