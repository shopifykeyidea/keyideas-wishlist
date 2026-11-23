/**
 * Dashboard number card: icon, value, label and an optional help line.
 */
import { Dashicon } from '@wordpress/components';

export default function StatCard( {
	label,
	value,
	icon,
	help,
	className = '',
} ) {
	return (
		<div className={ `kiwl-stat ${ className }` }>
			<span className="kiwl-stat__icon">
				<Dashicon icon={ icon } />
			</span>
			<div>
				<div className="kiwl-stat__value">{ value }</div>
				<div className="kiwl-stat__label">{ label }</div>
				{ help && <div className="kiwl-stat__help">{ help }</div> }
			</div>
		</div>
	);
}
