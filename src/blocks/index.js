/**
 * Editor side of the three blocks. All three render on the server
 * (Blocks.php); the editor shows a preview and saves only attributes.
 *
 * Button and counter previews are drawn here from window.kiwlBlocks (button
 * text and icon), so a Product Collection with many products does not send
 * one server request per product. The wishlist uses ServerSideRender.
 */
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { registerBlockType } from '@wordpress/blocks';
import {
	Disabled,
	PanelBody,
	TextControl,
	__experimentalNumberControl as NumberControl, // eslint-disable-line @wordpress/no-unsafe-wp-apis
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import ServerSideRender from '@wordpress/server-side-render';

import buttonMeta from '../../blocks/button/block.json';
import counterMeta from '../../blocks/counter/block.json';
import wishlistMeta from '../../blocks/wishlist/block.json';

const data = window.kiwlBlocks || {};

/**
 * Inline SVG from Icons::svg() on the server, already escaped there.
 *
 * @param {Object} props
 * @param {string} props.html      SVG markup.
 * @param {string} props.className Wrapper class.
 */
function Svg( { html, className } ) {
	return (
		<span
			className={ className }
			dangerouslySetInnerHTML={ { __html: html || '' } }
		/>
	);
}

function ButtonEdit( { attributes, setAttributes } ) {
	const blockProps = useBlockProps( { className: 'kiwl-block-button' } );
	const showIcon = 'text' !== data.display;
	const showText = 'icon' !== data.display;

	return (
		<div { ...blockProps }>
			<InspectorControls>
				<PanelBody title={ __( 'Product', 'keyideas-wishlist' ) }>
					<NumberControl
						label={ __( 'Product ID', 'keyideas-wishlist' ) }
						help={ __(
							'Leave at 0 to use the product of the page or of the product list this block is in.',
							'keyideas-wishlist'
						) }
						min={ 0 }
						value={ attributes.productId }
						onChange={ ( value ) =>
							setAttributes( {
								productId: Math.max(
									0,
									parseInt( value, 10 ) || 0
								),
							} )
						}
						__next40pxDefaultSize
					/>
				</PanelBody>
			</InspectorControls>
			<Disabled>
				<button
					type="button"
					className={ `kiwl-button${
						showText ? '' : ' is-icon-only'
					}` }
				>
					{ showIcon && (
						<Svg
							className="kiwl-button__icon"
							html={ data.iconHtml }
						/>
					) }
					{ showText && (
						<span className="kiwl-button__text">
							{ data.textAdd }
						</span>
					) }
				</button>
			</Disabled>
		</div>
	);
}

function CounterEdit( { attributes, setAttributes } ) {
	const blockProps = useBlockProps( { className: 'kiwl-block-counter' } );

	return (
		<div { ...blockProps }>
			<InspectorControls>
				<PanelBody title={ __( 'Counter', 'keyideas-wishlist' ) }>
					<TextControl
						label={ __( 'Text', 'keyideas-wishlist' ) }
						help={ __(
							'Optional text next to the icon, e.g. "Wishlist".',
							'keyideas-wishlist'
						) }
						value={ attributes.text }
						onChange={ ( text ) => setAttributes( { text } ) }
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					/>
				</PanelBody>
			</InspectorControls>
			<span className="kiwl-counter">
				<span className="kiwl-counter__icon">
					<Svg html={ data.counter } />
					<span className="kiwl-counter__count">3</span>
				</span>
				{ attributes.text && (
					<span className="kiwl-counter__text">
						{ attributes.text }
					</span>
				) }
			</span>
		</div>
	);
}

function WishlistEdit() {
	const blockProps = useBlockProps();

	return (
		<div { ...blockProps }>
			<Disabled>
				<ServerSideRender block={ wishlistMeta.name } />
			</Disabled>
		</div>
	);
}

registerBlockType( buttonMeta.name, {
	...buttonMeta,
	edit: ButtonEdit,
	save: () => null,
} );

registerBlockType( counterMeta.name, {
	...counterMeta,
	edit: CounterEdit,
	save: () => null,
} );

registerBlockType( wishlistMeta.name, {
	...wishlistMeta,
	edit: WishlistEdit,
	save: () => null,
} );
