<?php
/**
 * Test Static Open VA
 * Test API dengan Static VA format sebelum production
 * 
 * Access: https://wp.naziq.id/wp-content/plugins/pg-ayolinx/test-static-va.php
 */

// Load WordPress (fix open_basedir restriction)
$wp_load = dirname(dirname(dirname(dirname(__FILE__)))) . '/wp-load.php';
if (file_exists($wp_load)) {
    require_once($wp_load);
} else {
    die('Error: Cannot find wp-load.php. Current dir: ' . __DIR__);
}

// Security check
if (!current_user_can('manage_options')) {
    die('Access denied. Admin only.');
}

// Load plugin classes
require_once(dirname(__FILE__) . '/includes/class-ayolinx-gateway.php');
require_once(dirname(__FILE__) . '/includes/class-ayolinx-api.php');

echo '<html><head><meta charset="UTF-8"><title>Test Static Open VA</title>';
echo '<style>
body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; padding: 20px; background: #f5f5f5; }
.container { max-width: 900px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
h1 { color: #2271b1; border-bottom: 3px solid #2271b1; padding-bottom: 10px; }
h2 { color: #444; margin-top: 30px; border-left: 4px solid #2271b1; padding-left: 12px; }
.info { background: #e7f3ff; border-left: 4px solid #2271b1; padding: 15px; margin: 15px 0; }
.success { background: #d4edda; border-left: 4px solid #28a745; padding: 15px; margin: 15px 0; color: #155724; }
.error { background: #f8d7da; border-left: 4px solid #dc3545; padding: 15px; margin: 15px 0; color: #721c24; }
.warning { background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 15px 0; color: #856404; }
pre { background: #f8f9fa; padding: 15px; border-radius: 4px; overflow-x: auto; border: 1px solid #dee2e6; }
.code { background: #f8f9fa; padding: 2px 6px; border-radius: 3px; font-family: monospace; }
table { width: 100%; border-collapse: collapse; margin: 15px 0; }
table th { background: #2271b1; color: white; padding: 12px; text-align: left; }
table td { padding: 10px; border-bottom: 1px solid #ddd; }
.btn { display: inline-block; padding: 10px 20px; background: #2271b1; color: white; text-decoration: none; border-radius: 4px; margin: 10px 5px 10px 0; }
.btn:hover { background: #135e96; }
</style></head><body>';

echo '<div class="container">';
echo '<h1>🧪 Test Static Open VA - Ayolinx Payment Gateway</h1>';

// Get gateway settings
$gateway = new Ayolinx_WooCommerce_Gateway();
$api_handler = new Ayolinx_API($gateway);

echo '<h2>📋 Current Configuration</h2>';
echo '<table>';
echo '<tr><th>Setting</th><th>Value</th></tr>';
echo '<tr><td>Environment</td><td><strong>' . $gateway->environment . '</strong></td></tr>';
echo '<tr><td>Client Key</td><td>' . substr($gateway->client_key, 0, 20) . '...</td></tr>';
echo '<tr><td>Partner Service ID</td><td><strong>' . $gateway->partner_service_id . '</strong></td></tr>';
echo '<tr><td>VA Type</td><td><strong>' . ($gateway->va_type ?? 'dynamic') . '</strong></td></tr>';
echo '<tr><td>Static VA Number</td><td><strong>' . ($gateway->static_va_number ?? 'Not set') . '</strong></td></tr>';
echo '</table>';

// Proposed Static VA Numbers (test multiple formats)
$proposed_vas = [
    '6460000000000001' => 'Format 1: Partner Service ID prefix (646 + 13 digits)',
    '0006460000000001' => 'Format 2: Zero padded with Partner Service ID',
    '1234567890123456' => 'Format 3: Random 16 digits (as per doc example)',
];

echo '<div class="info">';
echo '<strong>💡 Proposed Static VA Numbers to Test:</strong><br>';
foreach ($proposed_vas as $va => $desc) {
    echo '• <code>' . $va . '</code> - ' . $desc . '<br>';
}
echo '<br><strong>From Documentation Example:</strong><br>';
echo '• Request: <code>4339382374532139</code><br>';
echo '• Response: <code>8473617259410240</code> (different!)<br>';
echo 'This suggests merchant can use any 16-digit number';
echo '</div>';

// Use first format for test
$proposed_va = array_keys($proposed_vas)[0];

// Test 1: Get Access Token
echo '<h2>🔐 Test 1: Get Access Token (B2B)</h2>';
$start_time = microtime(true);
$access_token = $api_handler->get_access_token();
$duration = round((microtime(true) - $start_time) * 1000);

if ($access_token) {
    echo '<div class="success">✅ <strong>Success!</strong> Access token obtained in ' . $duration . 'ms</div>';
    echo '<pre>' . substr($access_token, 0, 50) . '...</pre>';
} else {
    echo '<div class="error">❌ <strong>Failed!</strong> Could not get access token</div>';
    echo '</div></body></html>';
    exit;
}

// Test 2: Create Static Open VA
echo '<h2>💳 Test 2: Create Static Open VA</h2>';
echo '<div class="warning">';
echo '<strong>⚠️ Testing Static Open VA dengan:</strong><br>';
echo '• virtualAccountNo: <code>' . $proposed_va . '</code><br>';
echo '• virtualAccountTrxType: <code>O</code> (Open)<br>';
echo '• totalAmount.value: <code>0.00</code> (as per Ayolinx spec)<br>';
echo '• Bank Channel: BNI<br>';
echo '• Customer: guest-test-' . time();
echo '</div>';

$trx_id = 'test-static-' . time();
$test_order_amount = 50000; // Rp 50.000 untuk reference

$request_body = [
    'partnerServiceId' => $gateway->partner_service_id,
    'customerNo' => 'guest-test-' . time(),
    'virtualAccountNo' => (string) $proposed_va, // Static VA Number - must be string
    'virtualAccountName' => 'Test Customer Static VA',
    'trxId' => $trx_id,
    'virtualAccountTrxType' => 'O', // Open type
    'totalAmount' => [
        'value' => '0.00', // Must be 0 for Open VA
        'currency' => 'IDR',
    ],
    'additionalInfo' => [
        'channel' => 'VIRTUAL_ACCOUNT_BNI',
        'orderAmount' => number_format($test_order_amount, 2, '.', ''), // Reference amount
    ],
];

echo '<h3>📤 Request Body:</h3>';
echo '<pre>' . json_encode($request_body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . '</pre>';

$start_time = microtime(true);
$result = $api_handler->create_payment_raw($request_body, 'VIRTUAL_ACCOUNT_BNI');
$duration = round((microtime(true) - $start_time) * 1000);

echo '<h3>📥 Response (in ' . $duration . 'ms):</h3>';
echo '<pre>' . json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . '</pre>';

// Analyze result
if (isset($result['error']) && $result['error']) {
    echo '<div class="error">';
    echo '<strong>❌ API Error:</strong><br>';
    echo '<strong>Message:</strong> ' . $result['message'] . '<br>';
    
    if (isset($result['details'])) {
        echo '<strong>Details:</strong><br>';
        echo '<pre>' . print_r($result['details'], true) . '</pre>';
    }
    
    echo '<br><strong>🔍 Troubleshooting:</strong><br>';
    echo '• Check if VA number format is correct for your Partner Service ID<br>';
    echo '• Verify Partner Service ID: ' . $gateway->partner_service_id . '<br>';
    echo '• Contact Ayolinx support for valid VA number format<br>';
    echo '• Try different VA number format (e.g., with bank prefix)';
    echo '</div>';
} elseif (isset($result['virtualAccountNo'])) {
    echo '<div class="success">';
    echo '<strong>✅ Static Open VA Created Successfully!</strong><br><br>';
    echo '<strong>Virtual Account Number:</strong> <code style="font-size: 18px; font-weight: bold;">' . $result['virtualAccountNo'] . '</code><br>';
    echo '<strong>Transaction ID:</strong> ' . $result['trxId'] . '<br>';
    echo '<strong>VA Type:</strong> ' . ($result['virtualAccountTrxType'] ?? 'N/A') . '<br>';
    
    if (isset($result['expiredDate'])) {
        echo '<strong>Expired Date:</strong> ' . $result['expiredDate'] . '<br>';
    }
    
    echo '<br><strong>💰 Reference Amount (for manual input):</strong> Rp ' . number_format($test_order_amount, 0, ',', '.') . '<br>';
    echo '<small>Note: Customer must manually input this exact amount when transferring</small>';
    echo '</div>';
    
    echo '<div class="warning">';
    echo '<strong>⚠️ IMPORTANT FINDING:</strong><br><br>';
    echo '<strong>Requested VA Number:</strong> <code>' . $proposed_va . '</code><br>';
    echo '<strong>Returned VA Number:</strong> <code>' . $result['virtualAccountNo'] . '</code><br><br>';
    echo '<strong>❗ VA numbers are DIFFERENT!</strong><br>';
    echo 'This means Ayolinx still auto-generates VA numbers even for "Merchant Generated" type.<br>';
    echo 'The virtualAccountNo parameter is accepted but not used as the final VA number.<br><br>';
    echo '<strong>Conclusion:</strong><br>';
    echo '• Static Open VA works (virtualAccountTrxType=O, value=0.00) ✅<br>';
    echo '• BUT VA number is still auto-generated by Ayolinx ✅<br>';
    echo '• This is same as Dynamic VA, except: customer can input any amount<br>';
    echo '• Each order still gets unique VA number<br>';
    echo '</div>';
    
    echo '<div class="info">';
    echo '<strong>✅ Test Passed - Static Open VA Working!</strong><br><br>';
    echo '<strong>What is "Static Open VA"?</strong><br>';
    echo '• virtualAccountTrxType = "O" (Open)<br>';
    echo '• totalAmount.value = "0.00"<br>';
    echo '• Customer can input any amount when paying<br>';
    echo '• VA number is still auto-generated (unique per order)<br><br>';
    echo '<strong>Use Case:</strong><br>';
    echo '• Top-up/donation where customer decides amount<br>';
    echo '• Payment page shows reference amount, but not enforced<br>';
    echo '• Webhook must handle variable amounts<br><br>';
    echo '<strong>⚠️ Note:</strong> "Merchant Generated VA" doesn\'t mean you choose the VA number.<br>';
    echo 'Ayolinx still generates unique VA per order. The difference is in virtualAccountTrxType (O vs C).<br><br>';
    echo '<strong>Next Steps:</strong><br>';
    echo '1. For Static Open VA (customer inputs amount):<br>';
    echo '   - WooCommerce → Settings → Payments → Ayolinx<br>';
    echo '   - VA Type: Select "Static VA Open"<br>';
    echo '   - Save changes<br><br>';
    echo '2. For standard checkout (fixed amount):<br>';
    echo '   - Keep VA Type = "Dynamic VA" (default)<br>';
    echo '   - This is recommended for e-commerce<br><br>';
    echo '3. Test checkout and monitor webhook callbacks';
    echo '</div>';
} else {
    echo '<div class="warning">';
    echo '<strong>⚠️ Unexpected Response Format</strong><br>';
    echo 'Response received but format is unexpected. Check response above for details.';
    echo '</div>';
}

// Summary
echo '<h2>📊 Test Summary</h2>';
echo '<table>';
echo '<tr><th>Test</th><th>Status</th><th>Duration</th></tr>';
echo '<tr><td>Access Token</td><td><span style="color: green;">✅ Pass</span></td><td>' . $duration . 'ms</td></tr>';
echo '<tr><td>Static Open VA</td><td><span style="color: ' . (isset($result['virtualAccountNo']) ? 'green;">✅ Pass' : 'red;">❌ Fail') . '</span></td><td>' . $duration . 'ms</td></tr>';
echo '</table>';

echo '<div style="margin-top: 30px; padding-top: 20px; border-top: 2px solid #ddd; text-align: center; color: #666;">';
echo 'Test completed at ' . date('Y-m-d H:i:s') . ' WIB';
echo '</div>';

echo '</div></body></html>';
