<?php
/**
 * Personal data export, erase and privacy policy text.
 *
 * @package KeyideasWishlist
 */

namespace KeyideasWishlist\Core;

use KeyideasWishlist\Data\Lists;

defined( 'ABSPATH' ) || exit;

// Custom tables: no core API or object cache exists for them. Every query with input uses prepare().
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

/**
 * Hooks the wishlist into Tools > Export / Erase Personal Data.
 *
 * Only lists of registered users can be found by email. Guest lists are tied
 * to a random cookie, not to an email address.
 */
class Privacy {

	/**
	 * Exporter and eraser key.
	 */
	const KEY = 'keyideas-wishlist';

	/**
	 * Items per export or erase page.
	 */
	const PER_PAGE = 100;

	/**
	 * Add the hooks.
	 *
	 * @return void
	 */
	public static function register() {
		add_filter( 'wp_privacy_personal_data_exporters', array( self::class, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( self::class, 'register_eraser' ) );
		add_action( 'admin_init', array( self::class, 'add_policy_content' ) );
	}

	/**
	 * Add the exporter.
	 *
	 * @param array $exporters Exporters.
	 * @return array
	 */
	public static function register_exporter( $exporters ) {
		$exporters[ self::KEY ] = array(
			'exporter_friendly_name' => __( 'Wishlist', 'keyideas-wishlist' ),
			'callback'               => array( self::class, 'export' ),
		);

		return $exporters;
	}

	/**
	 * Add the eraser.
	 *
	 * @param array $erasers Erasers.
	 * @return array
	 */
	public static function register_eraser( $erasers ) {
		$erasers[ self::KEY ] = array(
			'eraser_friendly_name' => __( 'Wishlist', 'keyideas-wishlist' ),
			'callback'             => array( self::class, 'erase' ),
		);

		return $erasers;
	}

	/**
	 * Export the wishlist items of the user with this email.
	 *
	 * @param string $email_address Email address.
	 * @param int    $page          Page, starting at 1.
	 * @return array{data: array, done: bool}
	 */
	public static function export( $email_address, $page = 1 ) {
		global $wpdb;

		$user = get_user_by( 'email', $email_address );

		if ( ! $user ) {
			return array(
				'data' => array(),
				'done' => true,
			);
		}

		$page   = max( 1, absint( $page ) );
		$offset = ( $page - 1 ) * self::PER_PAGE;

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT i.id, i.product_id, i.variation_id, i.variation_json, i.price_at_add, i.note, i.added_at
				FROM %i AS i INNER JOIN %i AS l ON l.id = i.list_id
				WHERE l.user_id = %d
				ORDER BY i.id ASC
				LIMIT %d OFFSET %d',
				Installer::items_table(),
				Installer::lists_table(),
				$user->ID,
				self::PER_PAGE,
				$offset
			)
		);

		$data = array();

		foreach ( $rows as $row ) {
			$product_id = $row->variation_id ? (int) $row->variation_id : (int) $row->product_id;
			$product    = wc_get_product( $product_id );
			$name       = $product ? $product->get_name() : sprintf(
				/* translators: %d: product ID. */
				__( 'Product #%d', 'keyideas-wishlist' ),
				$product_id
			);

			$fields = array(
				array(
					'name'  => __( 'Product', 'keyideas-wishlist' ),
					'value' => $name,
				),
				array(
					'name'  => __( 'Product ID', 'keyideas-wishlist' ),
					'value' => $product_id,
				),
			);

			$attributes = $row->variation_json ? json_decode( $row->variation_json, true ) : array();
			if ( is_array( $attributes ) && $attributes ) {
				$fields[] = array(
					'name'  => __( 'Options', 'keyideas-wishlist' ),
					'value' => implode( ', ', array_map( 'strval', $attributes ) ),
				);
			}

			if ( null !== $row->price_at_add ) {
				$fields[] = array(
					'name'  => __( 'Price when saved', 'keyideas-wishlist' ),
					'value' => wc_format_decimal( $row->price_at_add, wc_get_price_decimals() ),
				);
			}

			if ( isset( $row->note ) && '' !== (string) $row->note ) {
				$fields[] = array(
					'name'  => __( 'Note', 'keyideas-wishlist' ),
					'value' => (string) $row->note,
				);
			}

			$fields[] = array(
				'name'  => __( 'Date saved', 'keyideas-wishlist' ),
				'value' => get_date_from_gmt( $row->added_at ),
			);

			$data[] = array(
				'group_id'          => 'kiwl-wishlist',
				'group_label'       => __( 'Wishlist', 'keyideas-wishlist' ),
				'group_description' => __( 'Products saved to the wishlist.', 'keyideas-wishlist' ),
				'item_id'           => 'kiwl-item-' . (int) $row->id,
				'data'              => $fields,
			);
		}

		return array(
			'data' => $data,
			'done' => count( $rows ) < self::PER_PAGE,
		);
	}

	/**
	 * Delete every wishlist and the wishlist email log of the user with this email.
	 *
	 * @param string $email_address Email address.
	 * @param int    $page          Page, starting at 1. All lists go in one pass.
	 * @return array{items_removed: bool, items_retained: bool, messages: string[], done: bool}
	 */
	public static function erase( $email_address, $page = 1 ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Signature set by core.
		global $wpdb;

		$response = array(
			'items_removed'  => false,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);

		$user = get_user_by( 'email', $email_address );

		if ( ! $user ) {
			return $response;
		}

		$saved = (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM %i AS i INNER JOIN %i AS l ON l.id = i.list_id WHERE l.user_id = %d',
				Installer::items_table(),
				Installer::lists_table(),
				$user->ID
			)
		);

		Lists::delete_for_user( $user->ID );
		$emails = \KeyideasWishlist\Data\DataHooks::delete_email_log( $user->ID );

		$response['items_removed'] = $saved > 0 || $emails > 0;

		return $response;
	}

	/**
	 * Suggested text for Settings > Privacy.
	 *
	 * @return void
	 */
	public static function add_policy_content() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}

		$content = '<p class="privacy-policy-tutorial">' . esc_html__( 'Keyideas Wishlist stores the products shoppers save. Add the text below to your privacy policy and change it to fit your store.', 'keyideas-wishlist' ) . '</p>'
			. '<strong class="privacy-policy-tutorial">' . esc_html__( 'Suggested text:', 'keyideas-wishlist' ) . '</strong> '
			. '<p>' . esc_html__( 'When you add a product to your wishlist, we store the product, the options you chose, its price and the date. If you are logged in, the wishlist is linked to your account. If you are not logged in, we set a cookie named kiwl_guest that holds a random code to find your wishlist, and a cookie named kiwl_has_list that only tells the page a wishlist exists. They are not linked to your name or email and expire after 30 days. When you log in, the products move to your account and both cookies are removed.', 'keyideas-wishlist' ) . '</p>'
			. '<p>' . esc_html__( 'Anyone with your wishlist share link can see the products in it.', 'keyideas-wishlist' ) . '</p>';

		wp_add_privacy_policy_content( __( 'Keyideas Wishlist', 'keyideas-wishlist' ), wp_kses_post( $content ) );
	}
}
