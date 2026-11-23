/**
 * Dashboard tab: total saved items, lists in use, the top 10 products
 * (GET /stats) and the table of all wishlists. Pro adds cards at the bottom
 * through the kiwl.admin.dashboardSections filter: [ { name, Component } ].
 * Every card folds: the first one starts open, the others closed, and each
 * remembers its state (Section "collapsible").
 */
import apiFetch from '@wordpress/api-fetch';
import { Button, Dashicon, Notice } from '@wordpress/components';
import { useCallback, useEffect, useState } from '@wordpress/element';
import { applyFilters } from '@wordpress/hooks';
import { __, _n, sprintf } from '@wordpress/i18n';

import { errorMessage, restPath } from '../api';
import Section from '../components/Section';
import { DashboardSkeleton } from '../components/Skeleton';
import Pagination, { PER_PAGE } from '../components/Pagination';
import StatCard from '../components/StatCard';
import WishlistsTable from '../components/WishlistsTable';

function TopProducts( { products, offset } ) {
	if ( ! products.length ) {
		return (
			<div className="kiwl-empty">
				<Dashicon icon="heart" />
				<p className="kiwl-empty__title">
					{ __( 'No products saved yet', 'keyideas-wishlist' ) }
				</p>
				<p>
					{ __(
						'They show here once shoppers start using the wishlist.',
						'keyideas-wishlist'
					) }
				</p>
			</div>
		);
	}

	return (
		<table className="kiwl-table">
			<thead>
				<tr>
					<th scope="col" className="kiwl-table__rank">
						#
					</th>
					<th scope="col">
						{ __( 'Product', 'keyideas-wishlist' ) }
					</th>
					<th scope="col">{ __( 'Stock', 'keyideas-wishlist' ) }</th>
					<th scope="col" className="kiwl-table__saves">
						{ __( 'Saves', 'keyideas-wishlist' ) }
					</th>
				</tr>
			</thead>
			<tbody>
				{ products.map( ( product, index ) => (
					<tr key={ product.product_id }>
						<td className="kiwl-table__rank">
							{ offset + index + 1 }
						</td>
						<td>
							<span className="kiwl-table__product">
								{ product.image && (
									<img
										src={ product.image }
										alt=""
										width="40"
										height="40"
									/>
								) }
								{ product.edit_link ? (
									<a href={ product.edit_link }>
										{ product.name }
									</a>
								) : (
									product.name
								) }
							</span>
						</td>
						<td>
							<span
								className={ `kiwl-pill${
									product.in_stock
										? ' is-success'
										: ' is-muted'
								}` }
							>
								{ product.in_stock
									? __( 'In stock', 'keyideas-wishlist' )
									: __(
											'Out of stock',
											'keyideas-wishlist'
									  ) }
							</span>
						</td>
						<td className="kiwl-table__saves">
							<strong>{ product.saves }</strong>
						</td>
					</tr>
				) ) }
			</tbody>
		</table>
	);
}

export default function Dashboard() {
	const [ extra ] = useState( () =>
		applyFilters( 'kiwl.admin.dashboardSections', [] )
	);
	const [ stats, setStats ] = useState( null );
	const [ error, setError ] = useState( '' );
	const [ isLoading, setIsLoading ] = useState( true );
	const [ topPage, setTopPage ] = useState( 1 );

	const load = useCallback( () => {
		setIsLoading( true );
		setError( '' );

		apiFetch( {
			path: restPath( `/stats?limit=${ PER_PAGE }&page=${ topPage }` ),
		} )
			.then( setStats )
			.catch( ( err ) => setError( errorMessage( err ) ) )
			.finally( () => setIsLoading( false ) );
	}, [ topPage ] );

	useEffect( load, [ load ] );

	if ( ! stats ) {
		return error ? (
			<Notice status="error" isDismissible={ false }>
				{ error }
			</Notice>
		) : (
			<DashboardSkeleton />
		);
	}

	return (
		<div className="kiwl-dashboard">
			{ error && (
				<Notice status="error" onRemove={ () => setError( '' ) }>
					{ error }
				</Notice>
			) }

			<div className="kiwl-stats">
				<StatCard
					icon="heart"
					label={ __( 'Saved products', 'keyideas-wishlist' ) }
					value={ stats.total_items }
					help={ __( 'Across all wishlists', 'keyideas-wishlist' ) }
				/>
				<StatCard
					icon="groups"
					label={ __( 'Wishlists in use', 'keyideas-wishlist' ) }
					value={ stats.active_lists }
					help={ __(
						'Shoppers and guests with at least one product',
						'keyideas-wishlist'
					) }
				/>
			</div>

			<Section
				collapsible
				panelId="top-products"
				defaultOpen
				icon="star-filled"
				title={ __( 'Most saved products', 'keyideas-wishlist' ) }
				description={ __(
					'Products shoppers save most. Variations count toward their product.',
					'keyideas-wishlist'
				) }
				actions={
					<Button
						variant="secondary"
						icon="update"
						size="compact"
						onClick={ load }
						isBusy={ isLoading }
						disabled={ isLoading }
					>
						{ __( 'Refresh', 'keyideas-wishlist' ) }
					</Button>
				}
			>
				<TopProducts
					products={ stats.top_products }
					offset={ stats.top_offset || 0 }
				/>
				<Pagination
					page={ topPage }
					pages={ stats.top_pages }
					disabled={ isLoading }
					onChange={ setTopPage }
				/>
			</Section>

			<Section
				collapsible
				panelId="wishlists"
				icon="list-view"
				summary={ sprintf(
					/* translators: %d: number of wishlists with products. */
					_n(
						'%d wishlist in use. Open to search, view or delete wishlists.',
						'%d wishlists in use. Open to search, view or delete wishlists.',
						stats.active_lists,
						'keyideas-wishlist'
					),
					stats.active_lists
				) }
				title={ __( 'Wishlists', 'keyideas-wishlist' ) }
				description={ __(
					'Every wishlist with its shopper and products. Open one to see its products, or delete lists you do not need.',
					'keyideas-wishlist'
				) }
			>
				<WishlistsTable onChange={ load } />
			</Section>

			{ extra.map( ( { name, Component } ) => (
				<Component key={ name } />
			) ) }
		</div>
	);
}
