/**
 * Icon tiles for the wishlist button.
 */
import { __ } from '@wordpress/i18n';

import Choice from './Choice';
import Icon, { getIcons } from './Icon';

export default function IconPicker( { value, onChange } ) {
	return (
		<Choice
			className="kiwl-tiles"
			label={ __( 'Icon', 'keyideas-wishlist' ) }
			value={ value }
			onChange={ onChange }
			options={ getIcons().map( ( icon ) => ( {
				value: icon.key,
				label: icon.label,
				content: (
					<>
						<Icon name={ icon.key } size={ 22 } />
						<span className="kiwl-tiles__name">{ icon.label }</span>
					</>
				),
			} ) ) }
		/>
	);
}
