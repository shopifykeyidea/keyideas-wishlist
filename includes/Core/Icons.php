<?php
/**
 * Wishlist button icons.
 *
 * @package KeyideasWishlist
 */

namespace KeyideasWishlist\Core;

defined( 'ABSPATH' ) || exit;

/**
 * The SVG icons a shop can pick for the wishlist button.
 *
 * Single source for PHP (frontend markup) and the admin app (passed in
 * window.kiwlSettings.icons). Each icon is a list of 24x24 stroke paths;
 * paths marked "fill" are filled in the "added" state.
 */
class Icons {

	/**
	 * All icons.
	 *
	 * @return array<string, array{label:string, paths:array<int, array{d:string, fill:bool}>}>
	 */
	public static function get_all() {
		return array(
			'heart'    => array(
				'label' => __( 'Heart', 'keyideas-wishlist' ),
				'paths' => array(
					array(
						'd'    => 'M12 20.5s-7.5-4.6-9.3-9.2C1.5 8.2 3.3 4.5 7 4.5c2.1 0 3.6 1.2 5 3 1.4-1.8 2.9-3 5-3 3.7 0 5.5 3.7 4.3 6.8-1.8 4.6-9.3 9.2-9.3 9.2z',
						'fill' => true,
					),
				),
			),
			'star'     => array(
				'label' => __( 'Star', 'keyideas-wishlist' ),
				'paths' => array(
					array(
						'd'    => 'M12 3.2l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17.2l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z',
						'fill' => true,
					),
				),
			),
			'bookmark' => array(
				'label' => __( 'Bookmark', 'keyideas-wishlist' ),
				'paths' => array(
					array(
						'd'    => 'M6 4.5a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1V21l-6-4-6 4z',
						'fill' => true,
					),
				),
			),
			'bag'      => array(
				'label' => __( 'Shopping bag', 'keyideas-wishlist' ),
				'paths' => array(
					array(
						'd'    => 'M5 8h14l-1.2 12.1a1 1 0 0 1-1 .9H7.2a1 1 0 0 1-1-.9z',
						'fill' => true,
					),
					array(
						'd'    => 'M9 10V7a3 3 0 0 1 6 0v3',
						'fill' => false,
					),
				),
			),
			'flag'     => array(
				'label' => __( 'Flag', 'keyideas-wishlist' ),
				'paths' => array(
					array(
						'd'    => 'M5 4h12.5L15 8.5l2.5 4.5H5z',
						'fill' => true,
					),
					array(
						'd'    => 'M5 21V3.5',
						'fill' => false,
					),
				),
			),
		);
	}

	/**
	 * Icon keys.
	 *
	 * @return string[]
	 */
	public static function get_keys() {
		return array_keys( self::get_all() );
	}

	/**
	 * Icons as a list for the admin app.
	 *
	 * @return array<int, array{key:string, label:string, paths:array}>
	 */
	public static function get_for_js() {
		$list = array();

		foreach ( self::get_all() as $key => $icon ) {
			$list[] = array( 'key' => $key ) + $icon;
		}

		return $list;
	}

	/**
	 * SVG markup of an icon. Unknown keys fall back to the heart.
	 *
	 * @param string $key    Icon key.
	 * @param bool   $filled Filled ("added") state. Paths that fill get class "kiwl-fill", so CSS can fill them too.
	 * @param int    $size   Width and height in pixels.
	 * @return string Escaped SVG markup.
	 */
	public static function svg( $key, $filled = false, $size = 24 ) {
		$icons = self::get_all();
		$icon  = isset( $icons[ $key ] ) ? $icons[ $key ] : $icons['heart'];
		$paths = '';

		foreach ( $icon['paths'] as $path ) {
			$paths .= sprintf(
				'<path d="%s"%s%s/>',
				esc_attr( $path['d'] ),
				$path['fill'] ? ' class="kiwl-fill"' : '',
				$filled && $path['fill'] ? ' fill="currentColor"' : ''
			);
		}

		return sprintf(
			'<svg class="kiwl-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="%1$d" height="%1$d" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%2$s</svg>',
			absint( $size ),
			$paths
		);
	}
}
