/**
 * Sticky bar under the settings: save state, Reset to defaults, Discard and Save.
 */
import { Button, Modal } from '@wordpress/components';
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

function ResetDialog( { isResetting, onConfirm, onClose } ) {
	return (
		<Modal
			title={ __( 'Reset all settings?', 'keyideas-wishlist' ) }
			className="kiwl-reset-dialog"
			onRequestClose={ onClose }
			size="small"
		>
			<p>
				{ __(
					'Every setting in all sections goes back to its default: button text, icon, colours, sizes, placement, table columns and options.',
					'keyideas-wishlist'
				) }
			</p>
			<p>
				{ __(
					'Your wishlist page and the products shoppers saved stay as they are. Unsaved changes are lost.',
					'keyideas-wishlist'
				) }
			</p>
			<div className="kiwl-reset-dialog__actions">
				<Button
					variant="tertiary"
					onClick={ onClose }
					disabled={ isResetting }
					__next40pxDefaultSize
				>
					{ __( 'Cancel', 'keyideas-wishlist' ) }
				</Button>
				<Button
					variant="primary"
					isDestructive
					isBusy={ isResetting }
					disabled={ isResetting }
					onClick={ onConfirm }
					__next40pxDefaultSize
				>
					{ __( 'Reset settings', 'keyideas-wishlist' ) }
				</Button>
			</div>
		</Modal>
	);
}

export default function SaveBar( {
	isDirty,
	isSaving,
	isResetting,
	justSaved,
	onDiscard,
	onSave,
	onReset,
} ) {
	const [ isConfirming, setIsConfirming ] = useState( false );
	const busy = isSaving || isResetting;

	let status = __( 'All changes saved', 'keyideas-wishlist' );

	if ( isDirty ) {
		status = __( 'You have unsaved changes', 'keyideas-wishlist' );
	} else if ( justSaved ) {
		status = __( 'Settings saved', 'keyideas-wishlist' );
	}

	return (
		<div
			className={ `kiwl-savebar${ isDirty ? ' is-dirty' : '' }${
				! isDirty && justSaved ? ' is-saved' : ''
			}` }
		>
			<span className="kiwl-savebar__status" role="status">
				<span className="kiwl-savebar__dot" aria-hidden="true" />
				{ status }
			</span>
			<div className="kiwl-savebar__actions">
				<Button
					variant="tertiary"
					icon="image-rotate"
					className="kiwl-savebar__reset"
					disabled={ busy }
					onClick={ () => setIsConfirming( true ) }
					__next40pxDefaultSize
				>
					{ __( 'Reset to defaults', 'keyideas-wishlist' ) }
				</Button>
				<span className="kiwl-savebar__divider" aria-hidden="true" />
				<Button
					variant="tertiary"
					disabled={ ! isDirty || busy }
					onClick={ onDiscard }
					__next40pxDefaultSize
				>
					{ __( 'Discard', 'keyideas-wishlist' ) }
				</Button>
				<Button
					variant="primary"
					isBusy={ isSaving }
					disabled={ ! isDirty || busy }
					onClick={ onSave }
					__next40pxDefaultSize
				>
					{ __( 'Save changes', 'keyideas-wishlist' ) }
				</Button>
			</div>

			{ isConfirming && (
				<ResetDialog
					isResetting={ isResetting }
					onClose={ () => setIsConfirming( false ) }
					onConfirm={ () =>
						onReset().finally( () => setIsConfirming( false ) )
					}
				/>
			) }
		</div>
	);
}
