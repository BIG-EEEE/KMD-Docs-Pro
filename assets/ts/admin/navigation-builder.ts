/**
 * Sidebar Builder (ROADMAP.md M8): a drag-and-drop editor over
 * `Services\NavigationBuilder`'s per-version override tree. Vanilla
 * TypeScript, no third-party sortable library — drag position is resolved
 * by comparing the pointer's Y coordinate against the thirds of the
 * hovered row (top third = insert before, middle third = nest as a child,
 * bottom third = insert after), the same interaction shape WordPress
 * core's own nav-menu editor uses.
 *
 * Reordering is drag-and-drop only; every other capability (add/remove a
 * node, hide it, edit its label/URL, save/reset) works without JS-driven
 * drag at all, so a user who can't complete a drag gesture is never
 * blocked from managing navigation.
 */

import { qs, ta } from '../frontend/dom';

interface NavNode {
	type: 'document' | 'category' | 'link' | 'heading';
	id: number;
	label: string;
	url: string;
	icon: string;
	hidden: boolean;
	children: NavNode[];
}

interface PickerOption {
	id: number;
	label: string;
}

function isNavNode( value: unknown ): value is NavNode {
	return null !== value && 'object' === typeof value;
}

function normalizeTree( value: unknown ): NavNode[] {
	if ( ! Array.isArray( value ) ) {
		return [];
	}

	return value.filter( isNavNode ).map( ( raw ) => ( {
		type: raw.type ?? 'document',
		id: Number( raw.id ?? 0 ),
		label: String( raw.label ?? '' ),
		url: String( raw.url ?? '' ),
		icon: String( raw.icon ?? '' ),
		hidden: Boolean( raw.hidden ),
		children: normalizeTree( raw.children ),
	} ) );
}

function parseJsonAttr<T>( el: HTMLElement, attr: string, fallback: T ): T {
	try {
		const raw = el.getAttribute( attr );

		return null !== raw ? ( JSON.parse( raw ) as T ) : fallback;
	} catch {
		return fallback;
	}
}

export function initNavigationBuilder(): void {
	const rootOrNull = qs<HTMLElement>( '#kmd-nav-builder' );

	if ( null === rootOrNull ) {
		return;
	}

	const root: HTMLElement = rootOrNull;

	const tree = normalizeTree( parseJsonAttr<unknown>( root, 'data-tree', [] ) );
	const documents = parseJsonAttr<PickerOption[]>( root, 'data-documents', [] );
	const categories = parseJsonAttr<PickerOption[]>( root, 'data-categories', [] );
	const saveUrl = root.dataset.saveUrl ?? '';
	const nonceField = root.dataset.nonceField ?? '_kmd_nonce';
	const nonceValue = root.dataset.nonceValue ?? '';

	let dragPath: number[] | null = null;

	function findParentAndList( path: number[] ): { list: NavNode[]; index: number } | null {
		if ( 0 === path.length ) {
			return null;
		}

		let list = tree;

		for ( let i = 0; i < path.length - 1; i++ ) {
			const index = path[ i ];
			const node = undefined !== index ? list[ index ] : undefined;

			if ( undefined === node ) {
				return null;
			}

			list = node.children;
		}

		const lastIndex = path[ path.length - 1 ];

		return undefined !== lastIndex ? { list, index: lastIndex } : null;
	}

	function moveNode( from: number[], to: number[], position: 'before' | 'after' | 'inside' ): void {
		const source = findParentAndList( from );

		if ( null === source ) {
			return;
		}

		const [ moved ] = source.list.splice( source.index, 1 );

		if ( undefined === moved ) {
			return;
		}

		// Adjust the target path if it was after the removed node in the same list.
		const adjustedTo = to.slice();
		const targetParent = findParentAndList( adjustedTo );

		if ( 'inside' === position ) {
			const target = targetParent?.list[ targetParent.index ];
			target?.children.push( moved );
			render();
			return;
		}

		if ( null === targetParent ) {
			tree.push( moved );
			render();
			return;
		}

		const insertAt = 'after' === position ? targetParent.index + 1 : targetParent.index;
		targetParent.list.splice( insertAt, 0, moved );
		render();
	}

	function removeAtPath( path: number[] ): void {
		const target = findParentAndList( path );
		target?.list.splice( target.index, 1 );
		render();
	}

	/**
	 * Swap a node with its previous/next sibling — a fully keyboard-operable
	 * (button + Enter/Space) alternative to drag-and-drop for the common
	 * "reorder within the same level" case. Re-nesting (moving a node to a
	 * different parent) is drag-only; see KNOWN_LIMITATIONS.md.
	 */
	function moveWithinSiblings( path: number[], direction: -1 | 1 ): void {
		const target = findParentAndList( path );

		if ( null === target ) {
			return;
		}

		const swapWith = target.index + direction;

		if ( swapWith < 0 || swapWith >= target.list.length ) {
			return;
		}

		const a = target.list[ target.index ];
		const b = target.list[ swapWith ];

		if ( undefined === a || undefined === b ) {
			return;
		}

		target.list[ target.index ] = b;
		target.list[ swapWith ] = a;
		render();
	}

	/**
	 * Nest a node under its immediately preceding sibling — the keyboard
	 * equivalent of dragging a row onto the "middle third" of the row above
	 * it. Together with {@see outdentNode()} this makes cross-level moves
	 * (re-nesting) fully keyboard-operable, closing the one gap the
	 * drag-and-drop-only design otherwise left (WCAG 2.1.1).
	 */
	function indentNode( path: number[] ): void {
		const ownIndex = path[ path.length - 1 ];

		if ( undefined === ownIndex || ownIndex < 1 ) {
			return;
		}

		const newParentPath = [ ...path.slice( 0, -1 ), ownIndex - 1 ];
		moveNode( path, newParentPath, 'inside' );
	}

	/**
	 * Move a node out from under its parent to become the parent's next
	 * sibling — the keyboard equivalent of dragging a nested row out to the
	 * level above it.
	 */
	function outdentNode( path: number[] ): void {
		if ( path.length < 2 ) {
			return;
		}

		const parentPath = path.slice( 0, -1 );
		moveNode( path, parentPath, 'after' );
	}

	function buildNodeElement( node: NavNode, path: number[] ): HTMLLIElement {
		const li = document.createElement( 'li' );
		li.className = 'kmd-nav-builder__node';

		const row = document.createElement( 'div' );
		row.className = 'kmd-nav-builder__row';
		row.draggable = true;
		row.dataset.path = path.join( '-' );

		const handle = document.createElement( 'span' );
		handle.className = 'kmd-nav-builder__handle';
		handle.setAttribute( 'aria-hidden', 'true' );
		handle.innerHTML = '<svg width="14" height="14"><use href="#kmd-icon-grip"></use></svg>';
		row.appendChild( handle );

		const typeBadge = document.createElement( 'span' );
		typeBadge.className = 'kmd-badge kmd-nav-builder__type';
		typeBadge.textContent = node.type;
		row.appendChild( typeBadge );

		if ( 'link' === node.type || 'heading' === node.type ) {
			const labelInput = document.createElement( 'input' );
			labelInput.type = 'text';
			labelInput.value = node.label;
			labelInput.className = 'kmd-nav-builder__label-input';
			labelInput.addEventListener( 'input', () => {
				node.label = labelInput.value;
			} );
			row.appendChild( labelInput );

			if ( 'link' === node.type ) {
				const urlInput = document.createElement( 'input' );
				urlInput.type = 'url';
				urlInput.value = node.url;
				urlInput.placeholder = 'https://…';
				urlInput.className = 'kmd-nav-builder__url-input';
				urlInput.addEventListener( 'input', () => {
					node.url = urlInput.value;
				} );
				row.appendChild( urlInput );
			}
		} else {
			const label = document.createElement( 'span' );
			label.className = 'kmd-nav-builder__label';
			label.textContent = node.label;
			row.appendChild( label );
		}

		const hideLabel = document.createElement( 'label' );
		hideLabel.className = 'kmd-nav-builder__hide';
		const hideCheckbox = document.createElement( 'input' );
		hideCheckbox.type = 'checkbox';
		hideCheckbox.checked = node.hidden;
		hideCheckbox.addEventListener( 'change', () => {
			node.hidden = hideCheckbox.checked;
		} );
		hideLabel.appendChild( hideCheckbox );
		hideLabel.append( ' ' + ta( 'hidden', 'Hidden' ) );
		row.appendChild( hideLabel );

		const nodeName = '' !== node.label ? node.label : ta( 'untitledItem', 'Untitled item' );
		const ownIndex = path[ path.length - 1 ] ?? 0;

		const moveUpButton = document.createElement( 'button' );
		moveUpButton.type = 'button';
		moveUpButton.className = 'kmd-nav-builder__move';
		moveUpButton.setAttribute( 'aria-label', ta( 'moveUp', 'Move "%s" up' ).replace( '%s', nodeName ) );
		moveUpButton.disabled = 0 === ownIndex;
		moveUpButton.innerHTML = '<svg width="14" height="14"><use href="#kmd-icon-chevron-right" style="transform:rotate(-90deg)"></use></svg>';
		moveUpButton.addEventListener( 'click', () => moveWithinSiblings( path, -1 ) );
		row.appendChild( moveUpButton );

		const moveDownButton = document.createElement( 'button' );
		moveDownButton.type = 'button';
		moveDownButton.className = 'kmd-nav-builder__move';
		moveDownButton.setAttribute( 'aria-label', ta( 'moveDown', 'Move "%s" down' ).replace( '%s', nodeName ) );
		moveDownButton.innerHTML = '<svg width="14" height="14"><use href="#kmd-icon-chevron-right" style="transform:rotate(90deg)"></use></svg>';
		moveDownButton.addEventListener( 'click', () => moveWithinSiblings( path, 1 ) );
		row.appendChild( moveDownButton );

		const outdentButton = document.createElement( 'button' );
		outdentButton.type = 'button';
		outdentButton.className = 'kmd-nav-builder__move';
		outdentButton.setAttribute( 'aria-label', ta( 'outdent', 'Move "%s" out one level' ).replace( '%s', nodeName ) );
		outdentButton.disabled = path.length < 2;
		outdentButton.innerHTML = '<svg width="14" height="14"><use href="#kmd-icon-chevron-left"></use></svg>';
		outdentButton.addEventListener( 'click', () => outdentNode( path ) );
		row.appendChild( outdentButton );

		const indentButton = document.createElement( 'button' );
		indentButton.type = 'button';
		indentButton.className = 'kmd-nav-builder__move';
		indentButton.setAttribute( 'aria-label', ta( 'indent', 'Nest "%s" under the previous item' ).replace( '%s', nodeName ) );
		indentButton.disabled = 0 === ownIndex;
		indentButton.innerHTML = '<svg width="14" height="14"><use href="#kmd-icon-chevron-right"></use></svg>';
		indentButton.addEventListener( 'click', () => indentNode( path ) );
		row.appendChild( indentButton );

		const deleteButton = document.createElement( 'button' );
		deleteButton.type = 'button';
		deleteButton.className = 'kmd-nav-builder__delete';
		deleteButton.setAttribute( 'aria-label', ta( 'removeItem', 'Remove "%s"' ).replace( '%s', nodeName ) );
		deleteButton.innerHTML = '<svg width="14" height="14"><use href="#kmd-icon-trash"></use></svg>';
		deleteButton.addEventListener( 'click', () => removeAtPath( path ) );
		row.appendChild( deleteButton );

		row.addEventListener( 'dragstart', ( event ) => {
			dragPath = path;
			event.dataTransfer?.setData( 'text/plain', path.join( '-' ) );
		} );

		row.addEventListener( 'dragover', ( event ) => {
			event.preventDefault();
			row.classList.remove( 'is-drop-before', 'is-drop-after', 'is-drop-inside' );

			const rect = row.getBoundingClientRect();
			const ratio = ( event.clientY - rect.top ) / rect.height;

			if ( ratio < 0.25 ) {
				row.classList.add( 'is-drop-before' );
			} else if ( ratio > 0.75 ) {
				row.classList.add( 'is-drop-after' );
			} else {
				row.classList.add( 'is-drop-inside' );
			}
		} );

		row.addEventListener( 'dragleave', () => {
			row.classList.remove( 'is-drop-before', 'is-drop-after', 'is-drop-inside' );
		} );

		row.addEventListener( 'drop', ( event ) => {
			event.preventDefault();
			const position: 'before' | 'after' | 'inside' = row.classList.contains( 'is-drop-before' )
				? 'before'
				: row.classList.contains( 'is-drop-after' )
					? 'after'
					: 'inside';
			row.classList.remove( 'is-drop-before', 'is-drop-after', 'is-drop-inside' );

			if ( null !== dragPath ) {
				moveNode( dragPath, path, position );
				dragPath = null;
			}
		} );

		li.appendChild( row );

		if ( node.children.length > 0 ) {
			const childList = document.createElement( 'ul' );
			childList.className = 'kmd-nav-builder__children';
			node.children.forEach( ( child, index ) => {
				childList.appendChild( buildNodeElement( child, [ ...path, index ] ) );
			} );
			li.appendChild( childList );
		}

		return li;
	}

	function buildAddControls(): HTMLElement {
		const wrap = document.createElement( 'div' );
		wrap.className = 'kmd-nav-builder__add';

		const docSelect = document.createElement( 'select' );
		docSelect.setAttribute( 'aria-label', ta( 'documentToAdd', 'Document to add' ) );
		documents.forEach( ( doc ) => {
			const option = document.createElement( 'option' );
			option.value = String( doc.id );
			option.textContent = doc.label;
			docSelect.appendChild( option );
		} );
		const addDocButton = document.createElement( 'button' );
		addDocButton.type = 'button';
		addDocButton.className = 'kmd-btn kmd-btn--secondary';
		addDocButton.textContent = ta( 'addDocument', 'Add Document' );
		addDocButton.addEventListener( 'click', () => {
			const selected = documents.find( ( doc ) => String( doc.id ) === docSelect.value );

			if ( undefined !== selected ) {
				tree.push( { type: 'document', id: selected.id, label: selected.label, url: '', icon: '', hidden: false, children: [] } );
				render();
			}
		} );

		const catSelect = document.createElement( 'select' );
		catSelect.setAttribute( 'aria-label', ta( 'categoryToAdd', 'Category to add' ) );
		categories.forEach( ( cat ) => {
			const option = document.createElement( 'option' );
			option.value = String( cat.id );
			option.textContent = cat.label;
			catSelect.appendChild( option );
		} );
		const addCatButton = document.createElement( 'button' );
		addCatButton.type = 'button';
		addCatButton.className = 'kmd-btn kmd-btn--secondary';
		addCatButton.textContent = ta( 'addCategory', 'Add Category' );
		addCatButton.addEventListener( 'click', () => {
			const selected = categories.find( ( cat ) => String( cat.id ) === catSelect.value );

			if ( undefined !== selected ) {
				tree.push( { type: 'category', id: selected.id, label: selected.label, url: '', icon: '', hidden: false, children: [] } );
				render();
			}
		} );

		const addLinkButton = document.createElement( 'button' );
		addLinkButton.type = 'button';
		addLinkButton.className = 'kmd-btn kmd-btn--secondary';
		addLinkButton.textContent = ta( 'addExternalLink', 'Add External Link' );
		addLinkButton.addEventListener( 'click', () => {
			tree.push( { type: 'link', id: 0, label: ta( 'newLink', 'New Link' ), url: 'https://', icon: '', hidden: false, children: [] } );
			render();
		} );

		const addHeadingButton = document.createElement( 'button' );
		addHeadingButton.type = 'button';
		addHeadingButton.className = 'kmd-btn kmd-btn--secondary';
		addHeadingButton.textContent = ta( 'addSectionHeading', 'Add Section Heading' );
		addHeadingButton.addEventListener( 'click', () => {
			tree.push( { type: 'heading', id: 0, label: ta( 'newSection', 'New Section' ), url: '', icon: '', hidden: false, children: [] } );
			render();
		} );

		if ( documents.length > 0 ) {
			wrap.append( docSelect, addDocButton );
		}

		if ( categories.length > 0 ) {
			wrap.append( catSelect, addCatButton );
		}

		wrap.append( addLinkButton, addHeadingButton );

		return wrap;
	}

	function buildSaveForm(): HTMLFormElement {
		const form = document.createElement( 'form' );
		form.method = 'post';
		form.action = saveUrl;
		form.className = 'kmd-nav-builder__save-form';

		const nonceInput = document.createElement( 'input' );
		nonceInput.type = 'hidden';
		nonceInput.name = nonceField;
		nonceInput.value = nonceValue;
		form.appendChild( nonceInput );

		const treeInput = document.createElement( 'input' );
		treeInput.type = 'hidden';
		treeInput.name = 'tree_json';
		form.appendChild( treeInput );

		const saveButton = document.createElement( 'button' );
		saveButton.type = 'submit';
		saveButton.className = 'kmd-btn kmd-btn--primary';
		saveButton.textContent = ta( 'saveNavigation', 'Save Navigation' );
		form.appendChild( saveButton );

		form.addEventListener( 'submit', () => {
			treeInput.value = JSON.stringify( tree );
		} );

		return form;
	}

	function render(): void {
		root.innerHTML = '';

		const list = document.createElement( 'ul' );
		list.className = 'kmd-nav-builder__tree';

		tree.forEach( ( node, index ) => {
			list.appendChild( buildNodeElement( node, [ index ] ) );
		} );

		root.appendChild( list );
		root.appendChild( buildAddControls() );
		root.appendChild( buildSaveForm() );
	}

	render();
}
