<?php
/**
 * Plugin deactivation.
 *
 * @package KeyideasWishlist
 */

namespace KeyideasWishlist\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Runs on plugin deactivation. Data stays; uninstall.php removes it when the setting allows.
 */
class Deactivator {

	/**
	 * Deactivate the plugin.
	 *
	 * @return void
	 */
	public static function deactivate() {
		/**
		 * Fires when Keyideas Wishlist is deactivated. Scheduled events get cleared here once they exist.
		 */
		do_action( 'kiwl_deactivated' );
	}
}
