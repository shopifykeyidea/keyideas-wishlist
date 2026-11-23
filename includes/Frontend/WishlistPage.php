<?php
/**
 * The wishlist page.
 *
 * @package KeyideasWishlist
 */

namespace KeyideasWishlist\Frontend;

use KeyideasWishlist\Core\Settings;
use KeyideasWishlist\Data\Share;

defined( 'ABSPATH' ) || exit;

/**
 * Finds the wishlist page and keeps it out of page caches.
 *
 * The page shows the visitor's own list, so a cached copy would show one
 * visitor's products to everyone. A shared list (?kiwl_share=) is the same
 * for every visitor and stays cacheable.
 */
class WishlistPage {

	/**
	 * Add the hooks.
	 *
	 * @return void
	 */
	public static function register() {
		add_action( 'template_redirect', array( self::class, 'prevent_caching' ) );
	}

	/**
	 * ID of the wishlist page.
	 *
	 * @return int Page ID, or 0 when none is set or it is not published.
	 */
	public static function get_id() {
		$page_id = absint( Settings::get( 'wishlist_page_id', 0 ) );

		if ( ! $page_id || 'publish' !== get_post_status( $page_id ) ) {
			return 0;
		}

		/**
		 * Filters the wishlist page ID, e.g. to return a translated page.
		 *
		 * @param int $page_id Page ID.
		 */
		return absint( apply_filters( 'kiwl_wishlist_page_id', $page_id ) );
	}

	/**
	 * URL of the wishlist page.
	 *
	 * @return string URL, or '' when there is no page.
	 */
	public static function get_url() {
		$page_id = self::get_id();

		return $page_id ? (string) get_permalink( $page_id ) : '';
	}

	/**
	 * Whether the current request is the wishlist page.
	 *
	 * @return bool
	 */
	public static function is_current() {
		$page_id = self::get_id();

		return $page_id && is_page( $page_id );
	}

	/**
	 * Tell browsers and caching plugins not to cache the visitor's own list.
	 *
	 * @return void
	 */
	public static function prevent_caching() {
		if ( ! self::is_current() || '' !== Share::get_requested_key() ) {
			return;
		}

		// Read by WP Super Cache, W3 Total Cache, WP Rocket, LiteSpeed Cache and others.
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Shared constant read by caching plugins.
		}

		nocache_headers();
	}
}
