<?php
/**
 * REST routes for shoppers.
 *
 * @package KeyideasWishlist
 */

namespace KeyideasWishlist\Rest;

use KeyideasWishlist\Core\Settings;
use KeyideasWishlist\Data\GuestToken;
use KeyideasWishlist\Data\Items;
use KeyideasWishlist\Data\Lists;
use KeyideasWishlist\Data\Share;
use KeyideasWishlist\Frontend\WishlistPage;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

/**
 * Routes under keyideas-wishlist/v1 used by the storefront:
 *
 * - GET    /state  Saved products of the current visitor.
 * - POST   /items  Save a product.
 * - DELETE /items  Remove a product.
 *
 * /items and /cart take an optional list_id; it must be one of the
 * visitor's own lists. Without it they use the visitor's default list.
 * - POST   /cart   Add a saved product to the cart.
 *
 * Every route works on the current visitor's own list only: the logged-in
 * user, or the guest cookie when guests are allowed. Logged-in users must
 * send the wp_rest nonce (X-WP-Nonce); without it WordPress treats the
 * request as a guest. The guest cookie is SameSite=Lax, so other sites
 * cannot write to a guest's list. Responses are never cached.
 */
class PublicRoutes {

	/**
	 * Writes allowed per visitor per window. Filter: kiwl_rate_limit.
	 */
	const RATE_LIMIT = 30;

	/**
	 * Writes allowed per IP address per window, for all its guests together.
	 * Higher than RATE_LIMIT, as guests may share an address. Filter: kiwl_rate_limit_ip.
	 */
	const RATE_LIMIT_IP = 120;

	/**
	 * Rate limit window in seconds.
	 */
	const RATE_WINDOW = MINUTE_IN_SECONDS;

	/**
	 * Add the rest_api_init hook.
	 *
	 * @return void
	 */
	public static function register() {
		add_action( 'rest_api_init', array( self::class, 'register_routes' ) );
	}

	/**
	 * Register the routes.
	 *
	 * @return void
	 */
	public static function register_routes() {
		$item_args = array(
			'product_id'   => array(
				'description' => __( 'Product ID. A variation ID is accepted too.', 'keyideas-wishlist' ),
				'type'        => 'integer',
				'minimum'     => 1,
				'required'    => true,
			),
			'variation_id' => array(
				'description' => __( 'Variation ID, 0 for none.', 'keyideas-wishlist' ),
				'type'        => 'integer',
				'minimum'     => 0,
				'default'     => 0,
			),
			'list_id'      => array(
				'description' => __( 'List ID. 0 uses the visitor\'s default list.', 'keyideas-wishlist' ),
				'type'        => 'integer',
				'minimum'     => 0,
				'default'     => 0,
			),
		);

		register_rest_route(
			AdminRoutes::REST_NAMESPACE,
			'/state',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( self::class, 'get_state' ),
					'permission_callback' => '__return_true',
				),
			)
		);

		register_rest_route(
			AdminRoutes::REST_NAMESPACE,
			'/items',
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( self::class, 'add_item' ),
					'permission_callback' => array( self::class, 'can_write' ),
					'args'                => $item_args + array(
						'attributes' => array(
							'description'          => __( 'Chosen variation attributes, e.g. {"attribute_pa_size":"large"}.', 'keyideas-wishlist' ),
							'type'                 => 'object',
							'default'              => array(),
							'maxProperties'        => 50,
							'additionalProperties' => array(
								'type'      => 'string',
								'maxLength' => 200,
							),
						),
					),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( self::class, 'remove_item' ),
					'permission_callback' => array( self::class, 'can_write' ),
					'args'                => $item_args,
				),
			)
		);

		register_rest_route(
			AdminRoutes::REST_NAMESPACE,
			'/cart',
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( self::class, 'add_to_cart' ),
					'permission_callback' => array( self::class, 'can_write' ),
					'args'                => $item_args,
				),
			)
		);
	}

	/**
	 * Permission for routes that change data: logged in, or a guest when guests are allowed.
	 *
	 * @return true|WP_Error
	 */
	public static function can_write() {
		if ( is_user_logged_in() || Settings::get( 'guest_enabled' ) ) {
			return true;
		}

		return new WP_Error(
			'kiwl_login_required',
			__( 'Please log in to use the wishlist.', 'keyideas-wishlist' ),
			array(
				'status'    => 401,
				'login_url' => wc_get_page_permalink( 'myaccount' ),
			)
		);
	}

	/**
	 * GET /state.
	 *
	 * Never creates a list or a cookie.
	 *
	 * @return WP_REST_Response
	 */
	public static function get_state() {
		return self::respond( self::build_state( Lists::get_current_list_id( false ) ) );
	}

	/**
	 * POST /items.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function add_item( WP_REST_Request $request ) {
		$limited = self::check_rate_limit();
		if ( is_wp_error( $limited ) ) {
			return $limited;
		}

		// Check the product first, so an invalid one never creates a list.
		$resolved = Items::resolve_product( $request['product_id'], $request['variation_id'] );
		if ( is_wp_error( $resolved ) ) {
			$resolved->add_data( array( 'status' => 400 ) );
			return $resolved;
		}

		$attributes = Items::validate_attributes( $resolved[2], (array) $request['attributes'] );
		if ( is_wp_error( $attributes ) ) {
			$attributes->add_data( array( 'status' => 400 ) );
			return $attributes;
		}

		$list_id = self::get_request_list_id( $request, true );
		if ( is_wp_error( $list_id ) ) {
			return $list_id;
		}
		if ( ! $list_id ) {
			return new WP_Error( 'kiwl_no_list', __( 'The wishlist could not be created. Please reload the page and try again.', 'keyideas-wishlist' ), array( 'status' => 500 ) );
		}

		$item_id = Items::add( $list_id, $request['product_id'], $request['variation_id'], $attributes );
		if ( is_wp_error( $item_id ) ) {
			$item_id->add_data( array( 'status' => 400 ) );
			return $item_id;
		}

		$item = Items::get( $item_id );

		return self::respond(
			self::build_state( $list_id ) + array(
				'item' => array(
					'product_id'   => (int) $item->product_id,
					'variation_id' => (int) $item->variation_id,
				),
			)
		);
	}

	/**
	 * DELETE /items.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function remove_item( WP_REST_Request $request ) {
		$limited = self::check_rate_limit();
		if ( is_wp_error( $limited ) ) {
			return $limited;
		}

		$list_id = self::get_request_list_id( $request, false );
		if ( is_wp_error( $list_id ) ) {
			return $list_id;
		}

		if ( $list_id ) {
			list( $product_id, $variation_id ) = self::resolve_ids( $request['product_id'], $request['variation_id'] );
			Items::remove( $list_id, $product_id, $variation_id );
		}

		return self::respond( self::build_state( $list_id ) );
	}

	/**
	 * POST /cart: add a saved product to the cart with its saved options.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function add_to_cart( WP_REST_Request $request ) {
		$limited = self::check_rate_limit();
		if ( is_wp_error( $limited ) ) {
			return $limited;
		}

		list( $product_id, $variation_id ) = self::resolve_ids( $request['product_id'], $request['variation_id'] );

		$list_id = self::get_request_list_id( $request, false );
		if ( is_wp_error( $list_id ) ) {
			return $list_id;
		}

		$item_id = $list_id ? Items::find( $list_id, $product_id, $variation_id ) : 0;

		if ( ! $item_id ) {
			return new WP_Error( 'kiwl_not_in_list', __( 'This product is not in your wishlist.', 'keyideas-wishlist' ), array( 'status' => 404 ) );
		}

		$added = self::add_product_to_cart( $product_id, $variation_id, Items::get( $item_id )->attributes );

		if ( is_wp_error( $added ) ) {
			return $added;
		}

		if ( Settings::get( 'remove_after_add_to_cart' ) ) {
			Items::remove( $list_id, $product_id, $variation_id );
		}

		return self::respond(
			self::build_state( $list_id ) + array(
				'cart' => array(
					'count'    => WC()->cart->get_cart_contents_count(),
					'url'      => wc_get_cart_url(),
					'redirect' => Settings::get( 'redirect_to_cart' ) ? wc_get_cart_url() : '',
				),
			)
		);
	}

	/**
	 * Put one saved product in the cart, with its saved options.
	 *
	 * Runs the same validation as the WooCommerce add-to-cart form. Used by
	 * POST /cart and by modules that add several products at once.
	 *
	 * @param int   $product_id   Product ID.
	 * @param int   $variation_id Variation ID, 0 for none.
	 * @param array $saved        Attributes saved with the item.
	 * @param array $cart_item_data Extra cart item data, e.g. which gift list the product is for.
	 * @return string|WP_Error Cart item key, or an error: kiwl_not_purchasable, kiwl_password_required,
	 *                         kiwl_choose_options (with product_url), kiwl_no_cart or kiwl_cart_error.
	 */
	public static function add_product_to_cart( $product_id, $variation_id, $saved = array(), $cart_item_data = array() ) {
		$product = wc_get_product( $variation_id ? $variation_id : $product_id );

		if ( ! $product || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
			return new WP_Error( 'kiwl_not_purchasable', __( 'This product cannot be bought right now.', 'keyideas-wishlist' ), array( 'status' => 400 ) );
		}

		// A variation is protected by its parent's password.
		if ( post_password_required( $product->get_parent_id() ? $product->get_parent_id() : $product->get_id() ) ) {
			return new WP_Error( 'kiwl_password_required', __( 'This product is password protected. Enter its password first.', 'keyideas-wishlist' ), array( 'status' => 403 ) );
		}

		$attributes = array();

		if ( $variation_id ) {
			$attributes = self::get_cart_attributes( $product, (array) $saved );

			if ( is_wp_error( $attributes ) ) {
				return $attributes;
			}
		} elseif ( ! $product->is_type( 'simple' ) ) {
			// Variable products saved without a variation, grouped and external products need their own page.
			return self::choose_options_error( $product );
		}

		if ( ! self::load_cart() ) {
			return new WP_Error( 'kiwl_no_cart', __( 'The cart is not available.', 'keyideas-wishlist' ), array( 'status' => 500 ) );
		}

		// Same check the WooCommerce add-to-cart form runs; other plugins hook into it.
		$passed = apply_filters( 'woocommerce_add_to_cart_validation', true, $product_id, 1, $variation_id, $attributes ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.

		$cart_key = $passed ? WC()->cart->add_to_cart( $product_id, 1, $variation_id, $attributes, (array) $cart_item_data ) : false;

		if ( ! $cart_key ) {
			$message = self::pop_error_notice();

			return new WP_Error( 'kiwl_cart_error', '' !== $message ? $message : __( 'The product could not be added to the cart.', 'keyideas-wishlist' ), array( 'status' => 400 ) );
		}

		wc_clear_notices();

		/** This action is documented in woocommerce/includes/class-wc-ajax.php */
		do_action( 'woocommerce_ajax_added_to_cart', $product_id ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.

		return (string) $cart_key;
	}

	/**
	 * List a request works on: the list_id sent, when the visitor owns it, or
	 * else the visitor's default list.
	 *
	 * @param WP_REST_Request $request Request.
	 * @param bool            $create  Create the default list when missing.
	 * @return int|WP_Error List ID (0 when the visitor has none), or an error for a list the visitor does not own.
	 */
	private static function get_request_list_id( WP_REST_Request $request, $create ) {
		$list_id = absint( $request['list_id'] );

		if ( ! $list_id ) {
			return Lists::get_current_list_id( $create );
		}

		if ( ! Lists::is_owned_by_current_visitor( Lists::get( $list_id ) ) ) {
			return new WP_Error( 'kiwl_invalid_list', __( 'Wishlist not found.', 'keyideas-wishlist' ), array( 'status' => 404 ) );
		}

		return $list_id;
	}

	/**
	 * What the storefront needs to draw buttons, the counter and the share link.
	 *
	 * @param int $list_id List ID, 0 when the visitor has no list.
	 * @return array<string, mixed>
	 */
	public static function build_state( $list_id ) {
		$keys = $list_id ? Items::get_keys( $list_id ) : array();

		$state = array(
			'count'        => count( $keys ),
			'items'        => $keys,
			'product_ids'  => array_values( array_unique( array_column( $keys, 'product_id' ) ) ),
			'wishlist_url' => WishlistPage::get_url(),
			'share_url'    => $list_id && $keys ? Share::get_url( $list_id ) : '',
		);

		/**
		 * Filters the wishlist state sent to the storefront.
		 *
		 * @param array $state   State.
		 * @param int   $list_id List ID, 0 when the visitor has no list.
		 */
		return apply_filters( 'kiwl_state', $state, $list_id );
	}

	/**
	 * Wrap data in a response that no browser or proxy caches.
	 *
	 * @param array $data Response data.
	 * @return WP_REST_Response
	 */
	public static function respond( array $data ) {
		$response = new WP_REST_Response( $data );

		foreach ( wp_get_nocache_headers() as $name => $value ) {
			if ( $value ) {
				$response->header( $name, $value );
			}
		}

		$response->header( 'Cache-Control', 'no-cache, must-revalidate, max-age=0, no-store, private' );

		return $response;
	}

	/**
	 * Split a variation ID into parent + variation, like Items::add() does.
	 *
	 * @param int $product_id   Product or variation ID.
	 * @param int $variation_id Variation ID.
	 * @return array{0:int, 1:int}
	 */
	public static function resolve_ids( $product_id, $variation_id ) {
		$product_id   = absint( $product_id );
		$variation_id = absint( $variation_id );

		if ( ! $variation_id && 'product_variation' === get_post_type( $product_id ) ) {
			$variation_id = $product_id;
			$product_id   = (int) wp_get_post_parent_id( $product_id );
		}

		return array( $product_id, $variation_id );
	}

	/**
	 * Variation attributes for the cart: the variation's fixed values, plus saved
	 * values for "any" attributes.
	 *
	 * @param \WC_Product $variation Variation.
	 * @param array       $saved     Attributes saved with the item.
	 * @return array<string, string>|WP_Error
	 */
	private static function get_cart_attributes( $variation, $saved ) {
		$attributes = array();

		foreach ( $variation->get_variation_attributes() as $key => $value ) {
			if ( '' === $value ) {
				$value = isset( $saved[ $key ] ) ? (string) $saved[ $key ] : '';
			}

			if ( '' === $value ) {
				return self::choose_options_error( wc_get_product( $variation->get_parent_id() ) );
			}

			$attributes[ $key ] = $value;
		}

		return $attributes;
	}

	/**
	 * Error that sends the shopper to the product page to pick options.
	 *
	 * @param \WC_Product|false|null $product Product.
	 * @return WP_Error
	 */
	private static function choose_options_error( $product ) {
		return new WP_Error(
			'kiwl_choose_options',
			__( 'Please choose the product options first.', 'keyideas-wishlist' ),
			array(
				'status'      => 400,
				'product_url' => $product ? $product->get_permalink() : '',
			)
		);
	}

	/**
	 * Load the session and cart, which WooCommerce skips on REST requests.
	 *
	 * @return bool Whether the cart is ready.
	 */
	private static function load_cart() {
		if ( ! function_exists( 'WC' ) ) {
			return false;
		}

		if ( null === WC()->cart && function_exists( 'wc_load_cart' ) ) {
			wc_load_cart();
		}

		return null !== WC()->cart;
	}

	/**
	 * Take the last WooCommerce error notice, then clear all notices.
	 *
	 * @return string Plain text message, or ''.
	 */
	private static function pop_error_notice() {
		$message = '';
		$errors  = function_exists( 'wc_get_notices' ) ? wc_get_notices( 'error' ) : array();

		if ( $errors ) {
			$last    = end( $errors );
			$message = wp_strip_all_tags( is_array( $last ) ? $last['notice'] : (string) $last );
		}

		if ( function_exists( 'wc_clear_notices' ) ) {
			wc_clear_notices();
		}

		return $message;
	}

	/**
	 * Allow RATE_LIMIT writes per visitor per RATE_WINDOW.
	 *
	 * The visitor is the user, the guest whose cookie belongs to a saved list, or
	 * else the IP address (hashed). Anyone can make up a cookie, so one without a
	 * list does not count, and guests also share a limit per IP address.
	 *
	 * @return true|WP_Error
	 */
	public static function check_rate_limit() {
		/**
		 * Filters how many wishlist writes one visitor may make per minute. 0 turns the limit off.
		 *
		 * @param int $limit Writes per minute. Default 30.
		 */
		$limit = (int) apply_filters( 'kiwl_rate_limit', self::RATE_LIMIT );

		if ( $limit <= 0 ) {
			return true;
		}

		$user_id = get_current_user_id();

		if ( $user_id ) {
			return self::count_write( 'u' . $user_id, $limit );
		}

		$ip = self::get_ip_network();

		/**
		 * Filters how many wishlist writes all guests of one IP address may make per minute. 0 turns this limit off.
		 *
		 * Raise it when the site sits behind a proxy that hides the visitor's address.
		 *
		 * @param int $limit Writes per minute. Default 120.
		 */
		$ip_limit = (int) apply_filters( 'kiwl_rate_limit_ip', self::RATE_LIMIT_IP );

		if ( $ip_limit > 0 ) {
			$allowed = self::count_write( 'a' . $ip, $ip_limit );

			if ( is_wp_error( $allowed ) ) {
				return $allowed;
			}
		}

		$token = GuestToken::get();

		return self::count_write( Lists::get_default_for_guest( $token ) ? 'g' . $token : 'i' . $ip, $limit );
	}

	/**
	 * IP address of the request. IPv6 is cut to its /64 network, as one visitor has all of it.
	 *
	 * Proxy headers are not read: visitors can send any value in them.
	 *
	 * @return string
	 */
	private static function get_ip_network() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

		if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
			$packed = inet_pton( $ip );

			// ::ffff:0:0/96 holds IPv4 addresses, which must stay apart.
			if ( false !== $packed && str_repeat( "\0", 10 ) . "\xff\xff" !== substr( $packed, 0, 12 ) ) {
				return bin2hex( substr( $packed, 0, 8 ) );
			}
		}

		return $ip;
	}

	/**
	 * Count one write of a visitor, unless the limit is reached.
	 *
	 * @param string $visitor Visitor key.
	 * @param int    $limit   Writes per window.
	 * @return true|WP_Error
	 */
	private static function count_write( $visitor, $limit ) {
		$key    = 'kiwl_rl_' . md5( $visitor . wp_salt( 'nonce' ) );
		$now    = time();
		$window = get_transient( $key );

		// Fixed window: array( count, start time ).
		if ( ! is_array( $window ) || count( $window ) !== 2 || $now - (int) $window[1] >= self::RATE_WINDOW ) {
			$window = array( 0, $now );
		}

		if ( (int) $window[0] >= $limit ) {
			return new WP_Error( 'kiwl_rate_limited', __( 'Too many wishlist changes. Please wait a minute and try again.', 'keyideas-wishlist' ), array( 'status' => 429 ) );
		}

		$window[0] = (int) $window[0] + 1;
		set_transient( $key, $window, max( 1, self::RATE_WINDOW - ( $now - (int) $window[1] ) ) );

		return true;
	}
}
