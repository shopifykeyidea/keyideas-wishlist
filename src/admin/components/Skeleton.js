/**
 * Loading placeholders shaped like the screens they stand in for.
 */
import { __ } from '@wordpress/i18n';

/**
 * One shimmering block.
 *
 * @param {Object}        props
 * @param {string|number} props.width  CSS width. Default 100%.
 * @param {number}        props.height Height in pixels.
 * @param {string}        props.shape  "line" (rounded), "circle" or "box".
 */
export function Bone( { width = '100%', height = 12, shape = 'line' } ) {
	return (
		<span
			className={ `kiwl-bone is-${ shape }` }
			style={ { width, height } }
		/>
	);
}

function Frame( { label, className, children } ) {
	return (
		<div
			className={ `kiwl-skeleton ${ className }` }
			role="status"
			aria-busy="true"
			aria-label={ label }
		>
			{ children }
		</div>
	);
}

function CardSkeleton( { rows = 3 } ) {
	return (
		<div className="kiwl-card">
			<div className="kiwl-card__header">
				<div className="kiwl-skeleton__stack">
					<Bone width="30%" height={ 14 } />
					<Bone width="55%" height={ 10 } />
				</div>
			</div>
			<div className="kiwl-card__body">
				{ Array.from( { length: rows }, ( _, index ) => (
					<div className="kiwl-skeleton__row" key={ index }>
						<div className="kiwl-skeleton__stack">
							<Bone width="40%" height={ 12 } />
							<Bone width="70%" height={ 10 } />
						</div>
						<Bone width="45%" height={ 36 } shape="box" />
					</div>
				) ) }
			</div>
		</div>
	);
}

export function SettingsSkeleton() {
	return (
		<Frame
			label={ __( 'Loading settings…', 'keyideas-wishlist' ) }
			className="kiwl-settings"
		>
			<div className="kiwl-subnav">
				{ Array.from( { length: 5 }, ( _, index ) => (
					<div className="kiwl-skeleton__nav" key={ index }>
						<Bone width={ 32 } height={ 32 } shape="box" />
						<div className="kiwl-skeleton__stack">
							<Bone width="60%" height={ 12 } />
							<Bone width="85%" height={ 10 } />
						</div>
					</div>
				) ) }
			</div>

			<div className="kiwl-settings__content">
				<div className="kiwl-skeleton__stack">
					<Bone width={ 160 } height={ 22 } />
					<Bone width={ 220 } height={ 12 } />
				</div>
				<CardSkeleton rows={ 3 } />
				<CardSkeleton rows={ 2 } />
			</div>

			<div className="kiwl-settings__preview">
				<div className="kiwl-preview">
					<div className="kiwl-preview__header">
						<Bone width="40%" height={ 12 } />
					</div>
					<div className="kiwl-preview__body">
						<Bone width="35%" height={ 10 } />
						{ [ 0, 1, 2 ].map( ( index ) => (
							<Bone key={ index } height={ 42 } shape="box" />
						) ) }
						<Bone width="35%" height={ 10 } />
						<Bone height={ 140 } shape="box" />
					</div>
				</div>
			</div>
		</Frame>
	);
}

/**
 * Products of one wishlist (Dashboard > Wishlists, opened row): same grid as
 * the real list, image, name and variation, stock pill, date.
 *
 * @param {Object} props
 * @param {number} props.rows Rows to draw.
 */
export function ListItemsSkeleton( { rows = 3 } ) {
	return (
		<ul
			className="kiwl-list-items kiwl-skeleton"
			role="status"
			aria-busy="true"
			aria-label={ __( 'Loading products…', 'keyideas-wishlist' ) }
		>
			{ Array.from( { length: rows }, ( _, index ) => (
				<li key={ index }>
					<Bone width={ 36 } height={ 36 } shape="box" />
					<div className="kiwl-skeleton__stack">
						<Bone width={ `${ 55 - ( index % 3 ) * 10 }%` } />
						<Bone width="25%" height={ 10 } />
					</div>
					<Bone width={ 72 } height={ 20 } shape="box" />
					<Bone width={ 80 } height={ 10 } />
				</li>
			) ) }
		</ul>
	);
}

export function DashboardSkeleton() {
	return (
		<Frame
			label={ __( 'Loading stats…', 'keyideas-wishlist' ) }
			className="kiwl-dashboard"
		>
			<div className="kiwl-stats">
				{ [ 0, 1 ].map( ( index ) => (
					<div className="kiwl-stat" key={ index }>
						<Bone width={ 44 } height={ 44 } shape="circle" />
						<div className="kiwl-skeleton__stack is-grow">
							<Bone width={ 60 } height={ 26 } />
							<Bone width="45%" height={ 12 } />
							<Bone width="65%" height={ 10 } />
						</div>
					</div>
				) ) }
			</div>
			<div className="kiwl-card">
				<div className="kiwl-card__header">
					<div className="kiwl-skeleton__stack">
						<Bone width="25%" height={ 14 } />
						<Bone width="50%" height={ 10 } />
					</div>
				</div>
				<div className="kiwl-card__body">
					{ Array.from( { length: 5 }, ( _, index ) => (
						<div className="kiwl-skeleton__table-row" key={ index }>
							<Bone width={ 40 } height={ 40 } shape="box" />
							<Bone width="40%" height={ 12 } />
							<Bone width={ 70 } height={ 20 } shape="box" />
							<Bone width={ 120 } height={ 8 } />
						</div>
					) ) }
				</div>
			</div>
		</Frame>
	);
}
