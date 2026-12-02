<?php
/**
 * Keyideas Wishlist
 *
 * @package KeyideasWishlist
 *
 * @wordpress-plugin
 * Plugin Name:       Keyideas Wishlist
 * Description:       Let WooCommerce shoppers save products to a wishlist, with guest lists, a wishlist page and a header counter.
 * Version:           0.1.0
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Keyideas
 * Author URI:        https://www.keyideasinfotech.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       keyideas-wishlist
 * WC requires at least: 8.0
 * WC tested up to:   11.3
 */

defined( 'ABSPATH' ) || exit;



// Another edition of this plugin already runs in this request.
if ( defined( 'KIWL_VERSION' ) ) {
	return;
}

define( 'KIWL_VERSION', '0.1.0' );
define( 'KIWL_PLUGIN_FILE', __FILE__ );
define( 'KIWL_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'KIWL_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
define( 'KIWL_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'KIWL_MIN_WC_VERSION', '8.0' );

spl_autoload_register(
	static function ( $class_name ) {
		$prefix = 'KeyideasWishlist\\';

		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}

		$relative_class = substr( $class_name, strlen( $prefix ) );
		$file           = KIWL_PLUGIN_PATH . 'includes/' . str_replace( '\\', '/', $relative_class ) . '.php';

		if ( file_exists( $file ) ) {
			require_once $file;
		}
	}
);

require_once KIWL_PLUGIN_PATH . 'includes/functions.php';

register_activation_hook( __FILE__, array( 'KeyideasWishlist\\Core\\Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'KeyideasWishlist\\Core\\Deactivator', 'deactivate' ) );

// Tell WooCommerce the plugin works with High-Performance Order Storage and cart/checkout blocks.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

add_action( 'plugins_loaded', array( 'KeyideasWishlist\\Core\\Plugin', 'init' ) );
