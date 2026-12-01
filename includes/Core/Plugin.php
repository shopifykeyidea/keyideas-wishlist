<?php
/**
 * Plugin bootstrap.
 *
 * @package KeyideasWishlist
 */

namespace KeyideasWishlist\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Starts the plugin once WordPress and WooCommerce are loaded.
 */
class Plugin {

	/**
	 * Whether init() already ran.
	 *
	 * @var bool
	 */
	private static $started = false;

	/**
	 * Start the plugin, or show an admin notice when WooCommerce is missing or too old.
	 *
	 * @return void
	 */
	public static function init() {
		if ( self::$started ) {
			return;
		}

		self::$started = true;

		// Activation hooks do not run on plugin updates; catch schema changes here.
		// Runs on init: creating the page needs rewrite rules and translations loaded.
		add_action( 'init', array( Installer::class, 'maybe_upgrade' ), 5 );

		if ( ! self::is_woocommerce_ready() ) {
			add_action( 'admin_notices', array( self::class, 'render_woocommerce_notice' ) );
			return;
		}

		\KeyideasWishlist\Data\DataHooks::register();
		\KeyideasWishlist\Data\GuestCleanup::register();
		Privacy::register();
		Translations::register();
		\KeyideasWishlist\Data\Share::register();
		\KeyideasWishlist\Frontend\WishlistPage::register();
		\KeyideasWishlist\Frontend\Assets::register();
		\KeyideasWishlist\Frontend\Button::register();
		\KeyideasWishlist\Frontend\WishlistTable::register();
		\KeyideasWishlist\Frontend\Counter::register();
		\KeyideasWishlist\Frontend\Blocks::register();
		\KeyideasWishlist\Rest\AdminRoutes::register();
		\KeyideasWishlist\Rest\PublicRoutes::register();

		if ( is_admin() ) {
			\KeyideasWishlist\Admin\AdminMenu::register();
		}

		

		/**
		 * Fires when Keyideas Wishlist is loaded and WooCommerce is ready.
		 */
		do_action( 'kiwl_loaded' );
	}

	/**
	 * Whether WooCommerce is active and at least KIWL_MIN_WC_VERSION.
	 *
	 * @return bool
	 */
	public static function is_woocommerce_ready() {
		return defined( 'WC_VERSION' ) && version_compare( WC_VERSION, KIWL_MIN_WC_VERSION, '>=' );
	}

	/**
	 * Show why the plugin is not running.
	 *
	 * @return void
	 */
	public static function render_woocommerce_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		if ( defined( 'WC_VERSION' ) ) {
			/* translators: 1: required WooCommerce version, 2: installed WooCommerce version. */
			$message = sprintf( __( 'Keyideas Wishlist needs WooCommerce %1$s or newer. You have version %2$s.', 'keyideas-wishlist' ), KIWL_MIN_WC_VERSION, WC_VERSION );
		} else {
			$message = __( 'Keyideas Wishlist needs WooCommerce. Please install and activate WooCommerce.', 'keyideas-wishlist' );
		}

		printf( '<div class="notice notice-error"><p>%s</p></div>', esc_html( $message ) );
	}
}
