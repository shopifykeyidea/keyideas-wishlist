<?php
/**
 * Database tables, default settings and the wishlist page.
 *
 * @package KeyideasWishlist
 */

namespace KeyideasWishlist\Core;

use KeyideasWishlist\Data\Lists;
use KeyideasWishlist\Frontend\WishlistPage;

defined( 'ABSPATH' ) || exit;

/**
 * Creates and upgrades everything the plugin stores.
 */
class Installer {

	/**
	 * Schema version. Bump it whenever get_schema() changes; maybe_upgrade() then reruns dbDelta.
	 */
	const DB_VERSION = '1.7.0';

	/**
	 * Option holding the installed schema version.
	 */
	const DB_VERSION_OPTION = 'kiwl_db_version';

	/**
	 * Option holding the installed plugin version.
	 */
	const VERSION_OPTION = 'kiwl_version';

	/**
	 * Transient set after a failed database upgrade, so it is not tried on every request.
	 */
	const RETRY_TRANSIENT = 'kiwl_upgrade_retry';

	/**
	 * Post meta that marks a page this plugin created. Uninstall trashes only such a page.
	 */
	const CREATED_PAGE_META = '_kiwl_created_page';

	/**
	 * Run the install when the stored schema or plugin version is out of date.
	 *
	 * Covers plugin updates (activation hooks do not run on update) and sites
	 * in a multisite network that were never activated one by one.
	 *
	 * @return void
	 */
	public static function maybe_upgrade() {
		if ( self::DB_VERSION === get_option( self::DB_VERSION_OPTION ) && KIWL_VERSION === get_option( self::VERSION_OPTION ) ) {
			return;
		}

		if ( get_transient( self::RETRY_TRANSIENT ) ) {
			return;
		}

		// An update leaves the page alone: an admin may have removed it on purpose.
		self::install( false === get_option( self::VERSION_OPTION ) );
	}

	/**
	 * Create or update tables, settings and the wishlist page. Safe to run many times.
	 *
	 * @param bool $create_page Create the wishlist page when it is missing.
	 * @return void
	 */
	public static function install( $create_page = true ) {
		$upgraded = self::create_tables() && Lists::repair_defaults();

		self::add_default_settings();

		if ( $create_page ) {
			self::maybe_create_wishlist_page();
		}

		if ( $upgraded ) {
			update_option( self::DB_VERSION_OPTION, self::DB_VERSION, true );
			delete_transient( self::RETRY_TRANSIENT );
		} else {
			// Keep the old version, so maybe_upgrade() runs again later.
			set_transient( self::RETRY_TRANSIENT, 1, 5 * MINUTE_IN_SECONDS );
		}

		update_option( self::VERSION_OPTION, KIWL_VERSION, true );

		/**
		 * Fires after the plugin tables, settings and page are in place.
		 */
		do_action( 'kiwl_installed' );
	}

	/**
	 * Lists table name.
	 *
	 * @return string
	 */
	public static function lists_table() {
		global $wpdb;

		return $wpdb->prefix . 'kiwl_lists';
	}

	/**
	 * Items table name.
	 *
	 * @return string
	 */
	public static function items_table() {
		global $wpdb;

		return $wpdb->prefix . 'kiwl_items';
	}

	/**
	 * Email log table name. Pro writes it; Lite keeps it so switching editions never alters a table.
	 *
	 * @return string
	 */
	public static function email_log_table() {
		global $wpdb;

		return $wpdb->prefix . 'kiwl_email_log';
	}

	/**
	 * Coupon offers table: one row per offer an admin sent (Pro). Lite keeps it.
	 *
	 * @return string
	 */
	public static function offers_table() {
		global $wpdb;

		return $wpdb->prefix . 'kiwl_offers';
	}

	/**
	 * Offer recipients table: one row per customer of an offer, with the coupon and its use (Pro). Lite keeps it.
	 *
	 * @return string
	 */
	public static function offer_recipients_table() {
		global $wpdb;

		return $wpdb->prefix . 'kiwl_offer_recipients';
	}

	/**
	 * CREATE TABLE statements in the format dbDelta() needs:
	 * one column per line, two spaces after PRIMARY KEY, KEY not INDEX.
	 *
	 * @return string
	 */
	public static function get_schema() {
		global $wpdb;

		$collate = $wpdb->get_charset_collate();
		$lists   = self::lists_table();
		$items   = self::items_table();
		$log     = self::email_log_table();
		$offers  = self::offers_table();
		$sent_to = self::offer_recipients_table();

		// user_id 0 means a guest list, found by guest_token.
		// default_key is unique and set only on default lists (u:<user ID> or g:<guest token>), so an
		// owner never gets two of them; all other lists hold NULL.
		// name, is_default, visibility and updated_at serve multiple lists (Pro).
		// list_type marks special lists (Pro): wishlist (normal), saved (save for later) or gift (gift list).
		// event_type, event_date, message, cover_id and surprise hold a gift list's details (Pro).
		// They live in this schema so switching between Lite and Pro never alters a table.
		// price_at_add leaves room for price-drop alerts later; note holds the shopper's item note (Pro).
		// quantity (wanted) and purchased (bought as gifts) serve gift lists (Pro).
		// The email log holds one row per wishlist email event (Pro): queued, sent, digest or skipped.
		// Coupon offers (Pro): one offers row per offer, one recipients row per customer with the
		// coupon and the order that used it, so reports survive when old coupons are deleted.
		return "CREATE TABLE {$lists} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  guest_token varchar(64) NOT NULL DEFAULT '',
  share_key varchar(32) NOT NULL DEFAULT '',
  name varchar(190) NOT NULL DEFAULT '',
  is_default tinyint(1) NOT NULL DEFAULT 0,
  default_key varchar(80) NULL,
  visibility varchar(20) NOT NULL DEFAULT 'private',
  list_type varchar(20) NOT NULL DEFAULT 'wishlist',
  event_type varchar(30) NOT NULL DEFAULT '',
  event_date date NULL,
  message text NULL,
  cover_id bigint(20) unsigned NOT NULL DEFAULT 0,
  surprise tinyint(1) NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  updated_at datetime NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY default_key (default_key),
  KEY user_id (user_id),
  KEY guest_token (guest_token),
  KEY share_key (share_key)
) {$collate};
CREATE TABLE {$items} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  list_id bigint(20) unsigned NOT NULL,
  product_id bigint(20) unsigned NOT NULL,
  variation_id bigint(20) unsigned NOT NULL DEFAULT 0,
  variation_json text NULL,
  price_at_add decimal(19,4) NULL,
  note text NULL,
  quantity int(10) unsigned NOT NULL DEFAULT 1,
  purchased int(10) unsigned NOT NULL DEFAULT 0,
  added_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY list_product (list_id,product_id,variation_id),
  KEY product_id (product_id)
) {$collate};
CREATE TABLE {$log} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL,
  type varchar(20) NOT NULL,
  product_id bigint(20) unsigned NOT NULL DEFAULT 0,
  variation_id bigint(20) unsigned NOT NULL DEFAULT 0,
  price decimal(19,4) NULL,
  status varchar(20) NOT NULL DEFAULT 'queued',
  created_at datetime NOT NULL,
  sent_at datetime NULL,
  PRIMARY KEY  (id),
  KEY user_type (user_id,type,product_id,variation_id),
  KEY status (status),
  KEY sent_at (sent_at)
) {$collate};
CREATE TABLE {$offers} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  product_id bigint(20) unsigned NOT NULL,
  discount_type varchar(20) NOT NULL DEFAULT 'percent',
  amount decimal(19,4) NOT NULL DEFAULT 0,
  valid_days smallint(5) unsigned NOT NULL DEFAULT 7,
  free_shipping tinyint(1) NOT NULL DEFAULT 0,
  subject varchar(255) NOT NULL DEFAULT '',
  heading varchar(255) NOT NULL DEFAULT '',
  message text NULL,
  button varchar(100) NOT NULL DEFAULT '',
  status varchar(20) NOT NULL DEFAULT 'sending',
  recipients int(10) unsigned NOT NULL DEFAULT 0,
  created_by bigint(20) unsigned NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  finished_at datetime NULL,
  PRIMARY KEY  (id),
  KEY product_id (product_id),
  KEY created_at (created_at)
) {$collate};
CREATE TABLE {$sent_to} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  offer_id bigint(20) unsigned NOT NULL,
  user_id bigint(20) unsigned NOT NULL,
  product_id bigint(20) unsigned NOT NULL,
  variation_id bigint(20) unsigned NOT NULL DEFAULT 0,
  coupon_id bigint(20) unsigned NOT NULL DEFAULT 0,
  coupon_code varchar(64) NOT NULL DEFAULT '',
  status varchar(20) NOT NULL DEFAULT 'queued',
  sent_at datetime NULL,
  order_id bigint(20) unsigned NOT NULL DEFAULT 0,
  order_total decimal(19,4) NULL,
  discount decimal(19,4) NULL,
  used_at datetime NULL,
  PRIMARY KEY  (id),
  KEY offer_status (offer_id,status),
  KEY user_product (user_id,product_id),
  KEY sent_at (sent_at)
) {$collate};";
	}

	/**
	 * Create or update the tables.
	 *
	 * @return bool Whether the unique key on default lists is in place.
	 */
	public static function create_tables() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		dbDelta( self::get_schema() );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Runs only on install/upgrade.
		return (bool) $wpdb->get_results( $wpdb->prepare( 'SHOW INDEX FROM %i WHERE Key_name = %s AND Non_unique = 0', self::lists_table(), 'default_key' ) );
	}

	/**
	 * Save the default settings, or add keys that are new since the last version.
	 * Values the admin already saved stay as they are.
	 *
	 * @return void
	 */
	public static function add_default_settings() {
		$saved = get_option( Settings::OPTION );

		if ( false === $saved ) {
			add_option( Settings::OPTION, Settings::get_defaults(), '', true );
			return;
		}

		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		$merged = array_merge( Settings::get_defaults(), $saved );

		if ( $merged !== $saved ) {
			update_option( Settings::OPTION, $merged, true );
		}
	}

	/**
	 * Create the wishlist page unless the saved page is still published.
	 *
	 * @return int Page ID, or 0 on failure.
	 */
	public static function maybe_create_wishlist_page() {
		$page_id = absint( Settings::get( 'wishlist_page_id', 0 ) );

		if ( WishlistPage::is_usable( $page_id ) ) {
			return $page_id;
		}

		// Reuse a page that already holds the shortcode, e.g. after the setting was reset.
		$page_id = self::find_wishlist_page();
		if ( $page_id ) {
			Settings::update( array( 'wishlist_page_id' => $page_id ) );
			return $page_id;
		}

		$page_id = wp_insert_post(
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'post_title'     => _x( 'Wishlist', 'Page title', 'keyideas-wishlist' ),
				'post_name'      => _x( 'wishlist', 'Page slug', 'keyideas-wishlist' ),
				'post_content'   => "<!-- wp:shortcode -->\n[kiwl_wishlist]\n<!-- /wp:shortcode -->",
				'comment_status' => 'closed',
				'meta_input'     => array( self::CREATED_PAGE_META => 1 ),
			),
			true
		);

		if ( is_wp_error( $page_id ) ) {
			return 0;
		}

		Settings::update( array( 'wishlist_page_id' => (int) $page_id ) );

		return (int) $page_id;
	}

	/**
	 * Oldest published page whose content holds [kiwl_wishlist].
	 *
	 * @return int Page ID, or 0 when none exists.
	 */
	public static function find_wishlist_page() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Runs only on install/upgrade.
		$page_id = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT ID FROM %i WHERE post_type = 'page' AND post_status = 'publish' AND post_content LIKE %s ORDER BY ID ASC LIMIT 1",
				$wpdb->posts,
				'%' . $wpdb->esc_like( '[kiwl_wishlist]' ) . '%'
			)
		);

		return absint( $page_id );
	}
}
