/**
 * The quote form: the basket table, sending the request, and showing the answer.
 */

import { postQuote, type QuotePayload, type SubmitResult } from './api';
import { clear, load, remove, save, setQuantity } from './basket';
import { format, type Config } from './config';

/**
 * The API keys of the four fields, in page order. Each field's id is dgwqr-{key},
 * its error's id is dgwqr-{key}-error, and its HTML name is dgwqr_{key}.
 */
const FIELD_KEYS = [ 'name', 'email', 'phone', 'message' ] as const;

/**
 * Returns the time after the wait, such as 14:35, in the page's language.
 */
function retryTime( seconds: number ): string {
	return new Date( Date.now() + seconds * 1000 ).toLocaleTimeString(
		document.documentElement.lang || undefined,
		{ hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }
	);
}

/**
 * Starts the quote form inside root, the HTML that QuoteForm::render() printed.
 */
export function initForm( root: HTMLElement, config: Config ): void {
	const form = root.querySelector( '#dgwqr-form' );
	const submit = root.querySelector( '#dgwqr-submit' );
	const notice = root.querySelector( '#dgwqr-notice' );
	const heading = root.querySelector( '#dgwqr-basket-title' );
	const basketBox = root.querySelector( '#dgwqr-basket' );
	const itemsError = root.querySelector( '#dgwqr-items-error' );
	const basketStatus = root.querySelector( '#dgwqr-basket-status' );

	if (
		! ( form instanceof HTMLFormElement ) ||
		! ( submit instanceof HTMLButtonElement ) ||
		! ( notice instanceof HTMLElement ) ||
		! ( heading instanceof HTMLElement ) ||
		! ( basketBox instanceof HTMLElement ) ||
		! ( itemsError instanceof HTMLElement ) ||
		! ( basketStatus instanceof HTMLElement )
	) {
		return;
	}

	const submitLabel = submit.textContent ?? '';
	let sending = false;

	/**
	 * Draws the basket as a table, or the empty message.
	 */
	const renderBasket = (): void => {
		const items = load();

		if ( items.length === 0 ) {
			const empty = document.createElement( 'p' );
			empty.textContent = config.i18n.empty;
			basketBox.replaceChildren( empty );

			return;
		}

		const table = document.createElement( 'table' );
		table.className = 'shop_table dgwqr-basket-table';

		const headRow = table.createTHead().insertRow();

		for ( const label of [ config.i18n.product, config.i18n.quantity ] ) {
			const th = document.createElement( 'th' );
			th.scope = 'col';
			th.textContent = label;
			headRow.append( th );
		}

		const removeHeader = document.createElement( 'th' );
		const removeLabel = document.createElement( 'span' );
		removeHeader.scope = 'col';
		removeLabel.className = 'screen-reader-text';
		removeLabel.textContent = config.i18n.remove;
		removeHeader.append( removeLabel );
		headRow.append( removeHeader );

		const tbody = table.createTBody();

		for ( const item of items ) {
			const row = tbody.insertRow();
			row.insertCell().textContent = item.name;

			const quantity = document.createElement( 'input' );
			quantity.type = 'number';
			quantity.min = '1';
			quantity.max = String( config.maxQuantity );
			quantity.inputMode = 'numeric';
			quantity.value = String( item.quantity );
			quantity.dataset.productId = String( item.product_id );
			quantity.setAttribute( 'aria-label', `${ config.i18n.quantity }: ${ item.name }` );
			row.insertCell().append( quantity );

			const button = document.createElement( 'button' );
			button.type = 'button';
			button.className = 'button-link dgwqr-remove';
			button.textContent = config.i18n.remove;
			button.dataset.productId = String( item.product_id );
			button.setAttribute( 'aria-label', `${ config.i18n.remove }: ${ item.name }` );
			row.insertCell().append( button );
		}

		basketBox.replaceChildren( table );
	};

	// A quantity change saves without re-rendering, so the input keeps its focus.
	basketBox.addEventListener( 'change', ( event ) => {
		const input = event.target;

		if ( ! ( input instanceof HTMLInputElement ) ) {
			return;
		}

		const productId = Number( input.dataset.productId );
		const items = setQuantity( load(), productId, input.valueAsNumber, config.maxQuantity );
		const item = items.find( ( entry ) => entry.product_id === productId );

		save( items );

		if ( item ) {
			input.value = String( item.quantity );
		}
	} );

	// Remove buttons: re-render, announce, and keep focus in the table.
	basketBox.addEventListener( 'click', ( event ) => {
		const target = event.target;

		if ( ! ( target instanceof Element ) ) {
			return;
		}

		const button = target.closest( '.dgwqr-remove' );

		if ( ! ( button instanceof HTMLButtonElement ) ) {
			return;
		}

		const productId = Number( button.dataset.productId );
		const items = load();
		const index = items.findIndex( ( item ) => item.product_id === productId );
		const removed = items[ index ];

		if ( ! removed ) {
			return;
		}

		save( remove( items, productId ) );
		renderBasket();
		basketStatus.textContent = format( config.i18n.removed, removed.name );

		const buttons = basketBox.querySelectorAll< HTMLButtonElement >( '.dgwqr-remove' );
		const next = buttons[ index ] ?? buttons[ buttons.length - 1 ];

		( next ?? heading ).focus();
	} );

	/**
	 * Shows a message above the form. An empty text hides it.
	 */
	const showNotice = ( text: string, type: 'error' | 'success', focus: boolean ): void => {
		notice.textContent = text;
		notice.className = `dgwqr-notice dgwqr-notice--${ type }`;

		if ( focus ) {
			notice.focus();
		}
	};

	/**
	 * Removes the messages of the previous attempt.
	 */
	const clearErrors = (): void => {
		for ( const key of FIELD_KEYS ) {
			root.querySelector( `#dgwqr-${ key }` )?.removeAttribute( 'aria-invalid' );

			const error = root.querySelector( `#dgwqr-${ key }-error` );

			if ( error ) {
				error.textContent = '';
			}
		}

		itemsError.textContent = '';
		showNotice( '', 'error', false );
	};

	/**
	 * Marks the fields the server named, then moves focus to the first one on the page.
	 */
	const showFieldErrors = ( fields: Record< string, string > ): void => {
		let firstInvalid: HTMLElement | null = null;

		for ( const key of FIELD_KEYS ) {
			const message = fields[ key ];

			if ( message === undefined ) {
				continue;
			}

			const control = root.querySelector< HTMLElement >( `#dgwqr-${ key }` );
			const error = root.querySelector( `#dgwqr-${ key }-error` );

			control?.setAttribute( 'aria-invalid', 'true' );

			if ( error ) {
				error.textContent = message || config.i18n.required;
			}

			if ( ! firstInvalid ) {
				firstInvalid = control;
			}
		}

		const itemsMessage = fields.items;

		if ( itemsMessage !== undefined ) {
			itemsError.textContent = itemsMessage || config.i18n.required;

			if ( ! firstInvalid ) {
				firstInvalid = heading;
			}
		}

		if ( firstInvalid ) {
			showNotice( config.i18n.fixErrors, 'error', false );
			firstInvalid.focus();

			return;
		}

		// Only the honeypot or an unknown key: show the server's own message.
		const general = Object.entries( fields ).find(
			( [ key ] ) => key !== 'items' && ! FIELD_KEYS.some( ( field ) => field === key )
		);

		showNotice( general?.[ 1 ] || config.i18n.serverError, 'error', true );
	};

	/**
	 * Reads the form and the basket into the body POST /quotes expects.
	 */
	const readPayload = (): QuotePayload => {
		const data = new FormData( form );
		const text = ( key: string ): string => {
			const value = data.get( key );

			return typeof value === 'string' ? value.trim() : '';
		};

		return {
			name: text( 'dgwqr_name' ),
			email: text( 'dgwqr_email' ),
			phone: text( 'dgwqr_phone' ),
			message: text( 'dgwqr_message' ),
			items: load().map( ( { product_id, quantity } ) => ( { product_id, quantity } ) ),
			website: text( 'website' ),
		};
	};

	/**
	 * Shows the answer: one case per kind of result.
	 */
	const showResult = ( result: SubmitResult ): void => {
		switch ( result.kind ) {
			case 'created':
				clear();
				form.reset();
				renderBasket();
				showNotice( format( config.i18n.success, result.id ), 'success', true );
				break;
			case 'invalid':
				showFieldErrors( result.fields );
				break;
			case 'rate_limited':
				showNotice( format( config.i18n.rateLimited, retryTime( result.retryAfter ) ), 'error', true );
				break;
			case 'failed':
				showNotice( config.i18n.serverError, 'error', true );
				break;
			case 'offline':
				showNotice( config.i18n.networkError, 'error', true );
				break;
			default: {
				const unhandled: never = result;
				console.warn( 'woo-quote-request: unhandled result', unhandled );
			}
		}
	};

	/**
	 * Marks the button as busy without disabling it, so it keeps the focus.
	 */
	const setSending = ( on: boolean ): void => {
		sending = on;

		if ( on ) {
			submit.setAttribute( 'aria-disabled', 'true' );
			submit.textContent = config.i18n.sending;
		} else {
			submit.removeAttribute( 'aria-disabled' );
			submit.textContent = submitLabel;
		}
	};

	form.addEventListener( 'submit', async ( event ) => {
		event.preventDefault();

		if ( sending ) {
			return;
		}

		clearErrors();

		const payload = readPayload();

		setSending( true );
		const result = await postQuote( config.restUrl, payload );
		setSending( false );

		showResult( result );
	} );

	renderBasket();
}
