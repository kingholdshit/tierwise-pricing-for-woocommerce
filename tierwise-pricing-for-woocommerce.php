<?php
/*
Plugin Name: Tierwise Pricing For Woocommerce
Description: Set different prices for different purchase quantities.
Version: 0.1.0
Author: HiShaman
*/

defined('ABSPATH') or die('Direct access forbidden');

// define plugin constants
define('TIERED_PRICING_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('TIERED_PRICING_PLUGIN_URL', plugin_dir_url(__FILE__));

// load required files
require_once TIERED_PRICING_PLUGIN_PATH . 'includes/admin/admin-settings.php';
require_once TIERED_PRICING_PLUGIN_PATH . 'includes/frontend/display-table.php';
require_once TIERED_PRICING_PLUGIN_PATH . 'includes/price-calculator.php';

class Tiered_Pricing_Table {

    public function __construct() {
        // initialize the plugin
        add_action('plugins_loaded', array($this, 'init'));
    }

    public function init() {
        // load text domain
        load_plugin_textdomain('tiered-pricing', false, dirname(plugin_basename(__FILE__)) . '/languages/');
        
        // register scripts and styles
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'admin_enqueue_scripts'));
    }

    public function enqueue_scripts() {
        if (is_product()) {
            $frontend_css = TIERED_PRICING_PLUGIN_PATH . 'assets/css/tiered-pricing.css';
            $frontend_js = TIERED_PRICING_PLUGIN_PATH . 'assets/js/tiered-pricing.js';

            if (file_exists($frontend_css)) {
                wp_enqueue_style(
                    'tiered-pricing-css',
                    TIERED_PRICING_PLUGIN_URL . 'assets/css/tiered-pricing.css',
                    array(),
                    filemtime($frontend_css)
                );
            }

            if (file_exists($frontend_js)) {
                wp_enqueue_script(
                    'tiered-pricing-js',
                    TIERED_PRICING_PLUGIN_URL . 'assets/js/tiered-pricing.js',
                    array('jquery'),
                    filemtime($frontend_js),
                    true
                );
            }
        }
    }

    public function admin_enqueue_scripts($hook) {
        if ('post.php' === $hook || 'post-new.php' === $hook || 'product_page_wc-settings' === $hook) {
            $admin_css = TIERED_PRICING_PLUGIN_PATH . 'assets/css/admin.css';
            $admin_js = TIERED_PRICING_PLUGIN_PATH . 'assets/js/admin.js';

            if (file_exists($admin_css)) {
                wp_enqueue_style(
                    'tiered-pricing-admin-css',
                    TIERED_PRICING_PLUGIN_URL . 'assets/css/admin.css',
                    array(),
                    filemtime($admin_css)
                );
            }

            if (file_exists($admin_js)) {
                wp_enqueue_script(
                    'tiered-pricing-admin-js',
                    TIERED_PRICING_PLUGIN_URL . 'assets/js/admin.js',
                    array('jquery'),
                    filemtime($admin_js),
                    true
                );
            }
        }
    }
}

new Tiered_Pricing_Table();
