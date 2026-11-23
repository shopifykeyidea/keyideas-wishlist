<?php
/**
 * Wishlist lists.
 *
 * @package KeyideasWishlist
 */

namespace KeyideasWishlist\Data;

use KeyideasWishlist\Core\Installer;
use KeyideasWishlist\Core\Settings;

defined( 'ABSPATH' ) || exit;

// Custom tables: no core API or object cache exists for them. Every query with input uses prepare().
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

/**
 * Reads and writes rows in {prefix}kiwl_lists.
 *
 * A list belongs to a user (user_id > 0) or to a guest (user_id 0 + guest_token).
 * The free plugin uses one default list per owner; name and is_default leave
 * room for multiple lists later. Dates are stored in UTC.
 */
class Lists {

	/**
	 * One list.
	 *
	 * @param int $list_id List ID.
	 * @return object|null Row, or null when not found.
	 */
	public static function get( $list_id ) {
		global $wpdb;

		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', Installer::lists_table(), $list_id ) );
	}

	/**
	 * List by its public share key.
	 *
	 * @param string $share_key Share key from a share URL.
	 * @return object|null Row, or null when not found or the key is malformed.
	 */
	public static function get_by_share_key( $share_key ) {
		global $wpdb;

		if ( ! is_string( $share_key ) || 1 !== preg_match( '/^[a-f0-9]{32}$/', $share_key ) ) {
			return null;
		}

		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE share_key = %s LIMIT 1', Installer::lists_table(), $share_key ) );
	}

	/**
	 * Default list of a user.
	 *
	 * @param int $user_id User ID.
	 * @return object|null
	 */
	public static function get_default_for_user( $user_id ) {
		global $wpdb;

		$user_id = absint( $user_id );
		if ( ! $user_id ) {
			return null;
		}

		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE user_id = %d AND is_default = 1 ORDER BY id ASC LIMIT 1', Installer::lists_table(), $user_id ) );
	}

	/**
	 * Default list of a guest.
	 *
	 * @param string $guest_token Guest token.
	 * @return object|null
	 */
	public static function get_default_for_guest( $guest_token ) {
		global $wpdb;

		if ( ! is_string( $guest_token ) || '' === $guest_token ) {
			return null;
		}

		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE user_id = 0 AND guest_token = %s AND is_default = 1 ORDER BY id ASC LIMIT 1', Installer::lists_table(), $guest_token ) );
	}

	/**
	 * Create a default list for a user or a guest.
	 *
	 * @param int    $user_id     User ID, or 0 for a guest.
	 * @param string $guest_token Guest token when $user_id is 0.
	 * @return int New list ID, or 0 on failure.
	 */
	public static function create( $user_id, $guest_token = '' ) {
		global $wpdb;

		$user_id = absint( $user_id );
		if ( ! $user_id && '' === $guest_token ) {
			return 0;
		}

		$inserted = $wpdb->insert(
			Installer::lists_table(),
			array(
				'user_id'     => $user_id,
				'guest_token' => $user_id ? '' : $guest_token,
				'share_key'   => self::generate_share_key(),
				'name'        => '',
				'is_default'  => 1,
				'created_at'  => gmdate( 'Y-m-d H:i:s' ),
			),
			array( '%d', '%s', '%s', '%s', '%d', '%s' )
		);

		if ( ! $inserted ) {
			return 0;
		}

		$list_id = (int) $wpdb->insert_id;

		/**
		 * Fires after a wishlist is created.
		 *
		 * @param int $list_id List ID.
		 * @param int $user_id User ID, 0 for a guest.
		 */
		do_action( 'kiwl_list_created', $list_id, $user_id );

		return $list_id;
	}

	/**
	 * Delete a list and its items.
	 *
	 * @param int $list_id List ID.
	 * @return void
	 */
	public static function delete( $list_id ) {
		global $wpdb;

		$list_id = absint( $list_id );

		$wpdb->delete( Installer::items_table(), array( 'list_id' => $list_id ), array( '%d' ) );
		$wpdb->delete( Installer::lists_table(), array( 'id' => $list_id ), array( '%d' ) );

		/**
		 * Fires after a wishlist and its items are deleted.
		 *
		 * @param int $list_id List ID.
		 */
		do_action( 'kiwl_list_deleted', $list_id );
	}

	/**
	 * Delete every list of a user. Hooked to deleted_user.
	 *
	 * @param int $user_id User ID.
	 * @return void
	 */
	public static function delete_for_user( $user_id ) {
		global $wpdb;

		$user_id = absint( $user_id );
		if ( ! $user_id ) {
			return;
		}

		$list_ids = $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM %i WHERE user_id = %d', Installer::lists_table(), $user_id ) );

		foreach ( $list_ids as $list_id ) {
			self::delete( (int) $list_id );
		}
	}

	/**
	 * List of the current visitor: the logged-in user, or the guest cookie when guests are allowed.
	 *
	 * @param bool $create Create the list (and the guest cookie) when missing.
	 * @return int List ID, or 0 when the visitor has none and $create is false or not allowed.
	 */
	public static function get_current_list_id( $create = false ) {
		$user_id = get_current_user_id();

		if ( $user_id ) {
			$list = self::get_default_for_user( $user_id );
			if ( $list ) {
				return (int) $list->id;
			}

			return $create ? self::create( $user_id ) : 0;
		}

		if ( ! Settings::get( 'guest_enabled' ) ) {
			return 0;
		}

		$token = $create ? GuestToken::get_or_create() : GuestToken::get();
		if ( '' === $token ) {
			return 0;
		}

		$list = self::get_default_for_guest( $token );
		if ( $list ) {
			return (int) $list->id;
		}

		return $create ? self::create( 0, $token ) : 0;
	}

	/**
	 * Whether a list belongs to the current visitor: the logged-in user, or
	 * the guest cookie when guests are allowed.
	 *
	 * @param object|null $list_row List row.
	 * @return bool
	 */
	public static function is_owned_by_current_visitor( $list_row ) {
		if ( ! $list_row ) {
			return false;
		}

		$user_id = get_current_user_id();

		if ( $user_id ) {
			return (int) $list_row->user_id === $user_id;
		}

		if ( ! Settings::get( 'guest_enabled' ) ) {
			return false;
		}

		$token = GuestToken::get();

		return '' !== $token && 0 === (int) $list_row->user_id && hash_equals( (string) $list_row->guest_token, $token );
	}

	/**
	 * Move a guest list into a user's default list, then delete the guest list.
	 *
	 * When the user has no list yet, the guest list is handed over as is.
	 * Products already in the user's list are skipped.
	 *
	 * @param string $guest_token Guest token.
	 * @param int    $user_id     User ID.
	 * @return int User list ID the items ended up in, or 0 when there was nothing to merge.
	 */
	public static function merge_guest_into_user( $guest_token, $user_id ) {
		global $wpdb;

		$user_id = absint( $user_id );
		$guest   = self::get_default_for_guest( $guest_token );

		if ( ! $user_id || ! $guest ) {
			return 0;
		}

		$user_list = self::get_default_for_user( $user_id );

		if ( ! $user_list ) {
			$wpdb->update(
				Installer::lists_table(),
				array(
					'user_id'     => $user_id,
					'guest_token' => '',
				),
				array( 'id' => (int) $guest->id ),
				array( '%d', '%s' ),
				array( '%d' )
			);
			$target_id = (int) $guest->id;
		} else {
			$target_id = (int) $user_list->id;

			// INSERT IGNORE skips rows that hit the list_product unique key.
			$wpdb->query(
				$wpdb->prepare(
					'INSERT IGNORE INTO %i (list_id, product_id, variation_id, variation_json, price_at_add, note, quantity, added_at)
					SELECT %d, product_id, variation_id, variation_json, price_at_add, note, quantity, added_at FROM %i WHERE list_id = %d',
					Installer::items_table(),
					$target_id,
					Installer::items_table(),
					(int) $guest->id
				)
			);

			self::delete( (int) $guest->id );
		}

		/**
		 * Fires after a guest wishlist is merged into a user's wishlist on login.
		 *
		 * @param int $target_id     User list ID.
		 * @param int $user_id       User ID.
		 * @param int $guest_list_id Former guest list ID.
		 */
		do_action( 'kiwl_guest_list_merged', $target_id, $user_id, (int) $guest->id );

		return $target_id;
	}

	/**
	 * Lists for the admin table, with their product count and owner.
	 *
	 * @param array $args {
	 *     Optional.
	 *
	 *     @type int    $page     Page, starting at 1. Default 1.
	 *     @type int    $per_page Rows per page, 1-100. Default 20.
	 *     @type string $search   List ID, or part of a username, email or display name.
	 *     @type string $owner    all, users or guests. Default all.
	 *     @type string $orderby  id, items or created_at. Default created_at.
	 *     @type string $order    asc or desc. Default desc.
	 * }
	 * @return array{rows: object[], total: int}
	 */
	public static function query( $args = array() ) {
		global $wpdb;

		$args = wp_parse_args(
			$args,
			array(
				'page'     => 1,
				'per_page' => 20,
				'search'   => '',
				'owner'    => 'all',
				'orderby'  => 'created_at',
				'order'    => 'desc',
			)
		);

		$per_page = min( 100, max( 1, absint( $args['per_page'] ) ) );
		$offset   = ( max( 1, absint( $args['page'] ) ) - 1 ) * $per_page;
		$lists    = Installer::lists_table();
		$items    = Installer::items_table();
		$owner    = in_array( $args['owner'], array( 'users', 'guests' ), true ) ? $args['owner'] : 'all';
		$search   = ltrim( trim( (string) $args['search'] ), '#' );
		$like     = '%' . $wpdb->esc_like( $search ) . '%';
		$by_id    = ctype_digit( $search ) ? (int) $search : 0;
		$orderby  = in_array( $args['orderby'], array( 'id', 'items', 'created_at' ), true ) ? $args['orderby'] : 'created_at';
		$sort     = $orderby . '_' . ( 'asc' === strtolower( (string) $args['order'] ) ? 'asc' : 'desc' );

		// One fixed query: filters switch on and off through placeholders, so no SQL is built from strings.

		$total = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM %i AS l LEFT JOIN %i AS u ON u.ID = l.user_id
				WHERE ( %s = 'all' OR ( %s = 'users' AND l.user_id > 0 ) OR ( %s = 'guests' AND l.user_id = 0 ) )
				AND ( %s = '' OR l.id = %d OR u.user_login LIKE %s OR u.user_email LIKE %s OR u.display_name LIKE %s )",
				$lists,
				$wpdb->users,
				$owner,
				$owner,
				$owner,
				$search,
				$by_id,
				$like,
				$like,
				$like
			)
		);

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT l.id, l.user_id, l.name, l.is_default, l.share_key, l.created_at,
					u.user_login, u.user_email, u.display_name,
					( SELECT COUNT(*) FROM %i AS i WHERE i.list_id = l.id ) AS item_count,
					( SELECT MAX(i2.added_at) FROM %i AS i2 WHERE i2.list_id = l.id ) AS last_added
				FROM %i AS l LEFT JOIN %i AS u ON u.ID = l.user_id
				WHERE ( %s = 'all' OR ( %s = 'users' AND l.user_id > 0 ) OR ( %s = 'guests' AND l.user_id = 0 ) )
				AND ( %s = '' OR l.id = %d OR u.user_login LIKE %s OR u.user_email LIKE %s OR u.display_name LIKE %s )
				ORDER BY
					CASE WHEN %s = 'id_asc' THEN l.id END ASC,
					CASE WHEN %s = 'id_desc' THEN l.id END DESC,
					CASE WHEN %s = 'items_asc' THEN ( SELECT COUNT(*) FROM %i AS i3 WHERE i3.list_id = l.id ) END ASC,
					CASE WHEN %s = 'items_desc' THEN ( SELECT COUNT(*) FROM %i AS i4 WHERE i4.list_id = l.id ) END DESC,
					CASE WHEN %s = 'created_at_asc' THEN l.created_at END ASC,
					CASE WHEN %s = 'created_at_desc' THEN l.created_at END DESC,
					l.id DESC
				LIMIT %d OFFSET %d",
				$items,
				$items,
				$lists,
				$wpdb->users,
				$owner,
				$owner,
				$owner,
				$search,
				$by_id,
				$like,
				$like,
				$like,
				$sort,
				$sort,
				$sort,
				$items,
				$sort,
				$items,
				$sort,
				$sort,
				$per_page,
				$offset
			)
		);

		return array(
			'rows'  => $rows ? $rows : array(),
			'total' => $total,
		);
	}

	/**
	 * Random key for the public share URL.
	 *
	 * @return string 32 lowercase hex characters.
	 */
	public static function generate_share_key() {
		return bin2hex( random_bytes( 16 ) );
	}
}
