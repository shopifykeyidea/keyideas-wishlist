<?php
/**
 * The wishlist button.
 *
 * @package KeyideasWishlist
 */

namespace KeyideasWishlist\Frontend;

use KeyideasWishlist\Core\Icons;
use KeyideasWishlist\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Adds the button to product pages and the shop grid, and renders [kiwl_button].
 *
 * The markup is always the "not added" state, so pages stay cacheable. The
 * storefront script loads the visitor's saved products and marks the buttons.
 */
class Button {

	/**
	 * Single product hooks per position: array( hook, priority ).
	 *
	 * The two add-to-cart hooks sit inside the add-to-cart form, so the script
	 * finds the chosen variation there.
	 */
	const SINGLE_HOOKS = array(
		'after_title'        => array( 'woocommerce_single_product_summary', 6 ),
		'before_add_to_cart' => array( 'woocommerce_before_add_to_cart_button', 5 ),
		'after_add_to_cart'  => array( 'woocommerce_after_add_to_cart_button', 20 ),
		'after_summary'      => array( 'woocommerce_single_product_summary', 60 ),
	);

	/**
	 * Shop grid hooks per position: array( hook, priority ).
	 *
	 * Image positions use the hook before the product link opens: a button
	 * inside a link is invalid HTML. CSS places it over the image.
	 */
	const LOOP_HOOKS = array(
		'image_top_right'    => array( 'woocommerce_before_shop_loop_item', 5 ),
		'image_top_left'     => array( 'woocommerce_before_shop_loop_item', 5 ),
		'before_add_to_cart' => array( 'woocommerce_after_shop_loop_item', 9 ),
		'after_add_to_cart'  => array( 'woocommerce_after_shop_loop_item', 11 ),
	);

	/**
	 * Products that already got a button on the single product page.
	 *
	 * @var array<int, bool>
	 */
	private static $single_done = array();

	/**
	 * Block and side used for the single product page in block templates.
	 *
	 * @var array<string, array{0:string, 1:string}>
	 */
	private static $block_targets = array();

	/**
	 * Add the hooks.
	 *
	 * @return void
	 */
	public static function register() {
		add_shortcode( 'kiwl_button', array( self::class, 'shortcode' ) );
		add_action( 'wp', array( self::class, 'add_placement_hooks' ) );
	}

	/**
	 * Hook the button into the positions chosen in the settings.
	 *
	 * @return void
	 */
	public static function add_placement_hooks() {
		// Shown to everyone: when guests are off, a click asks the visitor to log in.
		if ( is_admin() ) {
			return;
		}

		if ( Settings::get( 'show_on_single' ) ) {
			$position = (string) Settings::get( 'single_position' );
			$hook     = isset( self::SINGLE_HOOKS[ $position ] ) ? self::SINGLE_HOOKS[ $position ] : self::SINGLE_HOOKS['after_add_to_cart'];

			// Block themes run woocommerce_single_product_summary in one place, before the
			// excerpt, so it cannot position the button; block filters do it there instead.
			// The add-to-cart hooks still run inside the form in both kinds of theme.
			$summary_hook = 'woocommerce_single_product_summary' === $hook[0];

			if ( ! $summary_hook || ! wp_is_block_theme() ) {
				add_action( $hook[0], array( self::class, 'render_single' ), $hook[1] );
			}

			// Out-of-stock and unpurchasable products have no add-to-cart form; show the button after the price instead.
			if ( ! wp_is_block_theme() && in_array( $position, array( 'before_add_to_cart', 'after_add_to_cart' ), true ) ) {
				add_action( 'woocommerce_single_product_summary', array( self::class, 'render_single' ), 31 );
			}
		}

		if ( Settings::get( 'show_on_loop' ) ) {
			$position = (string) Settings::get( 'loop_position' );
			$hook     = isset( self::LOOP_HOOKS[ $position ] ) ? self::LOOP_HOOKS[ $position ] : self::LOOP_HOOKS['image_top_right'];

			add_action( $hook[0], array( self::class, 'render_loop' ), $hook[1] );
		}

		self::add_block_placement();
	}

	/**
	 * Same positions for block templates (block themes) and product blocks,
	 * which do not run the classic WooCommerce hooks above.
	 *
	 * @return void
	 */
	private static function add_block_placement() {
		if ( Settings::get( 'show_on_single' ) ) {
			$single   = array(
				'after_title'        => array( 'core/post-title', 'after' ),
				'before_add_to_cart' => array( 'woocommerce/add-to-cart-form', 'before' ),
				'after_add_to_cart'  => array( 'woocommerce/add-to-cart-form', 'after' ),
				'after_summary'      => array( 'woocommerce/product-meta', 'after' ),
			);
			$position = (string) Settings::get( 'single_position' );
			$target   = isset( $single[ $position ] ) ? $single[ $position ] : $single['after_add_to_cart'];

			self::$block_targets['single'] = $target;

			add_filter( 'render_block_' . $target[0], array( self::class, 'filter_single_block' ), 10, 3 );

			// The newer blockified form has no classic hooks; place the button around it too.
			if ( 'woocommerce/add-to-cart-form' === $target[0] ) {
				add_filter( 'render_block_woocommerce/add-to-cart-with-options', array( self::class, 'filter_single_block' ), 10, 3 );
				// No form for out-of-stock products: show the button after the price instead.
				add_filter( 'render_block_woocommerce/product-price', array( self::class, 'filter_single_price' ), 10, 3 );
			}
		}

		if ( Settings::get( 'show_on_loop' ) ) {
			$position = (string) Settings::get( 'loop_position' );

			if ( 0 === strpos( $position, 'image_top_' ) ) {
				add_filter( 'render_block_woocommerce/product-image', array( self::class, 'filter_loop_image' ), 10, 3 );
			} else {
				add_filter( 'render_block_woocommerce/product-button', array( self::class, 'filter_loop_button' ), 10, 3 );
			}
		}
	}

	/**
	 * Main product of the product page, when this block belongs to it.
	 *
	 * @param \WP_Block|null $instance Block instance.
	 * @return \WC_Product|null
	 */
	private static function main_product_for_block( $instance ) {
		if ( ! is_product() ) {
			return null;
		}

		$main_id = (int) get_queried_object_id();
		$post_id = $instance instanceof \WP_Block && ! empty( $instance->context['postId'] ) ? (int) $instance->context['postId'] : $main_id;

		if ( $post_id !== $main_id || isset( self::$single_done[ $main_id ] ) ) {
			return null;
		}

		$product = wc_get_product( $main_id );

		return $product ? $product : null;
	}

	/**
	 * Place the single product button before or after a block of the product page.
	 *
	 * @param string         $content  Block HTML.
	 * @param array          $parsed   Parsed block.
	 * @param \WP_Block|null $instance Block instance.
	 * @return string
	 */
	public static function filter_single_block( $content, $parsed, $instance = null ) {
		$product = self::main_product_for_block( $instance );

		// The classic form hooks inside the block may have placed it already.
		if ( ! $product || '' === trim( $content ) ) {
			return $content;
		}

		self::$single_done[ $product->get_id() ] = true;

		$button = '<div class="kiwl-block-placement">' . self::get_html( $product, array( 'context' => 'single' ) ) . '</div>';

		return 'before' === self::$block_targets['single'][1] ? $button . $content : $content . $button;
	}

	/**
	 * Out-of-stock products have no add-to-cart form: show the button after the price.
	 *
	 * @param string         $content  Block HTML.
	 * @param array          $parsed   Parsed block.
	 * @param \WP_Block|null $instance Block instance.
	 * @return string
	 */
	public static function filter_single_price( $content, $parsed, $instance = null ) {
		$product = self::main_product_for_block( $instance );

		if ( ! $product || $product->is_type( 'variable' ) || ( $product->is_purchasable() && $product->is_in_stock() ) ) {
			return $content;
		}

		self::$single_done[ $product->get_id() ] = true;

		return $content . '<div class="kiwl-block-placement">' . self::get_html( $product, array( 'context' => 'single' ) ) . '</div>';
	}

	/**
	 * Product block in a list: product of the block context.
	 *
	 * On shop and category pages of block themes, WooCommerce runs the classic
	 * loop hooks for the inherited Product Collection, so render_loop() already
	 * placed the button there: skip those blocks.
	 *
	 * @param array          $parsed   Parsed block.
	 * @param \WP_Block|null $instance Block instance.
	 * @return \WC_Product|null
	 */
	private static function loop_product_for_block( $parsed, $instance ) {
		if ( ! $instance instanceof \WP_Block || empty( $instance->context['postId'] ) ) {
			return null;
		}

		if ( ! empty( $parsed['attrs']['isInherited'] ) && ( is_shop() || is_product_taxonomy() ) ) {
			return null;
		}

		$product = wc_get_product( (int) $instance->context['postId'] );

		return $product ? $product : null;
	}

	/**
	 * Product Collection: icon over the product image.
	 *
	 * @param string         $content  Block HTML.
	 * @param array          $parsed   Parsed block.
	 * @param \WP_Block|null $instance Block instance.
	 * @return string
	 */
	public static function filter_loop_image( $content, $parsed, $instance = null ) {
		$product = self::loop_product_for_block( $parsed, $instance );
		$close   = strrpos( $content, '</div>' );

		if ( ! $product || false === $close ) {
			return $content;
		}

		$side    = 'image_top_left' === Settings::get( 'loop_position' ) ? 'left' : 'right';
		$overlay = self::get_html(
			$product,
			array(
				'context' => 'loop',
				'overlay' => $side,
			)
		);

		// Inside the image wrapper, after the product link: a button inside a link is invalid HTML.
		return substr( $content, 0, $close ) . $overlay . substr( $content, $close );
	}

	/**
	 * Product Collection: button before or after the Add to cart button.
	 *
	 * @param string         $content  Block HTML.
	 * @param array          $parsed   Parsed block.
	 * @param \WP_Block|null $instance Block instance.
	 * @return string
	 */
	public static function filter_loop_button( $content, $parsed, $instance = null ) {
		$product = self::loop_product_for_block( $parsed, $instance );

		if ( ! $product ) {
			return $content;
		}

		$button = '<div class="kiwl-block-placement">' . self::get_html( $product, array( 'context' => 'loop' ) ) . '</div>';

		return 'before_add_to_cart' === Settings::get( 'loop_position' ) ? $button . $content : $content . $button;
	}

	/**
	 * Print the button on the single product page, once per product.
	 *
	 * @return void
	 */
	public static function render_single() {
		global $product;

		if ( ! $product instanceof \WC_Product || ! is_product() ) {
			return;
		}

		// Only the main product, not related or upsell products drawn with the same hooks.
		if ( (int) get_queried_object_id() !== $product->get_id() || isset( self::$single_done[ $product->get_id() ] ) ) {
			return;
		}

		self::$single_done[ $product->get_id() ] = true;

		echo wp_kses( self::get_html( $product, array( 'context' => 'single' ) ), self::get_allowed_html() );
	}

	/**
	 * Tags and attributes the button may hold when it is printed: post HTML plus
	 * the button's own attributes and the SVG icon.
	 *
	 * @return array<string, array<string, bool>>
	 */
	private static function get_allowed_html() {
		static $allowed = null;

		if ( null !== $allowed ) {
			return $allowed;
		}

		$allowed = wp_kses_allowed_html( 'post' );

		$allowed['button'] = array_merge(
			isset( $allowed['button'] ) ? $allowed['button'] : array(),
			array(
				'type'          => true,
				'class'         => true,
				'title'         => true,
				'data-*'        => true,
				'aria-pressed'  => true,
				'aria-disabled' => true,
				'aria-label'    => true,
			)
		);

		$allowed['svg'] = array(
			'class'           => true,
			'xmlns'           => true,
			'viewbox'         => true,
			'width'           => true,
			'height'          => true,
			'fill'            => true,
			'stroke'          => true,
			'stroke-width'    => true,
			'stroke-linecap'  => true,
			'stroke-linejoin' => true,
			'aria-hidden'     => true,
			'focusable'       => true,
		);

		$allowed['path'] = array(
			'd'     => true,
			'class' => true,
			'fill'  => true,
		);

		return $allowed;
	}

	/**
	 * Print the button in the shop grid.
	 *
	 * @return void
	 */
	public static function render_loop() {
		global $product;

		if ( ! $product instanceof \WC_Product ) {
			return;
		}

		$position = (string) Settings::get( 'loop_position' );
		$overlay  = 0 === strpos( $position, 'image_top_' ) ? substr( $position, strlen( 'image_top_' ) ) : '';
		$args     = array(
			'context' => 'loop',
			'overlay' => $overlay,
		);

		if ( '' !== $overlay ) {
			echo wp_kses( self::get_html( $product, $args ), self::get_allowed_html() );
			return;
		}

		// Own line above or below the Add to cart button, with space between them.
		printf(
			'<div class="kiwl-loop-placement %1$s">%2$s</div>',
			'before_add_to_cart' === $position ? 'is-before' : 'is-after',
			wp_kses( self::get_html( $product, $args ), self::get_allowed_html() )
		);
	}

	/**
	 * [kiwl_button]. Every attribute is optional; a missing or invalid one falls back to the settings.
	 *
	 * - product_id  Product to save. Default: the current product.
	 * - text        Text before the product is saved.
	 * - added_text  Text after the product is saved.
	 * - display     icon_text, icon or text.
	 * - icon        One of the button icons (heart, star, bookmark, ...), a Dashicon
	 *               (dashicons-star-filled), icon font classes the theme loads
	 *               (fa-solid fa-heart), or the URL of an SVG/PNG file on this site
	 *               (it takes the icon colour). Files from other sites are ignored.
	 *               An SVG between [kiwl_button] and [/kiwl_button] works too.
	 * - theme_style yes or no: look like the theme's buttons.
	 *
	 * Example: [kiwl_button display="icon" icon="star"]
	 *
	 * @param array|string $atts    Shortcode attributes.
	 * @param string|null  $content SVG markup for the icon (enclosing form).
	 * @return string
	 */
	public static function shortcode( $atts, $content = null ) {
		$atts = shortcode_atts(
			array(
				'product_id'  => 0,
				'text'        => '',
				'added_text'  => '',
				'display'     => '',
				'icon'        => '',
				'theme_style' => '',
			),
			$atts,
			'kiwl_button'
		);

		$product_id = absint( $atts['product_id'] );

		if ( ! $product_id ) {
			$current    = $GLOBALS['product'] ?? null;
			$product_id = $current instanceof \WC_Product ? $current->get_id() : get_the_ID();
		}

		$item = $product_id ? wc_get_product( $product_id ) : null;

		if ( ! $item ) {
			return '';
		}

		$args = array( 'context' => 'shortcode' );

		$text = sanitize_text_field( (string) $atts['text'] );
		if ( '' !== $text ) {
			$args['text'] = $text;
		}

		$added_text = sanitize_text_field( (string) $atts['added_text'] );
		if ( '' !== $added_text ) {
			$args['added_text'] = $added_text;
		}

		$display = sanitize_key( (string) $atts['display'] );
		if ( in_array( $display, array( 'icon_text', 'icon', 'text' ), true ) ) {
			$args['display'] = $display;
		}

		$icon_html = self::custom_icon_html( (string) $atts['icon'], (string) $content );
		if ( '' !== $icon_html ) {
			$args['icon_html'] = $icon_html;
		} else {
			$icon = sanitize_key( (string) $atts['icon'] );
			if ( in_array( $icon, Icons::get_keys(), true ) ) {
				$args['icon'] = $icon;
			}
		}

		$theme_style = strtolower( trim( (string) $atts['theme_style'] ) );
		if ( in_array( $theme_style, array( 'yes', 'no', '1', '0', 'true', 'false' ), true ) ) {
			$args['theme_style'] = in_array( $theme_style, array( 'yes', '1', 'true' ), true );
		}

		return self::get_html( $item, $args );
	}

	/**
	 * Icon markup for a shortcode icon that is not one of the built-in icons.
	 *
	 * @param string $icon    icon attribute.
	 * @param string $content Shortcode content (an SVG).
	 * @return string Escaped HTML, or '' to use a built-in icon.
	 */
	private static function custom_icon_html( $icon, $content ) {
		// An SVG between the tags.
		$svg = self::sanitize_svg( $content );
		if ( '' !== $svg ) {
			return $svg;
		}

		$icon = trim( $icon );

		if ( '' === $icon || in_array( sanitize_key( $icon ), Icons::get_keys(), true ) ) {
			return '';
		}

		// A Dashicon: "dashicons-star-filled" or "dashicons dashicons-star-filled".
		if ( preg_match( '/(?:^|\s)(dashicons-[a-z0-9-]+)\s*$/', $icon, $match ) ) {
			wp_enqueue_style( 'dashicons' );

			return sprintf( '<span class="kiwl-icon-font dashicons %s" aria-hidden="true"></span>', esc_attr( $match[1] ) );
		}

		// An image file.
		if ( preg_match( '#^(https?:)?//|^/#', $icon ) ) {
			$url = esc_url( $icon, array( 'http', 'https' ) );

			if ( '' === $url || ! preg_match( '/\.(svg|png|webp|gif)(\?.*)?$/i', $icon ) ) {
				return '';
			}

			// Only files on this site: the plugin loads nothing from other sites.
			$host = wp_parse_url( $url, PHP_URL_HOST );
			$home = wp_parse_url( home_url(), PHP_URL_HOST );

			if ( false === $host || ( $host && strtolower( $host ) !== strtolower( (string) $home ) ) ) {
				return '';
			}

			// A mask in the icon colour, so it changes colour like the built-in icons.
			return sprintf( '<span class="kiwl-icon-mask" style="%s" aria-hidden="true"></span>', esc_attr( '--kiwl-mask:url("' . $url . '")' ) );
		}

		// Icon font classes the theme or another plugin loads (Font Awesome and the like).
		// Each must be a plain class name, and at least one must look like an icon class (have a dash).
		$classes = preg_split( '/\s+/', $icon );

		foreach ( $classes as $class ) {
			if ( ! preg_match( '/^[a-zA-Z][a-zA-Z0-9_-]*$/', $class ) ) {
				return '';
			}
		}

		if ( ! preg_grep( '/-/', $classes ) ) {
			return '';
		}

		return sprintf( '<i class="kiwl-icon-font %s" aria-hidden="true"></i>', esc_attr( implode( ' ', $classes ) ) );
	}

	/**
	 * Keep only safe SVG markup.
	 *
	 * @param string $content Markup that should be an SVG.
	 * @return string Clean SVG, or '' when there is none.
	 */
	private static function sanitize_svg( $content ) {
		// wpautop may wrap shortcode content in paragraphs and line breaks.
		$content = trim( preg_replace( '#</?p>|<br\s*/?>#i', '', $content ) );

		if ( 0 !== stripos( $content, '<svg' ) ) {
			return '';
		}

		$shape = array(
			'd'               => true,
			'fill'            => true,
			'fill-rule'       => true,
			'clip-rule'       => true,
			'stroke'          => true,
			'stroke-width'    => true,
			'stroke-linecap'  => true,
			'stroke-linejoin' => true,
			'opacity'         => true,
			'transform'       => true,
			'cx'              => true,
			'cy'              => true,
			'r'               => true,
			'rx'              => true,
			'ry'              => true,
			'x'               => true,
			'y'               => true,
			'x1'              => true,
			'y1'              => true,
			'x2'              => true,
			'y2'              => true,
			'width'           => true,
			'height'          => true,
			'points'          => true,
		);

		$allowed = array(
			'svg'      => array(
				'xmlns'           => true,
				'viewbox'         => true,
				'width'           => true,
				'height'          => true,
				'fill'            => true,
				'stroke'          => true,
				'stroke-width'    => true,
				'stroke-linecap'  => true,
				'stroke-linejoin' => true,
				'class'           => true,
			),
			'g'        => $shape,
			'path'     => $shape,
			'circle'   => $shape,
			'ellipse'  => $shape,
			'rect'     => $shape,
			'line'     => $shape,
			'polyline' => $shape,
			'polygon'  => $shape,
		);

		$svg = trim( wp_kses( $content, $allowed ) );

		// No url() values: they could load a file from another site, and an icon needs none.
		$svg = preg_replace( '/\s[a-z-]+\s*=\s*(?:"[^"]*url\s*\([^"]*"|\'[^\']*url\s*\([^\']*\')/i', '', $svg );

		// Text left over from removed tags (e.g. the body of a script tag) has no place in an icon.
		$svg = preg_replace( '/>[^<]*[^<\s][^<]*</', '><', $svg );

		if ( 0 !== stripos( $svg, '<svg' ) ) {
			return '';
		}

		// Decorative: the button has its own label.
		return preg_replace( '/^<svg/i', '<svg aria-hidden="true" focusable="false"', $svg, 1 );
	}

	/**
	 * Button markup.
	 *
	 * @param \WC_Product $product Product. A variation is saved as that variation.
	 * @param array       $args {
	 *     Optional.
	 *
	 *     @type string $context     single, loop, shortcode or block.
	 *     @type string $overlay     '' or "left"/"right": icon over the product image.
	 *     @type string $text        Text before saving. Default: setting.
	 *     @type string $added_text  Text after saving. Default: setting.
	 *     @type string $display     icon_text, icon or text. Default: setting.
	 *     @type string $icon        Icon key. Default: setting.
	 *     @type string $icon_html   Ready, escaped icon markup (custom shortcode icon). Wins over $icon.
	 *     @type bool   $theme_style Theme button look. Default: setting.
	 * }
	 * @return string Escaped HTML.
	 */
	public static function get_html( $product, $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'context' => 'shortcode',
				'overlay' => '',
			)
		);

		$variation_id = 0;
		$product_id   = $product->get_id();

		if ( $product->is_type( 'variation' ) ) {
			$variation_id = $product_id;
			$product_id   = $product->get_parent_id();
		}

		// Cannot be saved until the visitor enters the password.
		if ( post_password_required( $product_id ) ) {
			return '';
		}

		// Each value: the argument when given (shortcode), else the setting.
		$settings   = Settings::get_all();
		$overlay    = in_array( $args['overlay'], array( 'left', 'right' ), true ) ? $args['overlay'] : '';
		$display    = isset( $args['display'] ) ? $args['display'] : $settings['button_display'];
		$display    = $overlay ? 'icon' : $display;
		$themed     = ( isset( $args['theme_style'] ) ? (bool) $args['theme_style'] : (bool) $settings['use_theme_style'] ) && ! $overlay;
		$text       = isset( $args['text'] ) ? $args['text'] : $settings['button_text_add'];
		$added_text = isset( $args['added_text'] ) ? $args['added_text'] : $settings['button_text_added'];
		$icon_key   = isset( $args['icon'] ) ? $args['icon'] : $settings['button_icon'];

		// A variable product on its own page waits for the shopper to pick a variation.
		$needs_variation = 'single' === $args['context'] && $product->is_type( 'variable' );

		$classes = array( 'kiwl-button' );

		if ( $overlay ) {
			$classes[] = 'kiwl-button--overlay';
			$classes[] = 'is-' . $overlay;
		}
		if ( 'icon' === $display ) {
			$classes[] = 'is-icon-only';
		}
		if ( $themed ) {
			$classes[] = 'kiwl-button--theme';
			$classes[] = 'button';
			$classes[] = function_exists( 'wc_wp_theme_get_element_class_name' ) ? wc_wp_theme_get_element_class_name( 'button' ) : '';
		} elseif ( '' !== $settings['bg_color'] || '' !== $settings['border_color'] ) {
			$classes[] = 'has-box';
		}

		$icon_markup = ! empty( $args['icon_html'] ) ? $args['icon_html'] : Icons::svg( $icon_key, false, (int) $settings['icon_size'] );
		$icon        = 'text' === $display ? '' : '<span class="kiwl-button__icon">' . $icon_markup . '</span>';
		$label       = 'icon' === $display ? '' : '<span class="kiwl-button__text">' . esc_html( $text ) . '</span>';

		$attributes = array(
			'type'              => 'button',
			'class'             => implode( ' ', array_filter( $classes ) ),
			'data-product-id'   => $product_id,
			'data-variation-id' => $variation_id,
			'data-context'      => $args['context'],
			'data-product-name' => $product->get_name(),
			'data-text-add'     => $text,
			'data-text-added'   => $added_text,
			'aria-pressed'      => 'false',
			/* translators: 1: button text, e.g. "Add to wishlist", 2: product name. */
			'aria-label'        => sprintf( __( '%1$s: %2$s', 'keyideas-wishlist' ), $text, $product->get_name() ),
		);

		if ( 'icon' === $display ) {
			$attributes['title'] = $text;
		}

		if ( $needs_variation ) {
			$attributes['data-needs-variation'] = '1';
			$attributes['aria-disabled']        = 'true';
		}

		$html = '<button';
		foreach ( $attributes as $name => $value ) {
			$html .= sprintf( ' %s="%s"', esc_attr( $name ), esc_attr( (string) $value ) );
		}
		$html .= '>' . $icon . $label . '</button>';

		if ( $overlay ) {
			$html = '<div class="kiwl-overlay is-' . esc_attr( $overlay ) . '">' . $html . '</div>';
		}

		Assets::enqueue();

		/**
		 * Filters the wishlist button markup.
		 *
		 * @param string      $html    Button HTML.
		 * @param \WC_Product $product Product.
		 * @param array       $args    Render arguments.
		 */
		return apply_filters( 'kiwl_button_html', $html, $product, $args );
	}
}
