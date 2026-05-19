<?php
/**
 * Simple test to check if API methods work
 */

require_once __DIR__ . '/../../../wp-load.php';

echo "Testing API methods...\n\n";

// Initialize gateway
$gateway = new Ayolinx_WooCommerce_Gateway();
$api = new Ayolinx_API($gateway);

// Test 1: Check if classes are loaded
echo "1. Gateway class loaded: " . (isset($gateway) ? "YES" : "NO") . "\n";
echo "2. API class loaded: " . (isset($api) ? "YES" : "NO") . "\n\n";

// Test 2: Check methods exist
echo "3. inquiry_va method exists: " . (method_exists($api, 'inquiry_va') ? "YES" : "NO") . "\n";
echo "4. payment_va method exists: " . (method_exists($api, 'payment_va') ? "YES" : "NO") . "\n";
echo "5. update_va method exists: " . (method_exists($api, 'update_va') ? "YES" : "NO") . "\n";
echo "6. delete_va method exists: " . (method_exists($api, 'delete_va') ? "YES" : "NO") . "\n";
echo "7. inquiry_status method exists: " . (method_exists($api, 'inquiry_status') ? "YES" : "NO") . "\n";
echo "8. get_report method exists: " . (method_exists($api, 'get_report') ? "YES" : "NO") . "\n\n";

// Test 3: Try to get access token
echo "9. Testing access token...\n";
$token = $api->get_access_token();
if ($token) {
    echo "   ✓ Access token obtained: " . substr($token, 0, 20) . "...\n\n";
} else {
    echo "   ✗ Failed to get access token\n\n";
}

// Test 4: Try to create VA
echo "10. Testing Create VA...\n";
$create_result = $api->create_payment_raw([
    'totalAmount' => ['value' => '50000.00', 'currency' => 'IDR'],
    'partnerServiceId' => '646',
    'customerNo' => '646',
    'virtualAccountName' => 'TEST API',
    'virtualAccountEmail' => 'test@test.com',
    'virtualAccountPhone' => '081234567890',
    'virtualAccountTrxType' => 'C',
    'trxId' => 'API-TEST-' . time(),
    'additionalInfo' => [
        'channel' => 'VIRTUAL_ACCOUNT_BNI',
    ]
], 'VIRTUAL_ACCOUNT_BNI');

if (isset($create_result['responseCode'])) {
    echo "   Response Code: " . $create_result['responseCode'] . "\n";
    echo "   Response Message: " . ($create_result['responseMessage'] ?? 'N/A') . "\n";
    
    if ($create_result['responseCode'] === '2002700') {
        echo "   ✓ VA Created successfully\n";
        if (isset($create_result['virtualAccountData']['virtualAccountNo'])) {
            $va_number = $create_result['virtualAccountData']['virtualAccountNo'];
            echo "   VA Number: $va_number\n\n";
            
            // Test 5: Try inquiry
            echo "11. Testing Inquiry VA...\n";
            $inquiry_result = $api->inquiry_va($va_number, '646', '646');
            if (isset($inquiry_result['responseCode'])) {
                echo "   Response Code: " . $inquiry_result['responseCode'] . "\n";
                echo "   Response Message: " . ($inquiry_result['responseMessage'] ?? 'N/A') . "\n";
                if ($inquiry_result['responseCode'] === '2002700') {
                    echo "   ✓ Inquiry successful\n";
                } else {
                    echo "   ✗ Inquiry failed\n";
                }
            } else {
                echo "   ✗ No response code\n";
                echo "   Response: " . json_encode($inquiry_result) . "\n";
            }
        }
    } else {
        echo "   ✗ VA Creation failed\n";
    }
} else {
    echo "   ✗ No response code\n";
    echo "   Response: " . json_encode($create_result) . "\n";
}

echo "\nTest completed.\n";
