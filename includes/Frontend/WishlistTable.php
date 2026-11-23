<?php
/**
 * The wishlist table: [kiwl_wishlist].
 *
 * @package KeyideasWishlist
 */

namespace KeyideasWishlist\Frontend;

use KeyideasWishlist\Core\Settings;
use KeyideasWishlist\Data\Items;
use KeyideasWishlist\Data\Lists;
use KeyideasWishlist\Data\Share;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the visitor's own list, or a shared list read-only (?kiwl_share=).
 *
 * Markup lives in templates/wishlist.php. A theme can copy it to
 * yourtheme/keyideas-wishlist/wishlist.php and change it.
 */
class WishlistTable {

	/**
	 * Add the hooks.
	 *
	 * @return void
	 */
	public static function register() {
		add_shortcode( 'kiwl_wishlist', array( self::class, 'shortcode' ) );
	}

	/**
	 * [kiwl_wishlist].
	 *
	 * @return string
	 */
	public static function shortcode() {
		Assets::enqueue();

		$shared  = Share::get_requested_list();
		$own_id  = Lists::get_current_list_id( false );
		$is_own  = ! $shared || (int) $shared->id === $own_id;
		$list_id = $is_own ? $own_id : (int) $shared->id;

		if ( $is_own ) {
			/**
			 * Filters which of the visitor's lists the wishlist page shows.
			 * A returned list must belong to the visitor; anything else falls back to the default list.
			 *
			 * @param int $list_id Default list ID, 0 when the visitor has none.
			 */
			$requested = absint( apply_filters( 'kiwl_wishlist_list_id', $list_id ) );

			if ( $requested && $requested !== $list_id && Lists::is_owned_by_current_visitor( Lists::get( $requested ) ) ) {
				$list_id = $requested;
			}
		}

		$needs_login = $is_own && ! is_user_logged_in() && ! Settings::get( 'guest_enabled' );

		$rows    = $list_id && ! $needs_login ? self::get_rows( $list_id, $is_own ) : array();
		$columns = self::get_columns( $is_own );

		$args = array(
			'list_id'     => $list_id,
			'rows'        => $rows,
			'columns'     => $columns,
			'is_own'      => $is_own,
			'is_shared'   => ! $is_own,
			'needs_login' => $needs_login,
			'login_url'   => wc_get_page_permalink( 'myaccount' ),
			'shop_url'    => wc_get_page_permalink( 'shop' ),
			'share_url'   => $is_own && $rows ? Share::get_url( $list_id ) : '',
		);

		$args['share_links'] = '' !== $args['share_url'] ? ShareLinks::get( $args['share_url'] ) : array();
		$args['share_text']  = (string) Settings::get( 'share_text' );

		/**
		 * Filters the extra classes of the wishlist wrapper, e.g. a layout class.
		 *
		 * @param string[] $classes Class names.
		 * @param int      $list_id List ID, 0 when the visitor has no list.
		 */
		$args['wrapper_classes'] = array_map( 'sanitize_html_class', (array) apply_filters( 'kiwl_wishlist_classes', array(), $list_id ) );

		if ( $args['share_links'] ) {
			ShareLinks::enqueue_icons();
		}

		/**
		 * Filters the data passed to the wishlist template.
		 *
		 * @param array $args    Template data.
		 * @param int   $list_id List ID, 0 when the visitor has no list.
		 */
		$args = apply_filters( 'kiwl_wishlist_template_args', $args, $list_id );

		ob_start();
		wc_get_template( 'wishlist.php', $args, 'keyideas-wishlist/', KIWL_PLUGIN_PATH . 'templates/' );

		return (string) ob_get_clean();
	}

	/**
	 * Columns to show, in the order set in the settings, with their headings.
	 *
	 * @param bool $is_own Own list (a shared list has no Remove column).
	 * @return array<string, string> Column key => heading.
	 */
	public static function get_columns( $is_own ) {
		$labels = array(
			'image'       => __( 'Image', 'keyideas-wishlist' ),
			'name'        => __( 'Product', 'keyideas-wishlist' ),
			'price'       => __( 'Price', 'keyideas-wishlist' ),
			'stock'       => __( 'Stock', 'keyideas-wishlist' ),
			'date'        => __( 'Date added', 'keyideas-wishlist' ),
			'add_to_cart' => __( 'Add to cart', 'keyideas-wishlist' ),
			'remove'      => __( 'Remove', 'keyideas-wishlist' ),
		);

		$columns = array();

		foreach ( (array) Settings::get( 'table_columns' ) as $key ) {
			if ( isset( $labels[ $key ] ) && ( $is_own || 'remove' !== $key ) ) {
				$columns[ $key ] = $labels[ $key ];
			}
		}

		// The product name is the only way to tell rows apart.
		if ( ! isset( $columns['name'] ) ) {
			$columns = array( 'name' => $labels['name'] ) + $columns;
		}

		/**
		 * Filters the wishlist table columns. The template prints unknown
		 * columns through the kiwl_wishlist_cell action.
		 *
		 * @param array<string, string> $columns Column key => heading.
		 * @param bool                  $is_own  Whether the visitor owns the list.
		 */
		return (array) apply_filters( 'kiwl_wishlist_columns', $columns, $is_own );
	}

	/**
	 * Rows for the template. Products that no longer exist or are not published are skipped.
	 *
	 * @param int  $list_id List ID.
	 * @param bool $is_own  Own list.
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_rows( $list_id, $is_own ) {
		$rows = array();

		foreach ( Items::get_items( $list_id ) as $item ) {
			$product_id   = (int) $item->product_id;
			$variation_id = (int) $item->variation_id;
			$parent       = wc_get_product( $product_id );
			$product      = $variation_id ? wc_get_product( $variation_id ) : $parent;

			if ( ! $parent || ! $product || 'publish' !== $parent->get_status() ) {
				continue;
			}

			$attributes = $variation_id ? self::merge_attributes( $product, $item->attributes ) : array();
			$url        = $parent->get_permalink();

			if ( $attributes ) {
				$url = add_query_arg( array_map( 'rawurlencode', $attributes ), $url );
			}

			$rows[] = array(
				'product_id'   => $product_id,
				'variation_id' => $variation_id,
				'product'      => $product,
				'name'         => $parent->get_name(),
				'variation'    => $attributes ? wc_get_formatted_variation( $attributes, true ) : '',
				'url'          => $url,
				'image'        => $product->get_image( 'woocommerce_thumbnail' ),
				'price'        => $product->get_price_html(),
				'stock'        => self::get_stock( $product ),
				'date'         => self::format_date( $item->added_at ),
				'cart'         => self::get_cart_action( $product, $parent, $attributes, $is_own ),
				'can_add'      => $product->is_purchasable() && $product->is_in_stock() && self::has_all_options( $product, $attributes ),
			);
		}

		/**
		 * Filters the wishlist table rows.
		 *
		 * @param array $rows    Rows.
		 * @param int   $list_id List ID.
		 * @param bool  $is_own  Whether the visitor owns the list.
		 */
		return apply_filters( 'kiwl_wishlist_rows', $rows, $list_id, $is_own );
	}

	/**
	 * Variation attributes with the saved values filled into "any" attributes.
	 *
	 * @param \WC_Product $variation Variation.
	 * @param array       $saved     Saved attributes.
	 * @return array<string, string>
	 */
	public static function merge_attributes( $variation, $saved ) {
		$attributes = array();

		foreach ( $variation->get_variation_attributes() as $key => $value ) {
			if ( '' === $value && isset( $saved[ $key ] ) ) {
				$value = (string) $saved[ $key ];
			}

			if ( '' !== $value ) {
				$attributes[ $key ] = $value;
			}
		}

		return $attributes;
	}

	/**
	 * Stock status for the Stock column.
	 *
	 * @param \WC_Product $product Product or variation.
	 * @return array{status:string, label:string}
	 */
	private static function get_stock( $product ) {
		if ( $product->is_on_backorder() ) {
			return array(
				'status' => 'onbackorder',
				'label'  => __( 'On backorder', 'keyideas-wishlist' ),
			);
		}

		if ( $product->is_in_stock() ) {
			return array(
				'status' => 'instock',
				'label'  => __( 'In stock', 'keyideas-wishlist' ),
			);
		}

		return array(
			'status' => 'outofstock',
			'label'  => __( 'Out of stock', 'keyideas-wishlist' ),
		);
	}

	/**
	 * Date the product was saved, in the site's date format and timezone.
	 *
	 * @param string $added_at UTC date (Y-m-d H:i:s).
	 * @return string
	 */
	private static function format_date( $added_at ) {
		$timestamp = strtotime( $added_at . ' UTC' );

		return $timestamp ? wp_date( get_option( 'date_format' ), $timestamp ) : '';
	}

	/**
	 * Whether a saved product can go to the cart without its own page:
	 * a simple product, or a variation with every option set.
	 *
	 * @param \WC_Product $product    Product or variation.
	 * @param array       $attributes Variation attributes.
	 * @return bool
	 */
	private static function has_all_options( $product, $attributes ) {
		return $product->is_type( 'simple' )
			|| ( $product->is_type( 'variation' ) && count( $attributes ) === count( $product->get_variation_attributes() ) );
	}

	/**
	 * What the Add to cart column offers.
	 *
	 * Own list: a button the script sends to POST /cart. Shared list, or a
	 * product that needs its own page (options to pick, grouped, external):
	 * a link to the product.
	 *
	 * @param \WC_Product $product    Product or variation.
	 * @param \WC_Product $parent_product     Parent product.
	 * @param array       $attributes Variation attributes.
	 * @param bool        $is_own     Own list.
	 * @return array{type:string, label:string, url:string}
	 */
	private static function get_cart_action( $product, $parent_product, $attributes, $is_own ) {
		$can_buy = $product->is_purchasable() && $product->is_in_stock();

		if ( ! $can_buy ) {
			return array(
				'type'  => 'none',
				'label' => '',
				'url'   => '',
			);
		}

		$complete = self::has_all_options( $product, $attributes );

		if ( $is_own && $complete ) {
			return array(
				'type'  => 'button',
				'label' => __( 'Add to cart', 'keyideas-wishlist' ),
				'url'   => '',
			);
		}

		return array(
			'type'  => 'link',
			'label' => $complete ? __( 'View product', 'keyideas-wishlist' ) : __( 'Select options', 'keyideas-wishlist' ),
			'url'   => $attributes ? add_query_arg( array_map( 'rawurlencode', $attributes ), $parent_product->get_permalink() ) : $parent_product->get_permalink(),
		);
	}
}
