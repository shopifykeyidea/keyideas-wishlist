/**
 * Settings row with a slider and an icon button that puts the default value back.
 */
import { Button, RangeControl } from '@wordpress/components';
import { __, sprintf } from '@wordpress/i18n';

import Field from './Field';

/**
 * @param {Object}   props
 * @param {string}   props.label        Row label.
 * @param {string}   props.help         Help text under the label.
 * @param {number}   props.value        Current value.
 * @param {number}   props.defaultValue Value the reset button restores.
 * @param {number}   props.min          Minimum.
 * @param {number}   props.max          Maximum.
 * @param {boolean}  props.emptyIsZero  0 means "not set": the slider shows empty and clearing it saves 0.
 * @param {boolean}  props.disabled     Dim the row and lock both controls.
 * @param {Function} props.onChange     Called with the new number.
 */
export default function RangeField( {
	label,
	help,
	value,
	defaultValue,
	min,
	max,
	emptyIsZero = false,
	disabled = false,
	onChange,
} ) {
	const isDefault = Number( value ) === Number( defaultValue );

	return (
		<Field label={ label } help={ help } disabled={ disabled }>
			<div className="kiwl-range">
				<RangeControl
					label={ label }
					hideLabelFromVision
					value={ emptyIsZero ? value || undefined : value }
					min={ min }
					max={ max }
					disabled={ disabled }
					onChange={ ( next ) =>
						onChange(
							emptyIsZero ? next || 0 : next ?? defaultValue
						)
					}
					__nextHasNoMarginBottom
					__next40pxDefaultSize
				/>
				<Button
					className="kiwl-range__reset"
					icon="undo"
					size="compact"
					label={ sprintf(
						/* translators: %s: setting name, e.g. "Icon size". */
						__( 'Reset %s to default', 'keyideas-wishlist' ),
						label
					) }
					showTooltip
					disabled={ disabled || isDefault }
					accessibleWhenDisabled
					onClick={ () => onChange( defaultValue ) }
				/>
			</div>
		</Field>
	);
}
