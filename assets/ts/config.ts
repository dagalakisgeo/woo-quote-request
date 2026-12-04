/**
 * Reads the settings and interface strings that PHP prints before the script.
 */

/**
 * The keys of the interface strings. Assets::config() must list the same keys.
 */
export const STRING_KEYS = [
	'added',
	'inQuote',
	'basketFull',
	'storageError',
	'empty',
	'product',
	'quantity',
	'remove',
	'removed',
	'required',
	'fixErrors',
	'sending',
	'success',
	'rateLimited',
	'serverError',
	'networkError',
] as const;

export type StringKey = ( typeof STRING_KEYS )[ number ];

export type Strings = Record< StringKey, string >;

export interface Config {
	restUrl: string;
	maxItems: number;
	maxQuantity: number;
	i18n: Strings;
}

declare global {
	interface Window {
		dgwqrConfig?: unknown;
	}
}

/**
 * True for a plain object, such as parsed JSON, and false for null or an array.
 */
export function isRecord( value: unknown ): value is Record< string, unknown > {
	return typeof value === 'object' && value !== null && ! Array.isArray( value );
}

/**
 * True when every key in STRING_KEYS holds a string.
 */
function isStrings( value: unknown ): value is Strings {
	return isRecord( value ) && STRING_KEYS.every( ( key ) => typeof value[ key ] === 'string' );
}

/**
 * Returns the config PHP printed, or null when it is missing or has the wrong shape.
 */
export function readConfig(): Config | null {
	const config = window.dgwqrConfig;

	if ( ! isRecord( config ) ) {
		return null;
	}

	const { restUrl, maxItems, maxQuantity, i18n } = config;

	if (
		typeof restUrl !== 'string' ||
		typeof maxItems !== 'number' ||
		typeof maxQuantity !== 'number' ||
		! isStrings( i18n )
	) {
		return null;
	}

	return { restUrl, maxItems, maxQuantity, i18n };
}

/**
 * Puts a value in place of the first %s or %d in a translated string.
 */
export function format( template: string, value: string | number ): string {
	return template.replace( /%[sd]/, () => String( value ) );
}
