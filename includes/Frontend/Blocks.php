<?php
/**
 * Blocks: kiwl/button, kiwl/wishlist, kiwl/counter.
 *
 * @package KeyideasWishlist
 */

namespace KeyideasWishlist\Frontend;

use KeyideasWishlist\Core\Icons;
use KeyideasWishlist\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Dynamic blocks rendered on the server with the same code as the shortcodes.
 *
 * Block metadata lives in blocks/<name>/block.json. The editor script
 * (src/blocks/index.js) shows a preview; nothing is saved but the attributes.
 */
class Blocks {

	/**
	 * Editor script handle (block.json "editorScript").
	 */
	const EDITOR_HANDLE = 'kiwl-blocks-editor';

	/**
	 * Add the hooks.
	 *
	 * @return void
	 */
	public static function register() {
		add_action( 'init', array( self::class, 'register_blocks' ) );
	}

	/**
	 * Register the editor script and the three blocks.
	 *
	 * @return void
	 */
	public static function register_blocks() {
		$asset_file = KIWL_PLUGIN_PATH . 'build/blocks/index.asset.php';

		if ( file_exists( $asset_file ) ) {
			$asset = require $asset_file;

			wp_register_script( self::EDITOR_HANDLE, KIWL_PLUGIN_URL . 'build/blocks/index.js', $asset['dependencies'], $asset['version'], true );
			wp_set_script_translations( self::EDITOR_HANDLE, 'keyideas-wishlist' );
			wp_add_inline_script( self::EDITOR_HANDLE, 'window.kiwlBlocks = ' . wp_json_encode( self::get_editor_data(), JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
		}

		register_block_type( KIWL_PLUGIN_PATH . 'blocks/button', array( 'render_callback' => array( self::class, 'render_button' ) ) );
		register_block_type( KIWL_PLUGIN_PATH . 'blocks/wishlist', array( 'render_callback' => array( self::class, 'render_wishlist' ) ) );
		register_block_type( KIWL_PLUGIN_PATH . 'blocks/counter', array( 'render_callback' => array( self::class, 'render_counter' ) ) );
	}

	/**
	 * What the editor preview needs: button text, icon and display.
	 *
	 * @return array<string, mixed>
	 */
	private static function get_editor_data() {
		return array(
			'textAdd'  => Settings::get( 'button_text_add' ),
			'display'  => Settings::get( 'button_display' ),
			'iconHtml' => Icons::svg( (string) Settings::get( 'button_icon' ), false, (int) Settings::get( 'icon_size' ) ),
			'counter'  => Icons::svg( (string) Settings::get( 'button_icon' ), false, 22 ),
		);
	}

	/**
	 * Render kiwl/button.
	 *
	 * Product: the productId attribute, else the post of the block context
	 * (Product Collection, Query Loop), else the current product.
	 *
	 * @param array     $attributes Block attributes.
	 * @param string    $content    Inner content (unused).
	 * @param \WP_Block $block      Block instance.
	 * @return string
	 */
	public static function render_button( $attributes, $content, $block ) {
		$product_id = isset( $attributes['productId'] ) ? absint( $attributes['productId'] ) : 0;

		if ( ! $product_id && $block instanceof \WP_Block && ! empty( $block->context['postId'] ) ) {
			$product_id = absint( $block->context['postId'] );
		}

		if ( ! $product_id ) {
			$current    = $GLOBALS['product'] ?? null;
			$product_id = $current instanceof \WC_Product ? $current->get_id() : get_the_ID();
		}

		$product = $product_id ? wc_get_product( $product_id ) : null;

		if ( ! $product ) {
			return '';
		}

		// The main product of a product page follows the chosen variation.
		$is_main = is_product() && (int) get_queried_object_id() === $product->get_id();

		$html    = Button::get_html( $product, array( 'context' => $is_main ? 'single' : 'block' ) );

		if ( '' === $html ) {
			return '';
		}

		return sprintf(
			'<div %s>%s</div>',
			get_block_wrapper_attributes( array( 'class' => 'kiwl-block-button' ) ),
			$html
		);
	}

	/**
	 * Render kiwl/wishlist.
	 *
	 * @return string
	 */
	public static function render_wishlist() {
		return sprintf(
			'<div %s>%s</div>',
			get_block_wrapper_attributes(),
			WishlistTable::shortcode()
		);
	}

	/**
	 * Render kiwl/counter.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function render_counter( $attributes ) {
		$text = isset( $attributes['text'] ) ? sanitize_text_field( $attributes['text'] ) : '';

		return sprintf(
			'<div %s>%s</div>',
			get_block_wrapper_attributes( array( 'class' => 'kiwl-block-counter' ) ),
			Counter::get_html( $text )
		);
	}
}
