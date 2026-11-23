<?php
/**
 * Plugin settings: defaults, schema and read access.
 *
 * @package KeyideasWishlist
 */

namespace KeyideasWishlist\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Reads the kiwl_settings option, merged over the defaults.
 */
class Settings {

	/**
	 * Option name.
	 */
	const OPTION = 'kiwl_settings';

	/**
	 * Hex colour with optional alpha (#rgb, #rgba, #rrggbb, #rrggbbaa).
	 */
	const COLOR_PATTERN = '#([0-9a-fA-F]{3,4}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})';

	/**
	 * Default settings. Every key the plugin reads must be listed here.
	 *
	 * Colours: an empty value means "use the theme colour" (or, for a hover
	 * colour, "same as normal").
	 *
	 * @return array<string, mixed>
	 */
	public static function get_defaults() {
		$defaults = array(
			// Button.
			'button_text_add'          => __( 'Add to wishlist', 'keyideas-wishlist' ),
			'button_text_added'        => __( 'View wishlist', 'keyideas-wishlist' ),
			'button_display'           => 'icon_text',
			'button_icon'              => 'heart',

			// Style.
			'use_theme_style'          => false,
			'icon_size'                => 18,
			'font_size'                => 0,
			'button_radius'            => 4,
			'border_width'             => 1,
			'icon_color'               => '#e2264d',
			'icon_color_hover'         => '',
			'text_color'               => '',
			'text_color_hover'         => '',
			'bg_color'                 => '',
			'bg_color_hover'           => '',
			'border_color'             => '',
			'border_color_hover'       => '',

			// Placement.
			'show_on_single'           => true,
			'single_position'          => 'after_add_to_cart',
			'show_on_loop'             => true,
			'loop_position'            => 'image_top_right',

			// Wishlist page.
			'wishlist_page_id'         => 0,
			'table_columns'            => array( 'image', 'name', 'price', 'stock', 'add_to_cart', 'remove' ),
			'share_enabled'            => true,
			'share_text'               => __( 'Share your wishlist', 'keyideas-wishlist' ),
			'share_networks'           => self::get_share_networks(),
			'remove_after_add_to_cart' => false,
			'redirect_to_cart'         => false,

			// General.
			'guest_enabled'            => true,
			'counter_show_zero'        => false,
			'delete_on_uninstall'      => false,
		);

		/**
		 * Filters the default settings.
		 *
		 * @param array $defaults Default settings.
		 */
		return apply_filters( 'kiwl_default_settings', $defaults );
	}

	/**
	 * All settings, saved values over defaults. On the storefront, texts come
	 * in the visitor's language when WPML or Polylang is active (Translations).
	 *
	 * @return array<string, mixed>
	 */
	public static function get_all() {
		return Translations::translate_settings( self::get_raw() );
	}

	/**
	 * All settings as saved, never translated. Unknown saved keys are dropped.
	 * Saving and the admin use these, so translations never overwrite the originals.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_raw() {
		$defaults = self::get_defaults();
		$saved    = get_option( self::OPTION, array() );

		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		return array_merge( $defaults, array_intersect_key( $saved, $defaults ) );
	}

	/**
	 * One setting.
	 *
	 * @param string $key      Setting key.
	 * @param mixed  $fallback Returned when the key is unknown.
	 * @return mixed
	 */
	public static function get( $key, $fallback = null ) {
		$settings = self::get_all();

		return array_key_exists( $key, $settings ) ? $settings[ $key ] : $fallback;
	}

	/**
	 * Save one or more settings. Values must already be sanitized.
	 *
	 * @param array<string, mixed> $values Settings to change.
	 * @return void
	 */
	public static function update( array $values ) {
		$settings = array_merge( self::get_stored_extra(), self::get_raw(), array_intersect_key( $values, self::get_defaults() ) );

		update_option( self::OPTION, $settings, true );
	}

	/**
	 * Saved keys this edition does not know, e.g. Pro settings while Lite runs.
	 * Saving and resetting keep them, so switching between Lite and Pro loses nothing.
	 *
	 * @return array<string, mixed>
	 */
	private static function get_stored_extra() {
		$saved = get_option( self::OPTION, array() );

		return is_array( $saved ) ? array_diff_key( $saved, self::get_defaults() ) : array();
	}

	/**
	 * Put every setting back to its default. The wishlist page is kept so its link keeps working.
	 *
	 * @return array<string, mixed> The settings after the reset.
	 */
	public static function reset() {
		$settings                     = self::get_defaults();
		$raw                          = self::get_raw();
		$settings['wishlist_page_id'] = absint( $raw['wishlist_page_id'] ?? 0 );

		update_option( self::OPTION, array_merge( self::get_stored_extra(), $settings ), true );

		/**
		 * Fires after the settings are reset to their defaults.
		 */
		do_action( 'kiwl_settings_reset' );

		return self::get_raw();
	}

	/**
	 * Allowed button icons.
	 *
	 * @return string[]
	 */
	public static function get_icons() {
		return Icons::get_keys();
	}

	/**
	 * Allowed button positions on the single product page.
	 *
	 * @return string[]
	 */
	public static function get_single_positions() {
		return array( 'before_add_to_cart', 'after_add_to_cart', 'after_title', 'after_summary' );
	}

	/**
	 * Allowed button positions in the shop grid.
	 *
	 * @return string[]
	 */
	public static function get_loop_positions() {
		return array( 'image_top_right', 'image_top_left', 'before_add_to_cart', 'after_add_to_cart' );
	}

	/**
	 * Share button keys a saved share_networks value may hold, in display order.
	 * The free plugin shows Copy link only (ShareLinks::get_enabled()); the other
	 * keys stay valid so a choice saved by Pro survives a save in the free plugin.
	 *
	 * @return string[]
	 */
	public static function get_share_networks() {
		return array( 'facebook', 'x', 'whatsapp', 'email', 'copy', 'native' );
	}

	/**
	 * Columns the wishlist table can show.
	 *
	 * @return string[]
	 */
	public static function get_table_columns() {
		return array( 'image', 'name', 'price', 'stock', 'date', 'add_to_cart', 'remove' );
	}

	/**
	 * JSON schema of the settings. The REST API validates and sanitizes saved values with it.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_schema() {
		$text = array(
			'type'      => 'string',
			'minLength' => 1,
			'maxLength' => 60,
		);

		$color = array(
			'type'    => 'string',
			'pattern' => '^' . self::COLOR_PATTERN . '$',
		);

		$optional_color = array(
			'type'    => 'string',
			'pattern' => '^(' . self::COLOR_PATTERN . ')?$',
		);

		$bool = array( 'type' => 'boolean' );

		$int = static function ( $min, $max, $description ) {
			return array(
				'type'        => 'integer',
				'minimum'     => $min,
				'maximum'     => $max,
				'description' => $description,
			);
		};

		$properties = array(
			// Button.
			'button_text_add'          => $text + array( 'description' => __( 'Button text before the product is saved.', 'keyideas-wishlist' ) ),
			'button_text_added'        => $text + array( 'description' => __( 'Button text after the product is saved.', 'keyideas-wishlist' ) ),
			'button_display'           => array(
				'type'        => 'string',
				'enum'        => array( 'icon_text', 'icon', 'text' ),
				'description' => __( 'Show icon and text, icon only or text only.', 'keyideas-wishlist' ),
			),
			'button_icon'              => array(
				'type'        => 'string',
				'enum'        => self::get_icons(),
				'description' => __( 'Button icon.', 'keyideas-wishlist' ),
			),

			// Style.
			'use_theme_style'          => $bool + array( 'description' => __( 'Use the theme button design instead of the style settings.', 'keyideas-wishlist' ) ),
			'icon_size'                => $int( 12, 48, __( 'Icon size in pixels.', 'keyideas-wishlist' ) ),
			'font_size'                => $int( 0, 32, __( 'Text size in pixels. 0 uses the theme size.', 'keyideas-wishlist' ) ),
			'button_radius'            => $int( 0, 50, __( 'Corner radius in pixels.', 'keyideas-wishlist' ) ),
			'border_width'             => $int( 0, 6, __( 'Border width in pixels.', 'keyideas-wishlist' ) ),
			'icon_color'               => $color + array( 'description' => __( 'Icon colour.', 'keyideas-wishlist' ) ),
			'icon_color_hover'         => $optional_color + array( 'description' => __( 'Icon colour on hover. Empty keeps the normal colour.', 'keyideas-wishlist' ) ),
			'text_color'               => $optional_color + array( 'description' => __( 'Text colour. Empty uses the theme colour.', 'keyideas-wishlist' ) ),
			'text_color_hover'         => $optional_color + array( 'description' => __( 'Text colour on hover. Empty keeps the normal colour.', 'keyideas-wishlist' ) ),
			'bg_color'                 => $optional_color + array( 'description' => __( 'Background colour. Empty means no background.', 'keyideas-wishlist' ) ),
			'bg_color_hover'           => $optional_color + array( 'description' => __( 'Background colour on hover. Empty keeps the normal colour.', 'keyideas-wishlist' ) ),
			'border_color'             => $optional_color + array( 'description' => __( 'Border colour. Empty means no border.', 'keyideas-wishlist' ) ),
			'border_color_hover'       => $optional_color + array( 'description' => __( 'Border colour on hover. Empty keeps the normal colour.', 'keyideas-wishlist' ) ),

			// Placement.
			'show_on_single'           => $bool + array( 'description' => __( 'Add the button to the single product page automatically. The shortcode and block work either way.', 'keyideas-wishlist' ) ),
			'single_position'          => array(
				'type'        => 'string',
				'enum'        => self::get_single_positions(),
				'description' => __( 'Button position on the single product page.', 'keyideas-wishlist' ),
			),
			'show_on_loop'             => $bool + array( 'description' => __( 'Add the button to the shop grid automatically. The shortcode and block work either way.', 'keyideas-wishlist' ) ),
			'loop_position'            => array(
				'type'        => 'string',
				'enum'        => self::get_loop_positions(),
				'description' => __( 'Button position in the shop grid.', 'keyideas-wishlist' ),
			),

			// Wishlist page.
			'wishlist_page_id'         => array(
				'type'        => 'integer',
				'minimum'     => 0,
				'description' => __( 'Page that shows the wishlist.', 'keyideas-wishlist' ),
			),
			'table_columns'            => array(
				'type'        => 'array',
				'items'       => array(
					'type' => 'string',
					'enum' => self::get_table_columns(),
				),
				'minItems'    => 1,
				'uniqueItems' => true,
				'description' => __( 'Columns of the wishlist table.', 'keyideas-wishlist' ),
			),
			'share_enabled'            => $bool + array( 'description' => __( 'Show share buttons on the wishlist page.', 'keyideas-wishlist' ) ),
			'share_text'               => array(
				'type'        => 'string',
				'maxLength'   => 60,
				'description' => __( 'Text before the share buttons. Empty hides it.', 'keyideas-wishlist' ),
			),
			'share_networks'           => array(
				'type'        => 'array',
				'items'       => array(
					'type' => 'string',
					'enum' => self::get_share_networks(),
				),
				'uniqueItems' => true,
				'description' => __( 'Share buttons to show.', 'keyideas-wishlist' ),
			),
			'remove_after_add_to_cart' => $bool + array( 'description' => __( 'Remove a product from the wishlist once it is added to the cart.', 'keyideas-wishlist' ) ),
			'redirect_to_cart'         => $bool + array( 'description' => __( 'Go to the cart page after adding a product to the cart from the wishlist.', 'keyideas-wishlist' ) ),

			// General.
			'guest_enabled'            => $bool + array( 'description' => __( 'Let visitors who are not logged in use the wishlist.', 'keyideas-wishlist' ) ),
			'counter_show_zero'        => $bool + array( 'description' => __( 'Show the header counter when the wishlist is empty.', 'keyideas-wishlist' ) ),
			'delete_on_uninstall'      => $bool + array( 'description' => __( 'Delete all wishlist data when the plugin is deleted.', 'keyideas-wishlist' ) ),
		);

		/**
		 * Filters the settings schema properties. Add a schema entry for every
		 * key added with the kiwl_default_settings filter.
		 *
		 * @param array $properties Schema properties keyed by setting.
		 */
		$properties = apply_filters( 'kiwl_settings_schema_properties', $properties );

		return array(
			'$schema'    => 'http://json-schema.org/draft-04/schema#',
			'title'      => 'kiwl-settings',
			'type'       => 'object',
			'properties' => $properties,
		);
	}
}
