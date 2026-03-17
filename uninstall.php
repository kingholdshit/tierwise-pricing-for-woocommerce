<?php
// Only allow cleanup through WordPress uninstall flow.
if (! defined('WP_UNINSTALL_PLUGIN')) {
    die;
}

global $wpdb;

$meta_keys = array(
    '_enable_tiered_pricing',
    '_tiered_pricing',
);

foreach ($meta_keys as $meta_key) {
    $wpdb->delete(
        $wpdb->postmeta,
        array('meta_key' => $meta_key),
        array('%s')
    );
}

if (defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
    error_log('Tierwise Pricing For Woocommerce uninstalled and post meta cleaned.');
}
