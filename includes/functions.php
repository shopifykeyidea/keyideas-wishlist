<?php
/**
 * Public PHP API for other plugins.
 *
 * Stable functions that work on the current visitor's default wishlist
 * (the logged-in user, or the guest cookie when guests are allowed).
 * Other plugins should call these instead of the internal Data classes.
 *
 * @package KeyideasWishlist
 */

defined( 'ABSPATH' ) || exit;

use KeyideasWishlist\Core\Settings;
use KeyideasWishlist\Data\Items;
use KeyideasWishlist\Data\Lists;

if ( ! function_exists( 'kiwl_current_visitor_can_save' ) ) {
	/**
	 * Whether the current visitor may save products: logged in, or guests allowed.
	 *
	 * @return bool
	 */
	function kiwl_current_visitor_can_save() {
		return is_user_logged_in() || (bool) Settings::get( 'guest_enabled' );
	}
}

if ( ! function_exists( 'kiwl_add_item' ) ) {
	/**
	 * Add a product to the current visitor's wishlist.
	 *
	 * Creates the list (and the guest cookie) when the visitor has none yet.
	 * Adding a product that is already saved returns its existing item ID.
	 *
	 * @param int $product_id   Product ID, or a variation ID.
	 * @param int $variation_id Variation ID, 0 for none.
	 * @return int|WP_Error Item ID, or an error.
	 */
	function kiwl_add_item( $product_id, $variation_id = 0 ) {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return new WP_Error( 'kiwl_no_woocommerce', __( 'WooCommerce is not active.', 'keyideas-wishlist' ) );
		}

		$list_id = Lists::get_current_list_id( true );

		if ( ! $list_id ) {
			return new WP_Error( 'kiwl_no_list', __( 'Please log in to use the wishlist.', 'keyideas-wishlist' ) );
		}

		return Items::add( $list_id, absint( $product_id ), absint( $variation_id ) );
	}
}

if ( ! function_exists( 'kiwl_remove_item' ) ) {
	/**
	 * Remove a product from the current visitor's wishlist.
	 *
	 * Never creates a list or a cookie.
	 *
	 * @param int $product_id   Product ID, or a variation ID.
	 * @param int $variation_id Variation ID, 0 for none.
	 * @return bool Whether a row was removed.
	 */
	function kiwl_remove_item( $product_id, $variation_id = 0 ) {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return false;
		}

		$list_id = Lists::get_current_list_id( false );

		if ( ! $list_id ) {
			return false;
		}

		$product_id   = absint( $product_id );
		$variation_id = absint( $variation_id );

		// Items are stored as parent product + variation, so resolve a bare variation ID.
		if ( ! $variation_id ) {
			$product = wc_get_product( $product_id );

			if ( $product && $product->is_type( 'variation' ) ) {
				$variation_id = $product->get_id();
				$product_id   = $product->get_parent_id();
			}
		}

		return Items::remove( $list_id, $product_id, $variation_id );
	}
}
