<?php
/**
 * Header counter: [kiwl_counter].
 *
 * @package KeyideasWishlist
 */

namespace KeyideasWishlist\Frontend;

use KeyideasWishlist\Core\Icons;
use KeyideasWishlist\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * An icon with the number of saved products that links to the wishlist page.
 *
 * The markup always shows 0, so pages stay cacheable; the storefront script
 * fills in the visitor's count. With "Show when the wishlist is empty" off,
 * the counter stays hidden while the count is 0.
 */
class Counter {

	/**
	 * Add the hooks.
	 *
	 * @return void
	 */
	public static function register() {
		add_shortcode( 'kiwl_counter', array( self::class, 'shortcode' ) );
	}

	/**
	 * [kiwl_counter text="Wishlist"]. text is optional and shows next to the icon.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'text' => '',
			),
			$atts,
			'kiwl_counter'
		);

		return self::get_html( (string) $atts['text'] );
	}

	/**
	 * Counter markup.
	 *
	 * @param string $text      Optional text next to the icon.
	 * @param string $class_name Extra classes, e.g. from a block.
	 * @return string Escaped HTML.
	 */
	public static function get_html( $text = '', $class_name = '' ) {
		Assets::enqueue();

		$url     = WishlistPage::get_url();
		$classes = array( 'kiwl-counter', 'is-empty' );

		if ( ! Settings::get( 'counter_show_zero' ) ) {
			$classes[] = 'hide-when-empty';
		}

		if ( '' !== $class_name ) {
			$classes[] = $class_name;
		}

		$tag = '' !== $url ? 'a' : 'span';

		// Screen readers read the name, then the number: "Wishlist 3".
		$hidden_name  = '' === $text ? '<span class="kiwl-screen-reader-text">' . esc_html__( 'Wishlist', 'keyideas-wishlist' ) . '</span>' : '';
		$visible_name = '' !== $text ? '<span class="kiwl-counter__text">' . esc_html( $text ) . '</span>' : '';

		$html = sprintf(
			'<%1$s class="%2$s"%3$s>%4$s<span class="kiwl-counter__icon">%5$s<span class="kiwl-counter__count" data-kiwl-count>0</span></span>%6$s</%1$s>',
			$tag,
			esc_attr( implode( ' ', $classes ) ),
			'' !== $url ? ' href="' . esc_url( $url ) . '"' : '',
			$hidden_name,
			Icons::svg( (string) Settings::get( 'button_icon' ), false, 22 ),
			$visible_name
		);

		/**
		 * Filters the header counter markup.
		 *
		 * @param string $html Counter HTML.
		 * @param string $text Counter text.
		 */
		return apply_filters( 'kiwl_counter_html', $html, $text );
	}
}
