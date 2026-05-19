<?php
/**
 * Quick diagnostic script to check guest checkout settings
 * Access via: https://wp.naziq.id/wp-content/plugins/pg-ayolinx/check-guest-checkout.php
 */

// Load WordPress with absolute path to avoid open_basedir restriction
$wp_load_path = dirname(dirname(dirname(dirname(__FILE__)))) . '/wp-load.php';
if (!file_exists($wp_load_path)) {
    die('Error: Cannot find WordPress. Please check the file path.');
}
require_once($wp_load_path);

// Load Ayolinx plugin classes
$plugin_dir = dirname(__FILE__);

// Define plugin constants if not defined
if (!defined('AYOLINX_WOOCOMMERCE_PLUGIN_DIR')) {
    define('AYOLINX_WOOCOMMERCE_PLUGIN_DIR', $plugin_dir . '/');
}

require_once($plugin_dir . '/includes/class-ayolinx-api.php');
require_once($plugin_dir . '/includes/class-ayolinx-gateway.php');

if (!current_user_can('manage_options')) {
    die('Access denied. Admin only.');
}

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Ayolinx - Guest Checkout Diagnostic</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; padding: 40px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        h1 { color: #333; border-bottom: 2px solid #ED7D31; padding-bottom: 10px; }
        .check-item { padding: 15px; margin: 10px 0; border-radius: 5px; background: #f9f9f9; }
        .check-item.ok { background: #d4edda; border-left: 4px solid #28a745; }
        .check-item.warning { background: #fff3cd; border-left: 4px solid #ffc107; }
        .check-item.error { background: #f8d7da; border-left: 4px solid #dc3545; }
        .label { font-weight: 600; color: #333; }
        .value { color: #666; font-family: monospace; }
        .status { display: inline-block; padding: 2px 8px; border-radius: 3px; font-size: 12px; font-weight: 600; }
        .status.ok { background: #28a745; color: white; }
        .status.error { background: #dc3545; color: white; }
        .status.warning { background: #ffc107; color: #333; }
    </style>
</head>
<body>
<div class="container">
    <h1>🔍 Ayolinx Guest Checkout Diagnostic</h1>
    
    <?php
    // Check WooCommerce is active
    if (!class_exists('WooCommerce')) {
        echo '<div class="check-item error"><span class="status error">ERROR</span> WooCommerce is not active!</div>';
        die('</div></body></html>');
    }
    
    // 1. Guest Checkout Setting
    $enable_guest_checkout = get_option('woocommerce_enable_guest_checkout', 'no');
    $guest_status = ($enable_guest_checkout === 'yes') ? 'ok' : 'error';
    echo '<div class="check-item ' . $guest_status . '">';
    echo '<span class="status ' . $guest_status . '">' . strtoupper($guest_status) . '</span> ';
    echo '<span class="label">Guest Checkout Enabled:</span> ';
    echo '<span class="value">' . $enable_guest_checkout . '</span>';
    if ($guest_status === 'error') {
        echo '<br><small>⚠️ Guest checkout is disabled. Enable it in WooCommerce > Settings > Accounts & Privacy</small>';
    }
    echo '</div>';
    
    // 2. Account Creation Settings
    $enable_signup_checkout = get_option('woocommerce_enable_signup_and_login_from_checkout', 'no');
    echo '<div class="check-item ok">';
    echo '<span class="status ok">INFO</span> ';
    echo '<span class="label">Allow account creation during checkout:</span> ';
    echo '<span class="value">' . $enable_signup_checkout . '</span>';
    echo '</div>';
    
    // 3. Ayolinx Gateway Settings
    $gateway_settings = get_option('woocommerce_ayolinx_settings', []);
    $credentials_ok = true;
    
    echo '<h2 style="margin-top: 30px; color: #333;">Ayolinx Gateway Configuration</h2>';
    
    // Check enabled
    $enabled = $gateway_settings['enabled'] ?? 'no';
    echo '<div class="check-item ' . ($enabled === 'yes' ? 'ok' : 'warning') . '">';
    echo '<span class="status ' . ($enabled === 'yes' ? 'ok' : 'warning') . '">' . strtoupper($enabled === 'yes' ? 'enabled' : 'disabled') . '</span> ';
    echo '<span class="label">Gateway Status:</span> ';
    echo '<span class="value">' . $enabled . '</span>';
    echo '</div>';
    
    // Check credentials
    $credentials = [
        'client_key' => 'Client Key',
        'client_secret' => 'Client Secret',
        'partner_service_id' => 'Partner Service ID',
        'private_key' => 'Private Key',
        'ayolinx_public_key' => 'Ayolinx Public Key',
        'customer_no' => 'Customer Number',
    ];
    
    foreach ($credentials as $key => $label) {
        $value = $gateway_settings[$key] ?? '';
        $has_value = !empty($value);
        
        if (!$has_value) {
            $credentials_ok = false;
        }
        
        echo '<div class="check-item ' . ($has_value ? 'ok' : 'error') . '">';
        echo '<span class="status ' . ($has_value ? 'ok' : 'error') . '">' . ($has_value ? '✓' : '✗') . '</span> ';
        echo '<span class="label">' . $label . ':</span> ';
        if ($has_value) {
            // Show length for security
            $display = substr($value, 0, 20) . '... (' . strlen($value) . ' chars)';
            echo '<span class="value">' . esc_html($display) . '</span>';
        } else {
            echo '<span class="value" style="color: #dc3545;">NOT SET</span>';
        }
        echo '</div>';
    }
    
    // 4. Test Guest Customer ID
    echo '<h2 style="margin-top: 30px; color: #333;">Guest Customer Number Test</h2>';
    $test_order_id = 9999;
    $test_customer_id = 0;
    $test_customer_no = ($test_customer_id > 0) ? (string) $test_customer_id : 'guest-' . $test_order_id;
    
    echo '<div class="check-item ok">';
    echo '<span class="label">Guest Customer Number Format:</span><br>';
    echo '<span class="value">Order ID: ' . $test_order_id . '</span><br>';
    echo '<span class="value">Customer ID: ' . $test_customer_id . ' (guest)</span><br>';
    echo '<span class="value">Generated customerNo: <strong>' . $test_customer_no . '</strong></span>';
    echo '</div>';
    
    // Summary
    echo '<h2 style="margin-top: 30px; color: #333;">📋 Summary</h2>';
    
    if ($guest_status === 'ok' && $credentials_ok && $enabled === 'yes') {
        echo '<div class="check-item ok">';
        echo '<strong>✅ All checks passed!</strong><br>';
        echo 'Guest checkout should work properly. If you still see errors, check the WooCommerce logs.';
        echo '</div>';
    } else {
        echo '<div class="check-item error">';
        echo '<strong>⚠️ Issues detected:</strong><ul style="margin: 10px 0;">';
        if ($guest_status !== 'ok') {
            echo '<li>Guest checkout is disabled in WooCommerce settings</li>';
        }
        if (!$credentials_ok) {
            echo '<li>Ayolinx credentials are incomplete</li>';
        }
        if ($enabled !== 'yes') {
            echo '<li>Ayolinx gateway is disabled</li>';
        }
        echo '</ul>';
        echo '</div>';
    }
    
    // Recent logs
    echo '<h2 style="margin-top: 30px; color: #333;">📄 Recent Log Entries (Last 30)</h2>';
    $log_dir = WP_CONTENT_DIR . '/uploads/wc-logs/';
    $log_files = glob($log_dir . 'ayolinx-*.log');
    
    if (!empty($log_files)) {
        rsort($log_files); // Latest first
        $latest_log = $log_files[0];
        $log_content = file_get_contents($latest_log);
        $log_lines = explode("\n", $log_content);
        $recent_lines = array_slice(array_filter($log_lines), -30);
        
        echo '<div style="background: #1e1e1e; color: #d4d4d4; padding: 15px; border-radius: 5px; overflow: auto; max-height: 500px; font-family: monospace; font-size: 11px; line-height: 1.6;">';
        echo '<strong style="color: #4fc3f7;">Latest log: ' . basename($latest_log) . '</strong><br><br>';
        foreach ($recent_lines as $line) {
            // Color code log levels
            $line = htmlspecialchars($line);
            if (stripos($line, 'ERROR') !== false || stripos($line, 'Failed') !== false) {
                $line = '<span style="color: #f44336; font-weight: bold;">' . $line . '</span>';
            } elseif (stripos($line, 'WARNING') !== false) {
                $line = '<span style="color: #ff9800;">' . $line . '</span>';
            } elseif (stripos($line, 'PROCESS PAYMENT') !== false) {
                $line = '<span style="color: #00bcd4; font-weight: bold;">' . $line . '</span>';
            } elseif (stripos($line, 'SUCCESS') !== false) {
                $line = '<span style="color: #4caf50; font-weight: bold;">' . $line . '</span>';
            } elseif (stripos($line, 'GUEST') !== false) {
                $line = '<span style="color: #ffeb3b; font-weight: bold;">' . $line . '</span>';
            }
            echo $line . '<br>';
        }
        echo '</div>';
    } else {
        echo '<div class="check-item warning">No log files found. Debug mode may be disabled.</div>';
    }
    ?>
    
    <div style="margin-top: 30px; padding: 15px; background: #e3f2fd; border-left: 4px solid #2196f3; border-radius: 5px;">
        <strong>💡 Need Help?</strong><br>
        1. Enable guest checkout: <code>WooCommerce > Settings > Accounts & Privacy > "Allow customers to place orders without an account"</code><br>
        2. Enable debug mode: <code>WooCommerce > Settings > Payments > Ayolinx > Enable debug logging</code><br>
        3. Check logs at: <code>WooCommerce > Status > Logs</code>
    </div>
</div>
</body>
</html>
