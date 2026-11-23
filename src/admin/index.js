/**
 * Admin app entry. Mounts into #kiwl-admin-root on the Keyideas Wishlist page.
 */
import { createRoot } from '@wordpress/element';
import domReady from '@wordpress/dom-ready';

import App from './App';
import './admin.scss';

domReady( () => {
	const container = document.getElementById( 'kiwl-admin-root' );

	if ( container ) {
		createRoot( container ).render( <App /> );
	}
} );
