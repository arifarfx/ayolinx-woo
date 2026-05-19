<?php
/**
 * Plugin Name: Ayolinx Payment Gateway
 * Plugin URI: https://ayolinx.id
 * Description: Payment Gateway untuk WooCommerce yang terintegrasi dengan Ayolinx untuk QRIS, Virtual Account, E-Wallet, dan metode pembayaran lainnya
 * Version: 1.0.0
 * Requires Plugins: woocommerce
 * Author: Ayolinx Integration Team
 * Author URI: https://ayolinx.id
 * WC requires at least: 3.1.0
 * WC tested up to: 9.0.0
 * License: GNU General Public License v3.0
 * License URI: http://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: ayolinx-for-woocommerce
 * Domain Path: /languages
 */

defined('ABSPATH') || exit('No direct access');

define('AYOLINX_WOOCOMMERCE_PLUGIN_FILE', __FILE__);
define('AYOLINX_WOOCOMMERCE_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('AYOLINX_WOOCOMMERCE_PLUGIN_URL', plugin_dir_url(__FILE__));
define('AYOLINX_WOOCOMMERCE_VERSION', '1.0.0');

// Declare WooCommerce HPOS compatibility
add_action('before_woocommerce_init', function () {
    if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
    }
});

// Add settings link to plugin page
add_filter('plugin_action_links_' . plugin_basename(__FILE__), 'ayolinx_woocommerce_plugin_action_links');
function ayolinx_woocommerce_plugin_action_links($links)
{
    $settings_url = add_query_arg(
        array(
            'page' => 'wc-settings',
            'tab' => 'checkout',
            'section' => 'ayolinx',
            'from' => 'WCADMIN_PAYMENT_SETTINGS',
        ),
        admin_url('admin.php')
    );
    $settings_link = '<a href="' . esc_url($settings_url) . '">' . esc_html__('Settings', 'ayolinx-for-woocommerce') . '</a>';
    array_unshift($links, $settings_link);
    return $links;
}

// Add plugin row meta
add_filter('plugin_row_meta', 'ayolinx_woocommerce_plugin_row_meta', 10, 2);
function ayolinx_woocommerce_plugin_row_meta($links, $file)
{
    if (plugin_basename(__FILE__) == $file) {
        $row_meta = [
            'docs' => '<a href="' . esc_url('https://doc.ayolinx.id') . '" target="_blank">' . esc_html__('Documentation', 'ayolinx-for-woocommerce') . '</a>',
            'support' => '<a href="' . esc_url('mailto:support@ayolinx.id') . '">' . esc_html__('Support', 'ayolinx-for-woocommerce') . '</a>',
        ];
        return array_merge($links, $row_meta);
    }
    return (array) $links;
}

// Initialize plugin
add_action('plugins_loaded', 'ayolinx_woocommerce_init', 11);
function ayolinx_woocommerce_init()
{
    if (!class_exists('WC_Payment_Gateway')) {
        add_action('admin_notices', 'ayolinx_woocommerce_missing_notice');
        return;
    }

    // Load classes
    require_once AYOLINX_WOOCOMMERCE_PLUGIN_DIR . 'includes/class-ayolinx-api.php';
    require_once AYOLINX_WOOCOMMERCE_PLUGIN_DIR . 'includes/class-ayolinx-gateway.php';
    
    // Load admin settings
    if (is_admin()) {
        require_once AYOLINX_WOOCOMMERCE_PLUGIN_DIR . 'includes/admin/class-ayolinx-admin-settings.php';
        new Ayolinx_WooCommerce_Admin_Settings();
    }

    // Register payment gateway with WooCommerce
    add_filter('woocommerce_payment_gateways', 'ayolinx_woocommerce_register');
}

function ayolinx_woocommerce_register($gateways)
{
    $gateways[] = 'Ayolinx_WooCommerce_Gateway';
    return $gateways;
}

function ayolinx_woocommerce_missing_notice()
{
    echo '<div class="error"><p><strong>' . esc_html__('Ayolinx Payment Gateway requires WooCommerce to be installed and active.', 'ayolinx-for-woocommerce') . '</strong></p></div>';
}

// Activation hook
register_activation_hook(__FILE__, 'ayolinx_woocommerce_activate');
function ayolinx_woocommerce_activate()
{
    if (!get_option('ayolinx_woocommerce_version')) {
        update_option('ayolinx_woocommerce_version', AYOLINX_WOOCOMMERCE_VERSION);
    }
}

// Deactivation hook
register_deactivation_hook(__FILE__, 'ayolinx_woocommerce_deactivate');
function ayolinx_woocommerce_deactivate()
{
    // Cleanup if needed
}
