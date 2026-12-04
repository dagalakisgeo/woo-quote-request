/**
 * Entry point. esbuild starts here and bundles what this file imports.
 */

import { readConfig } from './config';

const config = readConfig();

if ( config === null ) {
	console.warn( 'woo-quote-request: missing or invalid dgwqrConfig' );
}
