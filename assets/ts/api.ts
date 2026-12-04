/**
 * Sends a quote request to POST /quotes and turns the answer into one of five results.
 */

import { isRecord } from './config';

export interface QuotePayload {
	name: string;
	email: string;
	phone: string;
	message: string;
	items: Array< { product_id: number; quantity: number } >;
	website: string;
}

/**
 * What the form needs to know about an answer. In `fields`, an empty message means "required".
 */
export type SubmitResult =
	| { kind: 'created'; id: number }
	| { kind: 'invalid'; fields: Record< string, string > }
	| { kind: 'rate_limited'; retryAfter: number }
	| { kind: 'failed' }
	| { kind: 'offline' };

/**
 * Seconds to wait when a 429 comes without a usable Retry-After header: the limit's window.
 */
const DEFAULT_RETRY_AFTER = 3600;

/**
 * Sends the payload and returns the result. Never throws.
 */
export async function postQuote( url: string, payload: QuotePayload ): Promise< SubmitResult > {
	let response: Response;

	try {
		response = await fetch( url, {
			method: 'POST',
			headers: {
				'Content-Type': 'application/json',
				Accept: 'application/json',
			},
			credentials: 'omit',
			body: JSON.stringify( payload ),
		} );
	} catch {
		return { kind: 'offline' };
	}

	let body: unknown = null;

	try {
		body = await response.json();
	} catch {
		// Not JSON, such as the HTML of a PHP fatal error.
	}

	if ( response.status === 201 && isRecord( body ) && typeof body.id === 'number' ) {
		return { kind: 'created', id: body.id };
	}

	if ( response.status === 429 ) {
		const seconds = Number( response.headers.get( 'Retry-After' ) );

		return { kind: 'rate_limited', retryAfter: seconds > 0 ? seconds : DEFAULT_RETRY_AFTER };
	}

	if ( response.status === 400 ) {
		const fields = fieldErrors( body );

		if ( Object.keys( fields ).length > 0 ) {
			return { kind: 'invalid', fields };
		}
	}

	return { kind: 'failed' };
}

/**
 * Turns both 400 shapes into one: field name to message, with '' for a missing field.
 */
function fieldErrors( body: unknown ): Record< string, string > {
	if ( ! isRecord( body ) || ! isRecord( body.data ) ) {
		return {};
	}

	const params: unknown = body.data.params;

	if ( Array.isArray( params ) ) {
		const names: unknown[] = params;

		return Object.fromEntries(
			names
				.filter( ( name ): name is string => typeof name === 'string' )
				.map( ( name ) => [ name, '' ] )
		);
	}

	if ( isRecord( params ) ) {
		return Object.fromEntries(
			Object.entries( params ).filter(
				( entry ): entry is [ string, string ] => typeof entry[ 1 ] === 'string'
			)
		);
	}

	return {};
}
