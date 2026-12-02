/**
 * Help tab: the plugin's documentation. Getting started, shortcodes and
 * blocks, where the button shows, the wishlist page, guests, the dashboard,
 * caching, styling, languages, privacy, troubleshooting, developer hooks
 * and support. Other code can add topics through the JS filter
 * "kiwl.admin.helpTopics" (see HelpTopicList below).
 */
import { ExternalLink } from '@wordpress/components';
import { applyFilters } from '@wordpress/hooks';
import { __ } from '@wordpress/i18n';

import CopyCode from '../components/CopyCode';
import Section from '../components/Section';
import {
	CAN_PICK_SHARE_NETWORKS,
	BUTTON_ATTRIBUTES,
	BUTTON_EXAMPLES,
} from '../options';

const adminUrl = ( window.kiwlSettings && window.kiwlSettings.adminUrl ) || '';

/**
 * Link to a settings section.
 *
 * @param {string} section Section name (button, style, placement, wishlist, general).
 * @return {string} URL.
 */
const settingsLink = ( section ) =>
	`${ adminUrl }&tab=settings&section=${ section }`;

const TOPICS = [
	{ id: 'start', label: __( 'Getting started', 'keyideas-wishlist' ) },
	{
		id: 'shortcodes',
		label: __( 'Shortcodes and blocks', 'keyideas-wishlist' ),
	},
	{
		id: 'placement',
		label: __( 'Where the button shows', 'keyideas-wishlist' ),
	},
	{ id: 'page', label: __( 'Wishlist page', 'keyideas-wishlist' ) },
	{ id: 'guests', label: __( 'Guests and accounts', 'keyideas-wishlist' ) },
	{ id: 'dashboard', label: __( 'Dashboard', 'keyideas-wishlist' ) },
	{ id: 'caching', label: __( 'Speed and caching', 'keyideas-wishlist' ) },
	{ id: 'look', label: __( 'Change the look', 'keyideas-wishlist' ) },
	{ id: 'languages', label: __( 'Languages', 'keyideas-wishlist' ) },
	{ id: 'privacy', label: __( 'Privacy and data', 'keyideas-wishlist' ) },
	{ id: 'faq', label: __( 'Troubleshooting', 'keyideas-wishlist' ) },
	{ id: 'developers', label: __( 'For developers', 'keyideas-wishlist' ) },
];

const STEPS = [
	{
		title: __( 'Style the button', 'keyideas-wishlist' ),
		text: __(
			'The button shows on product pages and in the shop grid on its own. Pick its text, icon and colours.',
			'keyideas-wishlist'
		),
		section: 'button',
	},
	{
		title: __( 'Check the wishlist page', 'keyideas-wishlist' ),
		text: __(
			'A Wishlist page was created on activation. Choose another page, the table columns and the share link if you like.',
			'keyideas-wishlist'
		),
		section: 'wishlist',
	},
	{
		title: __( 'Add the header counter', 'keyideas-wishlist' ),
		text: __(
			'Add the Wishlist Counter block or the [kiwl_counter] shortcode to your header.',
			'keyideas-wishlist'
		),
		section: 'general',
	},
];

const SHORTCODES = [
	{
		code: '[kiwl_button]',
		block: __( 'Wishlist Button', 'keyideas-wishlist' ),
		description: __(
			'The add-to-wishlist button. On a product page or in a product list it saves that product. Options below.',
			'keyideas-wishlist'
		),
	},
	{
		code: '[kiwl_wishlist]',
		block: __( 'Wishlist', 'keyideas-wishlist' ),
		description: __(
			'The wishlist table with image, price, stock, Add to cart and share buttons. Put it on the wishlist page.',
			'keyideas-wishlist'
		),
	},
	{
		code: '[kiwl_counter]',
		block: __( 'Wishlist Counter', 'keyideas-wishlist' ),
		description: __(
			'An icon with the number of saved products that links to the wishlist page. Put it in the header.',
			'keyideas-wishlist'
		),
	},
	{
		code: '[kiwl_counter text="Wishlist"]',
		block: __(
			'Wishlist Counter, with Text set in its side panel',
			'keyideas-wishlist'
		),
		description: __(
			'The counter with text next to the icon.',
			'keyideas-wishlist'
		),
	},
];

const FILTERS = [
	[ 'kiwl_button_html', __( 'Button markup.', 'keyideas-wishlist' ) ],
	[
		'kiwl_counter_html',
		__( 'Header counter markup.', 'keyideas-wishlist' ),
	],
	[
		'kiwl_share_links',
		__(
			'Share buttons on the wishlist page. Remove a key to hide a button.',
			'keyideas-wishlist'
		),
	],
	[
		'kiwl_wishlist_rows',
		__( 'Rows of the wishlist table.', 'keyideas-wishlist' ),
	],
	[
		'kiwl_wishlist_template_args',
		__(
			'Everything passed to the wishlist template.',
			'keyideas-wishlist'
		),
	],
	[
		'kiwl_wishlist_page_id',
		__(
			'The wishlist page ID, e.g. to return a translated page.',
			'keyideas-wishlist'
		),
	],
	[
		'kiwl_state',
		__(
			"The visitor's saved products sent to the storefront script.",
			'keyideas-wishlist'
		),
	],
	[
		'kiwl_script_settings',
		__(
			'Settings passed to the storefront script (window.kiwlSettings).',
			'keyideas-wishlist'
		),
	],
	[
		'kiwl_guest_cookie_lifetime',
		__(
			'How long a guest wishlist lasts, in seconds. Default 30 days.',
			'keyideas-wishlist'
		),
	],
	[
		'kiwl_rate_limit',
		__(
			'Wishlist changes one visitor may make per minute. Default 30; 0 turns the limit off.',
			'keyideas-wishlist'
		),
	],
	[
		'kiwl_wishlist_columns',
		__(
			'Columns of the wishlist table. Gets whether it is the own list.',
			'keyideas-wishlist'
		),
	],
	[
		'kiwl_wishlist_classes',
		__( 'Extra CSS classes on the wishlist wrapper.', 'keyideas-wishlist' ),
	],
	[
		'kiwl_translatable_settings',
		__(
			'Settings that WPML and Polylang can translate.',
			'keyideas-wishlist'
		),
	],
	[ 'kiwl_default_settings', __( 'Default settings.', 'keyideas-wishlist' ) ],
];

const ACTIONS = [
	[
		'kiwl_item_added',
		__( 'A product was added to a wishlist.', 'keyideas-wishlist' ),
	],
	[
		'kiwl_item_removed',
		__( 'A product was removed from a wishlist.', 'keyideas-wishlist' ),
	],
	[
		'kiwl_list_created',
		__( 'A wishlist was created.', 'keyideas-wishlist' ),
	],
	[
		'kiwl_list_deleted',
		__( 'A wishlist and its products were deleted.', 'keyideas-wishlist' ),
	],
	[
		'kiwl_guest_list_merged',
		__(
			"A guest wishlist moved into a customer's account on login.",
			'keyideas-wishlist'
		),
	],
	[
		'kiwl_wishlist_before_table',
		__(
			'Runs on the wishlist page before the table.',
			'keyideas-wishlist'
		),
	],
	[
		'kiwl_wishlist_after_table',
		__( 'Runs on the wishlist page after the table.', 'keyideas-wishlist' ),
	],
	[
		'kiwl_settings_reset',
		__( 'The settings were reset.', 'keyideas-wishlist' ),
	],
	[
		'kiwl_loaded',
		__(
			'The plugin is loaded and WooCommerce is ready.',
			'keyideas-wishlist'
		),
	],
];

const FAQ = [
	{
		q: __(
			'The button does not show on my products.',
			'keyideas-wishlist'
		),
		a: __(
			'Check Settings > Placement: "Add the button automatically" must be on for the product page and the shop grid. Some page builders and custom templates skip the WooCommerce places the button uses; add the [kiwl_button] shortcode or the Wishlist Button block there instead.',
			'keyideas-wishlist'
		),
	},
	{
		q: __(
			'The button does not change after I click it.',
			'keyideas-wishlist'
		),
		a: __(
			'The page loads the visitor\'s saved products with a small request after the page shows. A plugin that delays or combines JavaScript can stop it; exclude "kiwl-frontend" from that plugin and clear its cache.',
			'keyideas-wishlist'
		),
	},
	{
		q: __(
			"The wishlist page shows someone else's products.",
			'keyideas-wishlist'
		),
		a: __(
			'The plugin tells caching plugins not to cache the wishlist page. If your host has its own page cache, exclude the wishlist page from it.',
			'keyideas-wishlist'
		),
	},
	{
		q: __( 'A Font Awesome icon does not show.', 'keyideas-wishlist' ),
		a: __(
			'The plugin does not load Font Awesome. It shows only when your theme or another plugin loads it, and the class must match that version: Font Awesome 5 uses "fas fa-heart", version 6 uses "fa-solid fa-heart".',
			'keyideas-wishlist'
		),
	},
	
	{
		q: __(
			'My translated button text does not show.',
			'keyideas-wishlist'
		),
		a: __(
			'Save the settings once so WPML finds the new texts, then translate them in WPML > String Translation or Polylang > Strings translations under "Keyideas Wishlist". Clear your page cache afterwards.',
			'keyideas-wishlist'
		),
	},
	{
		q: __(
			'Guests see a login page when they click the button.',
			'keyideas-wishlist'
		),
		a: __(
			'Guest wishlists are off. Turn on "Guest wishlist" in Settings > General.',
			'keyideas-wishlist'
		),
	},
];

function Topic( { id, title, description, children } ) {
	return (
		<div id={ `kiwl-help-${ id }` } className="kiwl-help__topic">
			<Section title={ title } description={ description }>
				<div className="kiwl-doc">{ children }</div>
			</Section>
		</div>
	);
}

function CodeTable( { rows, heading } ) {
	return (
		<table className="kiwl-table kiwl-attr-table">
			<thead>
				<tr>
					<th scope="col">{ heading }</th>
					<th scope="col">
						{ __( 'What it does', 'keyideas-wishlist' ) }
					</th>
				</tr>
			</thead>
			<tbody>
				{ rows.map( ( [ name, text ] ) => (
					<tr key={ name }>
						<td>
							<code className="kiwl-code">{ name }</code>
						</td>
						<td>{ text }</td>
					</tr>
				) ) }
			</tbody>
		</table>
	);
}

/**
 * Topics added through the "kiwl.admin.helpTopics" filter, each
 * { id, label, title, description, badge, items: string[], section }.
 * "section" links to that settings section.
 *
 * @param {Object}   props        Props.
 * @param {Object[]} props.topics Topics.
 * @return {Element[]} Topics.
 */
function HelpTopicList( { topics } ) {
	return topics.map( ( topic ) => (
		<Topic
			key={ topic.id }
			id={ topic.id }
			title={
				topic.badge ? (
					<>
						{ topic.title }{ ' ' }
						<span className="kiwl-badge">{ topic.badge }</span>
					</>
				) : (
					topic.title
				)
			}
			description={ topic.description }
		>
			<ul>
				{ ( topic.items || [] ).map( ( item ) => (
					<li key={ item }>{ item }</li>
				) ) }
			</ul>
			{ adminUrl && topic.section && (
				<a href={ settingsLink( topic.section ) }>
					{ __( 'Open settings', 'keyideas-wishlist' ) }
				</a>
			) }
		</Topic>
	) );
}

export default function Help() {
	const extraTopics = applyFilters( 'kiwl.admin.helpTopics', [] ).filter(
		( topic ) => topic && topic.id && topic.title
	);
	const navTopics = [
		...TOPICS.filter(
			( topic ) => ! [ 'faq', 'developers' ].includes( topic.id )
		),
		...extraTopics.map( ( topic ) => ( {
			id: topic.id,
			label: topic.label || topic.title,
		} ) ),
		...TOPICS.filter( ( topic ) =>
			[ 'faq', 'developers' ].includes( topic.id )
		),
	];

	let shareHelp = __(
		'Copy link: shoppers copy the link of their wishlist and send it anywhere. Set the text before the button. A shared link shows a read-only copy of the list, hidden from search engines.',
		'keyideas-wishlist'
	);
	

	return (
		<div className="kiwl-help">
			<nav
				className="kiwl-help-nav"
				aria-label={ __( 'Help topics', 'keyideas-wishlist' ) }
			>
				{ navTopics.map( ( topic ) => (
					<a key={ topic.id } href={ `#kiwl-help-${ topic.id }` }>
						{ topic.label }
					</a>
				) ) }
			</nav>

			<Topic
				id="start"
				title={ __( 'Getting started', 'keyideas-wishlist' ) }
				description={ __(
					'Three steps to a working wishlist.',
					'keyideas-wishlist'
				) }
			>
				<ol className="kiwl-steps">
					{ STEPS.map( ( step, index ) => (
						<li key={ step.title } className="kiwl-steps__item">
							<span className="kiwl-steps__number">
								{ index + 1 }
							</span>
							<div>
								<p className="kiwl-steps__title">
									{ step.title }
								</p>
								<p className="kiwl-steps__text">
									{ step.text }
								</p>
								{ adminUrl && (
									<a href={ settingsLink( step.section ) }>
										{ __(
											'Open settings',
											'keyideas-wishlist'
										) }
									</a>
								) }
							</div>
						</li>
					) ) }
				</ol>
			</Topic>

			<Topic
				id="shortcodes"
				title={ __( 'Shortcodes and blocks', 'keyideas-wishlist' ) }
				description={ __(
					'Use a block in the block editor, or the shortcode anywhere else: page builders, widgets, custom templates.',
					'keyideas-wishlist'
				) }
			>
				<table className="kiwl-table kiwl-attr-table">
					<thead>
						<tr>
							<th scope="col">
								{ __( 'Shortcode', 'keyideas-wishlist' ) }
							</th>
							<th scope="col">
								{ __( 'Block', 'keyideas-wishlist' ) }
							</th>
							<th scope="col">
								{ __( 'What it shows', 'keyideas-wishlist' ) }
							</th>
						</tr>
					</thead>
					<tbody>
						{ SHORTCODES.map( ( item ) => (
							<tr key={ item.code }>
								<td>
									<CopyCode code={ item.code } />
								</td>
								<td>{ item.block }</td>
								<td>{ item.description }</td>
							</tr>
						) ) }
					</tbody>
				</table>

				<h3>{ __( 'Button options', 'keyideas-wishlist' ) }</h3>
				<p>
					{ __(
						'[kiwl_button] takes these options. All are optional; leave one out and the button uses the settings. The Wishlist Button block has a Product ID option in its side panel.',
						'keyideas-wishlist'
					) }
				</p>
				<table className="kiwl-table kiwl-attr-table">
					<thead>
						<tr>
							<th scope="col">
								{ __( 'Option', 'keyideas-wishlist' ) }
							</th>
							<th scope="col">
								{ __( 'What it does', 'keyideas-wishlist' ) }
							</th>
							<th scope="col">
								{ __( 'Values', 'keyideas-wishlist' ) }
							</th>
						</tr>
					</thead>
					<tbody>
						{ BUTTON_ATTRIBUTES.map( ( attribute ) => (
							<tr key={ attribute.name }>
								<td>
									<code className="kiwl-code">
										{ attribute.name }
									</code>
								</td>
								<td>{ attribute.description }</td>
								<td className="kiwl-attr-table__values">
									{ attribute.values }
								</td>
							</tr>
						) ) }
					</tbody>
				</table>

				<h3>{ __( 'Examples', 'keyideas-wishlist' ) }</h3>
				<div className="kiwl-examples">
					{ BUTTON_EXAMPLES.map( ( example ) => (
						<div className="kiwl-example" key={ example.code }>
							<CopyCode code={ example.code } />
							<span className="kiwl-example__note">
								{ example.note }
							</span>
						</div>
					) ) }
					<div className="kiwl-example">
						<CopyCode code='[kiwl_button]<svg viewBox="0 0 24 24">…</svg>[/kiwl_button]' />
						<span className="kiwl-example__note">
							{ __(
								'Your own SVG icon. Scripts and event attributes are removed.',
								'keyideas-wishlist'
							) }
						</span>
					</div>
				</div>
			</Topic>

			<Topic
				id="placement"
				title={ __( 'Where the button shows', 'keyideas-wishlist' ) }
				description={ __(
					'Set in Settings > Placement, separately for the product page and the shop grid.',
					'keyideas-wishlist'
				) }
			>
				<ul>
					<li>
						{ __(
							'Product page: after the title, before or after the Add to cart button, or after the product summary. Out-of-stock products have no Add to cart button; the button then shows after the price.',
							'keyideas-wishlist'
						) }
					</li>
					<li>
						{ __(
							'Shop grid: as an icon on the product image (top right or top left), or before or after the Add to cart button. On the image, the icon moves below a sale badge in the same corner.',
							'keyideas-wishlist'
						) }
					</li>
					<li>
						{ __(
							'Variable products: on the product page the button waits until the shopper picks the options, then saves that exact variation. In the shop grid it saves the product.',
							'keyideas-wishlist'
						) }
					</li>
					<li>
						{ __(
							'Block themes and product blocks (Product Collection) get the button in the same places.',
							'keyideas-wishlist'
						) }
					</li>
					<li>
						{ __(
							'Turn off "Add the button automatically" to place the button only where you put the shortcode or block.',
							'keyideas-wishlist'
						) }
					</li>
				</ul>
				{ adminUrl && (
					<a href={ settingsLink( 'placement' ) }>
						{ __( 'Open Placement settings', 'keyideas-wishlist' ) }
					</a>
				) }
			</Topic>

			<Topic
				id="page"
				title={ __( 'Wishlist page', 'keyideas-wishlist' ) }
				description={ __(
					'The page with the [kiwl_wishlist] shortcode or the Wishlist block.',
					'keyideas-wishlist'
				) }
			>
				<ul>
					<li>
						{ __(
							'Columns: image, product, price, stock, date added, Add to cart and remove. Choose them and their order in Settings > Wishlist page. Variations show their options under the product name.',
							'keyideas-wishlist'
						) }
					</li>
					<li>
						{ __(
							'Add to cart puts the product in the cart with its saved options. If an option is missing, the shopper goes to the product page to pick it. Optional: remove the product from the wishlist after it goes to the cart, and go to the cart page.',
							'keyideas-wishlist'
						) }
					</li>
					<li>{ shareHelp }</li>
					<li>
						{ __(
							'An empty wishlist shows a message and a Return to shop button.',
							'keyideas-wishlist'
						) }
					</li>
				</ul>
				{ adminUrl && (
					<a href={ settingsLink( 'wishlist' ) }>
						{ __(
							'Open Wishlist page settings',
							'keyideas-wishlist'
						) }
					</a>
				) }
			</Topic>

			<Topic
				id="guests"
				title={ __( 'Guests and accounts', 'keyideas-wishlist' ) }
			>
				<ul>
					<li>
						{ __(
							'With "Guest wishlist" on, visitors can save products without an account. Their list is kept for 30 days in the browser.',
							'keyideas-wishlist'
						) }
					</li>
					<li>
						{ __(
							'When a guest logs in or registers, the products move to their account. Products already in the account are not added twice.',
							'keyideas-wishlist'
						) }
					</li>
					<li>
						{ __(
							'With "Guest wishlist" off, a guest who clicks the button goes to the login page.',
							'keyideas-wishlist'
						) }
					</li>
					<li>
						{ __(
							'Cookies, only for guests and only after they save a product: kiwl_guest (a random code that finds the list) and kiwl_has_list (tells the page a list exists). Neither holds a name or email.',
							'keyideas-wishlist'
						) }
					</li>
				</ul>
			</Topic>

			<Topic
				id="dashboard"
				title={ __( 'Dashboard', 'keyideas-wishlist' ) }
			>
				<ul>
					<li>
						{ __(
							'Saved products and wishlists in use, and the 10 most saved products.',
							'keyideas-wishlist'
						) }
					</li>
					<li>
						{ __(
							'Wishlists table: every wishlist with its shopper (customer or guest), product count and dates. Search by ID, name or email, filter customers or guests, sort, and open a list to see its products.',
							'keyideas-wishlist'
						) }
					</li>
					<li>
						{ __(
							'Delete one wishlist with the trash icon, or tick several and delete them together. Deleted wishlists cannot be restored.',
							'keyideas-wishlist'
						) }
					</li>
				</ul>
			</Topic>

			<Topic
				id="caching"
				title={ __( 'Speed and caching', 'keyideas-wishlist' ) }
			>
				<ul>
					<li>
						{ __(
							'Scripts and styles load only on pages that show a button, a wishlist or a counter.',
							'keyideas-wishlist'
						) }
					</li>
					<li>
						{ __(
							"Product and shop pages stay cacheable: the button and counter fill in each visitor's saved products after the page loads.",
							'keyideas-wishlist'
						) }
					</li>
					<li>
						{ __(
							'The wishlist page is personal, so the plugin tells caching plugins (WP Super Cache, W3 Total Cache, WP Rocket, LiteSpeed Cache and others) not to cache it. Shared lists stay cacheable.',
							'keyideas-wishlist'
						) }
					</li>
				</ul>
			</Topic>

			<Topic
				id="look"
				title={ __( 'Change the look', 'keyideas-wishlist' ) }
			>
				<ul>
					<li>
						{ __(
							'Settings > Button and Style: text, icon, colours, sizes, corners and border, with a live preview. "Use the theme button style" makes the button look like your theme\'s buttons.',
							'keyideas-wishlist'
						) }
					</li>
					<li>
						{ __(
							'Change the wishlist table: copy templates/wishlist.php from the plugin to yourtheme/keyideas-wishlist/wishlist.php and edit the copy. Keep the kiwl- classes and data-kiwl- attributes.',
							'keyideas-wishlist'
						) }
					</li>
					<li>
						{ __(
							'CSS classes: .kiwl-button (.is-added once saved), .kiwl-counter, .kiwl-wishlist, .kiwl-table, .kiwl-share.',
							'keyideas-wishlist'
						) }
					</li>
				</ul>
			</Topic>

			<Topic
				id="languages"
				title={ __( 'Languages', 'keyideas-wishlist' ) }
				description={ __(
					'Works with WPML and Polylang. Nothing to set up.',
					'keyideas-wishlist'
				) }
			>
				<ul>
					<li>
						{ __(
							'The texts you type in the settings (button text, share text and the others) show in WPML > String Translation and Polylang > Strings translations under "Keyideas Wishlist". Translate them there.',
							'keyideas-wishlist'
						) }
					</li>
					<li>
						{ __(
							'Translate the wishlist page with WPML or Polylang like any other page. Shoppers go to the page in their language; until it is published they see the original page.',
							'keyideas-wishlist'
						) }
					</li>
					<li>
						{ __(
							"The plugin's own texts come from WordPress.org language packs.",
							'keyideas-wishlist'
						) }
					</li>
				</ul>
			</Topic>

			<Topic
				id="privacy"
				title={ __( 'Privacy and data', 'keyideas-wishlist' ) }
			>
				<ul>
					<li>
						{ __(
							'Tools > Export Personal Data and Erase Personal Data include customer wishlists.',
							'keyideas-wishlist'
						) }
					</li>
					<li>
						{ __(
							'Settings > Privacy has suggested text for your privacy policy.',
							'keyideas-wishlist'
						) }
					</li>
					<li>
						{ __(
							'Deleting the plugin keeps wishlists by default. Turn on "Delete all data when the plugin is deleted" in Settings > General to remove them, together with the settings; the wishlist page goes to the trash.',
							'keyideas-wishlist'
						) }
					</li>
					<li>
						{ __(
							'The plugin sends no data to other sites and loads no files from them.',
							'keyideas-wishlist'
						) }
					</li>
				</ul>
			</Topic>

			<HelpTopicList topics={ extraTopics } />

			<Topic
				id="faq"
				title={ __( 'Troubleshooting', 'keyideas-wishlist' ) }
			>
				<div className="kiwl-faq">
					{ FAQ.filter(
						( item ) => ! item.share || CAN_PICK_SHARE_NETWORKS
					).map( ( item ) => (
						<details key={ item.q }>
							<summary>{ item.q }</summary>
							<p>{ item.a }</p>
						</details>
					) ) }
				</div>
			</Topic>

			<Topic
				id="developers"
				title={ __( 'For developers', 'keyideas-wishlist' ) }
				description={ __(
					'Hooks, events and REST routes. Every name starts with kiwl.',
					'keyideas-wishlist'
				) }
			>
				<h3>{ __( 'Filters', 'keyideas-wishlist' ) }</h3>
				<CodeTable
					rows={ FILTERS }
					heading={ __( 'Filter', 'keyideas-wishlist' ) }
				/>

				<h3>{ __( 'Actions', 'keyideas-wishlist' ) }</h3>
				<CodeTable
					rows={ ACTIONS }
					heading={ __( 'Action', 'keyideas-wishlist' ) }
				/>

				<h3>{ __( 'JavaScript events', 'keyideas-wishlist' ) }</h3>
				<CodeTable
					rows={ [
						[
							'kiwl:updated',
							__(
								'Fired on document after the saved products change. event.detail holds the count and the items.',
								'keyideas-wishlist'
							),
						],
						[
							'kiwl:refresh',
							__(
								'Dispatch it on document to load the saved products again, e.g. after AJAX filters.',
								'keyideas-wishlist'
							),
						],
					] }
					heading={ __( 'Event', 'keyideas-wishlist' ) }
				/>

				<h3>{ __( 'REST routes', 'keyideas-wishlist' ) }</h3>
				<CodeTable
					rows={ [
						[
							'GET /wp-json/keyideas-wishlist/v1/state',
							__(
								"The visitor's saved products.",
								'keyideas-wishlist'
							),
						],
						[
							'POST /wp-json/keyideas-wishlist/v1/items',
							__(
								'Save a product (product_id, variation_id, attributes).',
								'keyideas-wishlist'
							),
						],
						[
							'DELETE /wp-json/keyideas-wishlist/v1/items',
							__( 'Remove a product.', 'keyideas-wishlist' ),
						],
						[
							'POST /wp-json/keyideas-wishlist/v1/cart',
							__(
								'Add a saved product to the cart.',
								'keyideas-wishlist'
							),
						],
					] }
					heading={ __( 'Route', 'keyideas-wishlist' ) }
				/>
				<p>
					{ __(
						'Logged-in users send the wp_rest nonce in the X-WP-Nonce header. Each visitor can change only their own list.',
						'keyideas-wishlist'
					) }
				</p>
			</Topic>

			<Section
				title={ __( 'Need help?', 'keyideas-wishlist' ) }
				description={ __(
					'Contact the Keyideas team with your question.',
					'keyideas-wishlist'
				) }
				actions={
					<ExternalLink
						href={
							window.kiwlSettings?.supportUrl ||
							'https://www.keyideasinfotech.com/contact-us/'
						}
					>
						{ __( 'Contact support', 'keyideas-wishlist' ) }
					</ExternalLink>
				}
			/>
		</div>
	);
}
