/**
 * Live preview of the unsaved settings, matched to the open settings section:
 *
 * - button / style / placement: button states, product page and shop grid card.
 * - wishlist: the wishlist table with the chosen columns.
 * - general: the header counter and guest access.
 */
import { Dashicon } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { activeShareNetworks, TABLE_COLUMNS } from '../options';
import Icon from './Icon';

const CURRENCY = ( window.kiwlSettings && window.kiwlSettings.currency ) || '$';

/**
 * CSS custom properties for the demo button. Empty settings are left out so the CSS fallbacks apply.
 *
 * @param {Object} values Settings.
 * @return {Object} Style object.
 */
function buttonVars( values ) {
	const vars = {
		'--kiwl-icon': values.icon_color,
		'--kiwl-icon-h': values.icon_color_hover,
		'--kiwl-text': values.text_color,
		'--kiwl-text-h': values.text_color_hover,
		'--kiwl-bg': values.bg_color,
		'--kiwl-bg-h': values.bg_color_hover,
		'--kiwl-border': values.border_color,
		'--kiwl-border-h': values.border_color_hover,
		'--kiwl-radius': `${ values.button_radius }px`,
		'--kiwl-border-w': `${ values.border_width }px`,
		'--kiwl-icon-size': `${ values.icon_size }px`,
		'--kiwl-font-size': values.font_size
			? `${ values.font_size }px`
			: undefined,
	};

	return Object.fromEntries(
		Object.entries( vars ).filter( ( [ , value ] ) => value )
	);
}

function DemoButton( {
	values,
	added = false,
	hover = false,
	compact = false,
} ) {
	const showIcon = values.button_display !== 'text';
	const showText = values.button_display !== 'icon' && ! compact;
	const text = added ? values.button_text_added : values.button_text_add;
	const classes = [
		'kiwl-demo-btn',
		values.use_theme_style && ! compact ? 'is-theme' : '',
		values.bg_color || values.border_color ? 'has-box' : '',
		showText ? '' : 'is-icon-only',
		compact ? 'is-compact' : '',
		hover ? 'is-hover' : '',
	]
		.filter( Boolean )
		.join( ' ' );

	return (
		<span
			className={ classes }
			style={ buttonVars( values ) }
			title={ showText ? undefined : text }
		>
			{ ( showIcon || compact ) && (
				<span className="kiwl-demo-btn__icon">
					<Icon name={ values.button_icon } filled={ added } />
				</span>
			) }
			{ showText && <span>{ text }</span> }
		</span>
	);
}

function Block( { title, children } ) {
	return (
		<div className="kiwl-preview__block">
			<p className="kiwl-preview__label">{ title }</p>
			{ children }
		</div>
	);
}

function Hidden( { children } ) {
	return (
		<p className="kiwl-preview__hidden">
			<Dashicon icon="hidden" />
			{ children }
		</p>
	);
}

function ButtonStates( { values } ) {
	return (
		<Block title={ __( 'Button states', 'keyideas-wishlist' ) }>
			<div className="kiwl-preview__states">
				<div className="kiwl-preview__state">
					<span>{ __( 'Default', 'keyideas-wishlist' ) }</span>
					<DemoButton values={ values } />
				</div>
				<div className="kiwl-preview__state">
					<span>{ __( 'Hover', 'keyideas-wishlist' ) }</span>
					<DemoButton values={ values } hover />
				</div>
				<div className="kiwl-preview__state">
					<span>{ __( 'Added', 'keyideas-wishlist' ) }</span>
					<DemoButton values={ values } added />
				</div>
			</div>
		</Block>
	);
}

function ProductPage( { values } ) {
	if ( ! values.show_on_single ) {
		return (
			<Block title={ __( 'Product page', 'keyideas-wishlist' ) }>
				<Hidden>
					{ __(
						'Not added automatically on the product page. Place it with [kiwl_button] or the Wishlist Button block.',
						'keyideas-wishlist'
					) }
				</Hidden>
			</Block>
		);
	}

	const at = ( position ) =>
		values.single_position === position && (
			<div className="kiwl-mock__slot">
				<DemoButton values={ values } />
			</div>
		);

	return (
		<Block title={ __( 'Product page', 'keyideas-wishlist' ) }>
			<div className="kiwl-mock kiwl-mock--single">
				<div className="kiwl-mock__image" />
				<div className="kiwl-mock__summary">
					<span className="kiwl-mock__title">
						{ __( 'Sample product', 'keyideas-wishlist' ) }
					</span>
					{ at( 'after_title' ) }
					<span className="kiwl-mock__price">{ `${ CURRENCY }49.00` }</span>
					<span className="kiwl-mock__line" />
					<span className="kiwl-mock__line is-short" />
					{ at( 'before_add_to_cart' ) }
					<div className="kiwl-mock__cart">
						<span className="kiwl-mock__qty">1</span>
						<span className="kiwl-mock__cart-btn">
							{ __( 'Add to cart', 'keyideas-wishlist' ) }
						</span>
					</div>
					{ at( 'after_add_to_cart' ) }
					<span className="kiwl-mock__meta" />
					{ at( 'after_summary' ) }
				</div>
			</div>
		</Block>
	);
}

function GridCard( { values } ) {
	if ( ! values.show_on_loop ) {
		return (
			<Block title={ __( 'Shop grid', 'keyideas-wishlist' ) }>
				<Hidden>
					{ __(
						'Not added automatically in the shop grid. Place it with [kiwl_button] or the Wishlist Button block.',
						'keyideas-wishlist'
					) }
				</Hidden>
			</Block>
		);
	}

	const position = values.loop_position;
	const onImage = position.startsWith( 'image_' );
	const button = <DemoButton values={ values } compact={ onImage } />;

	return (
		<Block title={ __( 'Shop grid', 'keyideas-wishlist' ) }>
			<div className="kiwl-mock kiwl-mock--grid">
				{ [ 0, 1 ].map( ( index ) => (
					<div className="kiwl-mock__card" key={ index }>
						<div className="kiwl-mock__image">
							{ onImage && (
								<span
									className={ `kiwl-mock__corner is-${
										position === 'image_top_left'
											? 'left'
											: 'right'
									}` }
								>
									{ index === 0 ? (
										button
									) : (
										<DemoButton
											values={ values }
											compact
											added
										/>
									) }
								</span>
							) }
						</div>
						<span className="kiwl-mock__line" />
						<span className="kiwl-mock__price">{ `${ CURRENCY }${
							index ? '24.00' : '49.00'
						}` }</span>
						{ position === 'before_add_to_cart' && button }
						<span className="kiwl-mock__cart-btn">
							{ __( 'Add to cart', 'keyideas-wishlist' ) }
						</span>
						{ position === 'after_add_to_cart' && button }
					</div>
				) ) }
			</div>
		</Block>
	);
}

function WishlistTable( { values } ) {
	// Same order as the setting.
	const columns = values.table_columns
		.map( ( key ) =>
			TABLE_COLUMNS.find( ( column ) => column.value === key )
		)
		.filter( Boolean );
	const rows = [
		{
			name: __( 'Sample product', 'keyideas-wishlist' ),
			price: '49.00',
			inStock: true,
			date: __( 'Today', 'keyideas-wishlist' ),
		},
		{
			name: __( 'Another product', 'keyideas-wishlist' ),
			price: '24.00',
			inStock: false,
			date: __( 'Yesterday', 'keyideas-wishlist' ),
		},
	];

	const cell = ( column, row ) => {
		switch ( column ) {
			case 'image':
				return <span className="kiwl-mock__thumb" />;
			case 'name':
				return <strong>{ row.name }</strong>;
			case 'price':
				return `${ CURRENCY }${ row.price }`;
			case 'stock':
				return (
					<span
						className={ `kiwl-mock__stock${
							row.inStock ? '' : ' is-out'
						}` }
					>
						{ row.inStock
							? __( 'In stock', 'keyideas-wishlist' )
							: __( 'Out of stock', 'keyideas-wishlist' ) }
					</span>
				);
			case 'date':
				return row.date;
			case 'add_to_cart':
				return (
					<span className="kiwl-mock__cart-btn is-small">
						{ __( 'Add to cart', 'keyideas-wishlist' ) }
					</span>
				);
			case 'remove':
				return <span className="kiwl-mock__remove">×</span>;
			default:
				return null;
		}
	};

	return (
		<>
			<Block title={ __( 'Wishlist page', 'keyideas-wishlist' ) }>
				<div className="kiwl-mock__table-wrap">
					<table className="kiwl-mock__table">
						<thead>
							<tr>
								{ columns.map( ( column ) => (
									<th key={ column.value }>
										{ [ 'image', 'remove' ].includes(
											column.value
										)
											? ''
											: column.label }
									</th>
								) ) }
							</tr>
						</thead>
						<tbody>
							{ rows.map( ( row ) => (
								<tr key={ row.name }>
									{ columns.map( ( column ) => (
										<td key={ column.value }>
											{ cell( column.value, row ) }
										</td>
									) ) }
								</tr>
							) ) }
						</tbody>
					</table>
				</div>
				{ values.share_enabled &&
					activeShareNetworks( values ).length > 0 && (
						<div className="kiwl-mock__share">
							{ values.share_text && (
								<span className="kiwl-mock__share-text">
									{ values.share_text }
								</span>
							) }
							<span className="kiwl-mock__share-icons">
								{ activeShareNetworks( values ).map(
									( network ) => (
										<span
											key={ network.value }
											className="kiwl-mock__share-icon"
											title={ network.label }
										>
											<Dashicon icon={ network.icon } />
										</span>
									)
								) }
							</span>
						</div>
					) }
			</Block>
			<Block title={ __( 'After Add to cart', 'keyideas-wishlist' ) }>
				<ul className="kiwl-preview__facts">
					<li>
						{ values.remove_after_add_to_cart
							? __(
									'The product leaves the wishlist.',
									'keyideas-wishlist'
							  )
							: __(
									'The product stays in the wishlist.',
									'keyideas-wishlist'
							  ) }
					</li>
					<li>
						{ values.redirect_to_cart
							? __(
									'The shopper goes to the cart page.',
									'keyideas-wishlist'
							  )
							: __(
									'The shopper stays on the wishlist page.',
									'keyideas-wishlist'
							  ) }
					</li>
				</ul>
			</Block>
		</>
	);
}

function Counter( { values, count } ) {
	if ( ! count && ! values.counter_show_zero ) {
		return (
			<span className="kiwl-mock__counter is-hidden">
				{ __( 'Hidden', 'keyideas-wishlist' ) }
			</span>
		);
	}

	return (
		<span className="kiwl-mock__counter">
			<Icon name={ values.button_icon } size={ 22 } />
			<span
				className="kiwl-mock__badge"
				style={ { background: values.icon_color } }
			>
				{ count }
			</span>
		</span>
	);
}

function General( { values } ) {
	return (
		<>
			<Block title={ __( 'Header counter', 'keyideas-wishlist' ) }>
				{ [ 3, 0 ].map( ( count ) => (
					<div className="kiwl-mock__header" key={ count }>
						<span className="kiwl-mock__logo" />
						<span className="kiwl-mock__nav" />
						<Counter values={ values } count={ count } />
					</div>
				) ) }
				<p className="kiwl-preview__caption">
					{ __(
						'Top: 3 saved products. Bottom: empty wishlist.',
						'keyideas-wishlist'
					) }
				</p>
			</Block>
			<Block
				title={ __( 'Guest clicks the button', 'keyideas-wishlist' ) }
			>
				<div
					className={ `kiwl-mock__toast${
						values.guest_enabled ? '' : ' is-warning'
					}` }
				>
					<Dashicon
						icon={ values.guest_enabled ? 'yes-alt' : 'lock' }
					/>
					{ values.guest_enabled
						? __(
								'Saved to the wishlist. No account needed.',
								'keyideas-wishlist'
						  )
						: __(
								'Please log in to use the wishlist.',
								'keyideas-wishlist'
						  ) }
				</div>
			</Block>
		</>
	);
}

export default function Preview( { values, section, children } ) {
	let content;

	// A section added by a filter brings its own preview.
	if ( children ) {
		content = children;
	} else if ( section === 'wishlist' ) {
		content = <WishlistTable values={ values } />;
	} else if ( section === 'general' ) {
		content = <General values={ values } />;
	} else {
		content = (
			<>
				<ButtonStates values={ values } />
				<ProductPage values={ values } />
				<GridCard values={ values } />
			</>
		);
	}

	return (
		<div className="kiwl-preview">
			<div className="kiwl-preview__header">
				<span className="kiwl-preview__live" aria-hidden="true" />
				{ __( 'Live preview', 'keyideas-wishlist' ) }
				<span className="kiwl-preview__hint">
					{ __( 'Updates as you edit', 'keyideas-wishlist' ) }
				</span>
			</div>
			<div className="kiwl-preview__body">{ content }</div>
		</div>
	);
}
