/**
 * Previous / "Page x of y" / next. Shows nothing when everything fits on one page.
 */
import { Button } from '@wordpress/components';
import { __, sprintf } from '@wordpress/i18n';

export const PER_PAGE = 5;

export default function Pagination( {
	page,
	pages,
	onChange,
	disabled = false,
} ) {
	if ( ! pages || pages < 2 ) {
		return null;
	}

	return (
		<div className="kiwl-pagination">
			<Button
				variant="secondary"
				size="compact"
				icon="arrow-left-alt2"
				label={ __( 'Previous page', 'keyideas-wishlist' ) }
				disabled={ page <= 1 || disabled }
				onClick={ () => onChange( page - 1 ) }
			/>
			<span>
				{ sprintf(
					/* translators: 1: current page, 2: number of pages. */
					__( 'Page %1$d of %2$d', 'keyideas-wishlist' ),
					page,
					pages
				) }
			</span>
			<Button
				variant="secondary"
				size="compact"
				icon="arrow-right-alt2"
				label={ __( 'Next page', 'keyideas-wishlist' ) }
				disabled={ page >= pages || disabled }
				onClick={ () => onChange( page + 1 ) }
			/>
		</div>
	);
}
