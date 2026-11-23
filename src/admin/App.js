/**
 * Admin shell: brand header with the main nav. The open tab is kept in the URL (?tab=).
 */
import { Dashicon } from '@wordpress/components';
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { addQueryArgs, getQueryArg, removeQueryArgs } from '@wordpress/url';

import Icon from './components/Icon';
import Toasts from './components/Toasts';
import Dashboard from './tabs/Dashboard';
import Settings from './tabs/Settings';
import Help from './tabs/Help';

const TABS = [
	{
		name: 'dashboard',
		title: __( 'Dashboard', 'keyideas-wishlist' ),
		icon: 'chart-bar',
		Component: Dashboard,
	},
	{
		name: 'settings',
		title: __( 'Settings', 'keyideas-wishlist' ),
		icon: 'admin-settings',
		Component: Settings,
	},
	{
		name: 'help',
		title: __( 'Help', 'keyideas-wishlist' ),
		icon: 'editor-help',
		Component: Help,
	},
];

/**
 * Move the "current" mark in the WordPress sidebar submenu to the open tab,
 * because switching tabs here does not reload the page.
 *
 * @param {string} name Tab name.
 */
function syncAdminMenu( name ) {
	const links = document.querySelectorAll(
		'#toplevel_page_keyideas-wishlist .wp-submenu a'
	);

	links.forEach( ( link ) => {
		const linkTab =
			getQueryArg( link.getAttribute( 'href' ) || '', 'tab' ) ||
			'dashboard';
		const isCurrent = linkTab === name;

		link.classList.toggle( 'current', isCurrent );
		link.parentElement.classList.toggle( 'current', isCurrent );
		if ( isCurrent ) {
			link.setAttribute( 'aria-current', 'page' );
		} else {
			link.removeAttribute( 'aria-current' );
		}
	} );
}

function getInitialTab() {
	const tab = getQueryArg( window.location.href, 'tab' );

	return TABS.some( ( item ) => item.name === tab ) ? tab : 'dashboard';
}

export default function App() {
	const [ tab, setTab ] = useState( getInitialTab );
	const { version, headerLinks = [] } = window.kiwlSettings || {};
	const { Component } = TABS.find( ( item ) => item.name === tab );

	const openTab = ( name ) => {
		setTab( name );
		syncAdminMenu( name );
		window.history.replaceState(
			null,
			'',
			addQueryArgs( removeQueryArgs( window.location.href, 'section' ), {
				tab: name,
			} )
		);
	};

	return (
		<div className="kiwl-admin">
			<header className="kiwl-header">
				<div className="kiwl-header__brand">
					<span className="kiwl-header__logo">
						<Icon name="heart" filled size={ 18 } />
					</span>
					<h1 className="kiwl-header__name">
						{ __( 'Keyideas Wishlist', 'keyideas-wishlist' ) }
					</h1>
					{ version && (
						<span className="kiwl-badge">{ `v${ version }` }</span>
					) }
				</div>
				<nav
					className="kiwl-header__nav"
					aria-label={ __(
						'Keyideas Wishlist',
						'keyideas-wishlist'
					) }
				>
					{ TABS.map( ( item ) => (
						<button
							key={ item.name }
							type="button"
							className={ `kiwl-header__tab${
								item.name === tab ? ' is-active' : ''
							}` }
							aria-current={
								item.name === tab ? 'page' : undefined
							}
							onClick={ () => openTab( item.name ) }
						>
							<Dashicon icon={ item.icon } />
							{ item.title }
						</button>
					) ) }
					{ headerLinks.map( ( item ) => (
						<a
							key={ item.name }
							className="kiwl-header__tab"
							href={ item.url }
						>
							<Dashicon icon={ item.icon } />
							{ item.title }
						</a>
					) ) }
				</nav>
			</header>
			<hr className="wp-header-end" />

			<main className="kiwl-main">
				<Component />
			</main>

			<Toasts />
		</div>
	);
}
