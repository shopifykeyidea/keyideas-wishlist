=== Keyideas Wishlist ===
Contributors: keyideas
Tags: wishlist, woocommerce wishlist, woocommerce, favorites, save for later
Requires at least: 6.6
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

WooCommerce wishlist with guest lists, a wishlist page, a header counter and share links. Fast, cache-friendly and free.

== Description ==

Keyideas Wishlist adds a wishlist button to your WooCommerce products. Shoppers save the products they like, come back later and buy them. You see which products people want most.

Shoppers do not need an account. When a guest logs in, their saved products move to their account.

= Free features =

Every feature below is free. There are no limits on products, shoppers or wishlists, and no time limit.

**Wishlist button**

* Shows on the single product page and in the shop grid. You choose the position for each.
* Product page positions: before or after the Add to cart button, after the title, or after the summary.
* Shop grid positions: top right or top left of the product image, or before or after the Add to cart button.
* Show the icon, the text, or both. Icons: heart, star, bookmark and more.
* Separate text for "Add to wishlist" and for a product that is already saved.
* Works with variable products: the chosen size, colour and other options are saved with the product.

**Design**

* Colours for the icon, text, background and border, each with a hover colour.
* Icon size, text size, corner radius and border width.
* Live preview while you change the settings.
* Or switch on "Theme style" so the button looks like your theme's buttons.

**Wishlist page**

* A "Wishlist" page is created for you. You can choose another page.
* Columns you can show: image, product name, price, stock status, date added, Add to cart and Remove.
* Add to cart from the wishlist. Optionally remove the product after it is added, or go to the cart.
* Products that need options (such as a size) link to the product page.
* Theme template: copy `templates/wishlist.php` to `yourtheme/keyideas-wishlist/wishlist.php` to change the markup.

**Guests, sharing and counter**

* Guest wishlist without an account (you can turn it off). Saved products move to the account on login.
* Share link: shoppers copy a link to their wishlist and send it to friends and family. Shared lists are read-only and hidden from search engines.
* Header counter that shows how many products are saved and links to the wishlist page. Hide it while the wishlist is empty, if you like.

**Blocks and shortcodes**

* Blocks: Wishlist Button, Wishlist and Wishlist Counter. They work in the Site Editor with block themes.
* Shortcodes: `[kiwl_button]`, `[kiwl_button product_id="123"]`, `[kiwl_wishlist]` and `[kiwl_counter]`.
* Works with classic themes and block themes, including the WooCommerce Product Collection block.

**Dashboard**

* Total saved products and the products shoppers save most.
* A list of all wishlists: search by ID or customer, open a list to see its products, and delete lists.

**Speed, privacy and languages**

* Scripts and styles load only on pages that show a wishlist button, list or counter.
* Works with page caching. Catalog pages can be cached; personal wishlist pages and the wishlist API send no-cache headers.
* Works with the WordPress personal data export and erase tools, and adds a suggested text to your privacy policy.
* Translation ready. Works with WPML and Polylang: translate the button and share texts, and use a translated wishlist page.
* Supports WooCommerce High-Performance Order Storage (HPOS) and the cart and checkout blocks.

= Keyideas Wishlist Pro =

Keyideas Wishlist works fully on its own. Keyideas Wishlist Pro is a separate paid plugin for stores that want to turn wishlists into sales:

* **Multiple wishlists** with names and privacy: private, shared by link, or public.
* **Item notes** that shoppers add to saved products.
* **Wishlist emails:** back in stock, price drop and reminder emails, or one smart email with all updates. Customers opt in, and every email has an unsubscribe link.
* **Coupon offers:** send a discount code to the customers who saved a product, and see which offers led to orders.
* **Gift lists** for birthdays, weddings and other events, with an event date, a message and "bought" tracking.
* **Add all to cart** from a wishlist, or add only the selected products.
* **Save for later** from the cart.
* **Social sharing** to Facebook, X, WhatsApp and email.
* **Page layouts:** minimal list and product grid.
* **Priority support.**

Pro uses the same settings and data. When you activate Pro, it turns off the free plugin for you, and your wishlists and settings stay.

= Requirements =

* WordPress 6.6 or newer.
* WooCommerce 8.0 or newer.
* PHP 7.4 or newer.

= Source code =

The compiled JavaScript and CSS are in `build/`. The plugin ZIP also contains the human-readable source in `src/`, with `package.json` and `package-lock.json`. The source is also on GitHub: https://github.com/shopifykeyidea/keyideas-wishlist

To rebuild the files, run `npm ci` and then `npm run build`.

== Installation ==

1. Install and activate WooCommerce.
2. Go to Plugins > Add New Plugin, search for "Keyideas Wishlist", then install and activate it.
3. The plugin creates a "Wishlist" page. The wishlist button now shows on your products.
4. Go to Keyideas Wishlist > Settings to change the button text, icon, colours and position.
5. To show the counter in your header, add the Wishlist Counter block or the `[kiwl_counter]` shortcode to your header.

== Frequently Asked Questions ==

= Do shoppers need an account? =

No. Guests can use the wishlist while "Wishlist for guests" is on in the settings. A cookie finds the guest's wishlist for 30 days, and a daily task removes guest wishlists that have expired. When a guest logs in, the saved products move to their account.

= Where is the wishlist page? =

The plugin creates a page called "Wishlist" with the `[kiwl_wishlist]` shortcode when you activate it. You can choose another page in Keyideas Wishlist > Settings > Wishlist page.

= The button does not show on my products. What can I do? =

Check that the button is on for the product page and the shop grid in Keyideas Wishlist > Settings > Placement, and try another position. Some themes and page builders do not run the standard WooCommerce hooks. Then add the Wishlist Button block or the `[kiwl_button]` shortcode where you want the button.

= Does it work with variable products? =

Yes. When a shopper saves a variable product, the chosen variation and its options are saved too. Add to cart on the wishlist page adds that variation.

= Does it work with page caching? =

Yes. Catalog pages can be cached, because the button state loads with JavaScript. Pages that show a personal wishlist and the wishlist API send private, no-store cache headers.

= Does it work with block themes? =

Yes. Use the Wishlist Button, Wishlist and Wishlist Counter blocks in the Site Editor. The button also shows in the WooCommerce Product Collection block.

= Does it work with WPML or Polylang? =

Yes, with nothing to set up. The texts you type in the settings (for example the button text) appear in WPML > String Translation or in Polylang > Strings translations under "Keyideas Wishlist". Translate the wishlist page like any other page; shoppers then see the page in their language.

= Can I change how the wishlist page looks? =

Yes. Choose the columns in the settings, or copy `templates/wishlist.php` from the plugin to `yourtheme/keyideas-wishlist/wishlist.php` and change the copy.

= Does the plugin send data to other sites? =

No. The free plugin makes no external requests, loads no files from other sites and has no tracking.

= Which cookies does the plugin set? =

Two cookies, only for visitors who are not logged in, and only after they save a product. `kiwl_guest` holds a random code that finds their wishlist. `kiwl_has_list` only tells the page that a wishlist exists. Neither cookie holds a name or an email address.

= What happens to the data when I delete the plugin? =

By default, wishlists stay in the database, so you do not lose them by accident. To delete all wishlist data with the plugin, turn on "Delete all data when the plugin is deleted" in Keyideas Wishlist > Settings before you delete the plugin. While Keyideas Wishlist Pro is installed, the data stays, because Pro uses it.

= Is the free plugin limited? =

No. All free features have no time limit and no limit on products, shoppers or wishlists. The free plugin has no locked features.

= What does Pro add? =

Pro adds multiple wishlists, item notes, wishlist emails, coupon offers, gift lists, Add all to cart, Save for later, social sharing, page layouts and priority support. See "Keyideas Wishlist Pro" above.

= Do I lose my wishlists when I move to Pro? =

No. Pro uses the same settings and data. When you activate Pro, it turns off the free plugin, and everything stays. If you go back to the free plugin, your free settings and wishlists still work.

= Where do I get help? =

Ask in the plugin's support forum on WordPress.org. Please tell us your WordPress, WooCommerce and theme versions.

== Screenshots ==

1. Wishlist button on the product page.
2. Wishlist page with price, stock and Add to cart.
3. Button settings with live preview.
4. Dashboard with saved products and most saved products.

== Changelog ==

= 0.1.0 =
* First release.

== Upgrade Notice ==

= 0.1.0 =
First release.
