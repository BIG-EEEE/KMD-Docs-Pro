/**
 * Header Builder (ROADMAP.md M11.5): a drag-and-drop editor over
 * `Services\HeaderBuilder`'s flat top-bar layout override. One level
 * simpler than the Sidebar Builder (`navigation-builder.ts`) since the
 * header has no nesting — reordering is a plain list, so drag-and-drop and
 * keyboard-operable move-up/move-down buttons are both trivial to support
 * from the start (see KNOWN_LIMITATIONS.md for why the tree editor's
 * re-nesting case couldn't do the same).
 *
 * The 7 built-in chrome items (brand, version, search, integration links,
 * theme toggle, GitHub, profile) always stay in the list — an admin can
 * only toggle their visibility and reorder them, never delete them, since
 * each is a unique slot the reader template already knows how to render.
 * Only `'custom'` items (admin-defined label/url/icon/target) can be added
 * or removed freely.
 */

import { qs, ta } from '../frontend/dom';
import { iconMarkup } from '../shared/icons';

interface HeaderItem {
	type: string;
	enabled: boolean;
	label: string;
	url: string;
	icon: string;
	target: boolean;
}

interface CatalogEntry {
	type: string;
	label: string;
}

function isHeaderItem( value: unknown ): value is HeaderItem {
	return null !== value && 'object' === typeof value;
}

function normalizeItems( value: unknown ): HeaderItem[] {
	if ( ! Array.isArray( value ) ) {
		return [];
	}

	return value.filter( isHeaderItem ).map( ( raw ) => ( {
		type: String( raw.type ?? 'custom' ),
		enabled: false !== raw.enabled,
		label: String( raw.label ?? '' ),
		url: String( raw.url ?? '' ),
		icon: String( raw.icon ?? '' ),
		target: Boolean( raw.target ),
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

export function initHeaderBuilder(): void {
	const rootOrNull = qs<HTMLElement>( '#kmd-header-builder' );

	if ( null === rootOrNull ) {
		return;
	}

	const root: HTMLElement = rootOrNull;

	const items = normalizeItems( parseJsonAttr<unknown>( root, 'data-items', [] ) );
	const catalog = parseJsonAttr<CatalogEntry[]>( root, 'data-built-in-catalog', [] );
	const iconOptions = parseJsonAttr<string[]>( root, 'data-icon-options', [] );
	const saveUrl = root.dataset.saveUrl ?? '';
	const nonceField = root.dataset.nonceField ?? '_kmd_nonce';
	const nonceValue = root.dataset.nonceValue ?? '';

	const catalogLabel = ( type: string ): string => catalog.find( ( entry ) => entry.type === type )?.label ?? type;

	let dragIndex: number | null = null;

	function moveItem( from: number, to: number ): void {
		if ( from === to || from < 0 || to < 0 || from >= items.length || to >= items.length ) {
			return;
		}

		const [ moved ] = items.splice( from, 1 );

		if ( undefined === moved ) {
			return;
		}

		items.splice( to, 0, moved );
		render();
	}

	function removeAt( index: number ): void {
		items.splice( index, 1 );
		render();
	}

	function buildIconDatalist(): HTMLDataListElement {
		const list = document.createElement( 'datalist' );
		list.id = 'kmd-header-builder-icons';
		iconOptions.forEach( ( name ) => {
			const option = document.createElement( 'option' );
			option.value = name;
			list.appendChild( option );
		} );
		return list;
	}

	function buildItemRow( item: HeaderItem, index: number ): HTMLLIElement {
		const li = document.createElement( 'li' );
		li.className = 'kmd-header-builder__item';

		const row = document.createElement( 'div' );
		row.className = 'kmd-header-builder__row';
		row.draggable = true;

		const handle = document.createElement( 'span' );
		handle.className = 'kmd-header-builder__handle';
		handle.setAttribute( 'aria-hidden', 'true' );
		handle.innerHTML = iconMarkup( 'grip', { size: 14 } );
		row.appendChild( handle );

		const typeBadge = document.createElement( 'span' );
		typeBadge.className = 'kmd-badge kmd-header-builder__type';
		typeBadge.textContent = 'custom' === item.type ? ta( 'customLink', 'Custom Link' ) : catalogLabel( item.type );
		row.appendChild( typeBadge );

		const enabledLabel = document.createElement( 'label' );
		enabledLabel.className = 'kmd-header-builder__enabled';
		const enabledCheckbox = document.createElement( 'input' );
		enabledCheckbox.type = 'checkbox';
		enabledCheckbox.checked = item.enabled;
		enabledCheckbox.addEventListener( 'change', () => {
			item.enabled = enabledCheckbox.checked;
		} );
		enabledLabel.appendChild( enabledCheckbox );
		enabledLabel.append( ' ' + ta( 'enabled', 'Enabled' ) );
		row.appendChild( enabledLabel );

		if ( 'custom' === item.type ) {
			const labelInput = document.createElement( 'input' );
			labelInput.type = 'text';
			labelInput.value = item.label;
			labelInput.placeholder = ta( 'linkLabel', 'Label' );
			labelInput.className = 'kmd-header-builder__label-input';
			labelInput.addEventListener( 'input', () => {
				item.label = labelInput.value;
			} );
			row.appendChild( labelInput );

			const urlInput = document.createElement( 'input' );
			urlInput.type = 'url';
			urlInput.value = item.url;
			urlInput.placeholder = 'https://…';
			urlInput.className = 'kmd-header-builder__url-input';
			urlInput.addEventListener( 'input', () => {
				item.url = urlInput.value;
			} );
			row.appendChild( urlInput );

			const iconInput = document.createElement( 'input' );
			iconInput.type = 'text';
			iconInput.value = item.icon;
			iconInput.placeholder = ta( 'iconOptional', 'Icon (optional)' );
			iconInput.className = 'kmd-header-builder__icon-input';
			iconInput.setAttribute( 'list', 'kmd-header-builder-icons' );
			iconInput.addEventListener( 'input', () => {
				item.icon = iconInput.value;
			} );
			row.appendChild( iconInput );

			const targetLabel = document.createElement( 'label' );
			targetLabel.className = 'kmd-header-builder__target';
			const targetCheckbox = document.createElement( 'input' );
			targetCheckbox.type = 'checkbox';
			targetCheckbox.checked = item.target;
			targetCheckbox.addEventListener( 'change', () => {
				item.target = targetCheckbox.checked;
			} );
			targetLabel.appendChild( targetCheckbox );
			targetLabel.append( ' ' + ta( 'newTab', 'New tab' ) );
			row.appendChild( targetLabel );
		}

		const itemName = 'custom' === item.type && '' !== item.label ? item.label : catalogLabel( item.type );

		const moveUpButton = document.createElement( 'button' );
		moveUpButton.type = 'button';
		moveUpButton.className = 'kmd-header-builder__move';
		moveUpButton.setAttribute( 'aria-label', ta( 'moveUp', 'Move "%s" up' ).replace( '%s', itemName ) );
		moveUpButton.disabled = 0 === index;
		moveUpButton.innerHTML = iconMarkup( 'chevron-right', { size: 14, style: 'transform:rotate(-90deg)' } );
		moveUpButton.addEventListener( 'click', () => moveItem( index, index - 1 ) );
		row.appendChild( moveUpButton );

		const moveDownButton = document.createElement( 'button' );
		moveDownButton.type = 'button';
		moveDownButton.className = 'kmd-header-builder__move';
		moveDownButton.setAttribute( 'aria-label', ta( 'moveDown', 'Move "%s" down' ).replace( '%s', itemName ) );
		moveDownButton.disabled = index === items.length - 1;
		moveDownButton.innerHTML = iconMarkup( 'chevron-right', { size: 14, style: 'transform:rotate(90deg)' } );
		moveDownButton.addEventListener( 'click', () => moveItem( index, index + 1 ) );
		row.appendChild( moveDownButton );

		if ( 'custom' === item.type ) {
			const deleteButton = document.createElement( 'button' );
			deleteButton.type = 'button';
			deleteButton.className = 'kmd-header-builder__delete';
			deleteButton.setAttribute( 'aria-label', ta( 'removeItem', 'Remove "%s"' ).replace( '%s', itemName ) );
			deleteButton.innerHTML = iconMarkup( 'trash', { size: 14 } );
			deleteButton.addEventListener( 'click', () => removeAt( index ) );
			row.appendChild( deleteButton );
		}

		row.addEventListener( 'dragstart', () => {
			dragIndex = index;
		} );

		row.addEventListener( 'dragover', ( event ) => {
			event.preventDefault();
		} );

		row.addEventListener( 'drop', ( event ) => {
			event.preventDefault();

			if ( null !== dragIndex ) {
				moveItem( dragIndex, index );
				dragIndex = null;
			}
		} );

		li.appendChild( row );

		return li;
	}

	function buildAddControls(): HTMLElement {
		const wrap = document.createElement( 'div' );
		wrap.className = 'kmd-header-builder__add';

		const addLinkButton = document.createElement( 'button' );
		addLinkButton.type = 'button';
		addLinkButton.className = 'kmd-btn kmd-btn--secondary';
		addLinkButton.textContent = ta( 'addCustomLink', 'Add Custom Link' );
		addLinkButton.addEventListener( 'click', () => {
			items.push( { type: 'custom', enabled: true, label: ta( 'newLink', 'New Link' ), url: 'https://', icon: '', target: false } );
			render();
		} );

		wrap.appendChild( addLinkButton );

		return wrap;
	}

	function buildSaveForm(): HTMLFormElement {
		const form = document.createElement( 'form' );
		form.method = 'post';
		form.action = saveUrl;
		form.className = 'kmd-header-builder__save-form';

		const nonceInput = document.createElement( 'input' );
		nonceInput.type = 'hidden';
		nonceInput.name = nonceField;
		nonceInput.value = nonceValue;
		form.appendChild( nonceInput );

		const itemsInput = document.createElement( 'input' );
		itemsInput.type = 'hidden';
		itemsInput.name = 'items_json';
		form.appendChild( itemsInput );

		const saveButton = document.createElement( 'button' );
		saveButton.type = 'submit';
		saveButton.className = 'kmd-btn kmd-btn--primary';
		saveButton.textContent = ta( 'saveHeader', 'Save Header' );
		form.appendChild( saveButton );

		form.addEventListener( 'submit', () => {
			itemsInput.value = JSON.stringify( items );
		} );

		return form;
	}

	function render(): void {
		root.innerHTML = '';
		root.appendChild( buildIconDatalist() );

		const list = document.createElement( 'ul' );
		list.className = 'kmd-header-builder__list';

		items.forEach( ( item, index ) => {
			list.appendChild( buildItemRow( item, index ) );
		} );

		root.appendChild( list );
		root.appendChild( buildAddControls() );
		root.appendChild( buildSaveForm() );
	}

	render();
}
