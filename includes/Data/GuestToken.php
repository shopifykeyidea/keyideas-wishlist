<?php
/**
 * Guest wishlist cookie.
 *
 * @package KeyideasWishlist
 */

namespace KeyideasWishlist\Data;

defined( 'ABSPATH' ) || exit;

/**
 * Reads and writes the random token that ties a guest to their list.
 *
 * The cookie is set only when a guest saves the first product, so pages
 * stay cacheable for visitors who never use the wishlist.
 */
class GuestToken {

	/**
	 * Cookie name.
	 */
	const COOKIE = 'kiwl_guest';

	/**
	 * Cookie that tells the storefront script a guest list exists. Holds only "1".
	 *
	 * The token cookie is httponly, so scripts cannot see it. Without this hint
	 * the script would ask the server on every page view of every visitor.
	 */
	const HINT_COOKIE = 'kiwl_has_list';

	/**
	 * Current guest token, or '' when the visitor has none or it is malformed.
	 *
	 * @return string 32 lowercase hex characters, or ''.
	 */
	public static function get() {
		if ( empty( $_COOKIE[ self::COOKIE ] ) ) {
			return '';
		}

		$token = sanitize_key( wp_unslash( $_COOKIE[ self::COOKIE ] ) );

		return self::is_valid( $token ) ? $token : '';
	}

	/**
	 * Current guest token, creating and sending a new cookie when none exists.
	 *
	 * @return string Token, or '' when headers are already sent and no token exists.
	 */
	public static function get_or_create() {
		$token = self::get();

		if ( '' !== $token ) {
			return $token;
		}

		$token = bin2hex( random_bytes( 16 ) );

		$expires = self::expiry();

		if ( ! self::send_cookie( $token, $expires ) ) {
			return '';
		}

		self::send_cookie( '1', $expires, self::HINT_COOKIE, false );

		$_COOKIE[ self::COOKIE ] = $token;

		return $token;
	}

	/**
	 * Send the hint cookie to a guest who has a token but no hint, e.g. a
	 * cookie from before the hint existed.
	 *
	 * @return void
	 */
	public static function maybe_send_hint() {
		if ( is_user_logged_in() || '' === self::get() || isset( $_COOKIE[ self::HINT_COOKIE ] ) ) {
			return;
		}

		if ( self::send_cookie( '1', self::expiry(), self::HINT_COOKIE, false ) ) {
			$_COOKIE[ self::HINT_COOKIE ] = '1';
		}
	}

	/**
	 * Remove the cookie, e.g. after the guest list was merged on login.
	 *
	 * @return void
	 */
	public static function clear() {
		self::send_cookie( '', time() - YEAR_IN_SECONDS );
		self::send_cookie( '', time() - YEAR_IN_SECONDS, self::HINT_COOKIE, false );
		unset( $_COOKIE[ self::COOKIE ], $_COOKIE[ self::HINT_COOKIE ] );
	}

	/**
	 * Whether a string looks like a token this class created.
	 *
	 * @param string $token Token.
	 * @return bool
	 */
	public static function is_valid( $token ) {
		return is_string( $token ) && 1 === preg_match( '/^[a-f0-9]{32}$/', $token );
	}

	/**
	 * Cookie lifetime in seconds.
	 *
	 * @return int
	 */
	public static function lifetime() {
		/**
		 * Filters how long a guest wishlist cookie lives.
		 *
		 * @param int $seconds Lifetime in seconds. Default 30 days.
		 */
		return (int) apply_filters( 'kiwl_guest_cookie_lifetime', 30 * DAY_IN_SECONDS );
	}

	/**
	 * Expiration timestamp, or zero for a session cookie.
	 *
	 * @return int
	 */
	private static function expiry() {
		$lifetime = self::lifetime();

		return $lifetime > 0 ? time() + $lifetime : 0;
	}

	/**
	 * Send the cookie header.
	 *
	 * @param string $value    Cookie value.
	 * @param int    $expires  Expiry timestamp.
	 * @param string $name     Cookie name. Default the token cookie.
	 * @param bool   $httponly Hide the cookie from scripts.
	 * @return bool False when headers are already sent.
	 */
	private static function send_cookie( $value, $expires, $name = self::COOKIE, $httponly = true ) {
		if ( headers_sent() ) {
			return false;
		}

		return setcookie(
			$name,
			$value,
			array(
				'expires'  => $expires,
				'path'     => COOKIEPATH ? COOKIEPATH : '/',
				'domain'   => COOKIE_DOMAIN ? COOKIE_DOMAIN : '',
				'secure'   => is_ssl(),
				'httponly' => $httponly,
				'samesite' => 'Lax',
			)
		);
	}
}
