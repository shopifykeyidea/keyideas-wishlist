/**
 * Storefront script: marks saved products, adds and removes them, picks up
 * the chosen variation and keeps counters in sync.
 *
 * Page HTML is the same for every visitor (cacheable). The visitor's saved
 * products come from GET /state, and only when the visitor can have a list:
 * logged in, or the guest hint cookie is set.
 *
 * Fires "kiwl:updated" on document with the new state in event.detail.
 * Fires "kiwl:before-toggle" (cancelable) before a button saves or removes;
 * a script that cancels it handles the click itself.
 *
 * Other scripts use window.kiwl (request, queueWrite, setState, getState,
 * notice, renderAll, refreshCarts). A state may carry lists: [{ id, items }]
 * (and hidden_lists, same shape, not offered in pickers); a table with
 * data-kiwl-list-id then follows the items of that list.
 */
import './frontend.scss';

const settings = window.kiwlSettings || {};
const text = settings.text || {};

let nonce = settings.nonce || '';
let state = { count: 0, items: [], product_ids: [] };
let stateLoaded = false;
let noticeTimer = null;
let writeQueue = Promise.resolve();

/**
 * Whether this visitor may already have a list worth loading.
 *
 * @return {boolean} True when logged in or the guest hint cookie is set.
 */
function mayHaveList() {
	if ( settings.loggedIn ) {
		return true;
	}

	return document.cookie
		.split( ';' )
		.some( ( part ) =>
			part.trim().startsWith( `${ settings.hintCookie }=` )
		);
}

/**
 * Call a plugin REST route.
 *
 * DELETE goes as POST with X-HTTP-Method-Override, which WordPress supports
 * and which passes hosts that block DELETE.
 *
 * @param {string}  method HTTP method.
 * @param {string}  route  Route under the namespace, e.g. "items".
 * @param {Object}  body   JSON body.
 * @param {boolean} retry  Refresh an expired nonce once.
 * @return {Promise<Object>} Response data.
 */
async function request( method, route, body = null, retry = true ) {
	const headers = { Accept: 'application/json' };
	let httpMethod = method;

	if ( body ) {
		headers[ 'Content-Type' ] = 'application/json';
	}
	if ( nonce ) {
		headers[ 'X-WP-Nonce' ] = nonce;
	}
	if ( 'DELETE' === method ) {
		headers[ 'X-HTTP-Method-Override' ] = 'DELETE';
		httpMethod = 'POST';
	}

	const response = await fetch( settings.restUrl + route, {
		method: httpMethod,
		headers,
		credentials: 'same-origin',
		body: body ? JSON.stringify( body ) : undefined,
	} );

	const data = await response.json().catch( () => ( {} ) );

	if (
		403 === response.status &&
		'rest_cookie_invalid_nonce' === data.code &&
		retry &&
		settings.loggedIn
	) {
		const fresh = await fetch( settings.nonceUrl, {
			credentials: 'same-origin',
		} );

		if ( fresh.ok ) {
			nonce = ( await fresh.text() ).trim();
			return request( method, route, body, false );
		}
	}

	if ( ! response.ok ) {
		const error = new Error( data.message || text.error );
		error.code = data.code || '';
		error.data = data.data || {};
		throw error;
	}

	return data;
}

/**
 * Run writes one after another. A guest's first write creates the list and
 * its cookie; a second write sent before that answer would create another list.
 *
 * @param {Function} task Returns a promise.
 * @return {Promise<*>} Result of the task.
 */
function queueWrite( task ) {
	const run = writeQueue.then( task, task );
	writeQueue = run.catch( () => {} );
	return run;
}

/**
 * Product and variation a button stands for right now.
 *
 * @param {HTMLElement} button Button.
 * @return {{productId:number, variationId:number, attributes:Object, exact:boolean}|null} Null while a variation must be chosen.
 */
function buttonTarget( button ) {
	const productId = Number( button.dataset.productId ) || 0;

	if ( button.dataset.needsVariation ) {
		if ( ! button.kiwlVariation ) {
			return null;
		}

		return {
			productId,
			variationId: button.kiwlVariation.id,
			attributes: button.kiwlVariation.attributes,
			exact: true,
		};
	}

	const variationId = Number( button.dataset.variationId ) || 0;

	return {
		productId,
		variationId,
		attributes: {},
		// A grid button for a variable product counts any saved variation.
		exact: variationId > 0,
	};
}

/**
 * Saved items that match a button.
 *
 * @param {HTMLElement} button Button.
 * @return {Array<{product_id:number, variation_id:number}>} Matching items.
 */
function matchingItems( button ) {
	const target = buttonTarget( button );

	if ( ! target ) {
		return [];
	}

	return state.items.filter(
		( item ) =>
			item.product_id === target.productId &&
			( ! target.exact || item.variation_id === target.variationId )
	);
}

/**
 * Draw one button in its saved / not saved state.
 *
 * @param {HTMLElement} button Button.
 */
function renderButton( button ) {
	const saved = matchingItems( button ).length > 0;
	const label = button.querySelector( '.kiwl-button__text' );
	const name = button.dataset.productName || '';
	// A shortcode may set its own texts (data-text-*); else the settings.
	const textAdd = button.dataset.textAdd || text.add;
	const textAdded = button.dataset.textAdded || text.added;
	const shown = saved ? textAdded : textAdd;

	button.classList.toggle( 'is-added', saved );
	button.setAttribute( 'aria-pressed', saved ? 'true' : 'false' );

	if ( label ) {
		label.textContent = shown;
	} else {
		// Icon only: a saved icon removes the product on click.
		button.title = saved ? text.remove : textAdd;
	}

	const action = label ? shown : button.title;
	button.setAttribute(
		'aria-label',
		name ? `${ action }: ${ name }` : action
	);

	if ( button.dataset.needsVariation ) {
		button.setAttribute(
			'aria-disabled',
			button.kiwlVariation ? 'false' : 'true'
		);
	}
}

/**
 * Draw every button and counter, then tell other scripts.
 */
function renderAll() {
	document.querySelectorAll( '.kiwl-button' ).forEach( renderButton );

	document.querySelectorAll( '[data-kiwl-count]' ).forEach( ( counter ) => {
		counter.textContent = String( state.count );
		counter
			.closest( '.kiwl-counter' )
			?.classList.toggle( 'is-empty', 0 === state.count );
	} );

	document.dispatchEvent(
		new CustomEvent( 'kiwl:updated', { detail: state } )
	);
}

/**
 * Take a state from the server.
 *
 * @param {Object} data Response of /state, /items or /cart.
 */
function setState( data ) {
	state = {
		...data,
		count: Number( data.count ) || 0,
		items: Array.isArray( data.items ) ? data.items : [],
		product_ids: Array.isArray( data.product_ids ) ? data.product_ids : [],
	};
	stateLoaded = true;
	renderAll();
	syncTables();
}

/**
 * Drop rows of the own wishlist table that are no longer saved, and show the
 * empty message when none are left. Runs only after the server sent a state.
 */
function syncTables() {
	if ( ! stateLoaded ) {
		return;
	}

	document
		.querySelectorAll( '[data-kiwl-wishlist="own"]' )
		.forEach( ( wrap ) => {
			const items = listItems( Number( wrap.dataset.kiwlListId ) || 0 );

			wrap.querySelectorAll( 'tr.kiwl-row' ).forEach( ( row ) => {
				const productId = Number( row.dataset.productId );
				const variationId = Number( row.dataset.variationId );
				const kept = items.some(
					( item ) =>
						item.product_id === productId &&
						item.variation_id === variationId
				);

				if ( ! kept ) {
					row.remove();
				}
			} );

			const empty = ! wrap.querySelector( 'tr.kiwl-row' );
			const parts = {
				'.kiwl-table': empty,
				'.kiwl-share': empty,
				'.kiwl-wishlist__empty': ! empty,
			};

			Object.entries( parts ).forEach( ( [ selector, hidden ] ) => {
				const element = wrap.querySelector( selector );
				if ( element ) {
					element.hidden = hidden;
				}
			} );
		} );
}

/**
 * Saved items of one list: from state.lists when the state has them, else
 * the visitor's items.
 *
 * @param {number} listId List ID, 0 for the default list.
 * @return {Array<{product_id:number, variation_id:number}>} Items.
 */
function listItems( listId ) {
	// hidden_lists: lists with a page of their own that pickers do not offer.
	const lists = [
		...( Array.isArray( state.lists ) ? state.lists : [] ),
		...( Array.isArray( state.hidden_lists ) ? state.hidden_lists : [] ),
	];

	if ( listId && lists.length ) {
		const list = lists.find( ( item ) => Number( item.id ) === listId );

		if ( list ) {
			return Array.isArray( list.items ) ? list.items : [];
		}
	}

	return state.items;
}

/**
 * Tell mini carts (classic and block) that the cart changed.
 */
function refreshCarts() {
	if ( window.jQuery ) {
		window.jQuery( document.body ).trigger( 'wc_fragment_refresh' );
	}

	document.body.dispatchEvent(
		new window.Event( 'wc-blocks_added_to_cart', { bubbles: true } )
	);
}

/**
 * Copy the share link.
 *
 * @param {HTMLElement} button Copy button with data-url.
 */
async function copyShareLink( button ) {
	const url = button.dataset.url || '';
	let copied = false;

	try {
		await window.navigator.clipboard.writeText( url );
		copied = true;
	} catch ( error ) {
		// No clipboard API (http pages, older browsers): copy from a hidden field.
		const field = document.createElement( 'textarea' );
		field.value = url;
		field.setAttribute( 'readonly', '' );
		field.style.position = 'fixed';
		field.style.opacity = '0';
		document.body.appendChild( field );
		field.select();
		try {
			copied = document.execCommand( 'copy' );
		} catch ( fallbackError ) {
			copied = false;
		}
		field.remove();
	}

	if ( copied ) {
		notice( text.copied );
	} else {
		// Last resort: let the shopper copy it by hand.
		window.prompt( text.copyPrompt, url ); // eslint-disable-line no-alert
	}
}



/**
 * Handle Remove, Add to cart and Copy link in the wishlist table.
 *
 * @param {HTMLElement} button Clicked control with data-kiwl-action.
 */
async function onTableAction( button ) {
	const action = button.dataset.kiwlAction;

	if ( 'copy' === action ) {
		copyShareLink( button );
		return;
	}

	

	const row = button.closest( 'tr.kiwl-row' );

	if ( ! row || button.classList.contains( 'is-loading' ) ) {
		return;
	}

	const wrap = row.closest( '[data-kiwl-list-id]' );
	const body = {
		product_id: Number( row.dataset.productId ),
		variation_id: Number( row.dataset.variationId ),
		list_id: wrap ? Number( wrap.dataset.kiwlListId ) || 0 : 0,
	};

	button.classList.add( 'is-loading' );
	button.setAttribute( 'aria-busy', 'true' );
	row.classList.add( 'is-loading' );

	try {
		if ( 'remove' === action ) {
			setState(
				await queueWrite( () => request( 'DELETE', 'items', body ) )
			);
			notice( text.removed );
			return;
		}

		const data = await queueWrite( () => request( 'POST', 'cart', body ) );
		setState( data );
		refreshCarts();

		if ( data.cart && data.cart.redirect ) {
			window.location.href = data.cart.redirect;
			return;
		}

		notice( text.addedToCart, {
			url: data.cart ? data.cart.url : '',
			label: text.viewCart,
		} );
	} catch ( error ) {
		if ( 'kiwl_choose_options' === error.code && error.data.product_url ) {
			window.location.href = error.data.product_url;
			return;
		}

		notice( error.message || text.error );
	} finally {
		button.classList.remove( 'is-loading' );
		button.removeAttribute( 'aria-busy' );
		row.classList.remove( 'is-loading' );
	}
}

/**
 * Show a short message. The region is a polite live region, so screen readers announce it.
 *
 * @param {string}                          message Message.
 * @param {{url:string, label:string}|null} link    Optional link after the message.
 */
function notice( message, link = null ) {
	let region = document.querySelector( '.kiwl-notice' );

	if ( ! region ) {
		region = document.createElement( 'div' );
		region.className = 'kiwl-notice';
		region.setAttribute( 'role', 'status' );
		region.setAttribute( 'aria-live', 'polite' );
		document.body.appendChild( region );
	}

	region.textContent = message;

	if ( link && link.url ) {
		const anchor = document.createElement( 'a' );
		anchor.href = link.url;
		anchor.textContent = link.label;
		region.append( ' ', anchor );
	}

	region.classList.add( 'is-visible' );
	clearTimeout( noticeTimer );
	noticeTimer = setTimeout(
		() => region.classList.remove( 'is-visible' ),
		4000
	);
}

/**
 * Handle a click on a wishlist button.
 *
 * @param {HTMLElement} button Button.
 */
async function onButtonClick( button ) {
	if ( button.classList.contains( 'is-loading' ) ) {
		return;
	}

	const target = buttonTarget( button );

	if ( ! target ) {
		notice( text.choose );
		return;
	}

	if ( ! settings.loggedIn && ! settings.guestEnabled ) {
		notice( text.login );
		window.location.href = settings.loginUrl;
		return;
	}

	const saved = matchingItems( button );
	const before = new window.CustomEvent( 'kiwl:before-toggle', {
		cancelable: true,
		detail: { button, target, saved },
	} );

	if ( ! document.dispatchEvent( before ) ) {
		return;
	}

	const showsText = !! button.querySelector( '.kiwl-button__text' );
	const url = state.wishlist_url || settings.wishlistUrl;

	// A saved button with text reads "View wishlist": go there.
	if ( saved.length && showsText && url ) {
		window.location.href = url;
		return;
	}

	button.classList.add( 'is-loading' );
	button.setAttribute( 'aria-busy', 'true' );

	try {
		if ( saved.length ) {
			let data = null;
			for ( const item of saved ) {
				data = await queueWrite( () =>
					request( 'DELETE', 'items', {
						product_id: item.product_id,
						variation_id: item.variation_id,
						list_id: Number( item.list_id ) || 0,
					} )
				);
			}
			setState( data );
			notice( text.removed );
		} else {
			const data = await queueWrite( () =>
				request( 'POST', 'items', {
					product_id: target.productId,
					variation_id: target.variationId,
					attributes: target.attributes,
				} )
			);
			setState( data );
			notice( text.saved, {
				url: state.wishlist_url || settings.wishlistUrl,
				label: text.viewList,
			} );
		}
	} catch ( error ) {
		if ( 'kiwl_login_required' === error.code ) {
			notice( text.login );
			window.location.href = error.data.login_url || settings.loginUrl;
			return;
		}

		notice( error.message || text.error );
	} finally {
		button.classList.remove( 'is-loading' );
		button.removeAttribute( 'aria-busy' );
	}
}

/**
 * Buttons that wait for a variation of this form's product.
 *
 * @param {HTMLFormElement} form Variations form.
 * @return {HTMLElement[]} Buttons.
 */
function variationButtons( form ) {
	const productId = form.dataset.product_id;
	const scope = form.closest( '.product, .type-product' ) || document;

	return [
		...scope.querySelectorAll( '.kiwl-button[data-needs-variation]' ),
	].filter( ( button ) => button.dataset.productId === productId );
}

/**
 * Chosen attributes in a variations form.
 *
 * @param {HTMLFormElement} form Variations form.
 * @return {Object} attribute_* => value.
 */
function chosenAttributes( form ) {
	const attributes = {};

	form.querySelectorAll( '[name^="attribute_"]' ).forEach( ( field ) => {
		if ( field.value ) {
			attributes[ field.name ] = field.value;
		}
	} );

	return attributes;
}

/**
 * Follow the WooCommerce variation form. Its events are jQuery events, so
 * listen with jQuery when the page has it (it does wherever the form exists).
 */
function watchVariations() {
	const $ = window.jQuery;

	if ( ! $ ) {
		return;
	}

	$( document.body ).on(
		'found_variation',
		'.variations_form',
		function ( event, variation ) {
			const attributes = chosenAttributes( this );
			variationButtons( this ).forEach( ( button ) => {
				button.kiwlVariation = {
					id: Number( variation.variation_id ) || 0,
					attributes,
				};
				renderButton( button );
			} );
		}
	);

	$( document.body ).on( 'reset_data', '.variations_form', function () {
		variationButtons( this ).forEach( ( button ) => {
			button.kiwlVariation = null;
			renderButton( button );
		} );
	} );
}

/**
 * Load the visitor's saved products.
 */
async function loadState() {
	if ( ! mayHaveList() ) {
		renderAll();
		return;
	}

	try {
		setState( await request( 'GET', 'state' ) );
	} catch ( error ) {
		renderAll();
	}
}

/**
 * Draw buttons that other scripts add later (infinite scroll, AJAX filters, quick view).
 */
function watchNewButtons() {
	if ( ! ( 'MutationObserver' in window ) ) {
		return;
	}

	let queued = false;

	new window.MutationObserver( ( mutations ) => {
		const added = mutations.some( ( mutation ) =>
			[ ...mutation.addedNodes ].some(
				( node ) =>
					1 === node.nodeType &&
					( node.matches( '.kiwl-button, [data-kiwl-count]' ) ||
						node.querySelector(
							'.kiwl-button, [data-kiwl-count]'
						) )
			)
		);

		if ( added && ! queued ) {
			queued = true;
			window.requestAnimationFrame( () => {
				queued = false;
				document
					.querySelectorAll( '.kiwl-button' )
					.forEach( renderButton );
			} );
		}
	} ).observe( document.body, { childList: true, subtree: true } );
}

// For scripts that extend the storefront. Set before init so they can use it right away.
window.kiwl = {
	request,
	queueWrite,
	setState,
	getState: () => state,
	notice,
	renderAll,
	refreshCarts,
	buttonTarget,
	matchingItems,
};

function init() {
	document.addEventListener( 'click', ( event ) => {
		const button = event.target.closest( '.kiwl-button' );

		if ( button ) {
			event.preventDefault();
			onButtonClick( button );
			return;
		}

		const control = event.target.closest(
			'.kiwl-wishlist [data-kiwl-action]'
		);

		if ( control ) {
			event.preventDefault();
			onTableAction( control );
		}
	} );

	// Back/forward cache: the list may have changed on another page.
	window.addEventListener( 'pageshow', ( event ) => {
		if ( event.persisted ) {
			loadState();
		}
	} );

	document.addEventListener( 'kiwl:refresh', loadState );

	watchVariations();
	watchNewButtons();
	
	loadState();
}

if ( 'loading' === document.readyState ) {
	document.addEventListener( 'DOMContentLoaded', init );
} else {
	init();
}
