=== Keyideas Wishlist ===
Contributors: keyideas
Tags: wishlist, woocommerce wishlist, woocommerce, favorites
Requires at least: 6.6
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Let WooCommerce shoppers save products to a wishlist, with guest lists, a wishlist page and a header counter.

== Description ==

Keyideas Wishlist adds a heart button to your WooCommerce products. Shoppers save the products they like, come back later and buy them.

The plugin loads storefront assets on WooCommerce catalog and product pages and on the wishlist page. Other pages load the assets when they show a wishlist button, list, or counter.

= Features =

Everything below is free, with no limits on products, shoppers or wishlists.

* **Heart button** on the single product page and in the shop grid. Choose the position for each.
* **Wishlist page** with product image, price, stock status and an Add to cart button. Pick the columns you want.
* **Guest wishlist.** Visitors can save products without an account. When they log in, the products move to their account.
* **Variations are saved.** The chosen size, colour and other options stay with the product.
* **Header counter** that shows how many products are saved and links to the wishlist page.
* **Share link.** Shoppers copy a link to their wishlist and send it to friends and family. Shared lists are read-only and hidden from search engines.
* **Design settings:** button text, icon, colours, size, corner radius and position, with a live preview. Or use your theme's button style.
* **Blocks and shortcodes** for custom layouts: `[kiwl_button]`, `[kiwl_wishlist]` and `[kiwl_counter]`. Works with classic and block themes.
* **Dashboard:** total saved products, your most wished-for products, and a list of all wishlists that you can search, open and delete.
* **Privacy tools:** works with the WordPress personal data export and erase tools.
* **Multilingual:** works with WPML and Polylang. Translate the button and share texts, and use a translated wishlist page.
* **Theme templates:** copy `templates/wishlist.php` to `yourtheme/keyideas-wishlist/wishlist.php` to change the wishlist page markup.

= Keyideas Wishlist Pro =

This plugin works fully on its own. A separate paid Pro plugin is available for stores that want more:

* **Multiple wishlists** with names and privacy (private, shared or public).
* **Item notes** on saved products.
* **Wishlist emails:** back in stock, price drop and reminder emails, or one smart email with all updates. Customers choose to opt in.
* **Coupon offers:** send a discount code to the customers who saved a product.
* **Gift lists** for birthdays, weddings and other events, with "bought" tracking.
* **Add all to cart** and **Save for later** from the cart.
* **Social sharing** to Facebook, X, WhatsApp and email.
* **Page layouts:** minimal list and grid.
* **Priority support.**

Pro uses the same settings and data, so nothing is lost when you switch between the free and Pro plugins.

= Requirements =

* WooCommerce 8.0 or newer.
* WordPress 6.6 or newer.
* PHP 7.4 or newer.

= Source code =

The compiled JavaScript and CSS are in `build/`. The WordPress.org ZIP includes matching human-readable JavaScript and styles in `src/` and build dependencies in `package.json` and `package-lock.json`.

To rebuild, run `npm ci` and then `npm run build`.

== Installation ==

1. Install and activate WooCommerce.
2. Go to Plugins > Add New, search for "Keyideas Wishlist", then install and activate it.
3. A "Wishlist" page is created for you. The heart button now shows on your products.
4. Go to Keyideas Wishlist > Settings to change the button text, icon, colours and position.
5. To show the counter in your header, add the Wishlist Counter block or the `[kiwl_counter]` shortcode to your header.

== Frequently Asked Questions ==

= Do shoppers need an account? =

No. Guests can use the wishlist when "Guest wishlist" is on in the settings. The wishlist is stored in the site database. A cookie identifies the guest wishlist for 30 days. A daily task removes expired guest lists. When guests log in, their products move to their account.

= Where is the wishlist page? =

The plugin creates a page called "Wishlist" with the `[kiwl_wishlist]` shortcode when you activate it. You can choose another page in Keyideas Wishlist > Settings.

= Does it work with variable products? =

Yes. When a shopper saves a variable product, the chosen variation and its options are saved too.

= Does it work with page caching? =

Catalog pages can be cached. Pages that render wishlist details and the personalized wishlist API are sent with private, no-store cache headers.

= Does it work with block themes? =

Yes. Use the Wishlist Button, Wishlist and Wishlist Counter blocks in the Site Editor.

= Does it work with WPML or Polylang? =

Yes, with nothing to set up. The texts you type in the settings (for example the button text) appear in WPML > String Translation or Polylang > Strings translations under "Keyideas Wishlist". Translate the wishlist page like any other page; shoppers then see the page in their language.

= Does the plugin send data to other sites? =

No. The plugin makes no external requests and loads no files from other sites.

= What happens to the data when I delete the plugin? =

By default, wishlists stay in the database so you do not lose them by accident. To delete all wishlist data together with the plugin, turn on "Delete all data when the plugin is deleted" in Keyideas Wishlist > Settings before you delete the plugin.

= Do I need Pro? =

No. All features listed under Features are free and have no time limit. Pro is a separate plugin that adds extra features; the free plugin has no locked features.

= Which cookies does the plugin set? =

Two cookies, only for visitors who are not logged in and only after they save a product. `kiwl_guest` holds a random code that finds their wishlist. `kiwl_has_list` only tells the page that a wishlist exists. Neither is linked to a name or email.

== Screenshots ==

1. Heart button on the product page.
2. Wishlist page with price, stock and Add to cart.
3. Button settings with live preview.
4. Dashboard with saved products and top products.

== Changelog ==

= 0.1.0 =
* First release.