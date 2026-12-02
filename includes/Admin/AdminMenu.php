<?php
/**
 * Admin menu and the React admin app.
 *
 * @package KeyideasWishlist
 */

namespace KeyideasWishlist\Admin;

use KeyideasWishlist\Core\Icons;
use KeyideasWishlist\Core\Settings;
use KeyideasWishlist\Rest\AdminRoutes;

defined( 'ABSPATH' ) || exit;

/**
 * Adds the "Keyideas Wishlist" menu and loads the admin app only on that page.
 */
class AdminMenu {

	/**
	 * Menu slug.
	 */
	const SLUG = 'keyideas-wishlist';

	/**
	 * Script and style handle.
	 */
	const HANDLE = 'kiwl-admin';

	/**
	 * Hook suffix of the menu page, set by add_menu_page().
	 *
	 * @var string
	 */
	private static $hook_suffix = '';

	/**
	 * Add the hooks.
	 *
	 * @return void
	 */
	public static function register() {
		add_action( 'admin_menu', array( self::class, 'add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
		add_filter( 'submenu_file', array( self::class, 'highlight_submenu' ) );
		add_filter( 'plugin_action_links_' . KIWL_PLUGIN_BASENAME, array( self::class, 'add_action_links' ) );
	}

	/**
	 * Admin page URL, optionally on a tab.
	 *
	 * @param string $tab Tab name: dashboard, settings or help.
	 * @return string
	 */
	public static function get_url( $tab = '' ) {
		$args = array( 'page' => self::SLUG );

		if ( '' !== $tab ) {
			$args['tab'] = $tab;
		}

		return add_query_arg( $args, admin_url( 'admin.php' ) );
	}

	/**
	 * Support page linked from the admin header and the Help tab.
	 *
	 * @return string
	 */
	public static function get_support_url() {
		/**
		 * Filters the support URL of the admin header and the Help tab.
		 *
		 * @param string $url Support URL.
		 */
		return (string) apply_filters( 'kiwl_support_url', 'https://www.keyideasinfotech.com/contact-us/' );
	}

	/**
	 * Extra links and the plan badge of the admin header.
	 *
	 * @return array{links: array<int, array{name: string, title: string, url: string}>, plan: array{name: string, url: string}|null}
	 */
	public static function get_header_extras() {
		$links = array();

		/**
		 * Filters extra external links in the admin header, after Support. They open in a new tab.
		 *
		 * @param array $links Each: name, title, url.
		 */
		foreach ( (array) apply_filters( 'kiwl_admin_header_external_links', array() ) as $link ) {
			if ( is_array( $link ) && ! empty( $link['title'] ) && ! empty( $link['url'] ) ) {
				$links[] = array(
					'name'  => isset( $link['name'] ) ? sanitize_key( $link['name'] ) : '',
					'title' => (string) $link['title'],
					'url'   => esc_url_raw( $link['url'] ),
				);
			}
		}

		/**
		 * Filters the plan badge at the end of the admin header links. Null hides it.
		 *
		 * @param array|null $plan Keys: name, url (empty url = no link).
		 */
		$plan = apply_filters( 'kiwl_admin_header_plan', null );

		if ( is_array( $plan ) && ! empty( $plan['name'] ) ) {
			$plan = array(
				'name' => (string) $plan['name'],
				'url'  => empty( $plan['url'] ) ? '' : esc_url_raw( $plan['url'] ),
			);
		} else {
			$plan = null;
		}

		return array(
			'links' => $links,
			'plan'  => $plan,
		);
	}

	/**
	 * Admin header links as HTML, for pages rendered in PHP. Same markup as the React header.
	 *
	 * @return string
	 */
	public static function get_header_links_html() {
		$extras   = self::get_header_extras();
		$external = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M14 4h6v6"></path><path d="M20 4l-9 9"></path><path d="M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"></path></svg>';
		$links    = array_merge(
			array(
				array(
					'title' => __( 'Support', 'keyideas-wishlist' ),
					'url'   => self::get_support_url(),
				),
			),
			$extras['links']
		);
		$html     = '<div class="kiwl-header__links">';

		foreach ( $links as $link ) {
			$html .= sprintf(
				'<a class="kiwl-header__link" href="%1$s" target="_blank" rel="noopener noreferrer">%2$s%3$s<span class="screen-reader-text">%4$s</span></a>',
				esc_url( $link['url'] ),
				esc_html( $link['title'] ),
				$external,
				esc_html__( '(opens in a new tab)', 'keyideas-wishlist' )
			);
		}

		if ( $extras['plan'] ) {
			$badge = '<span class="kiwl-header__plan-dot" aria-hidden="true"></span>' . esc_html( $extras['plan']['name'] );
			$html .= '' !== $extras['plan']['url']
				? sprintf( '<a class="kiwl-header__plan" href="%1$s">%2$s</a>', esc_url( $extras['plan']['url'] ), $badge )
				: '<span class="kiwl-header__plan">' . $badge . '</span>';
		}

		return $html . '</div>';
	}

	/**
	 * URL of the brand icon shown in the admin header.
	 *
	 * @return string
	 */
	public static function get_logo_url() {
		return KIWL_PLUGIN_URL . 'assets/images/wishlist-icon.png';
	}

	/**
	 * Menu icon: the wishlist icon as an SVG data URI, so WordPress colours it like the other menu icons.
	 *
	 * @return string
	 */
	private static function get_menu_icon() {
		$file = KIWL_PLUGIN_PATH . 'assets/images/wishlist-icon.svg';
		$svg  = file_exists( $file ) ? file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file of this plugin.

		if ( ! $svg ) {
			return 'dashicons-heart';
		}

		// WordPress recolours only base64 SVG menu icons.
		return 'data:image/svg+xml;base64,' . base64_encode( $svg ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Data URI for the menu icon, as add_menu_page() documents.
	}

	/**
	 * Add the top-level menu.
	 *
	 * @return void
	 */
	public static function add_menu() {
		self::$hook_suffix = (string) add_menu_page(
			__( 'Keyideas Wishlist', 'keyideas-wishlist' ),
			__( 'Keyideas Wishlist', 'keyideas-wishlist' ),
			'manage_woocommerce',
			self::SLUG,
			array( self::class, 'render' ),
			self::get_menu_icon(),
			58.5 // After the WooCommerce block (WooCommerce 55.5 … Marketing 58), before Appearance (60).
		);

		// Same slug as the parent, so it renames the automatic first item.
		add_submenu_page(
			self::SLUG,
			__( 'Dashboard', 'keyideas-wishlist' ),
			__( 'Dashboard', 'keyideas-wishlist' ),
			'manage_woocommerce',
			self::SLUG,
			array( self::class, 'render' )
		);

		// No callback: WordPress then uses the slug as a plain link to the tab.
		foreach ( self::get_submenu_tabs() as $tab => $title ) {
			add_submenu_page(
				self::SLUG,
				$title,
				$title,
				'manage_woocommerce',
				self::get_submenu_slug( $tab )
			);
		}
	}

	/**
	 * Tabs that get their own submenu item, after Dashboard.
	 *
	 * @return array<string, string> Tab name => menu title.
	 */
	private static function get_submenu_tabs() {
		return array(
			'settings' => __( 'Settings', 'keyideas-wishlist' ),
			'help'     => __( 'Help', 'keyideas-wishlist' ),
		);
	}

	/**
	 * Submenu slug of a tab, a link relative to wp-admin/.
	 *
	 * @param string $tab Tab name.
	 * @return string
	 */
	private static function get_submenu_slug( $tab ) {
		return 'admin.php?page=' . self::SLUG . '&tab=' . $tab;
	}

	/**
	 * Highlight the submenu item of the open tab.
	 *
	 * @param string|null $submenu_file Current submenu item.
	 * @return string|null
	 */
	public static function highlight_submenu( $submenu_file ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reads which page is open; nothing is saved.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( self::SLUG !== $page ) {
			return $submenu_file;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reads which tab is open; nothing is saved.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';

		return array_key_exists( $tab, self::get_submenu_tabs() ) ? self::get_submenu_slug( $tab ) : self::SLUG;
	}

	/**
	 * Page markup. React mounts into #kiwl-admin-root.
	 *
	 * @return void
	 */
	public static function render() {
		echo '<div class="wrap kiwl-admin-wrap">';

		if ( ! file_exists( self::asset_path( 'index.js' ) ) ) {
			printf(
				'<div class="notice notice-error"><p>%s</p></div>',
				esc_html__( 'The admin app is not built. Run "npm install && npm run build" in the plugin folder.', 'keyideas-wishlist' )
			);
		}

		echo '<div id="kiwl-admin-root"></div>';
		printf( '<noscript><p>%s</p></noscript>', esc_html__( 'Keyideas Wishlist settings need JavaScript.', 'keyideas-wishlist' ) );
		echo '</div>';
	}

	/**
	 * Load the admin app on the plugin page only.
	 *
	 * @param string $hook_suffix Current admin page.
	 * @return void
	 */
	public static function enqueue( $hook_suffix ) {
		if ( '' === self::$hook_suffix || self::$hook_suffix !== $hook_suffix ) {
			return;
		}

		$asset_file = self::asset_path( 'index.asset.php' );
		if ( ! file_exists( $asset_file ) ) {
			return;
		}

		$asset = require $asset_file;

		wp_enqueue_script(
			self::HANDLE,
			KIWL_PLUGIN_URL . 'build/admin/index.js',
			$asset['dependencies'],
			$asset['version'],
			true
		);

		wp_set_script_translations( self::HANDLE, 'keyideas-wishlist' );

		wp_add_inline_script(
			self::HANDLE,
			'window.kiwlSettings = ' . wp_json_encode(
				array(
					'version'       => KIWL_VERSION,
					'logoUrl'       => self::get_logo_url(),
					'supportUrl'    => self::get_support_url(),
					'headerExtras'  => self::get_header_extras(),
					'restNamespace' => AdminRoutes::REST_NAMESPACE,
					'adminUrl'      => self::get_url(),
					'icons'         => Icons::get_for_js(),
					'defaults'      => Settings::get_defaults(),
					'shareNetworks' => \KeyideasWishlist\Frontend\ShareLinks::get_available(),
					'currency'      => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
					/**
					 * Filters extra links in the admin header, after the tabs.
					 *
					 * @param array $links Each: name, title, icon (Dashicon), url.
					 */
					'headerLinks'   => array_values( (array) apply_filters( 'kiwl_admin_header_links', array() ) ),
				),
				JSON_HEX_TAG | JSON_HEX_AMP
			) . ';',
			'before'
		);

		/**
		 * Fires after the admin app script is enqueued, on the plugin page only.
		 * Scripts that extend the app (wp.hooks filters) load here.
		 *
		 * @param string $handle Admin app script handle.
		 */
		do_action( 'kiwl_admin_enqueue_scripts', self::HANDLE );

		$style_deps = array( 'wp-components' );

		if ( file_exists( self::asset_path( 'index.css' ) ) ) {
			wp_enqueue_style( self::HANDLE, KIWL_PLUGIN_URL . 'build/admin/index.css', $style_deps, $asset['version'] );
			wp_style_add_data( self::HANDLE, 'rtl', 'replace' );
		} else {
			wp_enqueue_style( 'wp-components' );
		}
	}

	/**
	 * "Settings" link on the Plugins screen.
	 *
	 * @param string[] $links Action links.
	 * @return string[]
	 */
	public static function add_action_links( $links ) {
		if ( current_user_can( 'manage_woocommerce' ) ) {
			array_unshift(
				$links,
				sprintf( '<a href="%s">%s</a>', esc_url( self::get_url( 'settings' ) ), esc_html__( 'Settings', 'keyideas-wishlist' ) )
			);
		}

		return $links;
	}

	/**
	 * Path of a built admin file.
	 *
	 * @param string $file File name in build/admin/.
	 * @return string
	 */
	private static function asset_path( $file ) {
		return KIWL_PLUGIN_PATH . 'build/admin/' . $file;
	}
}
