/**
 * Radio group of buttons with arrow-key support. Used for the icon tiles and
 * the segmented "display" control.
 */

/**
 * @param {Object}   props
 * @param {string}   props.label     Accessible name of the group.
 * @param {string}   props.value     Selected value.
 * @param {Array}    props.options   [ { value, label, content } ]. content replaces the label inside the button.
 * @param {string}   props.className Group class: "kiwl-tiles" or "kiwl-segmented".
 * @param {Function} props.onChange  Called with the new value.
 */
export default function Choice( {
	label,
	value,
	options,
	className,
	onChange,
} ) {
	const onKeyDown = ( event ) => {
		const step = {
			ArrowRight: 1,
			ArrowDown: 1,
			ArrowLeft: -1,
			ArrowUp: -1,
		}[ event.key ];

		if ( ! step ) {
			return;
		}

		event.preventDefault();
		const index = options.findIndex( ( option ) => option.value === value );
		const next =
			options[ ( index + step + options.length ) % options.length ];
		onChange( next.value );
		event.currentTarget.parentElement
			.querySelector( `[data-value="${ next.value }"]` )
			?.focus();
	};

	return (
		<div className={ className } role="radiogroup" aria-label={ label }>
			{ options.map( ( option ) => {
				const selected = option.value === value;

				return (
					<button
						key={ option.value }
						type="button"
						role="radio"
						aria-checked={ selected }
						aria-label={ option.content ? option.label : undefined }
						title={ option.content ? option.label : undefined }
						tabIndex={ selected ? 0 : -1 }
						data-value={ option.value }
						className={ selected ? 'is-selected' : undefined }
						onClick={ () => onChange( option.value ) }
						onKeyDown={ onKeyDown }
					>
						{ option.content || option.label }
					</button>
				);
			} ) }
		</div>
	);
}
