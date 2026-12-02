/**
 * Admin shell: brand header with the main nav. The open tab is kept in the URL (?tab=).
 */
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { addQueryArgs, getQueryArg, removeQueryArgs } from '@wordpress/url';

import Icon from './components/Icon';
import Toasts from './components/Toasts';
import Dashboard from './tabs/Dashboard';
import Settings from './tabs/Settings';
import Help from './tabs/Help';

function ExternalIcon() {
	return (
		<svg
			width="13"
			height="13"
			viewBox="0 0 24 24"
			fill="none"
			stroke="currentColor"
			strokeWidth="2"
			strokeLinecap="round"
			strokeLinejoin="round"
			aria-hidden="true"
			focusable="false"
		>
			<path d="M14 4h6v6" />
			<path d="M20 4l-9 9" />
			<path d="M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5" />
		</svg>
	);
}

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
	const {
		version,
		logoUrl,
		supportUrl,
		headerLinks = [],
		headerExtras = {},
	} = window.kiwlSettings || {};
	const externalLinks = [
		{
			name: 'support',
			title: __( 'Support', 'keyideas-wishlist' ),
			url: supportUrl,
		},
		...( headerExtras.links || [] ),
	].filter( ( item ) => item.url );
	const plan = headerExtras.plan;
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
						{ logoUrl ? (
							<img src={ logoUrl } alt="" />
						) : (
							<Icon name="heart" filled size={ 26 } />
						) }
					</span>
					<div className="kiwl-header__title">
						<div className="kiwl-header__name-row">
							<h1 className="kiwl-header__name">
								{ __(
									'Keyideas Wishlist',
									'keyideas-wishlist'
								) }
							</h1>
							{ version && (
								<span className="kiwl-header__version">
									{ `v${ version }` }
								</span>
							) }
						</div>
						<p className="kiwl-header__tagline">
							{ __(
								'Wishlists that bring shoppers back to buy',
								'keyideas-wishlist'
							) }
						</p>
					</div>
					<div className="kiwl-header__links">
						{ externalLinks.map( ( item ) => (
							<a
								key={ item.name }
								className="kiwl-header__link"
								href={ item.url }
								target="_blank"
								rel="noopener noreferrer"
							>
								{ item.title }
								<ExternalIcon />
								<span className="screen-reader-text">
									{ __(
										'(opens in a new tab)',
										'keyideas-wishlist'
									) }
								</span>
							</a>
						) ) }
						{ plan && plan.url && (
							<a className="kiwl-header__plan" href={ plan.url }>
								<span
									className="kiwl-header__plan-dot"
									aria-hidden="true"
								/>
								{ plan.name }
							</a>
						) }
						{ plan && ! plan.url && (
							<span className="kiwl-header__plan">
								<span
									className="kiwl-header__plan-dot"
									aria-hidden="true"
								/>
								{ plan.name }
							</span>
						) }
					</div>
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
							{ item.title }
						</button>
					) ) }
					{ headerLinks.map( ( item ) => (
						<a
							key={ item.name }
							className="kiwl-header__tab"
							href={ item.url }
						>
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
