<?php
/**
 * Wishlist items.
 *
 * @package KeyideasWishlist
 */

namespace KeyideasWishlist\Data;

use KeyideasWishlist\Core\Installer;
use WP_Error;

defined( 'ABSPATH' ) || exit;

// Custom tables: no core API or object cache exists for them. Every query with input uses prepare().
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

/**
 * Reads and writes rows in {prefix}kiwl_items.
 *
 * A product is stored once per list; a variable product once per variation
 * (unique key list_id + product_id + variation_id). Dates are stored in UTC.
 */
class Items {

	/**
	 * Add a product to a list. Adding a product that is already there returns the existing item.
	 *
	 * @param int                  $list_id      List ID.
	 * @param int                  $product_id   Product ID. A variation ID is accepted and resolved to its parent.
	 * @param int                  $variation_id Variation ID, 0 for none.
	 * @param array<string,string> $attributes   Chosen variation attributes, e.g. array( 'attribute_pa_size' => 'large' ).
	 * @return int|WP_Error Item ID, or an error when the product cannot be saved.
	 */
	public static function add( $list_id, $product_id, $variation_id = 0, $attributes = array() ) {
		global $wpdb;

		$list_id = absint( $list_id );
		if ( ! $list_id ) {
			return new WP_Error( 'kiwl_invalid_list', __( 'Wishlist not found.', 'keyideas-wishlist' ) );
		}

		$resolved = self::resolve_product( $product_id, $variation_id );
		if ( is_wp_error( $resolved ) ) {
			return $resolved;
		}

		list( $product_id, $variation_id, $product ) = $resolved;

		$attributes = self::validate_attributes( $product, $attributes );
		if ( is_wp_error( $attributes ) ) {
			return $attributes;
		}

		$existing = self::find( $list_id, $product_id, $variation_id );
		if ( $existing ) {
			return $existing;
		}

		$price = $product->get_price();

		$data    = array(
			'list_id'        => $list_id,
			'product_id'     => $product_id,
			'variation_id'   => $variation_id,
			'variation_json' => $attributes ? wp_json_encode( $attributes ) : null,
			'price_at_add'   => '' === $price ? null : wc_format_decimal( $price, 4 ),
			'added_at'       => gmdate( 'Y-m-d H:i:s' ),
		);
		$formats = array( '%d', '%d', '%d', '%s', '%s', '%s' );

		// wpdb writes NULL for null values regardless of the format.
		$suppress = $wpdb->suppress_errors( true );
		$inserted = $wpdb->insert( Installer::items_table(), $data, $formats );
		$wpdb->suppress_errors( $suppress );

		if ( ! $inserted ) {
			// A parallel request may have added the same product first (unique key).
			$existing = self::find( $list_id, $product_id, $variation_id );

			return $existing ? $existing : new WP_Error( 'kiwl_db_error', __( 'Could not save the product.', 'keyideas-wishlist' ) );
		}

		$item_id = (int) $wpdb->insert_id;

		/**
		 * Fires after a product is added to a wishlist.
		 *
		 * @param int $item_id      Item ID.
		 * @param int $list_id      List ID.
		 * @param int $product_id   Product ID.
		 * @param int $variation_id Variation ID, 0 for none.
		 */
		do_action( 'kiwl_item_added', $item_id, $list_id, $product_id, $variation_id );

		return $item_id;
	}

	/**
	 * Remove a product from a list.
	 *
	 * @param int $list_id      List ID.
	 * @param int $product_id   Product ID.
	 * @param int $variation_id Variation ID, 0 for none.
	 * @return bool Whether a row was removed.
	 */
	public static function remove( $list_id, $product_id, $variation_id = 0 ) {
		global $wpdb;

		$where = array(
			'list_id'      => absint( $list_id ),
			'product_id'   => absint( $product_id ),
			'variation_id' => absint( $variation_id ),
		);

		$removed = (bool) $wpdb->delete( Installer::items_table(), $where, array( '%d', '%d', '%d' ) );

		if ( $removed ) {
			/**
			 * Fires after a product is removed from a wishlist.
			 *
			 * @param int $list_id      List ID.
			 * @param int $product_id   Product ID.
			 * @param int $variation_id Variation ID, 0 for none.
			 */
			do_action( 'kiwl_item_removed', $where['list_id'], $where['product_id'], $where['variation_id'] );
		}

		return $removed;
	}

	/**
	 * Item ID of a product in a list.
	 *
	 * @param int $list_id      List ID.
	 * @param int $product_id   Product ID.
	 * @param int $variation_id Variation ID, 0 for none.
	 * @return int Item ID, or 0 when the product is not in the list.
	 */
	public static function find( $list_id, $product_id, $variation_id = 0 ) {
		global $wpdb;

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT id FROM %i WHERE list_id = %d AND product_id = %d AND variation_id = %d',
				Installer::items_table(),
				$list_id,
				$product_id,
				$variation_id
			)
		);
	}

	/**
	 * One item. variation_json is decoded into $item->attributes.
	 *
	 * @param int $item_id Item ID.
	 * @return object|null Row, or null when not found.
	 */
	public static function get( $item_id ) {
		global $wpdb;

		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', Installer::items_table(), $item_id ) );

		if ( $row ) {
			$decoded         = $row->variation_json ? json_decode( $row->variation_json, true ) : array();
			$row->attributes = is_array( $decoded ) ? $decoded : array();
		}

		return $row;
	}

	/**
	 * Product and variation IDs in a list, newest first.
	 *
	 * @param int $list_id List ID.
	 * @return array<int, array{product_id:int, variation_id:int}>
	 */
	public static function get_keys( $list_id ) {
		global $wpdb;

		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT product_id, variation_id FROM %i WHERE list_id = %d ORDER BY added_at DESC, id DESC', Installer::items_table(), $list_id ), ARRAY_A );

		return array_map(
			static function ( $row ) {
				return array(
					'product_id'   => (int) $row['product_id'],
					'variation_id' => (int) $row['variation_id'],
				);
			},
			$rows
		);
	}

	/**
	 * Items of a list, newest first. variation_json is decoded into an array.
	 *
	 * @param int $list_id List ID.
	 * @return object[]
	 */
	public static function get_items( $list_id ) {
		global $wpdb;

		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE list_id = %d ORDER BY added_at DESC, id DESC', Installer::items_table(), $list_id ) );

		foreach ( $rows as $row ) {
			$decoded         = $row->variation_json ? json_decode( $row->variation_json, true ) : array();
			$row->attributes = is_array( $decoded ) ? $decoded : array();
		}

		return $rows;
	}

	/**
	 * Number of items in a list.
	 *
	 * @param int $list_id List ID.
	 * @return int
	 */
	public static function count( $list_id ) {
		global $wpdb;

		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE list_id = %d', Installer::items_table(), $list_id ) );
	}

	/**
	 * Parent product IDs in a list, for marking buttons as "added".
	 *
	 * @param int $list_id List ID.
	 * @return int[]
	 */
	public static function get_product_ids( $list_id ) {
		global $wpdb;

		return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT product_id FROM %i WHERE list_id = %d', Installer::items_table(), $list_id ) ) );
	}

	/**
	 * Remove a product or variation from every list. Hooked to before_delete_post.
	 *
	 * @param int $product_id Product or variation ID.
	 * @return void
	 */
	public static function delete_for_product( $product_id ) {
		global $wpdb;

		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE product_id = %d OR variation_id = %d', Installer::items_table(), $product_id, $product_id ) );
	}

	/**
	 * Check a product can be saved and split a variation into parent + variation.
	 *
	 * @param int $product_id   Product or variation ID.
	 * @param int $variation_id Variation ID, 0 for none.
	 * @return array{0:int,1:int,2:\WC_Product}|WP_Error Parent ID, variation ID, product to price.
	 */
	public static function resolve_product( $product_id, $variation_id ) {
		$invalid = new WP_Error( 'kiwl_invalid_product', __( 'This product cannot be added to the wishlist.', 'keyideas-wishlist' ) );
		$product = wc_get_product( absint( $product_id ) );

		if ( ! $product ) {
			return $invalid;
		}

		if ( $product->is_type( 'variation' ) ) {
			$variation_id = $product->get_id();
			$product      = wc_get_product( $product->get_parent_id() );

			if ( ! $product ) {
				return $invalid;
			}
		}

		if ( 'publish' !== $product->get_status() ) {
			return $invalid;
		}

		// A variation is protected by its parent's password.
		if ( post_password_required( $product->get_id() ) ) {
			return new WP_Error( 'kiwl_password_required', __( 'This product is password protected. Enter its password first.', 'keyideas-wishlist' ) );
		}

		$variation_id = absint( $variation_id );

		if ( ! $variation_id ) {
			return array( $product->get_id(), 0, $product );
		}

		$variation = wc_get_product( $variation_id );

		if ( ! $variation || ! $variation->is_type( 'variation' ) || $variation->get_parent_id() !== $product->get_id() || 'publish' !== $variation->get_status() ) {
			return $invalid;
		}

		return array( $product->get_id(), $variation_id, $variation );
	}

	/**
	 * Validate the submitted choices against the variation and its parent.
	 *
	 * An omitted choice is allowed when saving a wishlist item. WooCommerce
	 * requires any remaining choices when the item is added to the cart.
	 *
	 * @param \WC_Product          $product    Resolved product or variation.
	 * @param array<string,string> $attributes Choices submitted by the shopper.
	 * @return array<string,string>|WP_Error Canonical choices, or an invalid-input error.
	 */
	public static function validate_attributes( $product, array $attributes ) {
		if ( ! $attributes || ! $product->is_type( 'variation' ) ) {
			return array();
		}

		$invalid = new WP_Error( 'kiwl_invalid_attributes', __( 'The selected product options are invalid.', 'keyideas-wishlist' ) );
		$parent  = wc_get_product( $product->get_parent_id() );
		$fixed   = $product->get_variation_attributes();

		if ( ! $parent || count( $attributes ) > count( $fixed ) ) {
			return $invalid;
		}

		$options = $parent->get_attributes();
		$clean   = array();

		foreach ( $attributes as $key => $value ) {
			if ( ! is_string( $key ) || ! is_string( $value ) || ! array_key_exists( $key, $fixed ) ) {
				return $invalid;
			}

			$attribute = $options[ substr( $key, strlen( 'attribute_' ) ) ] ?? null;
			if ( ! $attribute instanceof \WC_Product_Attribute || ! $attribute->get_variation() ) {
				return $invalid;
			}

			$value = $attribute->is_taxonomy() ? sanitize_title( $value ) : sanitize_text_field( $value );
			if ( '' === $value && '' === $fixed[ $key ] ) {
				continue;
			}

			if ( '' !== $fixed[ $key ] ) {
				if ( $value !== $fixed[ $key ] ) {
					return $invalid;
				}
			} elseif ( $attribute->is_taxonomy() ) {
				$term = get_term_by( 'slug', $value, $attribute->get_name() );
				if ( ! $term || ! in_array( (int) $term->term_id, array_map( 'intval', $attribute->get_options() ), true ) ) {
					return $invalid;
				}
			} elseif ( ! in_array( $value, $attribute->get_options(), true ) ) {
				return $invalid;
			}

			$clean[ $key ] = $value;
		}

		return $clean;
	}
}
