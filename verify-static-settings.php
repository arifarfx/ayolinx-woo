<?php
/**
 * Quick Verify Static Open VA Settings
 * Test settings tanpa perlu buat order real
 * 
 * Access: https://wp.naziq.id/wp-content/plugins/pg-ayolinx/verify-static-settings.php
 */

// Load WordPress
$wp_load = dirname(dirname(dirname(dirname(__FILE__)))) . '/wp-load.php';
if (file_exists($wp_load)) {
    require_once($wp_load);
} else {
    die('Error: Cannot find wp-load.php');
}

// Security check
if (!current_user_can('manage_options')) {
    die('Access denied. Admin only.');
}

// Load plugin classes
require_once(dirname(__FILE__) . '/includes/class-ayolinx-gateway.php');
require_once(dirname(__FILE__) . '/includes/class-ayolinx-api.php');

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Verify Static Open VA Settings</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #2271b1; border-bottom: 3px solid #2271b1; padding-bottom: 10px; }
        h2 { color: #444; margin-top: 30px; border-left: 4px solid #2271b1; padding-left: 12px; }
        .info { background: #e7f3ff; border-left: 4px solid #2271b1; padding: 15px; margin: 15px 0; }
        .success { background: #d4edda; border-left: 4px solid #28a745; padding: 15px; margin: 15px 0; color: #155724; }
        .error { background: #f8d7da; border-left: 4px solid #dc3545; padding: 15px; margin: 15px 0; color: #721c24; }
        .warning { background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 15px 0; color: #856404; }
        pre { background: #f8f9fa; padding: 15px; border-radius: 4px; overflow-x: auto; border: 1px solid #dee2e6; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        table th { background: #2271b1; color: white; padding: 12px; text-align: left; }
        table td { padding: 10px; border-bottom: 1px solid #ddd; }
        .highlight { background: #ffeb3b; padding: 2px 5px; font-weight: bold; }
        .compare { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin: 20px 0; }
        .compare-box { padding: 15px; border-radius: 6px; border: 2px solid; }
        .compare-wrong { border-color: #dc3545; background: #f8d7da; }
        .compare-right { border-color: #28a745; background: #d4edda; }
        code { background: #f8f9fa; padding: 2px 6px; border-radius: 3px; font-family: monospace; color: #d63384; }
    </style>
</head>
<body>
<div class="container">
    <h1>⚡ Quick Verify: Static Open VA Settings</h1>
    
    <?php
    // Get fresh gateway instance
    $gateway = new Ayolinx_WooCommerce_Gateway();
    $api = new Ayolinx_API($gateway);
    
    // Get settings directly from database
    $settings = get_option('woocommerce_ayolinx_settings', []);
    $va_type = $settings['va_type'] ?? 'dynamic';
    
    echo '<h2>🔍 Current Settings (Direct from Database)</h2>';
    echo '<table>';
    echo '<tr><th>Setting</th><th>Value</th><th>Status</th></tr>';
    echo '<tr>';
    echo '<td><strong>VA Type</strong></td>';
    echo '<td><code>' . $va_type . '</code></td>';
    
    if ($va_type === 'static_open') {
        echo '<td><span style="color: green; font-weight: bold;">✅ STATIC OPEN VA ACTIVE</span></td>';
    } else {
        echo '<td><span style="color: red; font-weight: bold;">❌ STILL DYNAMIC VA</span></td>';
    }
    echo '</tr>';
    
    echo '<tr>';
    echo '<td><strong>Gateway Instance</strong></td>';
    echo '<td><code>' . ($gateway->va_type ?? 'not set') . '</code></td>';
    echo '<td>' . (($gateway->va_type ?? 'dynamic') === 'static_open' ? '✅' : '❌') . '</td>';
    echo '</tr>';
    
    echo '</table>';
    
    // Simulate order creation
    echo '<h2>🧪 Simulated API Request</h2>';
    echo '<div class="info">';
    echo '<strong>Simulating order creation dengan:</strong><br>';
    echo '• Order ID: 9999 (test)<br>';
    echo '• Order Total: Rp 100.000<br>';
    echo '• Customer: Guest<br>';
    echo '• Bank: BNI';
    echo '</div>';
    
    // Simulate request body based on current settings
    $test_order_total = 100000;
    $trx_id = '9999-test-' . time();
    $customer_no = 'guest-9999';
    
    if ($va_type === 'static_open') {
        $simulated_body = [
            'partnerServiceId' => $gateway->partner_service_id,
            'customerNo' => $customer_no,
            'virtualAccountName' => 'Test Customer',
            'trxId' => $trx_id,
            'virtualAccountTrxType' => 'O',  // Open
            'totalAmount' => [
                'value' => '0.00',  // Should be 0 for Open VA
                'currency' => 'IDR',
            ],
            'additionalInfo' => [
                'channel' => 'VIRTUAL_ACCOUNT_BNI',
                'orderAmount' => number_format($test_order_total, 2, '.', ''),
            ],
        ];
    } else {
        $simulated_body = [
            'partnerServiceId' => $gateway->partner_service_id,
            'customerNo' => $customer_no,
            'virtualAccountName' => 'Test Customer',
            'trxId' => $trx_id,
            'virtualAccountTrxType' => 'C',  // Closed
            'totalAmount' => [
                'value' => number_format($test_order_total, 2, '.', ''),
                'currency' => 'IDR',
            ],
            'additionalInfo' => [
                'channel' => 'VIRTUAL_ACCOUNT_BNI',
            ],
        ];
    }
    
    echo '<h3>Request Body that would be sent:</h3>';
    echo '<pre>' . json_encode($simulated_body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . '</pre>';
    
    // Comparison
    echo '<h2>📊 Expected vs Current Behavior</h2>';
    
    echo '<div class="compare">';
    
    // Expected (Static Open VA)
    echo '<div class="compare-box compare-right">';
    echo '<h3 style="margin-top: 0; color: #28a745;">✅ Expected (Static Open VA)</h3>';
    echo '<strong>Key Parameters:</strong><br>';
    echo '• <code>virtualAccountTrxType: "O"</code><br>';
    echo '• <code>totalAmount.value: "0.00"</code><br>';
    echo '• <code>additionalInfo.orderAmount: "100000.00"</code><br><br>';
    echo '<strong>Behavior:</strong><br>';
    echo '• Customer inputs amount manually<br>';
    echo '• Amount is flexible<br>';
    echo '• Order total is reference only';
    echo '</div>';
    
    // Current
    if ($va_type === 'static_open') {
        echo '<div class="compare-box compare-right">';
        echo '<h3 style="margin-top: 0; color: #28a745;">✅ Current (Correct!)</h3>';
        echo '<strong>Key Parameters:</strong><br>';
        echo '• <code>virtualAccountTrxType: "O"</code> ✅<br>';
        echo '• <code>totalAmount.value: "0.00"</code> ✅<br>';
        echo '• <code>additionalInfo.orderAmount: "100000.00"</code> ✅<br><br>';
        echo '<strong>Status:</strong><br>';
        echo '<span class="highlight">CONFIGURATION CORRECT!</span><br>';
        echo 'Next order will use Static Open VA settings.';
        echo '</div>';
    } else {
        echo '<div class="compare-box compare-wrong">';
        echo '<h3 style="margin-top: 0; color: #dc3545;">❌ Current (Wrong!)</h3>';
        echo '<strong>Key Parameters:</strong><br>';
        echo '• <code>virtualAccountTrxType: "C"</code> ❌<br>';
        echo '• <code>totalAmount.value: "100000.00"</code> ❌<br>';
        echo '• No orderAmount in additionalInfo ❌<br><br>';
        echo '<strong>Problem:</strong><br>';
        echo '<span class="highlight">STILL USING DYNAMIC VA!</span><br>';
        echo 'Settings not applied yet.';
        echo '</div>';
    }
    
    echo '</div>';
    
    // Action required
    if ($va_type !== 'static_open') {
        echo '<div class="error">';
        echo '<strong>❌ Action Required:</strong><br><br>';
        echo '1. Go to: <a href="' . admin_url('admin.php?page=wc-settings&tab=checkout&section=ayolinx') . '">WooCommerce → Settings → Payments → Ayolinx</a><br>';
        echo '2. Find "VA Type" setting<br>';
        echo '3. Select: <strong>"Static VA Open (Auto-generated, Customer Input Amount)"</strong><br>';
        echo '4. Click <strong>"Save changes"</strong><br>';
        echo '5. Return to this page and refresh to verify';
        echo '</div>';
    } else {
        echo '<div class="success">';
        echo '<strong>✅ Configuration Verified!</strong><br><br>';
        echo '<strong>Status:</strong> Static Open VA is correctly configured.<br><br>';
        echo '<strong>Next Steps:</strong><br>';
        echo '1. Create a new order via checkout<br>';
        echo '2. Check payment page - should show warning about "customer inputs amount manually"<br>';
        echo '3. VA number will be unique (auto-generated by Ayolinx)<br>';
        echo '4. Customer can pay any amount (flexible)<br>';
        echo '5. Webhook will validate amount with tolerance<br><br>';
        echo '<strong>Test Steps:</strong><br>';
        echo '• Make test purchase on your website<br>';
        echo '• After checkout, check <a href="debug-static-va.php">Debug Tool</a> to verify last order<br>';
        echo '• Log should show: <code>VA Type: static_open</code> and <code>virtualAccountTrxType: "O"</code>';
        echo '</div>';
    }
    
    // Cache note
    echo '<h2>💡 Important Notes</h2>';
    echo '<div class="info">';
    echo '<strong>If settings show correct but orders still use Dynamic VA:</strong><br><br>';
    echo '1. <strong>Clear WooCommerce Cache:</strong><br>';
    echo '   WooCommerce → Status → Tools → Clear all transients<br><br>';
    echo '2. <strong>Clear Object Cache</strong> (if using cache plugin):<br>';
    echo '   Clear cache from your caching plugin<br><br>';
    echo '3. <strong>Reload Gateway Settings:</strong><br>';
    echo '   Deactivate and reactivate Ayolinx payment method<br><br>';
    echo '4. <strong>Test in Incognito:</strong><br>';
    echo '   Use incognito/private window to avoid browser cache';
    echo '</div>';
    
    // Comparison table
    echo '<h2>📋 Quick Reference</h2>';
    echo '<table>';
    echo '<tr><th>Aspect</th><th>Dynamic VA</th><th>Static Open VA</th></tr>';
    echo '<tr><td>virtualAccountTrxType</td><td><code>"C"</code></td><td><code>"O"</code></td></tr>';
    echo '<tr><td>totalAmount.value</td><td>Order total</td><td><code>"0.00"</code></td></tr>';
    echo '<tr><td>VA Number</td><td>Unique per order</td><td>Unique per order</td></tr>';
    echo '<tr><td>Customer Action</td><td>Transfer exact amount</td><td>Input amount manually</td></tr>';
    echo '<tr><td>Amount Type</td><td>Fixed</td><td>Flexible</td></tr>';
    echo '</table>';
    
    echo '<div style="margin-top: 30px; padding-top: 20px; border-top: 2px solid #ddd; text-align: center; color: #666;">';
    echo 'Verified at ' . date('Y-m-d H:i:s') . ' WIB<br>';
    echo '<a href="debug-static-va.php" style="color: #2271b1;">View Full Debug Report</a> | ';
    echo '<a href="' . admin_url('admin.php?page=wc-settings&tab=checkout&section=ayolinx') . '" style="color: #2271b1;">Gateway Settings</a>';
    echo '</div>';
    ?>
</div>
</body>
</html>
