/**
 * Option lists shared by the settings form and the live preview.
 * Values must match includes/Core/Settings.php.
 */
import { __ } from '@wordpress/i18n';

export const DISPLAY_OPTIONS = [
	{ value: 'icon_text', label: __( 'Icon and text', 'keyideas-wishlist' ) },
	{ value: 'icon', label: __( 'Icon only', 'keyideas-wishlist' ) },
	{ value: 'text', label: __( 'Text only', 'keyideas-wishlist' ) },
];

export const SINGLE_POSITIONS = [
	{
		value: 'after_title',
		label: __( 'After the product title', 'keyideas-wishlist' ),
	},
	{
		value: 'before_add_to_cart',
		label: __( 'Before the Add to cart button', 'keyideas-wishlist' ),
	},
	{
		value: 'after_add_to_cart',
		label: __( 'After the Add to cart button', 'keyideas-wishlist' ),
	},
	{
		value: 'after_summary',
		label: __( 'After the product summary', 'keyideas-wishlist' ),
	},
];

export const LOOP_POSITIONS = [
	{
		value: 'image_top_right',
		label: __( 'On the image, top right', 'keyideas-wishlist' ),
	},
	{
		value: 'image_top_left',
		label: __( 'On the image, top left', 'keyideas-wishlist' ),
	},
	{
		value: 'before_add_to_cart',
		label: __( 'Before the Add to cart button', 'keyideas-wishlist' ),
	},
	{
		value: 'after_add_to_cart',
		label: __( 'After the Add to cart button', 'keyideas-wishlist' ),
	},
];

export const TABLE_COLUMNS = [
	{
		value: 'image',
		label: __( 'Image', 'keyideas-wishlist' ),
		icon: 'format-image',
	},
	{
		value: 'name',
		label: __( 'Product', 'keyideas-wishlist' ),
		icon: 'products',
	},
	{ value: 'price', label: __( 'Price', 'keyideas-wishlist' ), icon: 'tag' },
	{
		value: 'stock',
		label: __( 'Stock', 'keyideas-wishlist' ),
		icon: 'archive',
	},
	{
		value: 'date',
		label: __( 'Date added', 'keyideas-wishlist' ),
		icon: 'calendar-alt',
	},
	{
		value: 'add_to_cart',
		label: __( 'Add to cart', 'keyideas-wishlist' ),
		icon: 'cart',
	},
	{
		value: 'remove',
		label: __( 'Remove', 'keyideas-wishlist' ),
		icon: 'trash',
	},
];

// Share buttons on the wishlist page, in display order. Free: Copy link only.
// Keep the icons in sync with ShareLinks::DASHICONS (the front end uses the same Dashicons).
export const SHARE_NETWORKS = [
	
	{
		value: 'copy',
		label: __( 'Copy link', 'keyideas-wishlist' ),
		icon: 'admin-links',
	},
	
];

// Buttons this site offers (ShareLinks::get_available()): Copy link only
// unless Pro is active. More than one means the admin picks them.
const AVAILABLE_SHARE = ( window.kiwlSettings &&
	window.kiwlSettings.shareNetworks ) || [ 'copy' ];

export const OFFERED_SHARE_NETWORKS = SHARE_NETWORKS.filter( ( network ) =>
	AVAILABLE_SHARE.includes( network.value )
);

export const CAN_PICK_SHARE_NETWORKS = OFFERED_SHARE_NETWORKS.length > 1;

/**
 * Share buttons the wishlist page shows with these settings.
 *
 * @param {Object} values Settings.
 * @return {Array} Buttons from OFFERED_SHARE_NETWORKS.
 */
export function activeShareNetworks( values ) {
	if ( ! CAN_PICK_SHARE_NETWORKS ) {
		return OFFERED_SHARE_NETWORKS;
	}

	return OFFERED_SHARE_NETWORKS.filter( ( network ) =>
		values.share_networks.includes( network.value )
	);
}

// [kiwl_button] options, shown in Settings > Placement and on the Help tab.
// Keep in sync with Button::shortcode().
export const BUTTON_ATTRIBUTES = [
	{
		name: 'product_id',
		description: __(
			'The product to save. Leave out on a product page or in a product list.',
			'keyideas-wishlist'
		),
		values: __( 'Product ID, e.g. 123', 'keyideas-wishlist' ),
	},
	{
		name: 'text',
		description: __(
			'Button text before the product is saved.',
			'keyideas-wishlist'
		),
		values: __( 'Any text', 'keyideas-wishlist' ),
	},
	{
		name: 'added_text',
		description: __(
			'Button text after the product is saved.',
			'keyideas-wishlist'
		),
		values: __( 'Any text', 'keyideas-wishlist' ),
	},
	{
		name: 'display',
		description: __(
			'Icon and text, icon only or text only.',
			'keyideas-wishlist'
		),
		values: 'icon_text, icon, text',
	},
	{
		name: 'icon',
		description: __(
			'The icon on the button. Use a built-in icon, a Dashicon, icon classes your theme loads (Font Awesome and the like), or the URL of an SVG or PNG file. You can also put an SVG between [kiwl_button] and [/kiwl_button].',
			'keyideas-wishlist'
		),
		values: [
			( ( window.kiwlSettings && window.kiwlSettings.icons ) || [] )
				.map( ( icon ) => icon.key )
				.join( ', ' ),
			'dashicons-star-filled',
			'fa-solid fa-heart',
			__( 'File URL', 'keyideas-wishlist' ),
		].join( ' · ' ),
	},
	{
		name: 'theme_style',
		description: __(
			"Look like your theme's buttons.",
			'keyideas-wishlist'
		),
		values: 'yes, no',
	},
];

export const BUTTON_EXAMPLES = [
	{
		code: '[kiwl_button display="icon" icon="star"]',
		note: __( 'A star icon without text.', 'keyideas-wishlist' ),
	},
	{
		code: '[kiwl_button icon="dashicons-heart"]',
		note: __( 'A Dashicon.', 'keyideas-wishlist' ),
	},
	{
		code: '[kiwl_button icon="fa-solid fa-heart"]',
		note: __(
			'A Font Awesome icon. Shows only if your theme or a plugin loads Font Awesome.',
			'keyideas-wishlist'
		),
	},
	{
		code: '[kiwl_button text="Save for later" added_text="Saved"]',
		note: __( 'Your own texts.', 'keyideas-wishlist' ),
	},
	{
		code: '[kiwl_button product_id="123" theme_style="yes"]',
		note: __(
			"Product 123, with your theme's button look.",
			'keyideas-wishlist'
		),
	},
];
