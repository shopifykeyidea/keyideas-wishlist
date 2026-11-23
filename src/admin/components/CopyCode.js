/**
 * A shortcode in a code box with a "Copy" button.
 */
import { Button } from '@wordpress/components';
import { useCopyToClipboard } from '@wordpress/compose';
import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * @param {Object} props
 * @param {string} props.code Text to show and copy.
 */
export default function CopyCode( { code } ) {
	const [ copied, setCopied ] = useState( false );
	const ref = useCopyToClipboard( code, () => setCopied( true ) );

	useEffect( () => {
		if ( ! copied ) {
			return;
		}

		const timer = setTimeout( () => setCopied( false ), 2000 );

		return () => clearTimeout( timer );
	}, [ copied ] );

	return (
		<span className="kiwl-copy-code">
			<code className="kiwl-code">{ code }</code>
			<Button ref={ ref } variant="secondary" size="small">
				{ copied
					? __( 'Copied', 'keyideas-wishlist' )
					: __( 'Copy', 'keyideas-wishlist' ) }
			</Button>
		</span>
	);
}
