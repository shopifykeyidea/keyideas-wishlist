/**
 * REST helpers for the admin app.
 */
import { __ } from '@wordpress/i18n';

const NAMESPACE =
	( window.kiwlSettings && window.kiwlSettings.restNamespace ) ||
	'keyideas-wishlist/v1';

/**
 * Full api-fetch path for a route, e.g. restPath( '/settings' ).
 *
 * @param {string} route Route starting with a slash.
 * @return {string} Path.
 */
export function restPath( route ) {
	return `/${ NAMESPACE }${ route }`;
}

/**
 * Readable message from an api-fetch error. Lists each invalid field when the REST API sends them.
 *
 * @param {Object} error Error thrown by api-fetch.
 * @return {string} Message.
 */
export function errorMessage( error ) {
	const params = error && error.data && error.data.params;

	if ( params && typeof params === 'object' ) {
		return Object.values( params ).join( ' ' );
	}

	return (
		( error && error.message ) ||
		__( 'Something went wrong. Please try again.', 'keyideas-wishlist' )
	);
}
