<?php
/**
 * Public share links.
 *
 * @package KeyideasWishlist
 */

namespace KeyideasWishlist\Data;

use KeyideasWishlist\Core\Settings;
use KeyideasWishlist\Frontend\WishlistPage;

defined( 'ABSPATH' ) || exit;

/**
 * Builds and reads share links: the wishlist page URL plus ?kiwl_share=<share_key>.
 *
 * A shared list is read-only and kept out of search engines.
 */
class Share {

	/**
	 * Query variable holding the share key.
	 */
	const QUERY_VAR = 'kiwl_share';

	/**
	 * Add the hooks.
	 *
	 * @return void
	 */
	public static function register() {
		add_filter( 'query_vars', array( self::class, 'add_query_var' ) );
		add_filter( 'wp_robots', array( self::class, 'add_noindex' ) );
	}

	/**
	 * Let WordPress read ?kiwl_share.
	 *
	 * @param string[] $vars Public query variables.
	 * @return string[]
	 */
	public static function add_query_var( $vars ) {
		$vars[] = self::QUERY_VAR;

		return $vars;
	}

	/**
	 * Keep shared lists out of search results.
	 *
	 * @param array $robots Robots directives.
	 * @return array
	 */
	public static function add_noindex( $robots ) {
		if ( ! self::is_share_request() ) {
			return $robots;
		}

		$key = self::get_requested_key();

		/**
		 * Filters whether a shared list page is kept out of search engines.
		 *
		 * @param bool        $noindex Keep it out. Default true.
		 * @param object|null $list    List row, or null when the key matches none.
		 */
		if ( apply_filters( 'kiwl_share_noindex', true, Lists::get_by_share_key( $key ) ) ) {
			$robots['noindex']  = true;
			$robots['nofollow'] = true;
		}

		return $robots;
	}

	/**
	 * Whether share links are on and a wishlist page is set.
	 *
	 * @return bool
	 */
	public static function is_enabled() {
		return (bool) Settings::get( 'share_enabled' ) && WishlistPage::get_id() > 0;
	}

	/**
	 * Share URL of a list.
	 *
	 * @param int $list_id List ID.
	 * @return string URL, or '' when sharing is off or the list is missing.
	 */
	public static function get_url( $list_id ) {
		if ( ! self::is_enabled() ) {
			return '';
		}

		$list = Lists::get( $list_id );

		if ( ! $list || '' === $list->share_key ) {
			return '';
		}

		$url = add_query_arg( self::QUERY_VAR, $list->share_key, WishlistPage::get_url() );

		/**
		 * Filters the share URL of a list. Return '' to hide sharing for it.
		 *
		 * @param string $url  Share URL.
		 * @param object $list List row.
		 */
		return (string) apply_filters( 'kiwl_share_url', $url, $list );
	}

	/**
	 * Whether the current request is a share link, valid or not. Such a request
	 * never shows the visitor's own list.
	 *
	 * @return bool
	 */
	public static function is_share_request() {
		if ( isset( $_GET[ self::QUERY_VAR ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only link.
			return true;
		}

		return ! in_array( get_query_var( self::QUERY_VAR ), array( '', null ), true );
	}

	/**
	 * Share key from the current request.
	 *
	 * @return string 32 lowercase hex characters, or ''.
	 */
	public static function get_requested_key() {
		$key = get_query_var( self::QUERY_VAR );

		if ( '' === $key && isset( $_GET[ self::QUERY_VAR ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only link.
			$key = sanitize_key( wp_unslash( $_GET[ self::QUERY_VAR ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only link.
		}

		$key = is_string( $key ) ? sanitize_key( $key ) : '';

		return 1 === preg_match( '/^[a-f0-9]{32}$/', $key ) ? $key : '';
	}

	/**
	 * List opened through a share link in the current request.
	 *
	 * @return object|null List row, or null when there is none or sharing is off.
	 */
	public static function get_requested_list() {
		return self::get_list_by_key( self::get_requested_key() );
	}

	/**
	 * List a share key opens, with the same checks as a share link.
	 *
	 * @param string $key Share key.
	 * @return object|null List row, or null when there is none or sharing is off.
	 */
	public static function get_list_by_key( $key ) {
		$key = is_string( $key ) ? strtolower( $key ) : '';

		if ( 1 !== preg_match( '/^[a-f0-9]{32}$/', $key ) || ! self::is_enabled() ) {
			return null;
		}

		$list = Lists::get_by_share_key( $key );

		/**
		 * Filters the list a share link opens. Return null to refuse it.
		 *
		 * @param object|null $list List row, or null when the key matches none.
		 */
		return $list ? apply_filters( 'kiwl_shared_list', $list ) : null;
	}
}
