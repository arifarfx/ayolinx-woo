<?php
/**
 * Uninstall script for Ayolinx Payment Gateway
 */

// If uninstall not called from WordPress, exit
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Delete plugin options
delete_option('ayolinx_woocommerce_version');
delete_option('ayolinx_woocommerce_settings');

// Clean up transients
delete_transient('ayolinx_access_token');

// Clean up order meta (optional - uncomment if you want to remove all Ayolinx data)
// global $wpdb;
// $wpdb->query("DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE '_ayolinx_%'");
