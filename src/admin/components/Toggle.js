/**
 * Settings row with a switch on the right.
 */
import { FormToggle } from '@wordpress/components';

import Field from './Field';

export default function Toggle( {
	id,
	label,
	help,
	checked,
	disabled = false,
	onChange,
} ) {
	return (
		<Field
			id={ id }
			label={ label }
			help={ help }
			compact
			disabled={ disabled }
		>
			<FormToggle
				id={ id }
				checked={ !! checked }
				disabled={ disabled }
				aria-describedby={ help ? `${ id }-help` : undefined }
				onChange={ () => onChange( ! checked ) }
			/>
		</Field>
	);
}
