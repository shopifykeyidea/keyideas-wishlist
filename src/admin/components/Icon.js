/**
 * Renders one wishlist icon from window.kiwlSettings.icons (paths come from includes/Core/Icons.php).
 */

const ICONS = ( window.kiwlSettings && window.kiwlSettings.icons ) || [];

/**
 * All icons: [ { key, label, paths: [ { d, fill } ] } ].
 *
 * @return {Array} Icons.
 */
export function getIcons() {
	return ICONS;
}

/**
 * @param {Object}  props
 * @param {string}  props.name   Icon key, e.g. "heart".
 * @param {boolean} props.filled Filled ("added") state.
 * @param {number}  props.size   Size in pixels.
 */
export default function Icon( { name, filled = false, size = 20 } ) {
	const icon = ICONS.find( ( item ) => item.key === name ) || ICONS[ 0 ];

	if ( ! icon ) {
		return null;
	}

	return (
		<svg
			className="kiwl-icon"
			viewBox="0 0 24 24"
			width={ size }
			height={ size }
			fill="none"
			stroke="currentColor"
			strokeWidth="2"
			strokeLinecap="round"
			strokeLinejoin="round"
			aria-hidden="true"
			focusable="false"
		>
			{ icon.paths.map( ( path ) => (
				<path
					key={ path.d }
					d={ path.d }
					fill={ filled && path.fill ? 'currentColor' : undefined }
				/>
			) ) }
		</svg>
	);
}
