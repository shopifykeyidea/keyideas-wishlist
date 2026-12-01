<?php
/**
 * Plugin deactivation.
 *
 * @package KeyideasWishlist
 */

namespace KeyideasWishlist\Core;

use KeyideasWishlist\Data\GuestCleanup;

defined( 'ABSPATH' ) || exit;

/**
 * Runs on plugin deactivation. Data stays; uninstall.php removes it when the setting allows.
 */
class Deactivator {

	/**
	 * Deactivate the plugin.
	 *
	 * @param bool $network_wide Whether it is deactivated for the whole network.
	 * @return void
	 */
	public static function deactivate( $network_wide = false ) {
		if ( is_multisite() && $network_wide ) {
			$site_ids = get_sites(
				array(
					'fields' => 'ids',
					'number' => 0,
				)
			);

			foreach ( $site_ids as $site_id ) {
				switch_to_blog( $site_id );
				GuestCleanup::unschedule();
				restore_current_blog();
			}
		} else {
			GuestCleanup::unschedule();
		}

		/**
		 * Fires when Keyideas Wishlist is deactivated.
		 */
		do_action( 'kiwl_deactivated' );
	}
}
