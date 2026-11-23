<?php
/**
 * Basic wishlist stats for the admin dashboard.
 *
 * @package KeyideasWishlist
 */

namespace KeyideasWishlist\Data;

use KeyideasWishlist\Core\Installer;

defined( 'ABSPATH' ) || exit;

// Custom tables: no core API or object cache exists for them. Every query with input uses prepare().
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

/**
 * Store-wide counts: total saved items, lists in use, top products.
 */
class Stats {

	/**
	 * Saved items across all lists.
	 *
	 * @return int
	 */
	public static function get_total_items() {
		global $wpdb;

		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', Installer::items_table() ) );
	}

	/**
	 * Lists that hold at least one item.
	 *
	 * @return int
	 */
	public static function get_active_lists() {
		global $wpdb;

		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(DISTINCT list_id) FROM %i', Installer::items_table() ) );
	}

	/**
	 * Most saved products. Variations count toward their parent product.
	 *
	 * @param int $limit  Number of products. Default 10.
	 * @param int $offset Products to skip, for pages.
	 * @return array<int, array{product_id:int, saves:int}>
	 */
	public static function get_top_products( $limit = 10, $offset = 0 ) {
		global $wpdb;

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT product_id, COUNT(*) AS saves FROM %i GROUP BY product_id ORDER BY saves DESC, product_id ASC LIMIT %d OFFSET %d',
				Installer::items_table(),
				max( 1, absint( $limit ) ),
				absint( $offset )
			),
			ARRAY_A
		);

		return array_map(
			static function ( $row ) {
				return array(
					'product_id' => (int) $row['product_id'],
					'saves'      => (int) $row['saves'],
				);
			},
			$rows
		);
	}

	/**
	 * Different products saved, for the pages of the top products.
	 *
	 * @return int
	 */
	public static function get_saved_product_count() {
		global $wpdb;

		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(DISTINCT product_id) FROM %i', Installer::items_table() ) );
	}
}
