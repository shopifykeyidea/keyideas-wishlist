<?php
/**
 * REST routes for the admin app.
 *
 * @package KeyideasWishlist
 */

namespace KeyideasWishlist\Rest;

use KeyideasWishlist\Core\Settings;
use KeyideasWishlist\Data\Items;
use KeyideasWishlist\Data\Lists;
use KeyideasWishlist\Data\Share;
use KeyideasWishlist\Data\Stats;
use KeyideasWishlist\Frontend\WishlistTable;
use WP_Error;
use WP_REST_Request;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

/**
 * Routes under keyideas-wishlist/v1 used by the admin screens:
 *
 * - GET  /settings  All settings.
 * - POST /settings  Change one or more settings (partial update).
 * - POST /settings/reset  All settings back to defaults (the wishlist page is kept).
 * - GET  /stats     Total saved items, lists in use, top products (paged).
 * - GET  /pages     Pages to pick the wishlist page from.
 * - GET  /lists     Wishlists with owner and product count (paged, searchable).
 * - GET  /lists/<id>/items  Products in one wishlist.
 * - DELETE /lists/<id>      Delete one wishlist.
 * - POST /lists/delete      Delete several wishlists (ids).
 *
 * Every route needs manage_woocommerce. The admin app sends the wp_rest nonce
 * (X-WP-Nonce) through @wordpress/api-fetch.
 */
class AdminRoutes {

	/**
	 * REST namespace.
	 */
	const REST_NAMESPACE = 'keyideas-wishlist/v1';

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
		register_rest_route(
			self::REST_NAMESPACE,
			'/settings',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( self::class, 'get_settings' ),
					'permission_callback' => array( self::class, 'can_manage' ),
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( self::class, 'update_settings' ),
					'permission_callback' => array( self::class, 'can_manage' ),
					'args'                => self::get_settings_args(),
				),
				'schema' => array( Settings::class, 'get_schema' ),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/settings/reset',
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( self::class, 'reset_settings' ),
					'permission_callback' => array( self::class, 'can_manage' ),
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/stats',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( self::class, 'get_stats' ),
					'permission_callback' => array( self::class, 'can_manage' ),
					'args'                => array(
						'limit' => array(
							'description' => __( 'Top products per page.', 'keyideas-wishlist' ),
							'type'        => 'integer',
							'minimum'     => 1,
							'maximum'     => 50,
							'default'     => 10,
						),
						'page'  => array(
							'description' => __( 'Page of the top products.', 'keyideas-wishlist' ),
							'type'        => 'integer',
							'minimum'     => 1,
							'default'     => 1,
						),
					),
				),
			)
		);

		self::register_list_routes();

		register_rest_route(
			self::REST_NAMESPACE,
			'/pages',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( self::class, 'get_pages' ),
					'permission_callback' => array( self::class, 'can_manage' ),
					'args'                => array(
						'search' => array(
							'description'       => __( 'Limit results to pages matching this text.', 'keyideas-wishlist' ),
							'type'              => 'string',
							'default'           => '',
							'sanitize_callback' => 'sanitize_text_field',
						),
					),
				),
			)
		);
	}

	/**
	 * Register the wishlist management routes.
	 *
	 * @return void
	 */
	private static function register_list_routes() {
		$id_arg = array(
			'id' => array(
				'description' => __( 'Wishlist ID.', 'keyideas-wishlist' ),
				'type'        => 'integer',
				'minimum'     => 1,
				'required'    => true,
			),
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/lists',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( self::class, 'get_lists' ),
					'permission_callback' => array( self::class, 'can_manage' ),
					'args'                => array(
						'page'     => array(
							'type'    => 'integer',
							'minimum' => 1,
							'default' => 1,
						),
						'per_page' => array(
							'type'    => 'integer',
							'minimum' => 1,
							'maximum' => 100,
							'default' => 20,
						),
						'search'   => array(
							'description'       => __( 'Wishlist ID, or part of a username, email or name.', 'keyideas-wishlist' ),
							'type'              => 'string',
							'default'           => '',
							'sanitize_callback' => 'sanitize_text_field',
						),
						'owner'    => array(
							'type'    => 'string',
							'enum'    => array( 'all', 'users', 'guests' ),
							'default' => 'all',
						),
						'orderby'  => array(
							'type'    => 'string',
							'enum'    => array( 'id', 'items', 'created_at' ),
							'default' => 'created_at',
						),
						'order'    => array(
							'type'    => 'string',
							'enum'    => array( 'asc', 'desc' ),
							'default' => 'desc',
						),
					),
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/lists/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( self::class, 'delete_list' ),
					'permission_callback' => array( self::class, 'can_manage' ),
					'args'                => $id_arg,
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/lists/(?P<id>\d+)/items',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( self::class, 'get_list_items' ),
					'permission_callback' => array( self::class, 'can_manage' ),
					'args'                => $id_arg,
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/lists/delete',
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( self::class, 'delete_lists' ),
					'permission_callback' => array( self::class, 'can_manage' ),
					'args'                => array(
						'ids' => array(
							'description' => __( 'Wishlist IDs to delete.', 'keyideas-wishlist' ),
							'type'        => 'array',
							'items'       => array(
								'type'    => 'integer',
								'minimum' => 1,
							),
							'minItems'    => 1,
							'maxItems'    => 100,
							'required'    => true,
						),
					),
				),
			)
		);
	}

	/**
	 * GET /lists.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public static function get_lists( WP_REST_Request $request ) {
		$per_page = (int) $request->get_param( 'per_page' );
		$result   = Lists::query(
			array(
				'page'     => (int) $request->get_param( 'page' ),
				'per_page' => $per_page,
				'search'   => (string) $request->get_param( 'search' ),
				'owner'    => (string) $request->get_param( 'owner' ),
				'orderby'  => (string) $request->get_param( 'orderby' ),
				'order'    => (string) $request->get_param( 'order' ),
			)
		);

		$lists = array();

		foreach ( $result['rows'] as $row ) {
			$user_id = (int) $row->user_id;

			$lists[] = array(
				'id'         => (int) $row->id,
				// Multiple lists (Pro) give lists a name; the one free list has none.
				'name'       => '' !== (string) $row->name ? (string) $row->name : __( 'Wishlist', 'keyideas-wishlist' ),
				'is_default' => (bool) $row->is_default,
				'owner'      => $user_id ? array(
					'type'      => 'user',
					'id'        => $user_id,
					'name'      => '' !== (string) $row->display_name ? (string) $row->display_name : (string) $row->user_login,
					'email'     => (string) $row->user_email,
					'edit_link' => (string) get_edit_user_link( $user_id ),
					'exists'    => null !== $row->user_login,
				) : array(
					'type' => 'guest',
				),
				'items'      => (int) $row->item_count,
				'created'    => self::format_date( $row->created_at ),
				'last_added' => $row->last_added ? self::format_date( $row->last_added ) : '',
				'view_url'   => Share::get_url( (int) $row->id ),
			);
		}

		return rest_ensure_response(
			array(
				'lists' => $lists,
				'total' => $result['total'],
				'pages' => (int) ceil( $result['total'] / max( 1, $per_page ) ),
			)
		);
	}

	/**
	 * GET /lists/<id>/items.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public static function get_list_items( WP_REST_Request $request ) {
		$list_id = (int) $request['id'];

		if ( ! Lists::get( $list_id ) ) {
			return new WP_Error( 'kiwl_list_not_found', __( 'Wishlist not found.', 'keyideas-wishlist' ), array( 'status' => 404 ) );
		}

		$items = array();

		foreach ( Items::get_items( $list_id ) as $item ) {
			$product_id   = (int) $item->product_id;
			$variation_id = (int) $item->variation_id;
			$product      = wc_get_product( $variation_id ? $variation_id : $product_id );
			$parent       = $variation_id ? wc_get_product( $product_id ) : $product;
			$image_id     = $product ? $product->get_image_id() : 0;
			$image        = $image_id ? wp_get_attachment_image_url( $image_id, 'thumbnail' ) : '';
			$attributes   = $variation_id && $product ? WishlistTable::merge_attributes( $product, $item->attributes ) : array();

			$items[] = array(
				'product_id'   => $product_id,
				'variation_id' => $variation_id,
				/* translators: %d: product ID. */
				'name'         => $parent ? $parent->get_name() : sprintf( __( 'Product #%d', 'keyideas-wishlist' ), $product_id ),
				'variation'    => $attributes ? wc_get_formatted_variation( $attributes, true ) : '',
				'image'        => $image ? $image : wc_placeholder_img_src( 'thumbnail' ),
				'edit_link'    => (string) get_edit_post_link( $product_id, 'raw' ),
				'in_stock'     => $product ? $product->is_in_stock() : false,
				'added'        => self::format_date( $item->added_at ),
			);
		}

		return rest_ensure_response( $items );
	}

	/**
	 * DELETE /lists/<id>.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public static function delete_list( WP_REST_Request $request ) {
		$list_id = (int) $request['id'];

		if ( ! Lists::get( $list_id ) ) {
			return new WP_Error( 'kiwl_list_not_found', __( 'Wishlist not found.', 'keyideas-wishlist' ), array( 'status' => 404 ) );
		}

		Lists::delete( $list_id );

		return rest_ensure_response( array( 'deleted' => array( $list_id ) ) );
	}

	/**
	 * POST /lists/delete.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public static function delete_lists( WP_REST_Request $request ) {
		$deleted = array();

		foreach ( array_unique( array_map( 'absint', (array) $request->get_param( 'ids' ) ) ) as $list_id ) {
			if ( $list_id && Lists::get( $list_id ) ) {
				Lists::delete( $list_id );
				$deleted[] = $list_id;
			}
		}

		return rest_ensure_response( array( 'deleted' => $deleted ) );
	}

	/**
	 * Site date and time for a UTC database date.
	 *
	 * @param string $utc_date Y-m-d H:i:s in UTC.
	 * @return string
	 */
	private static function format_date( $utc_date ) {
		$timestamp = strtotime( $utc_date . ' UTC' );

		return $timestamp ? wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $timestamp ) : '';
	}

	/**
	 * Permission check for every route.
	 *
	 * @return bool
	 */
	public static function can_manage() {
		return current_user_can( 'manage_woocommerce' );
	}

	/**
	 * GET /settings.
	 *
	 * @return \WP_REST_Response
	 */
	public static function get_settings() {
		return rest_ensure_response( Settings::get_raw() );
	}

	/**
	 * POST /settings. Only the keys sent are changed.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public static function update_settings( WP_REST_Request $request ) {
		$values = array();

		foreach ( array_keys( Settings::get_defaults() ) as $key ) {
			if ( $request->has_param( $key ) ) {
				$values[ $key ] = $request->get_param( $key );
			}
		}

		if ( ! $values ) {
			return new WP_Error( 'kiwl_no_settings', __( 'No settings to save.', 'keyideas-wishlist' ), array( 'status' => 400 ) );
		}

		Settings::update( $values );

		return rest_ensure_response( Settings::get_raw() );
	}

	/**
	 * POST /settings/reset. All settings back to defaults, except the wishlist page.
	 *
	 * @return \WP_REST_Response
	 */
	public static function reset_settings() {
		return rest_ensure_response( Settings::reset() );
	}

	/**
	 * GET /stats.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public static function get_stats( WP_REST_Request $request ) {
		$top   = array();
		$limit = (int) $request->get_param( 'limit' );
		$page  = (int) $request->get_param( 'page' );
		$total = Stats::get_saved_product_count();

		foreach ( Stats::get_top_products( $limit, ( $page - 1 ) * $limit ) as $row ) {
			$product  = wc_get_product( $row['product_id'] );
			$image_id = $product ? $product->get_image_id() : 0;
			$image    = $image_id ? wp_get_attachment_image_url( $image_id, 'thumbnail' ) : '';

			$top[] = array(
				'product_id' => $row['product_id'],
				'saves'      => $row['saves'],
				/* translators: %d: product ID. */
				'name'       => $product ? $product->get_name() : sprintf( __( 'Product #%d', 'keyideas-wishlist' ), $row['product_id'] ),
				'permalink'  => $product ? (string) $product->get_permalink() : '',
				'edit_link'  => (string) get_edit_post_link( $row['product_id'], 'raw' ),
				'image'      => $image ? $image : wc_placeholder_img_src( 'thumbnail' ),
				'in_stock'   => $product ? $product->is_in_stock() : false,
			);
		}

		return rest_ensure_response(
			array(
				'total_items'  => Stats::get_total_items(),
				'active_lists' => Stats::get_active_lists(),
				'top_products' => $top,
				'top_total'    => $total,
				'top_pages'    => (int) ceil( $total / max( 1, $limit ) ),
				'top_offset'   => ( $page - 1 ) * $limit,
			)
		);
	}

	/**
	 * GET /pages. Published and private pages, plus the current wishlist page whatever its status.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public static function get_pages( WP_REST_Request $request ) {
		$args = array(
			'post_type'      => 'page',
			'post_status'    => array( 'publish', 'private' ),
			'posts_per_page' => 100,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
		);

		$search = (string) $request->get_param( 'search' );
		if ( '' !== $search ) {
			$args['s'] = $search;
		}

		$posts   = get_posts( $args );
		$current = absint( Settings::get( 'wishlist_page_id' ) );

		if ( $current && ! in_array( $current, wp_list_pluck( $posts, 'ID' ), true ) ) {
			$current_post = get_post( $current );
			if ( $current_post && 'page' === $current_post->post_type && 'trash' !== $current_post->post_status ) {
				array_unshift( $posts, $current_post );
			}
		}

		$pages = array();
		foreach ( $posts as $post ) {
			$pages[] = array(
				'id'     => (int) $post->ID,
				'title'  => '' !== $post->post_title ? $post->post_title : __( '(no title)', 'keyideas-wishlist' ),
				'status' => $post->post_status,
				'link'   => (string) get_permalink( $post ),
			);
		}

		return rest_ensure_response( $pages );
	}

	/**
	 * Endpoint args for POST /settings, built from the settings schema. Every key is optional.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private static function get_settings_args() {
		$schema = Settings::get_schema();
		$args   = array();

		foreach ( $schema['properties'] as $key => $property ) {
			$args[ $key ] = $property + array( 'required' => false );
		}

		$args['wishlist_page_id']['validate_callback'] = array( self::class, 'validate_page_id' );

		// Free text settings (strings without enum or pattern) get tags and extra
		// spaces stripped; "format: textarea-field" keeps line breaks. A custom sanitize_callback drops the default validation, so set both.
		foreach ( $args as $key => $arg ) {
			if ( 'string' !== $arg['type'] || isset( $arg['enum'] ) || isset( $arg['pattern'] ) ) {
				continue;
			}

			$args[ $key ]['validate_callback'] = 'rest_validate_request_arg';
			$args[ $key ]['sanitize_callback'] = array( self::class, 'sanitize_text' );
		}

		return $args;
	}

	/**
	 * Strip tags and extra spaces from a text setting. Empty after cleaning is an
	 * error when the schema needs at least one character.
	 *
	 * @param mixed           $value   Value.
	 * @param WP_REST_Request $request Request.
	 * @param string          $param   Param name.
	 * @return string|WP_Error
	 */
	public static function sanitize_text( $value, $request, $param ) {
		$attrs    = $request->get_attributes();
		$min      = isset( $attrs['args'][ $param ]['minLength'] ) ? (int) $attrs['args'][ $param ]['minLength'] : 0;
		$textarea = isset( $attrs['args'][ $param ]['format'] ) && 'textarea-field' === $attrs['args'][ $param ]['format'];
		$value    = (string) rest_sanitize_request_arg( $value, $request, $param );
		$value    = $textarea ? trim( sanitize_textarea_field( $value ) ) : sanitize_text_field( $value );

		if ( '' === $value && $min > 0 ) {
			return new WP_Error( 'rest_invalid_param', __( 'This text cannot be empty.', 'keyideas-wishlist' ), array( 'status' => 400 ) );
		}

		return $value;
	}

	/**
	 * Check wishlist_page_id: 0, or an existing page that is not trashed.
	 *
	 * @param mixed           $value   Value.
	 * @param WP_REST_Request $request Request.
	 * @param string          $param   Param name.
	 * @return true|WP_Error
	 */
	public static function validate_page_id( $value, $request, $param ) {
		$valid = rest_validate_request_arg( $value, $request, $param );
		if ( true !== $valid ) {
			return $valid;
		}

		$page_id = (int) $value;
		if ( 0 === $page_id ) {
			return true;
		}

		$post = get_post( $page_id );
		if ( ! $post || 'page' !== $post->post_type || 'trash' === $post->post_status ) {
			return new WP_Error( 'rest_invalid_param', __( 'Choose an existing page.', 'keyideas-wishlist' ), array( 'status' => 400 ) );
		}

		return true;
	}
}
