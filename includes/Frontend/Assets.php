<?php
/**
 * Storefront script and style.
 *
 * @package KeyideasWishlist
 */

namespace KeyideasWishlist\Frontend;

use KeyideasWishlist\Core\Settings;
use KeyideasWishlist\Data\GuestToken;
use KeyideasWishlist\Rest\AdminRoutes;

defined( 'ABSPATH' ) || exit;

/**
 * Registers and loads the storefront assets.
 *
 * They load in the head on WooCommerce shop, category, tag and product pages and
 * on the wishlist page, whether or not a button shows there. Anywhere
 * else (a shortcode or block on another page) Button::get_html() enqueues
 * both late, and WordPress prints them in the footer.
 */
class Assets {

	/**
	 * Script and style handle.
	 */
	const HANDLE = 'kiwl-frontend';

	/**
	 * Add the hooks.
	 *
	 * @return void
	 */
	public static function register() {
		// On init, not wp_enqueue_scripts: block.json uses the style handle in the editor too.
		add_action( 'init', array( self::class, 'register_assets' ), 20 );
		add_action( 'wp_enqueue_scripts', array( self::class, 'maybe_enqueue_early' ) );
	}

	/**
	 * Register the script and style with their inline settings.
	 *
	 * @return void
	 */
	public static function register_assets() {
		$asset_file = KIWL_PLUGIN_PATH . 'build/frontend/index.asset.php';

		if ( ! file_exists( $asset_file ) ) {
			return;
		}

		$asset = require $asset_file;

		wp_register_script(
			self::HANDLE,
			KIWL_PLUGIN_URL . 'build/frontend/index.js',
			$asset['dependencies'],
			$asset['version'],
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		wp_add_inline_script( self::HANDLE, 'window.kiwlSettings = ' . wp_json_encode( self::get_script_settings(), JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );

		if ( file_exists( KIWL_PLUGIN_PATH . 'build/frontend/index.css' ) ) {
			wp_register_style( self::HANDLE, KIWL_PLUGIN_URL . 'build/frontend/index.css', array(), $asset['version'] );
			wp_style_add_data( self::HANDLE, 'rtl', 'replace' );
			wp_add_inline_style( self::HANDLE, self::get_inline_css() );
		}
	}

	/**
	 * Load the style in the head where the button is likely to show, to avoid a flash of unstyled buttons.
	 *
	 * @return void
	 */
	public static function maybe_enqueue_early() {
		$shop_page = function_exists( 'is_woocommerce' ) && is_woocommerce();

		if ( $shop_page || WishlistPage::is_current() || self::content_has_shortcode() ) {
			self::enqueue();
		}

		// Share buttons use Dashicons; load them in the head on the wishlist page.
		if ( WishlistPage::is_current() && Settings::get( 'share_enabled' ) && ShareLinks::get_enabled() ) {
			ShareLinks::enqueue_icons();
		}
	}

	/**
	 * Enqueue the script and style. Safe to call many times and after the head.
	 *
	 * @return void
	 */
	public static function enqueue() {
		if ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			// Editor previews load the style through block.json; no storefront script there.
			return;
		}

		if ( ! wp_script_is( self::HANDLE, 'registered' ) ) {
			// Too early: register_assets() has not run. Try again when it does.
			add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ), 20 );
			return;
		}

		wp_enqueue_script( self::HANDLE );
		wp_enqueue_style( self::HANDLE );

		/**
		 * Fires when the storefront script and style are enqueued. Scripts
		 * that extend the storefront (window.kiwl) load here.
		 *
		 * @param string $handle Storefront script handle.
		 */
		do_action( 'kiwl_frontend_enqueue', self::HANDLE );
	}

	/**
	 * Settings for the storefront script (window.kiwlSettings).
	 *
	 * Pages may be cached for guests, so nothing here depends on the guest's list.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_script_settings() {
		$logged_in = is_user_logged_in();

		$settings = array(
			'restUrl'      => esc_url_raw( rest_url( AdminRoutes::REST_NAMESPACE . '/' ) ),
			'nonce'        => $logged_in ? wp_create_nonce( 'wp_rest' ) : '',
			'nonceUrl'     => esc_url_raw( admin_url( 'admin-ajax.php?action=rest-nonce' ) ),
			'loggedIn'     => $logged_in,
			'guestEnabled' => (bool) Settings::get( 'guest_enabled' ),
			'hintCookie'   => GuestToken::HINT_COOKIE,
			'wishlistUrl'  => WishlistPage::get_url(),
			'loginUrl'     => esc_url_raw( wc_get_page_permalink( 'myaccount' ) ),
			'text'         => array(
				'add'         => Settings::get( 'button_text_add' ),
				'added'       => Settings::get( 'button_text_added' ),
				'saved'       => __( 'Added to your wishlist.', 'keyideas-wishlist' ),
				'removed'     => __( 'Removed from your wishlist.', 'keyideas-wishlist' ),
				'choose'      => __( 'Choose the product options first.', 'keyideas-wishlist' ),
				'login'       => __( 'Please log in to use the wishlist.', 'keyideas-wishlist' ),
				'error'       => __( 'Something went wrong. Please try again.', 'keyideas-wishlist' ),
				'remove'      => __( 'Remove from wishlist', 'keyideas-wishlist' ),
				'viewList'    => __( 'View wishlist', 'keyideas-wishlist' ),
				'addedToCart' => __( 'Added to your cart.', 'keyideas-wishlist' ),
				'viewCart'    => __( 'View cart', 'keyideas-wishlist' ),
				'copied'      => __( 'Link copied.', 'keyideas-wishlist' ),
				'copyPrompt'  => __( 'Copy this link:', 'keyideas-wishlist' ),
				
			),
		);

		/**
		 * Filters the settings passed to the storefront script.
		 *
		 * @param array $settings Settings.
		 */
		return apply_filters( 'kiwl_script_settings', $settings );
	}

	/**
	 * CSS variables from the style settings.
	 *
	 * @return string
	 */
	public static function get_inline_css() {
		$settings = Settings::get_all();

		$vars = array(
			'--kiwl-icon'      => $settings['icon_color'],
			'--kiwl-icon-h'    => $settings['icon_color_hover'],
			'--kiwl-text'      => $settings['text_color'],
			'--kiwl-text-h'    => $settings['text_color_hover'],
			'--kiwl-bg'        => $settings['bg_color'],
			'--kiwl-bg-h'      => $settings['bg_color_hover'],
			'--kiwl-border'    => $settings['border_color'],
			'--kiwl-border-h'  => $settings['border_color_hover'],
			'--kiwl-radius'    => absint( $settings['button_radius'] ) . 'px',
			'--kiwl-border-w'  => absint( $settings['border_width'] ) . 'px',
			'--kiwl-icon-size' => absint( $settings['icon_size'] ) . 'px',
			'--kiwl-font-size' => $settings['font_size'] ? absint( $settings['font_size'] ) . 'px' : '',
		);

		$css = '';

		foreach ( $vars as $name => $value ) {
			// Colours were validated against Settings::COLOR_PATTERN on save; check again before printing.
			if ( '' === $value || ! preg_match( '/^(#[0-9a-fA-F]{3,8}|\d+px)$/', (string) $value ) ) {
				continue;
			}

			$css .= $name . ':' . $value . ';';
		}

		return '' === $css ? '' : ':root{' . $css . '}';
	}

	/**
	 * Whether the current post's content holds one of the plugin shortcodes or blocks.
	 *
	 * @return bool
	 */
	private static function content_has_shortcode() {
		$post = get_post();

		if ( ! $post || ! is_singular() ) {
			return false;
		}

		foreach ( array( 'kiwl_button', 'kiwl_wishlist', 'kiwl_counter' ) as $tag ) {
			if ( has_shortcode( $post->post_content, $tag ) ) {
				return true;
			}
		}

		return false !== strpos( $post->post_content, '<!-- wp:kiwl/' );
	}
}
