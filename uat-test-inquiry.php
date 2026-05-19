<?php
/**
 * UAT Tester - Inquiry VA Endpoints (Test 11.6-11.9)
 * Test inquiry VA with various scenarios
 */

require_once __DIR__ . '/../../../wp-load.php';

// Initialize gateway
$gateway = new Ayolinx_WooCommerce_Gateway();
$api = new Ayolinx_API($gateway);

echo "=== UAT TESTER: INQUIRY VA ENDPOINTS ===\n";
echo "Date: " . date('Y-m-d H:i:s') . "\n\n";

$results = [];

// First, create a VA to test inquiry
echo ">> Creating VA for testing...\n";
$create_result = $api->create_payment_raw([
    'totalAmount' => ['value' => '50000.00', 'currency' => 'IDR'],
    'partnerServiceId' => '646',
    'customerNo' => '646',
    'virtualAccountName' => 'TEST INQUIRY VA',
    'virtualAccountEmail' => 'testinquiry@test.com',
    'virtualAccountPhone' => '081234567890',
    'virtualAccountTrxType' => 'C',
    'trxId' => 'UAT-INQ-' . time(),
    'additionalInfo' => [
        'channel' => 'VIRTUAL_ACCOUNT_BNI',
    ]
], 'VIRTUAL_ACCOUNT_BNI');

if (isset($create_result['responseCode']) && $create_result['responseCode'] === '2002700') {
    $va_number = $create_result['virtualAccountData']['virtualAccountNo'];
    $partner_service_id = $create_result['virtualAccountData']['partnerServiceId'];
    $customer_no = $create_result['virtualAccountData']['customerNo'];
    $trx_id = $create_result['virtualAccountData']['trxId'];
    
    echo "✓ VA Created: $va_number\n\n";
    
    // Test 11.6: Inquiry VA Success
    echo "TEST 11.6: Inquiry VA - Success\n";
    echo "-------------------------------\n";
    
    $result_11_6 = $api->inquiry_va($va_number, $partner_service_id, $customer_no, $trx_id);
    
    $test_11_6 = [
        'test_id' => '11.6',
        'service' => 'Inquiry VA',
        'scenario' => 'Valid Inquiry VA',
        'expected' => 'responseCode 2002700 - Success',
        'request' => json_encode([
            'virtualAccountNo' => $va_number,
            'partnerServiceId' => $partner_service_id,
            'customerNo' => $customer_no
        ]),
        'response' => json_encode($result_11_6),
        'result' => isset($result_11_6['responseCode']) && $result_11_6['responseCode'] === '2002700' ? 'PASS' : 'FAIL',
        'notes' => isset($result_11_6['responseMessage']) ? $result_11_6['responseMessage'] : ''
    ];
    
    echo "Request: " . $test_11_6['request'] . "\n";
    echo "Response: " . $test_11_6['response'] . "\n";
    echo "Result: " . $test_11_6['result'] . "\n\n";
    
    $results[] = $test_11_6;
    
    // Test 11.7: Invalid Virtual Account No
    echo "TEST 11.7: Inquiry VA - Invalid VA Number\n";
    echo "-----------------------------------------\n";
    
    $result_11_7 = $api->inquiry_va('9999999999999999', $partner_service_id, $customer_no);
    
    $test_11_7 = [
        'test_id' => '11.7',
        'service' => 'Inquiry VA',
        'scenario' => 'Invalid VA Number',
        'expected' => 'responseCode 4042712 - Not Found',
        'request' => json_encode([
            'virtualAccountNo' => '9999999999999999',
            'partnerServiceId' => $partner_service_id,
            'customerNo' => $customer_no
        ]),
        'response' => json_encode($result_11_7),
        'result' => isset($result_11_7['responseCode']) && $result_11_7['responseCode'] === '4042712' ? 'PASS' : 'FAIL',
        'notes' => isset($result_11_7['responseMessage']) ? $result_11_7['responseMessage'] : ''
    ];
    
    echo "Request: " . $test_11_7['request'] . "\n";
    echo "Response: " . $test_11_7['response'] . "\n";
    echo "Result: " . $test_11_7['result'] . "\n\n";
    
    $results[] = $test_11_7;
    
    // Test 11.8: Invalid Partner Service ID
    echo "TEST 11.8: Inquiry VA - Invalid Partner Service ID\n";
    echo "--------------------------------------------------\n";
    
    $result_11_8 = $api->inquiry_va($va_number, '999', $customer_no);
    
    $test_11_8 = [
        'test_id' => '11.8',
        'service' => 'Inquiry VA',
        'scenario' => 'Invalid Partner Service ID',
        'expected' => 'responseCode 4042711 - Partner Not Found',
        'request' => json_encode([
            'virtualAccountNo' => $va_number,
            'partnerServiceId' => '999',
            'customerNo' => $customer_no
        ]),
        'response' => json_encode($result_11_8),
        'result' => isset($result_11_8['responseCode']) && $result_11_8['responseCode'] === '4042711' ? 'PASS' : 'FAIL',
        'notes' => isset($result_11_8['responseMessage']) ? $result_11_8['responseMessage'] : ''
    ];
    
    echo "Request: " . $test_11_8['request'] . "\n";
    echo "Response: " . $test_11_8['response'] . "\n";
    echo "Result: " . $test_11_8['result'] . "\n\n";
    
    $results[] = $test_11_8;
    
    // Test 11.9: Missing Mandatory Field
    echo "TEST 11.9: Inquiry VA - Missing Mandatory Field\n";
    echo "-----------------------------------------------\n";
    echo "Note: This test will use empty virtualAccountNo\n";
    
    $result_11_9 = $api->inquiry_va('', $partner_service_id, $customer_no);
    
    $test_11_9 = [
        'test_id' => '11.9',
        'service' => 'Inquiry VA',
        'scenario' => 'Missing virtualAccountNo',
        'expected' => 'responseCode 4002702 - Invalid Mandatory Field',
        'request' => json_encode([
            'virtualAccountNo' => '',
            'partnerServiceId' => $partner_service_id,
            'customerNo' => $customer_no
        ]),
        'response' => json_encode($result_11_9),
        'result' => isset($result_11_9['responseCode']) && $result_11_9['responseCode'] === '4002702' ? 'PASS' : 'FAIL',
        'notes' => isset($result_11_9['responseMessage']) ? $result_11_9['responseMessage'] : ''
    ];
    
    echo "Request: " . $test_11_9['request'] . "\n";
    echo "Response: " . $test_11_9['response'] . "\n";
    echo "Result: " . $test_11_9['result'] . "\n\n";
    
    $results[] = $test_11_9;
    
} else {
    echo "✗ Failed to create VA for testing\n";
    echo "Response: " . json_encode($create_result) . "\n";
}

// Summary
echo "\n=== SUMMARY ===\n";
$passed = count(array_filter($results, function($r) { return $r['result'] === 'PASS'; }));
$failed = count(array_filter($results, function($r) { return $r['result'] === 'FAIL'; }));
echo "Total Tests: " . count($results) . "\n";
echo "Passed: $passed\n";
echo "Failed: $failed\n\n";

// Save to JSON
file_put_contents(__DIR__ . '/uat-inquiry-results.json', json_encode($results, JSON_PRETTY_PRINT));
echo "Results saved to uat-inquiry-results.json\n";
