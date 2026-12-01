<?php
/**
 * Scheduled removal of expired guest lists.
 *
 * @package KeyideasWishlist
 */

namespace KeyideasWishlist\Data;

use KeyideasWishlist\Core\Installer;

defined( 'ABSPATH' ) || exit;

/**
 * Deletes guest lists whose cookie has expired, once a day.
 *
 * A guest cookie is never renewed, so a list older than the cookie lifetime
 * cannot be opened by its owner any more.
 */
class GuestCleanup {

	/**
	 * Cron hook.
	 */
	const HOOK = 'kiwl_cleanup_guest_lists';

	/**
	 * Lists deleted per query.
	 */
	const BATCH = 200;

	/**
	 * Seconds one run may take. The next run continues where it stopped.
	 */
	const TIME_LIMIT = 20;

	/**
	 * Add the hooks.
	 *
	 * @return void
	 */
	public static function register() {
		add_action( self::HOOK, array( self::class, 'run' ) );
		add_action( 'init', array( self::class, 'schedule' ), 20 );
	}

	/**
	 * Schedule the daily run when it is missing.
	 *
	 * @return void
	 */
	public static function schedule() {
		if ( ! wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::HOOK );
		}
	}

	/**
	 * Remove the scheduled run.
	 *
	 * @return void
	 */
	public static function unschedule() {
		wp_clear_scheduled_hook( self::HOOK );
	}

	/**
	 * Delete expired guest lists and their items.
	 *
	 * @return int Lists deleted.
	 */
	public static function run() {
		global $wpdb;

		$lifetime = GuestToken::lifetime();

		// 0 or less makes a session cookie, which has no known end.
		if ( $lifetime <= 0 ) {
			return 0;
		}

		// One extra day, so a list never goes before its cookie.
		$before  = gmdate( 'Y-m-d H:i:s', time() - $lifetime - DAY_IN_SECONDS );
		$stop_at = time() + self::TIME_LIMIT;
		$last_id = 0;
		$deleted = 0;

		do {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table, no core API.
			$list_ids = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT id FROM %i WHERE user_id = 0 AND guest_token <> '' AND created_at < %s AND id > %d ORDER BY id ASC LIMIT %d",
					Installer::lists_table(),
					$before,
					$last_id,
					self::BATCH
				)
			);

			foreach ( $list_ids as $list_id ) {
				$last_id = (int) $list_id;
				// Recheck guest ownership while deleting so login cannot race this selection.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own tables, no core API.
				$removed = $wpdb->query(
					$wpdb->prepare(
						"DELETE l, i FROM %i AS l LEFT JOIN %i AS i ON i.list_id = l.id
						WHERE l.id = %d AND l.user_id = 0 AND l.guest_token <> '' AND l.created_at < %s",
						Installer::lists_table(),
						Installer::items_table(),
						$last_id,
						$before
					)
				);
				if ( $removed ) {
					++$deleted;
					/** This action is documented in includes/Data/Lists.php */
					do_action( 'kiwl_list_deleted', $last_id );
				}

				if ( time() >= $stop_at ) {
					return $deleted;
				}
			}
		} while ( count( $list_ids ) === self::BATCH );

		return $deleted;
	}
}
