<?php
/**
 * WPML and Polylang support.
 *
 * @package KeyideasWishlist
 */

namespace KeyideasWishlist\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Makes the texts typed in the settings translatable with WPML or Polylang,
 * and opens the wishlist page in the visitor's language. Nothing to set up:
 * it turns on when one of the two plugins is active and does nothing otherwise.
 *
 * Translatable settings are found from the settings schema: every string
 * setting without an enum or pattern (button texts, share text, and the texts
 * of any module that adds settings). They show in WPML > String Translation
 * and Polylang > Strings translations under "Keyideas Wishlist".
 *
 * Stored values stay in the site language. Only reads on the storefront
 * (Settings::get_all()) return translations; the admin always edits the originals.
 */
class Translations {

	/**
	 * WPML string context and Polylang group.
	 */
	const CONTEXT = 'Keyideas Wishlist';

	/**
	 * Option holding a hash of the strings last registered with WPML.
	 */
	const REGISTERED_OPTION = 'kiwl_i18n_registered';

	/**
	 * Translations already looked up: language => key => original => translation.
	 *
	 * @var array<string, array<string, array<string, string>>>
	 */
	private static $cache = array();

	/**
	 * Translatable keys => multiline, once per request.
	 *
	 * @var array<string, bool>|null
	 */
	private static $keys = null;

	/**
	 * True while the keys are being read, so a settings read inside the schema never loops.
	 *
	 * @var bool
	 */
	private static $reading_keys = false;

	/**
	 * Add the hooks.
	 *
	 * @return void
	 */
	public static function register() {
		add_filter( 'kiwl_wishlist_page_id', array( self::class, 'translate_page_id' ) );

		if ( is_admin() ) {
			// Polylang lists only the strings registered in the same admin request.
			add_action( 'init', array( self::class, 'register_polylang_strings' ), 20 );
			add_action( 'admin_init', array( self::class, 'maybe_register_wpml_strings' ) );
		}

		add_action( 'update_option_' . Settings::OPTION, array( self::class, 'register_wpml_strings' ) );
		add_action( 'add_option_' . Settings::OPTION, array( self::class, 'register_wpml_strings' ) );
	}

	/**
	 * Whether WPML is active.
	 *
	 * @return bool
	 */
	private static function has_wpml() {
		return defined( 'ICL_SITEPRESS_VERSION' );
	}

	/**
	 * Whether Polylang is active.
	 *
	 * @return bool
	 */
	private static function has_polylang() {
		return function_exists( 'pll__' ) && function_exists( 'pll_register_string' );
	}

	/**
	 * Whether translations apply to this request: a multilingual plugin is
	 * active and the request is not an admin screen.
	 *
	 * @return bool
	 */
	private static function applies() {
		return ( self::has_wpml() || self::has_polylang() ) && ( ! is_admin() || wp_doing_ajax() );
	}

	/**
	 * Translatable settings: string settings without an enum or pattern.
	 *
	 * @return array<string, bool> Key => whether the text has several lines.
	 */
	public static function get_keys() {
		if ( null !== self::$keys ) {
			return self::$keys;
		}

		if ( self::$reading_keys ) {
			return array();
		}

		self::$reading_keys = true;

		$keys   = array();
		$schema = Settings::get_schema();

		foreach ( (array) $schema['properties'] as $key => $property ) {
			if ( isset( $property['type'] ) && 'string' === $property['type'] && ! isset( $property['enum'] ) && ! isset( $property['pattern'] ) ) {
				$keys[ $key ] = isset( $property['format'] ) && 'textarea-field' === $property['format'];
			}
		}

		/**
		 * Filters which settings are translatable with WPML or Polylang.
		 *
		 * @param array<string, bool> $keys Setting key => whether the text has several lines.
		 */
		$keys               = (array) apply_filters( 'kiwl_translatable_settings', $keys );
		self::$reading_keys = false;

		// Modules add their settings while the plugin loads; keep the list only once all are in.
		if ( did_action( 'kiwl_loaded' ) ) {
			self::$keys = $keys;
		}

		return $keys;
	}

	/**
	 * Current language code.
	 *
	 * @return string Language code, or '' while it is not known yet.
	 */
	private static function current_language() {
		if ( self::has_wpml() ) {
			return (string) apply_filters( 'wpml_current_language', null ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML hook.
		}

		return function_exists( 'pll_current_language' ) ? (string) pll_current_language() : '';
	}

	/**
	 * Translate the text settings of a settings array.
	 *
	 * @param array<string, mixed> $settings Settings with original values.
	 * @return array<string, mixed>
	 */
	public static function translate_settings( $settings ) {
		if ( ! self::applies() ) {
			return $settings;
		}

		$language = self::current_language();

		foreach ( self::get_keys() as $key => $multiline ) {
			if ( ! isset( $settings[ $key ] ) || ! is_string( $settings[ $key ] ) || '' === $settings[ $key ] ) {
				continue;
			}

			$original = $settings[ $key ];

			if ( '' !== $language && isset( self::$cache[ $language ][ $key ][ $original ] ) ) {
				$settings[ $key ] = self::$cache[ $language ][ $key ][ $original ];
				continue;
			}

			$translated = self::translate( $key, $original );

			// Before the language is known the result may still change, so it is not kept.
			if ( '' !== $language ) {
				self::$cache[ $language ][ $key ][ $original ] = $translated;
			}

			$settings[ $key ] = $translated;
		}

		return $settings;
	}

	/**
	 * Translate one text.
	 *
	 * @param string $key      Setting key (the string name).
	 * @param string $original Original text.
	 * @return string
	 */
	private static function translate( $key, $original ) {
		if ( self::has_wpml() ) {
			$translated = apply_filters( 'wpml_translate_single_string', $original, self::CONTEXT, $key ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML hook.
		} else {
			$translated = pll__( $original );
		}

		return is_string( $translated ) && '' !== $translated ? $translated : $original;
	}

	/**
	 * Original texts to register: key => text, empty ones left out.
	 *
	 * @return array<string, string>
	 */
	private static function get_strings() {
		$settings = Settings::get_raw();
		$strings  = array();

		foreach ( array_keys( self::get_keys() ) as $key ) {
			if ( isset( $settings[ $key ] ) && is_string( $settings[ $key ] ) && '' !== trim( $settings[ $key ] ) ) {
				$strings[ $key ] = $settings[ $key ];
			}
		}

		return $strings;
	}

	/**
	 * Register the texts with Polylang (admin requests).
	 *
	 * @return void
	 */
	public static function register_polylang_strings() {
		if ( ! self::has_polylang() || self::has_wpml() ) {
			return;
		}

		$keys = self::get_keys();

		foreach ( self::get_strings() as $key => $text ) {
			pll_register_string( $key, $text, self::CONTEXT, ! empty( $keys[ $key ] ) );
		}
	}

	/**
	 * Register the texts with WPML when they changed since the last time,
	 * e.g. after an update or when a module with new texts was turned on.
	 *
	 * @return void
	 */
	public static function maybe_register_wpml_strings() {
		if ( ! self::has_wpml() ) {
			return;
		}

		$hash = md5( (string) wp_json_encode( self::get_strings() ) );

		if ( get_option( self::REGISTERED_OPTION ) !== $hash ) {
			self::register_wpml_strings();
		}
	}

	/**
	 * Register the texts with WPML. Runs when the settings are saved.
	 *
	 * @return void
	 */
	public static function register_wpml_strings() {
		if ( ! self::has_wpml() ) {
			return;
		}

		$strings = self::get_strings();

		foreach ( $strings as $key => $text ) {
			do_action( 'wpml_register_single_string', self::CONTEXT, $key, $text ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML hook.
		}

		update_option( self::REGISTERED_OPTION, md5( (string) wp_json_encode( $strings ) ), false );
	}

	/**
	 * Open the wishlist page in the visitor's language.
	 *
	 * @param int $page_id Wishlist page ID (site language).
	 * @return int
	 */
	public static function translate_page_id( $page_id ) {
		if ( ! $page_id || ! self::applies() ) {
			return $page_id;
		}

		if ( self::has_wpml() ) {
			$translated = apply_filters( 'wpml_object_id', $page_id, 'page', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML hook.
		} elseif ( function_exists( 'pll_get_post' ) ) {
			$translated = pll_get_post( $page_id );
		} else {
			$translated = 0;
		}

		$translated = absint( $translated );

		// Use the translation only when it is published; else keep the original page.
		return $translated && 'publish' === get_post_status( $translated ) ? $translated : $page_id;
	}
}
