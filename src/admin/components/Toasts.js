/**
 * Toast notifications at the top of the admin page.
 *
 * Call showToast( message, status ) from anywhere; <Toasts /> (rendered once in App) shows them.
 * Each toast closes after a few seconds or with its close button.
 */
import { Button, Dashicon } from '@wordpress/components';
import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

const DURATION = 4000;
const listeners = new Set();
let nextId = 1;

/**
 * Show a toast.
 *
 * @param {string} message Text.
 * @param {string} status  "success" or "error".
 */
export function showToast( message, status = 'success' ) {
	const toast = { id: nextId++, message, status };
	listeners.forEach( ( listener ) => listener( toast ) );
}

function Toast( { toast, onClose } ) {
	return (
		<div
			className={ `kiwl-toast is-${ toast.status }` }
			role={ toast.status === 'error' ? 'alert' : 'status' }
		>
			<span className="kiwl-toast__icon">
				<Dashicon
					icon={ toast.status === 'error' ? 'warning' : 'yes-alt' }
				/>
			</span>
			<span className="kiwl-toast__message">{ toast.message }</span>
			<Button
				className="kiwl-toast__close"
				icon="no-alt"
				size="small"
				label={ __( 'Close', 'keyideas-wishlist' ) }
				onClick={ onClose }
			/>
			<span
				className="kiwl-toast__timer"
				style={ { animationDuration: `${ DURATION }ms` } }
			/>
		</div>
	);
}

export default function Toasts() {
	const [ toasts, setToasts ] = useState( [] );

	const remove = ( id ) =>
		setToasts( ( current ) =>
			current.filter( ( toast ) => toast.id !== id )
		);

	useEffect( () => {
		const timers = new Set();

		// Keep at most three toasts; each closes on its own timer.
		const add = ( toast ) => {
			setToasts( ( current ) => [ ...current.slice( -2 ), toast ] );
			const timer = setTimeout( () => {
				timers.delete( timer );
				remove( toast.id );
			}, DURATION );
			timers.add( timer );
		};

		listeners.add( add );

		return () => {
			listeners.delete( add );
			timers.forEach( clearTimeout );
		};
	}, [] );

	return (
		<div className="kiwl-toasts">
			{ toasts.map( ( toast ) => (
				<Toast
					key={ toast.id }
					toast={ toast }
					onClose={ () => remove( toast.id ) }
				/>
			) ) }
		</div>
	);
}
