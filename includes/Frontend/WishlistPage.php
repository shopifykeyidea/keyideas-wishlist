<?php
/**
 * The wishlist page.
 *
 * @package KeyideasWishlist
 */

namespace KeyideasWishlist\Frontend;

use KeyideasWishlist\Core\Settings;
use KeyideasWishlist\Data\GuestToken;
use KeyideasWishlist\Data\Share;

defined( 'ABSPATH' ) || exit;

/**
 * Finds the wishlist page and keeps every page with a wishlist out of caches.
 *
 * A wishlist shows the visitor's own products, so a cached copy would show
 * one visitor's list to everyone. The shortcode and block work on any page,
 * so pages known to hold a wishlist are marked early, and WishlistTable marks
 * all others while it renders.
 */
class WishlistPage {

	/**
	 * Whether the no-store headers were sent in this request.
	 *
	 * @var bool
	 */
	private static $no_store = false;

	/**
	 * Add the hooks.
	 *
	 * @return void
	 */
	public static function register() {
		add_action( 'template_redirect', array( self::class, 'prevent_caching' ) );
		add_filter( 'template_include', array( self::class, 'hold_output' ), PHP_INT_MAX );
	}

	/**
	 * Whether a page can be the wishlist page: a published page. The installer,
	 * the page picker, the settings API and the storefront all use this rule.
	 *
	 * @param int $page_id Page ID.
	 * @return bool
	 */
	public static function is_usable( $page_id ) {
		$page_id = absint( $page_id );

		return $page_id && 'page' === get_post_type( $page_id ) && 'publish' === get_post_status( $page_id );
	}

	/**
	 * ID of the wishlist page.
	 *
	 * @return int Page ID, or 0 when none is set or it is not published.
	 */
	public static function get_id() {
		$page_id = absint( Settings::get( 'wishlist_page_id', 0 ) );

		if ( ! self::is_usable( $page_id ) ) {
			return 0;
		}

		/**
		 * Filters the wishlist page ID, e.g. to return a translated page.
		 *
		 * @param int $page_id Page ID.
		 */
		$filtered = absint( apply_filters( 'kiwl_wishlist_page_id', $page_id ) );

		// A filter may return 0 to hide the page, but not one visitors cannot open.
		return ! $filtered || self::is_usable( $filtered ) ? $filtered : $page_id;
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
	 * Keep pages known to show a wishlist, and share links, out of caches.
	 *
	 * @return void
	 */
	public static function prevent_caching() {
		if ( self::is_current() || Share::is_share_request() || self::content_has_wishlist() ) {
			self::disable_caching();
		}
	}

	/**
	 * Hold back the page for a guest with a list until it is complete, so a
	 * wishlist found late (widget, template, page builder) can still send the
	 * headers. WordPress core sends them for every logged-in visitor.
	 *
	 * @param string $template Template file.
	 * @return string Unchanged template file.
	 */
	public static function hold_output( $template ) {
		if ( ! self::$no_store && ! is_user_logged_in() && '' !== GuestToken::get() ) {
			// wp_ob_end_flush_all() ends this buffer on shutdown.
			ob_start();
		}

		return $template;
	}

	/**
	 * Tell browsers, proxies and caching plugins not to store this response.
	 *
	 * @return bool Whether the response is safe for a visitor's own list. False when the headers went out before.
	 */
	public static function disable_caching() {
		// Read by WP Super Cache, W3 Total Cache, WP Rocket, LiteSpeed Cache and others.
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Shared constant read by caching plugins.
		}

		if ( ! self::$no_store && ! headers_sent() ) {
			nocache_headers();
			// Core leaves out no-store and private for visitors who are not logged in on older versions.
			header( 'Cache-Control: no-cache, must-revalidate, max-age=0, no-store, private' );

			self::$no_store = true;
		}

		return self::$no_store || is_user_logged_in();
	}

	/**
	 * Whether the content of the current post or page holds the wishlist shortcode or block.
	 *
	 * @return bool
	 */
	private static function content_has_wishlist() {
		$post = is_singular() ? get_queried_object() : null;

		return $post instanceof \WP_Post
			&& ( has_shortcode( $post->post_content, 'kiwl_wishlist' ) || has_block( 'kiwl/wishlist', $post->post_content ) );
	}
}
