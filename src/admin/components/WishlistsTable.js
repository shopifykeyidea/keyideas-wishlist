/**
 * Wishlists table on the Dashboard: every list with its owner and product
 * count. Search, filter by owner, sort, page, look inside a list, delete one
 * or several (GET /lists, GET /lists/<id>/items, DELETE /lists/<id>,
 * POST /lists/delete).
 *
 * The Name column is there for multiple lists per shopper later; the free
 * plugin has one list per shopper.
 */
import apiFetch from '@wordpress/api-fetch';
import {
	Button,
	Dashicon,
	ExternalLink,
	Modal,
	SearchControl,
	SelectControl,
} from '@wordpress/components';
import { useDebounce } from '@wordpress/compose';
import { Fragment, useCallback, useEffect, useState } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';
import { addQueryArgs } from '@wordpress/url';

import { errorMessage, restPath } from '../api';
import Pagination, { PER_PAGE } from './Pagination';
import { ListItemsSkeleton } from './Skeleton';
import { showToast } from './Toasts';

const OWNER_OPTIONS = [
	{ value: 'all', label: __( 'All shoppers', 'keyideas-wishlist' ) },
	{ value: 'users', label: __( 'Customers', 'keyideas-wishlist' ) },
	{ value: 'guests', label: __( 'Guests', 'keyideas-wishlist' ) },
];

/**
 * Checkbox named for screen readers only. CheckboxControl has no hidden
 * label, so a plain input keeps the column narrow, like WP list tables.
 *
 * @param {Object}   props
 * @param {string}   props.label    Accessible label.
 * @param {boolean}  props.checked  Checked.
 * @param {boolean}  props.disabled Disabled.
 * @param {Function} props.onChange Called with the new checked state.
 */
function Check( { label, checked, disabled = false, onChange } ) {
	return (
		<input
			type="checkbox"
			className="kiwl-check"
			aria-label={ label }
			checked={ checked }
			disabled={ disabled }
			onChange={ ( event ) => onChange( event.target.checked ) }
		/>
	);
}

function Owner( { owner } ) {
	if ( 'guest' === owner.type ) {
		return (
			<span className="kiwl-owner is-guest">
				<Dashicon icon="admin-users" />
				{ __( 'Guest', 'keyideas-wishlist' ) }
			</span>
		);
	}

	return (
		<span className="kiwl-owner">
			{ owner.edit_link ? (
				<a href={ owner.edit_link }>{ owner.name }</a>
			) : (
				owner.name
			) }
			{ owner.email && (
				<span className="kiwl-owner__email">{ owner.email }</span>
			) }
		</span>
	);
}

function SortHeader( { label, field, query, onSort } ) {
	const active = query.orderby === field;
	let ariaSort = 'none';
	if ( active ) {
		ariaSort = 'asc' === query.order ? 'ascending' : 'descending';
	}

	return (
		<th scope="col" aria-sort={ ariaSort }>
			<button
				type="button"
				className={ `kiwl-sort${ active ? ' is-active' : '' }` }
				onClick={ () =>
					onSort(
						field,
						active && 'desc' === query.order ? 'asc' : 'desc'
					)
				}
			>
				{ label }
				<Dashicon
					icon={
						active && 'asc' === query.order
							? 'arrow-up-alt2'
							: 'arrow-down-alt2'
					}
				/>
			</button>
		</th>
	);
}

/**
 * @param {Object} props
 * @param {number} props.listId Wishlist ID.
 * @param {number} props.count  Products in the list, sizes the skeleton.
 */
function ListItems( { listId, count = 0 } ) {
	const [ items, setItems ] = useState( null );
	const [ error, setError ] = useState( '' );
	const [ page, setPage ] = useState( 1 );

	useEffect( () => {
		apiFetch( { path: restPath( `/lists/${ listId }/items` ) } )
			.then( setItems )
			.catch( ( err ) => setError( errorMessage( err ) ) );
	}, [ listId ] );

	if ( error ) {
		return <p className="kiwl-list-items__error">{ error }</p>;
	}

	if ( ! items ) {
		return (
			<ListItemsSkeleton
				rows={ Math.min( Math.max( count, 1 ), PER_PAGE ) }
			/>
		);
	}

	if ( ! items.length ) {
		return (
			<p className="kiwl-list-items__empty">
				{ __( 'This wishlist is empty.', 'keyideas-wishlist' ) }
			</p>
		);
	}

	const pages = Math.ceil( items.length / PER_PAGE );
	const shown = items.slice( ( page - 1 ) * PER_PAGE, page * PER_PAGE );

	return (
		<>
			<ul className="kiwl-list-items">
				{ shown.map( ( item ) => (
					<li key={ `${ item.product_id }-${ item.variation_id }` }>
						<img src={ item.image } alt="" width="36" height="36" />
						<span className="kiwl-list-items__name">
							{ item.edit_link ? (
								<a href={ item.edit_link }>{ item.name }</a>
							) : (
								item.name
							) }
							{ item.variation && (
								<span className="kiwl-list-items__variation">
									{ item.variation }
								</span>
							) }
						</span>
						<span
							className={ `kiwl-pill${
								item.in_stock ? ' is-success' : ' is-muted'
							}` }
						>
							{ item.in_stock
								? __( 'In stock', 'keyideas-wishlist' )
								: __( 'Out of stock', 'keyideas-wishlist' ) }
						</span>
						<span className="kiwl-list-items__date">
							{ item.added }
						</span>
					</li>
				) ) }
			</ul>
			<Pagination page={ page } pages={ pages } onChange={ setPage } />
		</>
	);
}

function ConfirmDelete( { count, isBusy, onConfirm, onCancel } ) {
	return (
		<Modal
			title={ __( 'Delete wishlists?', 'keyideas-wishlist' ) }
			onRequestClose={ onCancel }
			size="small"
		>
			<p>
				{ sprintf(
					/* translators: %d: number of wishlists. */
					_n(
						'%d wishlist and its products will be deleted. Shoppers lose these saved products. This cannot be undone.',
						'%d wishlists and their products will be deleted. Shoppers lose these saved products. This cannot be undone.',
						count,
						'keyideas-wishlist'
					),
					count
				) }
			</p>
			<div className="kiwl-modal-actions">
				<Button variant="tertiary" onClick={ onCancel }>
					{ __( 'Cancel', 'keyideas-wishlist' ) }
				</Button>
				<Button
					variant="primary"
					isDestructive
					isBusy={ isBusy }
					disabled={ isBusy }
					onClick={ onConfirm }
				>
					{ __( 'Delete', 'keyideas-wishlist' ) }
				</Button>
			</div>
		</Modal>
	);
}

/**
 * @param {Object}   props
 * @param {Function} props.onChange Called after wishlists were deleted, to refresh the stats.
 */
export default function WishlistsTable( { onChange } ) {
	const [ query, setQuery ] = useState( {
		page: 1,
		search: '',
		owner: 'all',
		orderby: 'created_at',
		order: 'desc',
	} );
	const [ searchText, setSearchText ] = useState( '' );
	const [ data, setData ] = useState( null );
	const [ error, setError ] = useState( '' );
	const [ isLoading, setIsLoading ] = useState( true );
	const [ selected, setSelected ] = useState( [] );
	const [ open, setOpen ] = useState( [] );
	const [ toDelete, setToDelete ] = useState( null );
	const [ isDeleting, setIsDeleting ] = useState( false );

	const update = ( changes ) =>
		setQuery( ( current ) => ( { ...current, page: 1, ...changes } ) );

	// Stable callback: useDebounce makes a new function, and cancels the pending
	// call, whenever the callback changes, which would be on every keystroke.
	const searchNow = useCallback(
		( value ) =>
			setQuery( ( current ) => ( {
				...current,
				page: 1,
				search: value,
			} ) ),
		[]
	);
	const debouncedSearch = useDebounce( searchNow, 400 );

	const load = useCallback( () => {
		setIsLoading( true );
		setError( '' );

		apiFetch( {
			path: addQueryArgs( restPath( '/lists' ), {
				...query,
				per_page: PER_PAGE,
			} ),
		} )
			.then( ( response ) => {
				setData( response );
				setSelected( [] );
			} )
			.catch( ( err ) => setError( errorMessage( err ) ) )
			.finally( () => setIsLoading( false ) );
	}, [ query ] );

	useEffect( load, [ load ] );

	const lists = data ? data.lists : [];
	const allSelected =
		lists.length > 0 &&
		lists.every( ( list ) => selected.includes( list.id ) );

	const toggleSelected = ( id, checked ) =>
		setSelected( ( current ) =>
			checked
				? [ ...current, id ]
				: current.filter( ( item ) => item !== id )
		);

	const toggleOpen = ( id ) =>
		setOpen( ( current ) =>
			current.includes( id )
				? current.filter( ( item ) => item !== id )
				: [ ...current, id ]
		);

	const confirmDelete = () => {
		setIsDeleting( true );

		const ids = toDelete;
		const requestOptions =
			1 === ids.length
				? {
						path: restPath( `/lists/${ ids[ 0 ] }` ),
						method: 'DELETE',
				  }
				: {
						path: restPath( '/lists/delete' ),
						method: 'POST',
						data: { ids },
				  };

		apiFetch( requestOptions )
			.then( ( response ) => {
				const count = response.deleted.length;
				showToast(
					sprintf(
						/* translators: %d: number of wishlists. */
						_n(
							'%d wishlist deleted.',
							'%d wishlists deleted.',
							count,
							'keyideas-wishlist'
						),
						count
					)
				);
				setToDelete( null );
				// Step back when the last row of a later page is gone.
				if ( lists.length === count && query.page > 1 ) {
					setQuery( ( current ) => ( {
						...current,
						page: current.page - 1,
					} ) );
				} else {
					load();
				}
				if ( onChange ) {
					onChange();
				}
			} )
			.catch( ( err ) => {
				setToDelete( null );
				showToast( errorMessage( err ), 'error' );
			} )
			.finally( () => setIsDeleting( false ) );
	};

	const columns = 7;

	return (
		<div className="kiwl-lists">
			<div className="kiwl-lists__toolbar">
				<SearchControl
					className="kiwl-lists__search"
					label={ __( 'Search wishlists', 'keyideas-wishlist' ) }
					placeholder={ __(
						'Search by ID, name or email',
						'keyideas-wishlist'
					) }
					value={ searchText }
					onChange={ ( value ) => {
						setSearchText( value );
						debouncedSearch( value );
					} }
					__nextHasNoMarginBottom
				/>
				<SelectControl
					label={ __( 'Shopper', 'keyideas-wishlist' ) }
					hideLabelFromVision
					value={ query.owner }
					options={ OWNER_OPTIONS }
					onChange={ ( owner ) => update( { owner } ) }
					__nextHasNoMarginBottom
					__next40pxDefaultSize
				/>
				{ selected.length > 0 && (
					<Button
						variant="secondary"
						isDestructive
						icon="trash"
						onClick={ () => setToDelete( selected ) }
					>
						{ sprintf(
							/* translators: %d: number of selected wishlists. */
							__( 'Delete selected (%d)', 'keyideas-wishlist' ),
							selected.length
						) }
					</Button>
				) }
				<span className="kiwl-lists__count">
					{ data &&
						sprintf(
							/* translators: %d: number of wishlists. */
							_n(
								'%d wishlist',
								'%d wishlists',
								data.total,
								'keyideas-wishlist'
							),
							data.total
						) }
				</span>
			</div>

			{ error && <p className="kiwl-lists__error">{ error }</p> }

			<div className="kiwl-table-wrap">
				<table
					className={ `kiwl-table kiwl-lists__table${
						isLoading ? ' is-loading' : ''
					}` }
					aria-busy={ isLoading }
				>
					<thead>
						<tr>
							<td className="kiwl-lists__check">
								<Check
									label={ __(
										'Select all on this page',
										'keyideas-wishlist'
									) }
									checked={ allSelected }
									disabled={ ! lists.length }
									onChange={ ( checked ) =>
										setSelected(
											checked
												? lists.map(
														( list ) => list.id
												  )
												: []
										)
									}
								/>
							</td>
							<SortHeader
								label={ __( 'ID', 'keyideas-wishlist' ) }
								field="id"
								query={ query }
								onSort={ ( orderby, order ) =>
									update( { orderby, order } )
								}
							/>
							<th scope="col">
								{ __( 'Shopper', 'keyideas-wishlist' ) }
							</th>
							<th scope="col">
								{ __( 'Name', 'keyideas-wishlist' ) }
							</th>
							<SortHeader
								label={ __( 'Products', 'keyideas-wishlist' ) }
								field="items"
								query={ query }
								onSort={ ( orderby, order ) =>
									update( { orderby, order } )
								}
							/>
							<SortHeader
								label={ __( 'Created', 'keyideas-wishlist' ) }
								field="created_at"
								query={ query }
								onSort={ ( orderby, order ) =>
									update( { orderby, order } )
								}
							/>
							<th scope="col" className="kiwl-lists__actions">
								<span className="screen-reader-text">
									{ __( 'Actions', 'keyideas-wishlist' ) }
								</span>
							</th>
						</tr>
					</thead>
					<tbody>
						{ ! isLoading && ! lists.length && (
							<tr>
								<td colSpan={ columns }>
									<div className="kiwl-empty">
										<Dashicon icon="heart" />
										<p className="kiwl-empty__title">
											{ query.search ||
											'all' !== query.owner
												? __(
														'No wishlists match.',
														'keyideas-wishlist'
												  )
												: __(
														'No wishlists yet',
														'keyideas-wishlist'
												  ) }
										</p>
									</div>
								</td>
							</tr>
						) }
						{ lists.map( ( list ) => {
							const isOpen = open.includes( list.id );

							return (
								<Fragment key={ list.id }>
									<tr
										className={
											isOpen ? 'is-open' : undefined
										}
									>
										<td className="kiwl-lists__check">
											<Check
												label={ sprintf(
													/* translators: %d: wishlist ID. */
													__(
														'Select wishlist #%d',
														'keyideas-wishlist'
													),
													list.id
												) }
												checked={ selected.includes(
													list.id
												) }
												onChange={ ( checked ) =>
													toggleSelected(
														list.id,
														checked
													)
												}
											/>
										</td>
										<td className="kiwl-lists__id">
											#{ list.id }
										</td>
										<td>
											<Owner owner={ list.owner } />
										</td>
										<td>{ list.name }</td>
										<td>
											<button
												type="button"
												className="kiwl-lists__toggle"
												aria-expanded={ isOpen }
												disabled={ ! list.items }
												onClick={ () =>
													toggleOpen( list.id )
												}
											>
												<Dashicon
													icon={
														isOpen
															? 'arrow-up-alt2'
															: 'arrow-down-alt2'
													}
												/>
												{ sprintf(
													/* translators: %d: number of products. */
													_n(
														'%d product',
														'%d products',
														list.items,
														'keyideas-wishlist'
													),
													list.items
												) }
											</button>
										</td>
										<td>
											{ list.created }
											{ list.last_added && (
												<span className="kiwl-lists__sub">
													{ sprintf(
														/* translators: %s: date. */
														__(
															'Last saved %s',
															'keyideas-wishlist'
														),
														list.last_added
													) }
												</span>
											) }
										</td>
										<td className="kiwl-lists__actions">
											{ list.view_url && (
												<ExternalLink
													href={ list.view_url }
												>
													{ __(
														'View',
														'keyideas-wishlist'
													) }
												</ExternalLink>
											) }
											<Button
												icon="trash"
												size="compact"
												isDestructive
												label={ sprintf(
													/* translators: %d: wishlist ID. */
													__(
														'Delete wishlist #%d',
														'keyideas-wishlist'
													),
													list.id
												) }
												showTooltip
												onClick={ () =>
													setToDelete( [ list.id ] )
												}
											/>
										</td>
									</tr>
									{ isOpen && (
										<tr className="kiwl-lists__detail">
											<td colSpan={ columns }>
												<ListItems
													listId={ list.id }
													count={ list.items }
												/>
											</td>
										</tr>
									) }
								</Fragment>
							);
						} ) }
					</tbody>
				</table>
			</div>

			<Pagination
				page={ query.page }
				pages={ data ? data.pages : 0 }
				disabled={ isLoading }
				onChange={ ( page ) =>
					setQuery( ( current ) => ( { ...current, page } ) )
				}
			/>

			{ toDelete && (
				<ConfirmDelete
					count={ toDelete.length }
					isBusy={ isDeleting }
					onConfirm={ confirmDelete }
					onCancel={ () => ! isDeleting && setToDelete( null ) }
				/>
			) }
		</div>
	);
}
