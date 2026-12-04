/**
 * The Add to quote button on product pages.
 */

import { add, load, save } from './basket';
import { format, type Config } from './config';

/**
 * Makes every Add to quote button on the page add its product to the basket.
 */
export function initButtons( config: Config ): void {
	const buttons = document.querySelectorAll< HTMLButtonElement >( '.dgwqr-add-to-quote' );

	buttons.forEach( ( button ) => {
		button.addEventListener( 'click', () => {
			const productId = Number( button.dataset.productId );

			if ( ! Number.isInteger( productId ) || productId < 1 ) {
				return;
			}

			const name = button.dataset.productName ?? '';
			const status = button.closest( '.dgwqr-quote' )?.querySelector< HTMLElement >( '.dgwqr-quote-status' );
			const result = add( load(), productId, name, config.maxItems, config.maxQuantity );

			let message: string;

			if ( ! result.ok ) {
				message = format( config.i18n.basketFull, config.maxItems );
			} else if ( ! save( result.items ) ) {
				message = config.i18n.storageError;
			} else {
				message = `${ config.i18n.added } ${ format( config.i18n.inQuote, result.items.length ) }`;
			}

			if ( status ) {
				status.textContent = message;
			}
		} );
	} );
}
