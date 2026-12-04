/**
 * Entry point. esbuild starts here and bundles what this file imports.
 */

import { initButtons } from './button';
import { readConfig } from './config';

const config = readConfig();

if ( config === null ) {
	console.warn( 'woo-quote-request: missing or invalid dgwqrConfig' );
} else {
	initButtons( config );
}
