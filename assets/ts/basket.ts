/**
 * The quote basket, kept in localStorage between pages.
 */

import { isRecord } from './config';

export interface BasketItem {
	product_id: number;
	quantity: number;
	name: string;
}

export type AddResult = { ok: true; items: BasketItem[] } | { ok: false };

const STORAGE_KEY = 'dgwqr_basket';
const VERSION = 1;

function isPositiveInteger( value: unknown ): value is number {
	return typeof value === 'number' && Number.isInteger( value ) && value >= 1;
}

function isBasketItem( value: unknown ): value is BasketItem {
	return (
		isRecord( value ) &&
		isPositiveInteger( value.product_id ) &&
		isPositiveInteger( value.quantity ) &&
		typeof value.name === 'string'
	);
}

/**
 * Reads the basket. Anything missing, unreadable or of the wrong shape gives an empty basket.
 */
export function load(): BasketItem[] {
	try {
		const raw = window.localStorage.getItem( STORAGE_KEY );

		if ( raw === null ) {
			return [];
		}

		const data: unknown = JSON.parse( raw );

		if ( isRecord( data ) && data.v === VERSION && Array.isArray( data.items ) ) {
			const items: unknown[] = data.items;

			return items.filter( isBasketItem );
		}
	} catch {
		// Storage is blocked, or the stored text is not JSON.
	}

	return [];
}

/**
 * Stores the basket. Returns false when the browser refuses.
 */
export function save( items: BasketItem[] ): boolean {
	try {
		window.localStorage.setItem( STORAGE_KEY, JSON.stringify( { v: VERSION, items } ) );

		return true;
	} catch {
		return false;
	}
}

/**
 * Empties the basket, after a quote was saved.
 */
export function clear(): void {
	try {
		window.localStorage.removeItem( STORAGE_KEY );
	} catch {
		// Storage is blocked, so there is nothing to clear.
	}
}

/**
 * Adds one of a product: a new line, or 1 more on its existing line.
 */
export function add(
	items: BasketItem[],
	productId: number,
	name: string,
	maxItems: number,
	maxQuantity: number
): AddResult {
	if ( items.some( ( item ) => item.product_id === productId ) ) {
		return {
			ok: true,
			items: items.map( ( item ) =>
				item.product_id === productId
					? { ...item, quantity: Math.min( item.quantity + 1, maxQuantity ) }
					: item
			),
		};
	}

	if ( items.length >= maxItems ) {
		return { ok: false };
	}

	return { ok: true, items: [ ...items, { product_id: productId, quantity: 1, name } ] };
}

/**
 * Removes a product's line.
 */
export function remove( items: BasketItem[], productId: number ): BasketItem[] {
	return items.filter( ( item ) => item.product_id !== productId );
}

/**
 * Sets a product's quantity, kept between 1 and maxQuantity. A value that is not a whole number changes nothing.
 */
export function setQuantity(
	items: BasketItem[],
	productId: number,
	quantity: number,
	maxQuantity: number
): BasketItem[] {
	if ( ! Number.isInteger( quantity ) ) {
		return items;
	}

	const clamped = Math.min( Math.max( quantity, 1 ), maxQuantity );

	return items.map( ( item ) =>
		item.product_id === productId ? { ...item, quantity: clamped } : item
	);
}
