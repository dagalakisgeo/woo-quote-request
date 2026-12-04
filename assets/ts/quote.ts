/**
 * Entry point. esbuild starts here and bundles what this file imports.
 */

import { initButtons } from './button';
import { readConfig } from './config';
import { initForm } from './form';

const config = readConfig();

if ( config === null ) {
	console.warn( 'woo-quote-request: missing or invalid dgwqrConfig' );
} else {
	initButtons( config );

	const root = document.querySelector< HTMLElement >( '.dgwqr-form-wrap' );

	if ( root ) {
		initForm( root, config );
	}
}
