<?php
/**
 * Quick API Connection Test
 * Access via: https://wp.naziq.id/wp-content/plugins/pg-ayolinx/test-api-quick.php
 */

// Load WordPress with absolute path to avoid open_basedir restriction
$wp_load_path = dirname(dirname(dirname(dirname(__FILE__)))) . '/wp-load.php';
if (!file_exists($wp_load_path)) {
    die('Error: Cannot find WordPress. Please check the file path.');
}
require_once($wp_load_path);

if (!current_user_can('manage_options')) {
    die('Access denied. Admin only.');
}

// Check if WooCommerce is active
if (!class_exists('WooCommerce')) {
    die('Error: WooCommerce is not active. Please activate WooCommerce first.');
}

// Load Ayolinx plugin classes manually
$plugin_dir = dirname(__FILE__);

// Define plugin constants if not defined
if (!defined('AYOLINX_WOOCOMMERCE_PLUGIN_DIR')) {
    define('AYOLINX_WOOCOMMERCE_PLUGIN_DIR', $plugin_dir . '/');
}

// Ensure WC_Payment_Gateway is loaded
if (!class_exists('WC_Payment_Gateway')) {
    die('Error: WC_Payment_Gateway class not found. WooCommerce may not be properly loaded.');
}

// Load required classes
require_once($plugin_dir . '/includes/class-ayolinx-api.php');
require_once($plugin_dir . '/includes/class-ayolinx-gateway.php');

// Check if admin settings class exists
if (file_exists($plugin_dir . '/includes/admin/class-ayolinx-admin-settings.php')) {
    require_once($plugin_dir . '/includes/admin/class-ayolinx-admin-settings.php');
}

// Initialize gateway
try {
    $gateway = new Ayolinx_WooCommerce_Gateway();
} catch (Exception $e) {
    die('Error initializing gateway: ' . $e->getMessage());
}

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Ayolinx - Quick API Test</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; padding: 40px; background: #f5f5f5; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        h1 { color: #333; border-bottom: 2px solid #ED7D31; padding-bottom: 10px; }
        .test-result { padding: 15px; margin: 15px 0; border-radius: 5px; border-left: 4px solid #ccc; }
        .test-result.success { background: #d4edda; border-color: #28a745; }
        .test-result.error { background: #f8d7da; border-color: #dc3545; }
        .test-result.info { background: #d1ecf1; border-color: #17a2b8; }
        pre { background: #1e1e1e; color: #d4d4d4; padding: 15px; border-radius: 5px; overflow: auto; max-height: 400px; font-size: 11px; line-height: 1.5; }
        .label { font-weight: 600; color: #333; display: inline-block; min-width: 150px; }
        .status-badge { display: inline-block; padding: 4px 12px; border-radius: 4px; font-size: 12px; font-weight: 600; margin-left: 10px; }
        .status-badge.ok { background: #28a745; color: white; }
        .status-badge.fail { background: #dc3545; color: white; }
        .loading { display: inline-block; margin-left: 10px; }
    </style>
</head>
<body>
<div class="container">
    <h1>🚀 Ayolinx Quick API Test</h1>
    
    <?php
    echo '<h2>📋 Configuration Check</h2>';
    
    // 1. Gateway Status
    $enabled = ($gateway->enabled === 'yes');
    echo '<div class="test-result ' . ($enabled ? 'success' : 'error') . '">';
    echo '<span class="label">Gateway Enabled:</span> ';
    echo '<span class="status-badge ' . ($enabled ? 'ok' : 'fail') . '">' . ($enabled ? 'YES' : 'NO') . '</span>';
    echo '</div>';
    
    // 2. Environment
    echo '<div class="test-result info">';
    echo '<span class="label">Environment:</span> <strong>' . strtoupper($gateway->environment) . '</strong>';
    echo '</div>';
    
    // 3. Credentials Check
    $has_client_key = !empty($gateway->client_key);
    $has_client_secret = !empty($gateway->client_secret);
    $has_private_key = !empty($gateway->private_key) || !empty($gateway->private_key_path);
    $has_partner_id = !empty($gateway->partner_service_id);
    
    $credentials_ok = $has_client_key && $has_client_secret && $has_private_key && $has_partner_id;
    
    echo '<div class="test-result ' . ($credentials_ok ? 'success' : 'error') . '">';
    echo '<span class="label">Credentials:</span> ';
    echo '<span class="status-badge ' . ($credentials_ok ? 'ok' : 'fail') . '">' . ($credentials_ok ? 'COMPLETE' : 'INCOMPLETE') . '</span>';
    if (!$credentials_ok) {
        echo '<ul style="margin: 10px 0; padding-left: 20px;">';
        if (!$has_client_key) echo '<li>Missing Client Key</li>';
        if (!$has_client_secret) echo '<li>Missing Client Secret</li>';
        if (!$has_private_key) echo '<li>Missing Private Key</li>';
        if (!$has_partner_id) echo '<li>Missing Partner Service ID</li>';
        echo '</ul>';
    }
    echo '</div>';
    
    if (!$credentials_ok) {
        echo '<div class="test-result error"><strong>❌ Cannot test API without complete credentials.</strong></div>';
        echo '</div></body></html>';
        die();
    }
    
    // Test API Connection
    echo '<h2>🔌 API Connection Test</h2>';
    
    // Test 1: Get Access Token (B2B)
    echo '<h3>Test 1: Get Access Token</h3>';
    $api = new Ayolinx_API($gateway);
    
    $start_time = microtime(true);
    $access_token = $api->get_access_token();
    $duration = round((microtime(true) - $start_time) * 1000);
    
    if ($access_token) {
        echo '<div class="test-result success">';
        echo '<span class="status-badge ok">✓ SUCCESS</span> Access token obtained in <strong>' . $duration . 'ms</strong><br>';
        echo '<span class="label">Token (first 30 chars):</span> <code>' . substr($access_token, 0, 30) . '...</code>';
        echo '</div>';
    } else {
        echo '<div class="test-result error">';
        echo '<span class="status-badge fail">✗ FAILED</span> Could not get access token<br>';
        echo '<small>Check your Client Key and Client Secret</small>';
        echo '</div>';
        echo '</div></body></html>';
        die();
    }
    
    // Test 2: Test Create VA API (simulated order)
    echo '<h3>Test 2: Test Create VA API</h3>';
    echo '<div class="test-result info">';
    echo 'Simulating guest order with ID: <strong>9999</strong>, Amount: <strong>Rp 10.000</strong>';
    echo '</div>';
    
    // Create test data
    $test_data = [
        'partnerServiceId' => $gateway->partner_service_id,
        'customerNo' => 'guest-9999', // Simulate guest checkout
        'virtualAccountName' => 'Test Customer',
        'trxId' => 'TEST-' . time(),
        'virtualAccountTrxType' => 'C',
        'totalAmount' => [
            'value' => '10000.00',
            'currency' => 'IDR',
        ],
        'additionalInfo' => [
            'channel' => 'VIRTUAL_ACCOUNT_BNI',
        ],
    ];
    
    echo '<pre><strong>Request Payload:</strong>' . "\n" . json_encode($test_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . '</pre>';
    
    $start_time = microtime(true);
    $result = $api->create_payment_raw($test_data, 'VIRTUAL_ACCOUNT_BNI');
    $duration = round((microtime(true) - $start_time) * 1000);
    
    if (isset($result['error'])) {
        echo '<div class="test-result error">';
        echo '<span class="status-badge fail">✗ FAILED</span> API returned error<br>';
        echo '<strong>Error Message:</strong> ' . htmlspecialchars($result['message']) . '<br>';
        echo '<strong>Response Code:</strong> ' . ($result['responseCode'] ?? 'N/A');
        echo '</div>';
        echo '<pre><strong>Full Response:</strong>' . "\n" . json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . '</pre>';
    } else {
        echo '<div class="test-result success">';
        echo '<span class="status-badge ok">✓ SUCCESS</span> Virtual Account created in <strong>' . $duration . 'ms</strong><br>';
        echo '<span class="label">VA Number:</span> <strong style="font-size: 18px; color: #ED7D31;">' . ($result['virtualAccountNo'] ?? 'N/A') . '</strong><br>';
        echo '<span class="label">Transaction ID:</span> <code>' . ($result['trxId'] ?? 'N/A') . '</code><br>';
        echo '<span class="label">Expired Date:</span> ' . ($result['expiredDate'] ?? 'N/A') . '<br>';
        echo '<span class="label">Response Code:</span> ' . ($result['responseCode'] ?? 'N/A') . ' - ' . ($result['responseMessage'] ?? 'N/A');
        echo '</div>';
        echo '<pre><strong>Full Response:</strong>' . "\n" . json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . '</pre>';
    }
    
    // Summary
    echo '<h2>📊 Test Summary</h2>';
    
    $all_pass = $enabled && $credentials_ok && $access_token && !isset($result['error']);
    
    if ($all_pass) {
        echo '<div class="test-result success">';
        echo '<strong>✅ ALL TESTS PASSED!</strong><br><br>';
        echo 'Your Ayolinx integration is working correctly. Guest checkout should work fine.<br><br>';
        echo '<strong>If you still get errors during checkout:</strong><ul style="margin: 10px 0; padding-left: 25px;">';
        echo '<li>Make sure guest checkout is enabled in WooCommerce settings</li>';
        echo '<li>Clear browser cache and cookies</li>';
        echo '<li>Test in incognito/private mode without logging in</li>';
        echo '<li>Check the diagnostic tool: <a href="check-guest-checkout.php">check-guest-checkout.php</a></li>';
        echo '</ul>';
        echo '</div>';
    } else {
        echo '<div class="test-result error">';
        echo '<strong>❌ SOME TESTS FAILED</strong><br><br>';
        echo 'Please fix the issues above before testing guest checkout.';
        echo '</div>';
    }
    ?>
    
    <div style="margin-top: 30px; padding: 15px; background: #e3f2fd; border-left: 4px solid #2196f3; border-radius: 5px;">
        <strong>💡 Next Steps:</strong><br>
        1. If all tests pass, try guest checkout in incognito mode<br>
        2. Enable debug mode in gateway settings to log all transactions<br>
        3. Check logs at: <a href="<?php echo admin_url('admin.php?page=wc-status&tab=logs'); ?>">WooCommerce > Status > Logs</a><br>
        4. For detailed diagnostics, visit: <a href="check-guest-checkout.php">check-guest-checkout.php</a>
    </div>
    
    <div style="margin-top: 20px; text-align: center; color: #999; font-size: 12px;">
        <a href="<?php echo admin_url('admin.php?page=wc-settings&tab=checkout&section=ayolinx'); ?>">← Back to Gateway Settings</a>
    </div>
</div>
</body>
</html>
