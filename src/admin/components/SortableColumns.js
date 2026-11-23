/**
 * Wishlist table columns: shown columns can be reordered (drag, or the up/down
 * buttons) and hidden; hidden columns can be added back at the end.
 *
 * value is the ordered list of shown column keys (the table_columns setting).
 * While dragging, rows reorder live in a draft list and slide into place; the
 * draft is saved on drop and dropped if the drag is cancelled.
 */
import { speak } from '@wordpress/a11y';
import { Button, Dashicon } from '@wordpress/components';
import { useLayoutEffect, useRef, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

import { TABLE_COLUMNS } from '../options';

const columnOf = ( key ) =>
	TABLE_COLUMNS.find( ( column ) => column.value === key ) || {
		value: key,
		label: key,
		icon: 'editor-table',
	};

function Grip() {
	return (
		<svg viewBox="0 0 10 16" width="10" height="16" aria-hidden="true">
			{ [ 2, 8 ].map( ( x ) =>
				[ 2, 8, 14 ].map( ( y ) => (
					<circle
						key={ `${ x }-${ y }` }
						cx={ x }
						cy={ y }
						r="1.6"
						fill="currentColor"
					/>
				) )
			) }
		</svg>
	);
}

/**
 * Slide rows from their old to their new position after each reorder (FLIP).
 *
 * @param {string[]} order Current row keys.
 * @return {Function} Ref callback factory: ref={ register( key ) }.
 */
function useSlide( order ) {
	const nodes = useRef( new Map() );
	const tops = useRef( new Map() );

	useLayoutEffect( () => {
		const reduce = window.matchMedia(
			'(prefers-reduced-motion: reduce)'
		).matches;

		nodes.current.forEach( ( node, key ) => {
			const before = tops.current.get( key );
			const after = node.offsetTop;

			if ( ! reduce && before !== undefined && before !== after ) {
				node.style.transition = 'none';
				node.style.transform = `translateY(${ before - after }px)`;
				window.requestAnimationFrame( () => {
					node.style.transition = 'transform 200ms ease';
					node.style.transform = '';
				} );
			}

			tops.current.set( key, after );
		} );
	}, [ order.join( ',' ) ] ); // eslint-disable-line react-hooks/exhaustive-deps

	return ( key ) => ( node ) => {
		if ( node ) {
			nodes.current.set( key, node );
		} else {
			nodes.current.delete( key );
			tops.current.delete( key );
		}
	};
}

export default function SortableColumns( { value, onChange } ) {
	const [ dragKey, setDragKey ] = useState( null );
	const [ draft, setDraft ] = useState( null );

	const order = draft || value;
	const register = useSlide( order );
	const hidden = TABLE_COLUMNS.map( ( column ) => column.value ).filter(
		( key ) => ! value.includes( key )
	);

	const announce = ( next, key ) =>
		speak(
			sprintf(
				/* translators: 1: column name, 2: new position, 3: number of columns. */
				__(
					'%1$s moved to position %2$d of %3$d.',
					'keyideas-wishlist'
				),
				columnOf( key ).label,
				next.indexOf( key ) + 1,
				next.length
			)
		);

	const move = ( from, to ) => {
		if ( to < 0 || to >= value.length || from === to ) {
			return;
		}

		const next = [ ...value ];
		const [ moved ] = next.splice( from, 1 );
		next.splice( to, 0, moved );
		onChange( next );
		announce( next, moved );
	};

	const dragOver = ( index ) => {
		if ( ! dragKey || order[ index ] === dragKey ) {
			return;
		}

		const next = order.filter( ( key ) => key !== dragKey );
		next.splice( index, 0, dragKey );
		setDraft( next );
	};

	const endDrag = () => {
		setDragKey( null );
		setDraft( null );
	};

	const drop = () => {
		if ( draft && draft.join() !== value.join() ) {
			onChange( draft );
			announce( draft, dragKey );
		}
		endDrag();
	};

	return (
		<div className="kiwl-columns">
			<div className="kiwl-columns__head">
				<span className="kiwl-columns__title">
					{ __( 'Shown columns', 'keyideas-wishlist' ) }
					<span className="kiwl-columns__count">
						{ value.length }
					</span>
				</span>
				<span className="kiwl-columns__hint">
					{ __(
						'Drag to reorder. The top column shows first, on the left.',
						'keyideas-wishlist'
					) }
				</span>
			</div>

			<ol
				className={ `kiwl-columns__list${
					dragKey ? ' is-sorting' : ''
				}` }
				onDragOver={ ( event ) => event.preventDefault() }
				onDrop={ ( event ) => {
					event.preventDefault();
					drop();
				} }
			>
				{ order.map( ( key, index ) => {
					const column = columnOf( key );

					return (
						<li
							key={ key }
							ref={ register( key ) }
							className={ `kiwl-columns__item${
								dragKey === key ? ' is-placeholder' : ''
							}` }
							draggable
							onDragStart={ ( event ) => {
								event.dataTransfer.effectAllowed = 'move';
								event.dataTransfer.setData( 'text/plain', key );
								// Let the browser grab the drag image before the row turns into a placeholder.
								window.requestAnimationFrame( () =>
									setDragKey( key )
								);
							} }
							onDragEnter={ () => dragOver( index ) }
							onDragOver={ ( event ) => {
								event.preventDefault();
								event.dataTransfer.dropEffect = 'move';
							} }
							onDragEnd={ endDrag }
						>
							<span
								className="kiwl-columns__grip"
								aria-hidden="true"
							>
								<Grip />
							</span>
							<span className="kiwl-columns__position">
								{ index + 1 }
							</span>
							<span className="kiwl-columns__icon">
								<Dashicon icon={ column.icon } />
							</span>
							<span className="kiwl-columns__name">
								{ column.label }
							</span>
							<span className="kiwl-columns__actions">
								<Button
									icon="arrow-up-alt2"
									size="small"
									label={ sprintf(
										/* translators: %s: column name. */
										__( 'Move %s up', 'keyideas-wishlist' ),
										column.label
									) }
									disabled={ index === 0 }
									onClick={ () => move( index, index - 1 ) }
								/>
								<Button
									icon="arrow-down-alt2"
									size="small"
									label={ sprintf(
										/* translators: %s: column name. */
										__(
											'Move %s down',
											'keyideas-wishlist'
										),
										column.label
									) }
									disabled={ index === value.length - 1 }
									onClick={ () => move( index, index + 1 ) }
								/>
								<span
									className="kiwl-columns__divider"
									aria-hidden="true"
								/>
								<Button
									icon="hidden"
									size="small"
									label={
										value.length === 1
											? __(
													'At least one column must stay',
													'keyideas-wishlist'
											  )
											: sprintf(
													/* translators: %s: column name. */
													__(
														'Hide %s',
														'keyideas-wishlist'
													),
													column.label
											  )
									}
									disabled={ value.length === 1 }
									onClick={ () =>
										onChange(
											value.filter(
												( item ) => item !== key
											)
										)
									}
								/>
							</span>
						</li>
					);
				} ) }
			</ol>

			<div className="kiwl-columns__head">
				<span className="kiwl-columns__title">
					{ __( 'Hidden columns', 'keyideas-wishlist' ) }
					<span className="kiwl-columns__count">
						{ hidden.length }
					</span>
				</span>
				{ hidden.length > 0 && (
					<span className="kiwl-columns__hint">
						{ __(
							'Click to add a column at the end.',
							'keyideas-wishlist'
						) }
					</span>
				) }
			</div>
			{ hidden.length > 0 ? (
				<div className="kiwl-columns__hidden">
					{ hidden.map( ( key ) => {
						const column = columnOf( key );

						return (
							<button
								key={ key }
								type="button"
								className="kiwl-chip"
								onClick={ () => {
									onChange( [ ...value, key ] );
									speak(
										sprintf(
											/* translators: %s: column name. */
											__(
												'%s added as the last column.',
												'keyideas-wishlist'
											),
											column.label
										)
									);
								} }
							>
								<Dashicon icon={ column.icon } />
								{ column.label }
								<Dashicon
									icon="plus-alt2"
									className="kiwl-chip__plus"
								/>
							</button>
						);
					} ) }
				</div>
			) : (
				<p className="kiwl-columns__empty">
					{ __( 'All columns are shown.', 'keyideas-wishlist' ) }
				</p>
			) }
		</div>
	);
}
