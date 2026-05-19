<?php
/**
 * UAT Tester - Update/Delete VA Endpoints (Test 11.15-11.18)
 * Test update and delete VA operations
 */

require_once __DIR__ . '/../../../wp-load.php';

// Initialize gateway
$gateway = new Ayolinx_WooCommerce_Gateway();
$api = new Ayolinx_API($gateway);

echo "=== UAT TESTER: UPDATE/DELETE VA ENDPOINTS ===\n";
echo "Date: " . date('Y-m-d H:i:s') . "\n\n";

$results = [];

// First, create a VA to test update/delete
echo ">> Creating VA for testing...\n";
$trx_id = 'UAT-UPD-' . time();
$create_result = $api->create_payment_raw([
    'totalAmount' => ['value' => '75000.00', 'currency' => 'IDR'],
    'partnerServiceId' => '646',
    'customerNo' => '646',
    'virtualAccountName' => 'TEST UPDATE DELETE',
    'virtualAccountEmail' => 'testupdate@test.com',
    'virtualAccountPhone' => '081234567890',
    'virtualAccountTrxType' => 'C',
    'trxId' => $trx_id,
    'additionalInfo' => [
        'channel' => 'VIRTUAL_ACCOUNT_BRI',
    ]
], 'VIRTUAL_ACCOUNT_BRI');

if (isset($create_result['responseCode']) && $create_result['responseCode'] === '2002700') {
    $va_number = $create_result['virtualAccountData']['virtualAccountNo'];
    $partner_service_id = $create_result['virtualAccountData']['partnerServiceId'];
    $customer_no = $create_result['virtualAccountData']['customerNo'];
    
    echo "✓ VA Created: $va_number\n\n";
    
    // Test 11.15: Update VA Success
    echo "TEST 11.15: Update VA - Success\n";
    echo "-------------------------------\n";
    
    $update_data = [
        'virtualAccountName' => 'UPDATED NAME TEST',
        'virtualAccountEmail' => 'updated@test.com',
        'totalAmount' => [
            'value' => '100000.00',
            'currency' => 'IDR'
        ],
        'trxId' => $trx_id
    ];
    
    $result_11_15 = $api->update_va($va_number, $partner_service_id, $customer_no, $update_data);
    
    $test_11_15 = [
        'test_id' => '11.15',
        'service' => 'Update VA',
        'scenario' => 'Valid Update VA',
        'expected' => 'responseCode 2002700 - Success',
        'request' => json_encode(array_merge([
            'virtualAccountNo' => $va_number,
            'partnerServiceId' => $partner_service_id,
            'customerNo' => $customer_no
        ], $update_data)),
        'response' => json_encode($result_11_15),
        'result' => isset($result_11_15['responseCode']) && $result_11_15['responseCode'] === '2002700' ? 'PASS' : 'FAIL',
        'notes' => isset($result_11_15['responseMessage']) ? $result_11_15['responseMessage'] : ''
    ];
    
    echo "Request: " . $test_11_15['request'] . "\n";
    echo "Response: " . $test_11_15['response'] . "\n";
    echo "Result: " . $test_11_15['result'] . "\n\n";
    
    $results[] = $test_11_15;
    
    // Test 11.16: Update Status VA
    echo "TEST 11.16: Update VA Status\n";
    echo "----------------------------\n";
    echo "Note: Using update_va with status change\n";
    
    $status_data = [
        'status' => 'INACTIVE',
        'trxId' => $trx_id
    ];
    
    $result_11_16 = $api->update_va($va_number, $partner_service_id, $customer_no, $status_data);
    
    $test_11_16 = [
        'test_id' => '11.16',
        'service' => 'Update VA Status',
        'scenario' => 'Change VA Status to INACTIVE',
        'expected' => 'responseCode 2002700 - Success',
        'request' => json_encode(array_merge([
            'virtualAccountNo' => $va_number,
            'partnerServiceId' => $partner_service_id,
            'customerNo' => $customer_no
        ], $status_data)),
        'response' => json_encode($result_11_16),
        'result' => isset($result_11_16['responseCode']) && $result_11_16['responseCode'] === '2002700' ? 'PASS' : 'FAIL',
        'notes' => isset($result_11_16['responseMessage']) ? $result_11_16['responseMessage'] : ''
    ];
    
    echo "Request: " . $test_11_16['request'] . "\n";
    echo "Response: " . $test_11_16['response'] . "\n";
    echo "Result: " . $test_11_16['result'] . "\n\n";
    
    $results[] = $test_11_16;
    
    // Create another VA for delete test
    echo ">> Creating another VA for delete test...\n";
    $trx_id_del = 'UAT-DEL-' . time();
    $create_del_result = $api->create_payment_raw([
        'totalAmount' => ['value' => '80000.00', 'currency' => 'IDR'],
        'partnerServiceId' => '646',
        'customerNo' => '646',
        'virtualAccountName' => 'TEST DELETE',
        'virtualAccountEmail' => 'testdelete@test.com',
        'virtualAccountPhone' => '081234567890',
        'virtualAccountTrxType' => 'C',
        'trxId' => $trx_id_del,
        'additionalInfo' => [
            'channel' => 'VIRTUAL_ACCOUNT_MANDIRI',
        ]
    ], 'VIRTUAL_ACCOUNT_MANDIRI');
    
    if (isset($create_del_result['responseCode']) && $create_del_result['responseCode'] === '2002700') {
        $va_number_del = $create_del_result['virtualAccountData']['virtualAccountNo'];
        $partner_service_id_del = $create_del_result['virtualAccountData']['partnerServiceId'];
        $customer_no_del = $create_del_result['virtualAccountData']['customerNo'];
        
        echo "✓ VA Created for delete: $va_number_del\n\n";
        
        // Test 11.17: Update Invalid VA
        echo "TEST 11.17: Update VA - Invalid VA Number\n";
        echo "-----------------------------------------\n";
        
        $result_11_17 = $api->update_va('9999999999999999', $partner_service_id, $customer_no, [
            'virtualAccountName' => 'SHOULD FAIL',
            'trxId' => 'TEST-FAIL-' . time()
        ]);
        
        $test_11_17 = [
            'test_id' => '11.17',
            'service' => 'Update VA',
            'scenario' => 'Invalid VA Number',
            'expected' => 'responseCode 4042712 - Not Found',
            'request' => json_encode([
                'virtualAccountNo' => '9999999999999999',
                'partnerServiceId' => $partner_service_id,
                'customerNo' => $customer_no,
                'virtualAccountName' => 'SHOULD FAIL'
            ]),
            'response' => json_encode($result_11_17),
            'result' => isset($result_11_17['responseCode']) && $result_11_17['responseCode'] === '4042712' ? 'PASS' : 'FAIL',
            'notes' => isset($result_11_17['responseMessage']) ? $result_11_17['responseMessage'] : ''
        ];
        
        echo "Request: " . $test_11_17['request'] . "\n";
        echo "Response: " . $test_11_17['response'] . "\n";
        echo "Result: " . $test_11_17['result'] . "\n\n";
        
        $results[] = $test_11_17;
        
        // Test 11.18: Delete VA Success
        echo "TEST 11.18: Delete VA - Success\n";
        echo "-------------------------------\n";
        
        $result_11_18 = $api->delete_va($va_number_del, $partner_service_id_del, $customer_no_del, $trx_id_del);
        
        $test_11_18 = [
            'test_id' => '11.18',
            'service' => 'Delete VA',
            'scenario' => 'Valid Delete VA',
            'expected' => 'responseCode 2002700 - Success',
            'request' => json_encode([
                'virtualAccountNo' => $va_number_del,
                'partnerServiceId' => $partner_service_id_del,
                'customerNo' => $customer_no_del,
                'trxId' => $trx_id_del
            ]),
            'response' => json_encode($result_11_18),
            'result' => isset($result_11_18['responseCode']) && $result_11_18['responseCode'] === '2002700' ? 'PASS' : 'FAIL',
            'notes' => isset($result_11_18['responseMessage']) ? $result_11_18['responseMessage'] : ''
        ];
        
        echo "Request: " . $test_11_18['request'] . "\n";
        echo "Response: " . $test_11_18['response'] . "\n";
        echo "Result: " . $test_11_18['result'] . "\n\n";
        
        $results[] = $test_11_18;
    }
    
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
file_put_contents(__DIR__ . '/uat-update-delete-results.json', json_encode($results, JSON_PRETTY_PRINT));
echo "Results saved to uat-update-delete-results.json\n";
