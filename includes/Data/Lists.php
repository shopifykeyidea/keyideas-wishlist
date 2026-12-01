<?php
/**
 * Wishlist lists.
 *
 * @package KeyideasWishlist
 */

namespace KeyideasWishlist\Data;

use KeyideasWishlist\Core\Installer;
use KeyideasWishlist\Core\Settings;
use WP_Error;

defined( 'ABSPATH' ) || exit;

// Custom tables: no core API or object cache exists for them. Every query with input uses prepare().
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

/**
 * Reads and writes rows in {prefix}kiwl_lists.
 *
 * A list belongs to a user (user_id > 0) or to a guest (user_id 0 + guest_token).
 * The free plugin uses one default list per owner, enforced by the unique
 * default_key; name and is_default leave room for multiple lists later.
 * Dates are stored in UTC.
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
	 * Create a default list for a user or a guest. When a parallel request
	 * created it first, the existing list is returned.
	 *
	 * @param int    $user_id     User ID, or 0 for a guest.
	 * @param string $guest_token Guest token when $user_id is 0.
	 * @return int List ID, or 0 on failure.
	 */
	public static function create( $user_id, $guest_token = '' ) {
		global $wpdb;

		$user_id = absint( $user_id );
		if ( ! $user_id && '' === $guest_token ) {
			return 0;
		}

		$guest_token = $user_id ? '' : $guest_token;
		$default_key = self::get_default_key( $user_id, $guest_token );
		$inserted    = false;

		for ( $attempt = 0; $attempt < 2 && ! $inserted; $attempt++ ) {
			// The unique default_key lets only one of several parallel requests insert.
			$suppress = $wpdb->suppress_errors( true );
			$inserted = $wpdb->insert(
				Installer::lists_table(),
				array(
					'user_id'     => $user_id,
					'guest_token' => $guest_token,
					'share_key'   => self::generate_share_key(),
					'name'        => '',
					'is_default'  => 1,
					'default_key' => $default_key,
					'created_at'  => gmdate( 'Y-m-d H:i:s' ),
				),
				array( '%d', '%s', '%s', '%s', '%d', '%s', '%s' )
			);
			$wpdb->suppress_errors( $suppress );

			if ( ! $inserted ) {
				$existing = $user_id ? self::get_default_for_user( $user_id ) : self::get_default_for_guest( $guest_token );

				if ( $existing ) {
					return (int) $existing->id;
				}

				self::release_stale_key( $default_key );
			}
		}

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
	 * Products already in the user's list are skipped. Safe to run again
	 * after a failure: nothing is deleted before it is in the user's list.
	 *
	 * @param string $guest_token Guest token.
	 * @param int    $user_id     User ID.
	 * @return int|WP_Error User list ID the items ended up in, 0 when there was nothing to merge, or an error when the merge must be tried again.
	 */
	public static function merge_guest_into_user( $guest_token, $user_id ) {
		global $wpdb;

		$user_id = absint( $user_id );

		if ( ! $user_id ) {
			return 0;
		}

		$error = new WP_Error( 'kiwl_merge_failed', __( 'Something went wrong. Please try again.', 'keyideas-wishlist' ) );
		$guest = self::get_default_for_guest( $guest_token );

		if ( ! $guest ) {
			// A failed query also finds no list; only a clean empty result means there is none.
			return '' !== $guest_token && '' !== $wpdb->last_error ? $error : 0;
		}

		$guest_id  = (int) $guest->id;
		$target_id = 0;

		// Two tries: a parallel request may create the user's list, or move this one, in between.
		for ( $attempt = 0; $attempt < 2 && ! $target_id; $attempt++ ) {
			$user_list = self::get_default_for_user( $user_id );

			if ( ! $user_list && '' !== $wpdb->last_error ) {
				return $error;
			}

			if ( $user_list ) {
				// A parallel request may have handed this very list over already.
				if ( (int) $user_list->id !== $guest_id && ! self::move_list_items( $guest_id, (int) $user_list->id ) ) {
					return $error;
				}

				$target_id = (int) $user_list->id;
				break;
			}

			$suppress = $wpdb->suppress_errors( true );
			$updated  = $wpdb->update(
				Installer::lists_table(),
				array(
					'user_id'     => $user_id,
					'guest_token' => '',
					'default_key' => self::get_default_key( $user_id ),
				),
				array(
					'id'          => $guest_id,
					'user_id'     => 0,
					'guest_token' => $guest_token,
				),
				array( '%d', '%s', '%s' ),
				array( '%d', '%d', '%s' )
			);
			$wpdb->suppress_errors( $suppress );

			if ( $updated ) {
				$target_id = $guest_id;
			} elseif ( false === $updated ) {
				self::release_stale_key( self::get_default_key( $user_id ) );
			}
		}

		if ( ! $target_id ) {
			return $error;
		}

		/**
		 * Fires after a guest wishlist is merged into a user's wishlist on login.
		 *
		 * @param int $target_id     User list ID.
		 * @param int $user_id       User ID.
		 * @param int $guest_list_id Former guest list ID.
		 */
		do_action( 'kiwl_guest_list_merged', $target_id, $user_id, $guest_id );

		return $target_id;
	}

	/**
	 * Give every default list its default_key and merge duplicate default
	 * lists of the same owner. Run on install and upgrade; safe to run again.
	 *
	 * @return bool False when a query failed and it must run again.
	 */
	public static function repair_defaults() {
		global $wpdb;

		$table = Installer::lists_table();

		// A list that is no longer the default must not block a new one.
		$ok = false !== $wpdb->query( $wpdb->prepare( 'UPDATE %i SET default_key = NULL WHERE is_default = 0 AND default_key IS NOT NULL', $table ) );

		// The oldest list of an owner gets the key, as the storefront shows that one.
		// IGNORE leaves its duplicates without a key.
		$ok = false !== $wpdb->query(
			$wpdb->prepare(
				"UPDATE IGNORE %i SET default_key = IF( user_id > 0, CONCAT( 'u:', user_id ), CONCAT( 'g:', guest_token ) )
				WHERE is_default = 1 AND default_key IS NULL AND ( user_id > 0 OR guest_token <> '' ) ORDER BY id ASC",
				$table
			)
		) && $ok;

		$last_id = 0;

		do {
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT d.id, k.id AS keep_id FROM %i AS d
					INNER JOIN %i AS k ON k.default_key = IF( d.user_id > 0, CONCAT( 'u:', d.user_id ), CONCAT( 'g:', d.guest_token ) )
					WHERE d.is_default = 1 AND d.default_key IS NULL AND d.list_type = 'wishlist' AND d.id > %d AND k.id <> d.id
					ORDER BY d.id ASC LIMIT 200",
					$table,
					$table,
					$last_id
				)
			);

			if ( '' !== $wpdb->last_error ) {
				return false;
			}

			foreach ( $rows as $row ) {
				$last_id = (int) $row->id;
				$ok      = self::move_list_items( $last_id, (int) $row->keep_id ) && $ok;
			}
		} while ( 200 === count( $rows ) );

		return $ok;
	}

	/**
	 * Move the items of one list into another, then delete the emptied list.
	 *
	 * Products the target already holds stay as they are there. Each step can
	 * run again, and the source list is deleted only once it holds nothing.
	 *
	 * @param int $from_id List to empty and delete.
	 * @param int $to_id   List that keeps the items.
	 * @return bool False when a query failed; what was not moved is still in the source list.
	 */
	private static function move_list_items( $from_id, $to_id ) {
		global $wpdb;

		if ( $from_id === $to_id ) {
			return false;
		}

		$items = Installer::items_table();

		// IGNORE leaves rows behind that hit the list_product unique key.
		if ( false === $wpdb->query( $wpdb->prepare( 'UPDATE IGNORE %i SET list_id = %d WHERE list_id = %d', $items, $to_id, $from_id ) ) ) {
			return false;
		}

		// Drop only rows whose product is really in the target list.
		$dropped = $wpdb->query(
			$wpdb->prepare(
				'DELETE f FROM %i AS f INNER JOIN %i AS t ON t.product_id = f.product_id AND t.variation_id = f.variation_id
				WHERE f.list_id = %d AND t.list_id = %d',
				$items,
				$items,
				$from_id,
				$to_id
			)
		);

		if ( false === $dropped ) {
			return false;
		}

		$deleted = $wpdb->query(
			$wpdb->prepare(
				'DELETE FROM %i WHERE id = %d AND NOT EXISTS ( SELECT 1 FROM %i AS i WHERE i.list_id = %d )',
				Installer::lists_table(),
				$from_id,
				$items,
				$from_id
			)
		);

		if ( false === $deleted ) {
			return false;
		}

		if ( ! $deleted ) {
			// Fine when a parallel request deleted the list; not when it still holds items.
			return ! self::get( $from_id ) && '' === $wpdb->last_error;
		}

		/** This action is documented in includes/Data/Lists.php */
		do_action( 'kiwl_list_deleted', $from_id );

		return true;
	}

	/**
	 * Value of the unique default_key column: one default list per owner.
	 *
	 * @param int    $user_id     User ID, or 0 for a guest.
	 * @param string $guest_token Guest token when $user_id is 0.
	 * @return string
	 */
	public static function get_default_key( $user_id, $guest_token = '' ) {
		return $user_id ? 'u:' . $user_id : 'g:' . $guest_token;
	}

	/**
	 * Free the key of a list that is no longer a default list.
	 *
	 * @param string $default_key Default key.
	 * @return void
	 */
	private static function release_stale_key( $default_key ) {
		global $wpdb;

		$wpdb->query( $wpdb->prepare( 'UPDATE %i SET default_key = NULL WHERE default_key = %s AND is_default = 0', Installer::lists_table(), $default_key ) );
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
