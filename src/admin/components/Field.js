/**
 * One settings row: label and help on the left, control on the right.
 * "stacked" puts the control below the text, full width.
 */

/**
 * @param {Object}  props
 * @param {string}  props.label    Row label.
 * @param {string}  props.help     Help text under the label.
 * @param {string}  props.id       ID of the control the label points to. Without it the label is plain text.
 * @param {boolean} props.stacked  Control below the text.
 * @param {boolean} props.compact  Control only as wide as it needs (switches).
 * @param {boolean} props.disabled Dim the row.
 * @param {Object}  props.children Control.
 */
export default function Field( {
	label,
	help,
	id,
	stacked = false,
	compact = false,
	disabled = false,
	children,
} ) {
	const LabelTag = id ? 'label' : 'span';

	return (
		<div
			className={ [
				'kiwl-field',
				stacked && 'is-stacked',
				compact && 'is-compact',
				disabled && 'is-disabled',
			]
				.filter( Boolean )
				.join( ' ' ) }
		>
			<div className="kiwl-field__text">
				<LabelTag className="kiwl-field__label" htmlFor={ id }>
					{ label }
				</LabelTag>
				{ help && (
					<p
						className="kiwl-field__help"
						id={ id ? `${ id }-help` : undefined }
					>
						{ help }
					</p>
				) }
			</div>
			<div className="kiwl-field__control">{ children }</div>
		</div>
	);
}
