<?php
/**
 * WordPress hooks that keep wishlist data in sync.
 *
 * @package KeyideasWishlist
 */

namespace KeyideasWishlist\Data;

defined( 'ABSPATH' ) || exit;

/**
 * Merges guest lists on login and removes rows for deleted users and products.
 */
class DataHooks {

	/**
	 * Add the hooks.
	 *
	 * @return void
	 */
	public static function register() {
		add_action( 'wp_login', array( self::class, 'on_login' ), 10, 2 );
		// Fallback for logins that skip wp_login, e.g. WooCommerce auto-login after registration.
		add_action( 'init', array( self::class, 'maybe_merge_guest_list' ), 20 );
		add_action( 'init', array( GuestToken::class, 'maybe_send_hint' ), 21 );
		add_action( 'deleted_user', array( self::class, 'on_deleted_user' ) );
		add_action( 'before_delete_post', array( self::class, 'on_delete_post' ), 10, 2 );
	}

	/**
	 * Merge the guest list into the account that just logged in.
	 *
	 * @param string   $user_login Username.
	 * @param \WP_User $user       User.
	 * @return void
	 */
	public static function on_login( $user_login, $user ) {
		self::merge( $user->ID );
	}

	/**
	 * Merge when a logged-in visitor still carries a guest cookie.
	 *
	 * @return void
	 */
	public static function maybe_merge_guest_list() {
		if ( is_user_logged_in() && '' !== GuestToken::get() ) {
			self::merge( get_current_user_id() );
		}
	}

	/**
	 * Remove the lists, email log and offer rows of a deleted user.
	 *
	 * @param int $user_id User ID.
	 * @return void
	 */
	public static function on_deleted_user( $user_id ) {
		Lists::delete_for_user( $user_id );
		self::delete_email_log( $user_id );
	}

	/**
	 * Delete the email log and coupon offer rows of a user.
	 *
	 * @param int $user_id User ID.
	 * @return int Rows deleted.
	 */
	public static function delete_email_log( $user_id ) {
		global $wpdb;

		$user_id = absint( $user_id );
		if ( ! $user_id ) {
			return 0;
		}

		$deleted = 0;

		foreach ( array( \KeyideasWishlist\Core\Installer::email_log_table(), \KeyideasWishlist\Core\Installer::offer_recipients_table() ) as $table ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table, no core API.
			$deleted += (int) $wpdb->delete( $table, array( 'user_id' => $user_id ), array( '%d' ) );
		}

		return $deleted;
	}

	/**
	 * Remove a product from all lists when it is deleted permanently.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post.
	 * @return void
	 */
	public static function on_delete_post( $post_id, $post ) {
		if ( $post && in_array( $post->post_type, array( 'product', 'product_variation' ), true ) ) {
			Items::delete_for_product( $post_id );
		}
	}

	/**
	 * Merge the current guest list into a user and drop the cookie. After a
	 * failure the cookie stays, so the next page view tries again.
	 *
	 * @param int $user_id User ID.
	 * @return void
	 */
	private static function merge( $user_id ) {
		$token = GuestToken::get();

		if ( '' === $token || ! $user_id ) {
			return;
		}

		if ( is_wp_error( Lists::merge_guest_into_user( $token, $user_id ) ) ) {
			return;
		}

		GuestToken::clear();
	}
}
