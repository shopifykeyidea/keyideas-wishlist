<?php
/**
 * Plugin activation.
 *
 * @package KeyideasWishlist
 */

namespace KeyideasWishlist\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Runs on plugin activation: creates tables, default settings and the wishlist page.
 */
class Activator {

	/**
	 * Activate the plugin.
	 *
	 * @return void
	 */
	public static function activate() {
		Installer::install();

		/**
		 * Fires when Keyideas Wishlist is activated.
		 */
		do_action( 'kiwl_activated' );
	}
}
