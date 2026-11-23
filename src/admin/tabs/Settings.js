/**
 * Settings tab.
 *
 * Section nav (Button, Style, Placement, Wishlist page, General) on the left,
 * the section's cards in the middle, a live preview on the right and a sticky
 * save bar. Loads GET /settings and GET /pages; saves only changed keys with
 * POST /settings.
 *
 * Extra sections come from the "kiwl.admin.settingsSections" filter:
 * [ { name, title, description, icon, badge, group, Component, Preview } ].
 * "group" puts the section under its own heading in the nav; the built-in
 * sections sit under "Basics" (shown only when another group exists). The
 * nav scrolls inside the screen and has a search box when it is long.
 * Component gets { values, set, pages }; Preview gets { values }. Their
 * settings must be in GET /settings (kiwl_default_settings PHP filter).
 */
import apiFetch from '@wordpress/api-fetch';
import {
	Dashicon,
	ExternalLink,
	Notice,
	SelectControl,
	SearchControl,
	TextControl,
} from '@wordpress/components';
import { useEffect, useMemo, useState } from '@wordpress/element';
import { applyFilters } from '@wordpress/hooks';
import { __ } from '@wordpress/i18n';
import { addQueryArgs, getQueryArg } from '@wordpress/url';

import { errorMessage, restPath } from '../api';
import Choice from '../components/Choice';
import ColorControl from '../components/ColorControl';
import CopyCode from '../components/CopyCode';
import Field from '../components/Field';
import IconPicker from '../components/IconPicker';
import Preview from '../components/Preview';
import RangeField from '../components/RangeField';
import SaveBar from '../components/SaveBar';
import { SettingsSkeleton } from '../components/Skeleton';
import Section from '../components/Section';
import SortableColumns from '../components/SortableColumns';
import { showToast } from '../components/Toasts';
import Toggle from '../components/Toggle';
import {
	BUTTON_ATTRIBUTES,
	BUTTON_EXAMPLES,
	DISPLAY_OPTIONS,
	LOOP_POSITIONS,
	OFFERED_SHARE_NETWORKS,
	CAN_PICK_SHARE_NETWORKS,
	SINGLE_POSITIONS,
} from '../options';

const DEFAULTS = ( window.kiwlSettings && window.kiwlSettings.defaults ) || {};

const SECTIONS = [
	{
		name: 'general',
		title: __( 'General', 'keyideas-wishlist' ),
		description: __( 'Guests, counter and data', 'keyideas-wishlist' ),
		icon: 'admin-generic',
	},
	{
		name: 'button',
		title: __( 'Button', 'keyideas-wishlist' ),
		description: __( 'Text, icon and display', 'keyideas-wishlist' ),
		icon: 'heart',
	},
	{
		name: 'style',
		title: __( 'Style', 'keyideas-wishlist' ),
		description: __( 'Colours, size and shape', 'keyideas-wishlist' ),
		icon: 'admin-appearance',
	},
	{
		name: 'placement',
		title: __( 'Placement', 'keyideas-wishlist' ),
		description: __( 'Where the button shows', 'keyideas-wishlist' ),
		icon: 'layout',
	},
	{
		name: 'wishlist',
		title: __( 'Wishlist page', 'keyideas-wishlist' ),
		description: __( 'Page, columns and sharing', 'keyideas-wishlist' ),
		icon: 'list-view',
	},
];

const COLOR_ROWS = [
	{
		label: __( 'Icon', 'keyideas-wishlist' ),
		normal: 'icon_color',
		hover: 'icon_color_hover',
	},
	{
		label: __( 'Text', 'keyideas-wishlist' ),
		normal: 'text_color',
		hover: 'text_color_hover',
	},
	{
		label: __( 'Background', 'keyideas-wishlist' ),
		normal: 'bg_color',
		hover: 'bg_color_hover',
	},
	{
		label: __( 'Border', 'keyideas-wishlist' ),
		normal: 'border_color',
		hover: 'border_color_hover',
	},
];

const isSame = ( a, b ) => JSON.stringify( a ) === JSON.stringify( b );

const SECTION_COMPONENTS = {};

/**
 * Built-in sections plus the ones added by the "kiwl.admin.settingsSections" filter.
 *
 * @return {Array} Sections.
 */
function getSections() {
	const extra = applyFilters( 'kiwl.admin.settingsSections', [] );

	return [
		...SECTIONS.map( ( item ) => ( {
			...item,
			Component: SECTION_COMPONENTS[ item.name ],
		} ) ),
		...( Array.isArray( extra ) ? extra : [] ).filter(
			( item ) => item && item.name && item.Component
		),
	];
}

/**
 * Nav groups in order: the built-in sections first, then each "group".
 *
 * @param {Array}  sections Sections.
 * @param {string} search   Text to filter titles and descriptions by.
 * @return {Array} [ { label, items } ].
 */
function groupSections( sections, search ) {
	const query = search.trim().toLowerCase();
	const groups = [];

	sections.forEach( ( item ) => {
		if (
			query &&
			! `${ item.title } ${ item.description || '' }`
				.toLowerCase()
				.includes( query )
		) {
			return;
		}

		const label = item.group || '';
		let group = groups.find( ( entry ) => entry.label === label );

		if ( ! group ) {
			group = { label, items: [] };
			groups.push( group );
		}

		group.items.push( item );
	} );

	return groups;
}

/**
 * Nav lists longer than this get a search box.
 */
const NAV_SEARCH_FROM = 8;

function getInitialSection( sections ) {
	const section = getQueryArg( window.location.href, 'section' );

	return sections.some( ( item ) => item.name === section )
		? section
		: 'general';
}

function ButtonSection( { values, set } ) {
	return (
		<>
			<Section
				title={ __( 'Button text', 'keyideas-wishlist' ) }
				description={ __(
					'What shoppers read on the button.',
					'keyideas-wishlist'
				) }
			>
				<Field
					id="kiwl-text-add"
					label={ __( 'Add to wishlist', 'keyideas-wishlist' ) }
					help={ __(
						'Shown before the product is saved.',
						'keyideas-wishlist'
					) }
				>
					<TextControl
						id="kiwl-text-add"
						value={ values.button_text_add }
						onChange={ set( 'button_text_add' ) }
						maxLength={ 60 }
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					/>
				</Field>
				<Field
					id="kiwl-text-added"
					label={ __( 'Already added', 'keyideas-wishlist' ) }
					help={ __(
						'Shown once the product is saved. It links to the wishlist page.',
						'keyideas-wishlist'
					) }
				>
					<TextControl
						id="kiwl-text-added"
						value={ values.button_text_added }
						onChange={ set( 'button_text_added' ) }
						maxLength={ 60 }
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					/>
				</Field>
				<Field
					label={ __( 'Display', 'keyideas-wishlist' ) }
					help={ __(
						'Icon only saves space in tight layouts.',
						'keyideas-wishlist'
					) }
				>
					<Choice
						className="kiwl-segmented"
						label={ __( 'Display', 'keyideas-wishlist' ) }
						value={ values.button_display }
						options={ DISPLAY_OPTIONS }
						onChange={ set( 'button_display' ) }
					/>
				</Field>
			</Section>

			<Section
				title={ __( 'Icon', 'keyideas-wishlist' ) }
				description={ __(
					'The icon is filled once the product is in the wishlist. The header counter uses it too.',
					'keyideas-wishlist'
				) }
			>
				<IconPicker
					value={ values.button_icon }
					onChange={ set( 'button_icon' ) }
				/>
				{ values.button_display === 'text' && (
					<p className="kiwl-inline-note">
						<Dashicon icon="info-outline" />
						{ __(
							'The button shows text only, so this icon is used for the header counter.',
							'keyideas-wishlist'
						) }
					</p>
				) }
			</Section>
		</>
	);
}

function StyleSection( { values, set } ) {
	const themed = values.use_theme_style;

	return (
		<>
			<Section
				title={ __( 'Theme style', 'keyideas-wishlist' ) }
				description={ __(
					'Match the buttons of your theme, or design your own below.',
					'keyideas-wishlist'
				) }
			>
				<Toggle
					id="kiwl-theme-style"
					label={ __(
						'Use the theme button style',
						'keyideas-wishlist'
					) }
					help={ __(
						'The button looks like your theme’s buttons. Colours, corners and border below are not used.',
						'keyideas-wishlist'
					) }
					checked={ themed }
					onChange={ set( 'use_theme_style' ) }
				/>
			</Section>

			<Section
				title={ __( 'Colours', 'keyideas-wishlist' ) }
				description={ __(
					'“Theme” uses your theme colours. “Same” keeps the normal colour on hover.',
					'keyideas-wishlist'
				) }
			>
				<div
					className={ `kiwl-color-grid${
						themed ? ' is-disabled' : ''
					}` }
					role="table"
					aria-label={ __( 'Button colours', 'keyideas-wishlist' ) }
				>
					<div className="kiwl-color-grid__row is-head" role="row">
						<span role="columnheader">
							{ __( 'Element', 'keyideas-wishlist' ) }
						</span>
						<span role="columnheader">
							{ __( 'Normal', 'keyideas-wishlist' ) }
						</span>
						<span role="columnheader">
							{ __( 'Hover', 'keyideas-wishlist' ) }
						</span>
					</div>
					{ COLOR_ROWS.map( ( row ) => {
						// The icon colour applies even with the theme style.
						const rowDisabled =
							themed && row.normal !== 'icon_color';

						return (
							<div
								className="kiwl-color-grid__row"
								role="row"
								key={ row.normal }
							>
								<span
									className="kiwl-color-grid__label"
									role="rowheader"
								>
									{ row.label }
								</span>
								<span role="cell">
									<ColorControl
										label={ row.label }
										value={ values[ row.normal ] }
										defaultValue={ DEFAULTS[ row.normal ] }
										allowEmpty={
											row.normal !== 'icon_color'
										}
										disabled={ rowDisabled }
										onChange={ set( row.normal ) }
									/>
								</span>
								<span role="cell">
									<ColorControl
										label={ `${ row.label } ${ __(
											'hover',
											'keyideas-wishlist'
										) }` }
										value={ values[ row.hover ] }
										defaultValue={ DEFAULTS[ row.hover ] }
										emptyLabel={ __(
											'Same',
											'keyideas-wishlist'
										) }
										pickerStart={
											values[ row.normal ] || '#1e1e1e'
										}
										disabled={ rowDisabled }
										onChange={ set( row.hover ) }
									/>
								</span>
							</div>
						);
					} ) }
				</div>
			</Section>

			<Section
				title={ __( 'Size and shape', 'keyideas-wishlist' ) }
				description={ __(
					'All sizes are in pixels.',
					'keyideas-wishlist'
				) }
			>
				<RangeField
					label={ __( 'Icon size', 'keyideas-wishlist' ) }
					value={ values.icon_size }
					defaultValue={ DEFAULTS.icon_size }
					min={ 12 }
					max={ 48 }
					onChange={ set( 'icon_size' ) }
				/>
				<RangeField
					label={ __( 'Text size', 'keyideas-wishlist' ) }
					help={ __(
						'Leave empty to use the theme text size.',
						'keyideas-wishlist'
					) }
					value={ values.font_size }
					defaultValue={ DEFAULTS.font_size }
					min={ 10 }
					max={ 32 }
					emptyIsZero
					onChange={ set( 'font_size' ) }
				/>
				<RangeField
					label={ __( 'Corner radius', 'keyideas-wishlist' ) }
					value={ values.button_radius }
					defaultValue={ DEFAULTS.button_radius }
					min={ 0 }
					max={ 50 }
					disabled={ themed }
					onChange={ set( 'button_radius' ) }
				/>
				<RangeField
					label={ __( 'Border width', 'keyideas-wishlist' ) }
					help={ __(
						'Shows only when a border colour is set.',
						'keyideas-wishlist'
					) }
					value={ values.border_width }
					defaultValue={ DEFAULTS.border_width }
					min={ 0 }
					max={ 6 }
					disabled={ themed }
					onChange={ set( 'border_width' ) }
				/>
			</Section>
		</>
	);
}

function PlacementSection( { values, set } ) {
	return (
		<>
			<Section
				title={ __( 'Product page', 'keyideas-wishlist' ) }
				description={ __(
					'The single product page.',
					'keyideas-wishlist'
				) }
			>
				<Toggle
					id="kiwl-show-single"
					label={ __(
						'Add the button automatically',
						'keyideas-wishlist'
					) }
					help={ __(
						'Turn off to place it yourself with the shortcode or block below.',
						'keyideas-wishlist'
					) }
					checked={ values.show_on_single }
					onChange={ set( 'show_on_single' ) }
				/>
				<Field
					id="kiwl-single-position"
					label={ __( 'Position', 'keyideas-wishlist' ) }
					disabled={ ! values.show_on_single }
				>
					<SelectControl
						id="kiwl-single-position"
						value={ values.single_position }
						options={ SINGLE_POSITIONS }
						disabled={ ! values.show_on_single }
						onChange={ set( 'single_position' ) }
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					/>
				</Field>
			</Section>

			<Section
				title={ __( 'Shop grid', 'keyideas-wishlist' ) }
				description={ __(
					'Shop, category and tag pages, and product blocks.',
					'keyideas-wishlist'
				) }
			>
				<Toggle
					id="kiwl-show-loop"
					label={ __(
						'Add the button automatically',
						'keyideas-wishlist'
					) }
					help={ __(
						'Turn off to place it yourself with the shortcode or block below.',
						'keyideas-wishlist'
					) }
					checked={ values.show_on_loop }
					onChange={ set( 'show_on_loop' ) }
				/>
				<Field
					id="kiwl-loop-position"
					label={ __( 'Position', 'keyideas-wishlist' ) }
					help={ __(
						'On the image, the button shows as an icon.',
						'keyideas-wishlist'
					) }
					disabled={ ! values.show_on_loop }
				>
					<SelectControl
						id="kiwl-loop-position"
						value={ values.loop_position }
						options={ LOOP_POSITIONS }
						disabled={ ! values.show_on_loop }
						onChange={ set( 'loop_position' ) }
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					/>
				</Field>
			</Section>

			<Section
				title={ __( 'Shortcode and block', 'keyideas-wishlist' ) }
				description={ __(
					'Place the button yourself, for example in a custom product template, a page builder or a landing page. It uses the settings above unless you change them with the shortcode options below.',
					'keyideas-wishlist'
				) }
			>
				<Field
					label={ __( 'On a product', 'keyideas-wishlist' ) }
					help={ __(
						'Inside a product page or a product loop. The button saves the current product.',
						'keyideas-wishlist'
					) }
				>
					<CopyCode code="[kiwl_button]" />
				</Field>
				<Field
					label={ __( 'For one product', 'keyideas-wishlist' ) }
					help={ __(
						'Anywhere else. Replace 123 with the product ID.',
						'keyideas-wishlist'
					) }
				>
					<CopyCode code='[kiwl_button product_id="123"]' />
				</Field>
				<Field
					label={ __( 'Block editor', 'keyideas-wishlist' ) }
					help={ __(
						'Add the "Wishlist Button" block. In a block theme, add it to the Single Product or Product Collection template.',
						'keyideas-wishlist'
					) }
				>
					<span className="kiwl-code">kiwl/button</span>
				</Field>
				<Field
					label={ __( 'Shortcode options', 'keyideas-wishlist' ) }
					help={ __(
						'All optional. Leave one out and the button uses the settings above.',
						'keyideas-wishlist'
					) }
					stacked
				>
					<table className="kiwl-table kiwl-attr-table">
						<thead>
							<tr>
								<th scope="col">
									{ __( 'Option', 'keyideas-wishlist' ) }
								</th>
								<th scope="col">
									{ __(
										'What it does',
										'keyideas-wishlist'
									) }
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
				</Field>
				<Field label={ __( 'Examples', 'keyideas-wishlist' ) } stacked>
					<div className="kiwl-examples">
						{ BUTTON_EXAMPLES.map( ( example ) => (
							<div className="kiwl-example" key={ example.code }>
								<CopyCode code={ example.code } />
								<span className="kiwl-example__note">
									{ example.note }
								</span>
							</div>
						) ) }
					</div>
				</Field>
			</Section>
		</>
	);
}

function WishlistSection( { values, set, pages } ) {
	const page = pages.find(
		( item ) => item.id === Number( values.wishlist_page_id )
	);

	return (
		<>
			<Section
				title={ __( 'Wishlist page', 'keyideas-wishlist' ) }
				description={ __(
					'The page must contain the [kiwl_wishlist] shortcode or the Wishlist block.',
					'keyideas-wishlist'
				) }
			>
				<Field
					id="kiwl-page"
					label={ __( 'Page', 'keyideas-wishlist' ) }
				>
					<SelectControl
						id="kiwl-page"
						value={ String( values.wishlist_page_id ) }
						options={ [
							{
								value: '0',
								label: __(
									'— Select a page —',
									'keyideas-wishlist'
								),
							},
							...pages.map( ( item ) => ( {
								value: String( item.id ),
								label: item.title,
							} ) ),
						] }
						onChange={ ( value ) =>
							set( 'wishlist_page_id' )( Number( value ) )
						}
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					/>
					{ page && page.link && (
						<ExternalLink
							className="kiwl-field__link"
							href={ page.link }
						>
							{ __( 'View page', 'keyideas-wishlist' ) }
						</ExternalLink>
					) }
				</Field>
			</Section>

			<Section
				title={ __( 'Table columns', 'keyideas-wishlist' ) }
				description={ __(
					'Choose the columns and their order. Keep at least one column.',
					'keyideas-wishlist'
				) }
			>
				<SortableColumns
					value={ values.table_columns }
					onChange={ set( 'table_columns' ) }
				/>
			</Section>

			<Section
				title={ __( 'Share', 'keyideas-wishlist' ) }
				description={ __(
					'Let shoppers send their wishlist to friends and family. The link shows a read-only copy.',
					'keyideas-wishlist'
				) }
			>
				<Toggle
					id="kiwl-share"
					label={
						CAN_PICK_SHARE_NETWORKS
							? __( 'Show share buttons', 'keyideas-wishlist' )
							: __( 'Show Copy link button', 'keyideas-wishlist' )
					}
					checked={ values.share_enabled }
					onChange={ set( 'share_enabled' ) }
				/>
				<Field
					id="kiwl-share-text"
					label={ __( 'Share text', 'keyideas-wishlist' ) }
					help={ __(
						'Shown before the buttons. Leave empty to show only the buttons.',
						'keyideas-wishlist'
					) }
					disabled={ ! values.share_enabled }
				>
					<TextControl
						id="kiwl-share-text"
						value={ values.share_text }
						onChange={ set( 'share_text' ) }
						maxLength={ 60 }
						disabled={ ! values.share_enabled }
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					/>
				</Field>
				{  }
			</Section>

			<Section title={ __( 'Actions', 'keyideas-wishlist' ) }>
				<Toggle
					id="kiwl-remove-after"
					label={ __(
						'Remove after adding to cart',
						'keyideas-wishlist'
					) }
					help={ __(
						'A product leaves the wishlist once it is added to the cart from there.',
						'keyideas-wishlist'
					) }
					checked={ values.remove_after_add_to_cart }
					onChange={ set( 'remove_after_add_to_cart' ) }
				/>
				<Toggle
					id="kiwl-redirect-cart"
					label={ __( 'Go to the cart', 'keyideas-wishlist' ) }
					help={ __(
						'Open the cart page after a product is added to the cart from the wishlist.',
						'keyideas-wishlist'
					) }
					checked={ values.redirect_to_cart }
					onChange={ set( 'redirect_to_cart' ) }
				/>
			</Section>
		</>
	);
}

function GeneralSection( { values, set } ) {
	return (
		<>
			<Section title={ __( 'Guests', 'keyideas-wishlist' ) }>
				<Toggle
					id="kiwl-guests"
					label={ __( 'Wishlist for guests', 'keyideas-wishlist' ) }
					help={ __(
						'Visitors can save products without an account. The list moves to their account when they log in.',
						'keyideas-wishlist'
					) }
					checked={ values.guest_enabled }
					onChange={ set( 'guest_enabled' ) }
				/>
			</Section>

			<Section
				title={ __( 'Header counter', 'keyideas-wishlist' ) }
				description={ __(
					'An icon with the number of saved products that links to the wishlist page. Put it in your header.',
					'keyideas-wishlist'
				) }
			>
				<Toggle
					id="kiwl-counter-zero"
					label={ __(
						'Show when the wishlist is empty',
						'keyideas-wishlist'
					) }
					help={ __(
						'Off hides the counter until the first product is saved.',
						'keyideas-wishlist'
					) }
					checked={ values.counter_show_zero }
					onChange={ set( 'counter_show_zero' ) }
				/>
				<Field
					label={ __( 'Icon only', 'keyideas-wishlist' ) }
					help={ __(
						'The icon with the number on it.',
						'keyideas-wishlist'
					) }
				>
					<CopyCode code="[kiwl_counter]" />
				</Field>
				<Field
					label={ __( 'Icon and text', 'keyideas-wishlist' ) }
					help={ __(
						'Change "Wishlist" to any text you like.',
						'keyideas-wishlist'
					) }
				>
					<CopyCode code='[kiwl_counter text="Wishlist"]' />
				</Field>
				<Field
					label={ __( 'Block editor', 'keyideas-wishlist' ) }
					help={ __(
						'Add the "Wishlist Counter" block. In a block theme, add it to the Header template part.',
						'keyideas-wishlist'
					) }
				>
					<span className="kiwl-code">kiwl/counter</span>
				</Field>
			</Section>

			<Section
				title={ __( 'Data', 'keyideas-wishlist' ) }
				className="is-danger"
			>
				<Toggle
					id="kiwl-delete-data"
					label={ __(
						'Delete all data when the plugin is deleted',
						'keyideas-wishlist'
					) }
					help={ __(
						'Removes every wishlist, the settings and the plugin tables. This cannot be undone.',
						'keyideas-wishlist'
					) }
					checked={ values.delete_on_uninstall }
					onChange={ set( 'delete_on_uninstall' ) }
				/>
			</Section>
		</>
	);
}

Object.assign( SECTION_COMPONENTS, {
	button: ButtonSection,
	style: StyleSection,
	placement: PlacementSection,
	wishlist: WishlistSection,
	general: GeneralSection,
} );

export default function Settings() {
	const sections = useMemo( getSections, [] );
	const [ saved, setSaved ] = useState( null );
	const [ values, setValues ] = useState( null );
	const [ pages, setPages ] = useState( [] );
	const [ navSearch, setNavSearch ] = useState( '' );
	const [ section, setSection ] = useState( () =>
		getInitialSection( sections )
	);
	const [ isSaving, setIsSaving ] = useState( false );
	const [ isResetting, setIsResetting ] = useState( false );
	const [ justSaved, setJustSaved ] = useState( false );
	const [ error, setError ] = useState( '' );

	useEffect( () => {
		Promise.all( [
			apiFetch( { path: restPath( '/settings' ) } ),
			apiFetch( { path: restPath( '/pages' ) } ),
		] )
			.then( ( [ settings, pageList ] ) => {
				setSaved( settings );
				setValues( settings );
				setPages( pageList );
			} )
			.catch( ( err ) => setError( errorMessage( err ) ) );
	}, [] );

	const changed =
		values && saved
			? Object.keys( values ).filter(
					( key ) => ! isSame( values[ key ], saved[ key ] )
			  )
			: [];
	const isDirty = changed.length > 0;

	// Warn before leaving the page with unsaved changes.
	useEffect( () => {
		if ( ! isDirty ) {
			return undefined;
		}

		const warn = ( event ) => {
			event.preventDefault();
			event.returnValue = '';
		};

		window.addEventListener( 'beforeunload', warn );

		return () => window.removeEventListener( 'beforeunload', warn );
	}, [ isDirty ] );

	if ( ! values ) {
		return error ? (
			<Notice status="error" isDismissible={ false }>
				{ error }
			</Notice>
		) : (
			<SettingsSkeleton />
		);
	}

	const set = ( key ) => ( value ) => {
		setJustSaved( false );
		setValues( ( current ) => ( { ...current, [ key ]: value } ) );
	};

	const openSection = ( name ) => {
		setSection( name );
		window.history.replaceState(
			null,
			'',
			addQueryArgs( window.location.href, { section: name } )
		);
	};

	const save = () => {
		const data = {};
		changed.forEach( ( key ) => {
			data[ key ] = values[ key ];
		} );

		setIsSaving( true );
		setError( '' );

		apiFetch( { path: restPath( '/settings' ), method: 'POST', data } )
			.then( ( settings ) => {
				setSaved( settings );
				setValues( settings );
				setJustSaved( true );
				showToast( __( 'Settings saved.', 'keyideas-wishlist' ) );
			} )
			.catch( ( err ) => {
				const message = errorMessage( err );
				setError( message );
				showToast(
					`${ __(
						'Settings were not saved.',
						'keyideas-wishlist'
					) } ${ message }`,
					'error'
				);
			} )
			.finally( () => setIsSaving( false ) );
	};

	const reset = () => {
		setIsResetting( true );
		setError( '' );

		return apiFetch( {
			path: restPath( '/settings/reset' ),
			method: 'POST',
		} )
			.then( ( settings ) => {
				setSaved( settings );
				setValues( settings );
				setJustSaved( false );
				showToast(
					__(
						'All settings are back to their defaults.',
						'keyideas-wishlist'
					)
				);
			} )
			.catch( ( err ) => {
				const message = errorMessage( err );
				setError( message );
				showToast(
					`${ __(
						'Settings were not reset.',
						'keyideas-wishlist'
					) } ${ message }`,
					'error'
				);
			} )
			.finally( () => setIsResetting( false ) );
	};

	const current = sections.find( ( item ) => item.name === section );
	const SectionComponent = current.Component;
	const SectionPreview = current.Preview;
	const navGroups = groupSections( sections, navSearch );
	const hasGroups = sections.some( ( item ) => item.group );

	return (
		<div className="kiwl-settings">
			<nav
				className="kiwl-subnav"
				aria-label={ __( 'Settings sections', 'keyideas-wishlist' ) }
			>
				{ sections.length > NAV_SEARCH_FROM && (
					<div className="kiwl-subnav__search">
						<SearchControl
							label={ __(
								'Find a section',
								'keyideas-wishlist'
							) }
							placeholder={ __(
								'Find a section',
								'keyideas-wishlist'
							) }
							value={ navSearch }
							onChange={ setNavSearch }
							__nextHasNoMarginBottom
						/>
					</div>
				) }
				<div className="kiwl-subnav__list">
					{ ! navGroups.length && (
						<p className="kiwl-subnav__empty">
							{ __( 'No section found.', 'keyideas-wishlist' ) }
						</p>
					) }
					{ navGroups.map( ( group ) => (
						<div
							className="kiwl-subnav__group"
							key={ group.label || 'basics' }
						>
							{ hasGroups && (
								<p className="kiwl-subnav__group-title">
									{ group.label ||
										__( 'Basics', 'keyideas-wishlist' ) }
									{ group.label && (
										<span className="kiwl-subnav__count">
											{ group.items.length }
										</span>
									) }
								</p>
							) }
							{ group.items.map( ( item ) => (
								<button
									key={ item.name }
									type="button"
									className={ `kiwl-subnav__item${
										item.name === section
											? ' is-active'
											: ''
									}` }
									aria-current={
										item.name === section
											? 'page'
											: undefined
									}
									onClick={ () => openSection( item.name ) }
								>
									<Dashicon icon={ item.icon } />
									<span className="kiwl-subnav__text">
										<span className="kiwl-subnav__title">
											{ item.title }
											{ item.badge && (
												<span className="kiwl-subnav__badge">
													{ item.badge }
												</span>
											) }
										</span>
										<span className="kiwl-subnav__description">
											{ item.description }
										</span>
									</span>
								</button>
							) ) }
						</div>
					) ) }
				</div>
			</nav>

			<div className="kiwl-settings__content">
				<div className="kiwl-settings__intro">
					<h2>{ current.title }</h2>
					<p>{ current.description }</p>
				</div>

				{ error && (
					<Notice status="error" onRemove={ () => setError( '' ) }>
						{ error }
					</Notice>
				) }

				<SectionComponent
					values={ values }
					set={ set }
					pages={ pages }
				/>

				<SaveBar
					isDirty={ isDirty }
					isSaving={ isSaving }
					justSaved={ justSaved }
					onDiscard={ () => setValues( saved ) }
					onSave={ save }
					isResetting={ isResetting }
					onReset={ reset }
				/>
			</div>

			<aside className="kiwl-settings__preview">
				<Preview values={ values } section={ section }>
					{ SectionPreview && <SectionPreview values={ values } /> }
				</Preview>
			</aside>
		</div>
	);
}
