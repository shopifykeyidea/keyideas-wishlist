<?php

/**
 * Uninstall handler.
 *
 * Data is removed only when "Delete all wishlist data when the plugin is deleted"
 * is on. Runs once per site on multisite.
 *
 * @package KeyideasWishlist
 */

defined('WP_UNINSTALL_PLUGIN') || exit;

/**
 * Remove the plugin tables, options, transients and wishlist page of the current site.
 *
 * @return void
 */
function kiwl_uninstall_site()
{
    global $wpdb;

    $settings = get_option('kiwl_settings', array());

    if (! is_array($settings) || empty($settings['delete_on_uninstall'])) {
        return;
    }

    $tables = array(
        $wpdb->prefix . 'kiwl_items',
        $wpdb->prefix . 'kiwl_lists',
        $wpdb->prefix . 'kiwl_email_log',
        $wpdb->prefix . 'kiwl_offers',
        $wpdb->prefix . 'kiwl_offer_recipients',
    );

    foreach ($tables as $table) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Dropping our own tables on uninstall.
        $wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i', $table));
    }

    // Move the wishlist page to the trash, so an admin can still restore it.
    $page_id = isset($settings['wishlist_page_id']) ? absint($settings['wishlist_page_id']) : 0;
    if ($page_id && 'page' === get_post_type($page_id)) {
        wp_trash_post($page_id);
    }

    delete_option('kiwl_settings');
    delete_option('kiwl_version');
    delete_option('kiwl_db_version');
    delete_option('kiwl_email_last_run');
    delete_option('kiwl_i18n_registered');

    // Coupons of wishlist offers that nobody used. Used ones stay: orders refer to them.
    $kiwl_coupons = get_posts(
        array(
            'post_type'      => 'shop_coupon',
            'post_status'    => 'any',
            'fields'         => 'ids',
            'posts_per_page' => -1,
            'meta_key'       => '_kiwl_offer', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Runs once on uninstall.
        )
    );
    foreach ($kiwl_coupons as $kiwl_coupon_id) {
        if (! (int) get_post_meta($kiwl_coupon_id, 'usage_count', true)) {
            wp_delete_post($kiwl_coupon_id, true);
        }
    }

    // Wishlist email choice of each customer.
    delete_metadata('user', 0, 'kiwl_email_pref', '', true);

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Removing our own transients on uninstall.
    $wpdb->query(
        $wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
            $wpdb->esc_like('_transient_kiwl_') . '%',
            $wpdb->esc_like('_transient_timeout_kiwl_') . '%'
        )
    );
}

if (is_multisite()) {
    $kiwl_site_ids = get_sites(
        array(
            'fields' => 'ids',
            'number' => 0,
        )
    );

    foreach ($kiwl_site_ids as $kiwl_site_id) {
        switch_to_blog($kiwl_site_id);
        kiwl_uninstall_site();
        restore_current_blog();
    }
} else {
    kiwl_uninstall_site();
}
