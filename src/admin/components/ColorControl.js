/**
 * Colour control: a pill with a swatch and the hex value that opens a picker
 * with transparency, plus Clear (theme colour) and Reset (default) actions.
 */
import { Button, ColorPicker, Dropdown } from '@wordpress/components';
import { __, sprintf } from '@wordpress/i18n';

/**
 * @param {Object}   props
 * @param {string}   props.label        Accessible name, e.g. "Icon colour".
 * @param {string}   props.value        Hex colour (#rrggbb or #rrggbbaa), or ''.
 * @param {string}   props.defaultValue Value Reset restores.
 * @param {string}   props.emptyLabel   Text shown when value is '', e.g. "Theme".
 * @param {boolean}  props.allowEmpty   Show the Clear action.
 * @param {string}   props.pickerStart  Colour the picker opens with when value is ''.
 * @param {boolean}  props.disabled     Disable the control.
 * @param {Function} props.onChange     Called with the new colour.
 */
export default function ColorControl( {
	label,
	value,
	defaultValue = '',
	emptyLabel = __( 'Theme', 'keyideas-wishlist' ),
	allowEmpty = true,
	pickerStart = '#1e1e1e',
	disabled = false,
	onChange,
} ) {
	return (
		<Dropdown
			className="kiwl-color"
			contentClassName="kiwl-color-popover"
			popoverProps={ { placement: 'bottom-end', offset: 6 } }
			renderToggle={ ( { isOpen, onToggle } ) => (
				<button
					type="button"
					className={ `kiwl-color__toggle${
						value ? '' : ' is-empty'
					}` }
					aria-expanded={ isOpen }
					aria-label={ sprintf(
						/* translators: 1: colour setting name, 2: current colour or a word like "Theme". */
						__( '%1$s: %2$s', 'keyideas-wishlist' ),
						label,
						value || emptyLabel
					) }
					disabled={ disabled }
					onClick={ onToggle }
				>
					<span className="kiwl-color__swatch" aria-hidden="true">
						<span style={ value ? { background: value } : {} } />
					</span>
					<span className="kiwl-color__value">
						{ value ? value.toUpperCase() : emptyLabel }
					</span>
				</button>
			) }
			renderContent={ () => (
				<>
					<ColorPicker
						color={ value || pickerStart }
						onChange={ onChange }
						enableAlpha
					/>
					<div className="kiwl-color-popover__actions">
						{ allowEmpty && (
							<Button
								variant="tertiary"
								size="compact"
								disabled={ ! value }
								onClick={ () => onChange( '' ) }
							>
								{ __( 'Clear', 'keyideas-wishlist' ) }
							</Button>
						) }
						<Button
							variant="tertiary"
							size="compact"
							disabled={ value === defaultValue }
							onClick={ () => onChange( defaultValue ) }
						>
							{ __( 'Reset', 'keyideas-wishlist' ) }
						</Button>
					</div>
				</>
			) }
		/>
	);
}
