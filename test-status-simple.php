<?php
/**
 * Simple test - Create VA and test Status/Report endpoints
 */

require_once __DIR__ . '/../../../wp-load.php';

// Initialize gateway
$gateway = new Ayolinx_WooCommerce_Gateway();
$api = new Ayolinx_API($gateway);

echo "=== SIMPLE STATUS/REPORT TEST ===\n\n";

// Create VA
echo "1. Creating VA...\n";
$trx_id = 'UAT-STATUS-' . time();
$create_result = $api->create_payment_raw([
    'partnerServiceId' => '646',
    'customerNo' => '646',
    'virtualAccountName' => 'TEST STATUS',
    'virtualAccountTrxType' => 'C',
    'trxId' => $trx_id,
    'totalAmount' => [
        'value' => '55000.00',
        'currency' => 'IDR'
    ],
    'additionalInfo' => [
        'channel' => 'VIRTUAL_ACCOUNT_BNI',
    ]
], 'VIRTUAL_ACCOUNT_BNI');

echo "Response: " . json_encode($create_result) . "\n\n";

if (isset($create_result['responseCode']) && $create_result['responseCode'] === '2002700') {
    echo "✓ VA Created: " . $create_result['virtualAccountData']['virtualAccountNo'] . "\n\n";
    
    // Test Status Inquiry
    echo "2. Testing Status Inquiry...\n";
    $status_result = $api->inquiry_status($trx_id);
    echo "Response: " . json_encode($status_result) . "\n\n";
    
    if (isset($status_result['responseCode'])) {
        echo "✓ Status Code: " . $status_result['responseCode'] . "\n";
        echo "✓ Status Message: " . ($status_result['responseMessage'] ?? 'N/A') . "\n\n";
    }
    
    // Test Report
    echo "3. Testing Report VA...\n";
    $start_date = date('Y-m-d') . 'T00:00:00+07:00';
    $end_date = date('Y-m-d') . 'T23:59:59+07:00';
    
    $report_result = $api->get_report($start_date, $end_date, '646');
    echo "Response: " . json_encode($report_result) . "\n\n";
    
    if (isset($report_result['responseCode'])) {
        echo "✓ Report Code: " . $report_result['responseCode'] . "\n";
        echo "✓ Report Message: " . ($report_result['responseMessage'] ?? 'N/A') . "\n";
    }
} else {
    echo "✗ Failed to create VA\n";
}

echo "\nTest completed.\n";
