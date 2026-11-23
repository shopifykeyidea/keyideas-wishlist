<?php
/**
 * Share buttons for the wishlist page.
 *
 * @package KeyideasWishlist
 */

namespace KeyideasWishlist\Frontend;

defined( 'ABSPATH' ) || exit;

/**
 * Share buttons of the wishlist page: Copy link.
 */
class ShareLinks {

	/**
	 * Share buttons for a URL.
	 *
	 * @param string $url Share URL of the list.
	 * @return array<string, array{label:string, url:string, action:string, icon:string}> Network key => button.
	 */
	public static function get( $url ) {
		$links = array(
			'copy' => array(
				'label'  => __( 'Copy link', 'keyideas-wishlist' ),
				'url'    => $url,
				'action' => 'copy',
				'icon'   => 'link',
			),
		);

		

		// Only the buttons switched on, in the fixed order.
		$links = array_intersect_key( $links, array_flip( self::get_enabled() ) );

		/**
		 * Filters the share buttons on the wishlist page. Remove a key to hide a button.
		 *
		 * @param array  $links Network key => array( label, url, action, icon ).
		 * @param string $url   Share URL of the list.
		 */
		return apply_filters( 'kiwl_share_links', $links, $url );
	}

	/**
	 * Share buttons this site can offer. The free plugin has Copy link only;
	 * the admin app reads this (kiwlSettings.shareNetworks) to show the right choices.
	 *
	 * @return string[]
	 */
	public static function get_available() {
		$available = array( 'copy' );

		

		return $available;
	}

	/**
	 * Share buttons to show. The free plugin has Copy link only.
	 *
	 * @return string[]
	 */
	public static function get_enabled() {
		$enabled = array( 'copy' );

		

		return $enabled;
	}

	/**
	 * Dashicon of each share button. Same icons as the admin preview (src/admin/options.js SHARE_NETWORKS).
	 */
	const DASHICONS = array(
		'link'     => 'admin-links',
		
	);

	/**
	 * Icon markup of a share button. Needs the core "dashicons" style (enqueue_icons()).
	 *
	 * @param string $icon Icon key.
	 * @return string Escaped HTML.
	 */
	public static function icon( $icon ) {
		$dashicon = isset( self::DASHICONS[ $icon ] ) ? self::DASHICONS[ $icon ] : 'admin-links';

		return sprintf( '<span class="kiwl-share__icon dashicons dashicons-%s" aria-hidden="true"></span>', esc_attr( $dashicon ) );
	}

	/**
	 * Load the core Dashicons font, which WordPress loads on the front end only for logged-in users.
	 *
	 * @return void
	 */
	public static function enqueue_icons() {
		wp_enqueue_style( 'dashicons' );
	}
}
