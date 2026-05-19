<?php
/**
 * UAT Tester - Status & Report Endpoints (Test 11.32-11.33)
 * Test transaction status inquiry and report generation
 */

require_once __DIR__ . '/../../../wp-load.php';

// Initialize gateway
$gateway = new Ayolinx_WooCommerce_Gateway();
$api = new Ayolinx_API($gateway);

echo "=== UAT TESTER: STATUS & REPORT ENDPOINTS ===\n";
echo "Date: " . date('Y-m-d H:i:s') . "\n\n";

$results = [];

// First, create a VA to have transaction data
echo ">> Creating VA for testing...\n";
$trx_id = 'UAT-STATUS-' . time();
$create_result = $api->create_payment_raw([
    'totalAmount' => ['value' => '60000.00', 'currency' => 'IDR'],
    'partnerServiceId' => '646',
    'customerNo' => '646',
    'virtualAccountName' => 'TEST STATUS REPORT',
    'virtualAccountEmail' => 'teststatus@test.com',
    'virtualAccountPhone' => '081234567890',
    'virtualAccountTrxType' => 'C',
    'trxId' => $trx_id,
    'additionalInfo' => [
        'channel' => 'VIRTUAL_ACCOUNT_BSI',
    ]
], 'VIRTUAL_ACCOUNT_BSI');

if (isset($create_result['responseCode']) && $create_result['responseCode'] === '2002700') {
    $va_number = $create_result['virtualAccountData']['virtualAccountNo'];
    $partner_service_id = $create_result['virtualAccountData']['partnerServiceId'];
    
    echo "✓ VA Created: $va_number\n";
    echo "✓ Transaction ID: $trx_id\n\n";
    
    // Test 11.33: Transaction Status Inquiry - Success
    echo "TEST 11.33: Transaction Status Inquiry - Success\n";
    echo "------------------------------------------------\n";
    
    $result_11_33 = $api->inquiry_status($trx_id);
    
    $test_11_33 = [
        'test_id' => '11.33',
        'service' => 'Transaction Status Inquiry',
        'scenario' => 'Valid Status Inquiry',
        'expected' => 'responseCode 2005400 - Success',
        'request' => json_encode([
            'originalPartnerReferenceNo' => $trx_id,
            'serviceCode' => '15'
        ]),
        'response' => json_encode($result_11_33),
        'result' => isset($result_11_33['responseCode']) && in_array($result_11_33['responseCode'], ['2005400', '2002700']) ? 'PASS' : 'FAIL',
        'notes' => isset($result_11_33['responseMessage']) ? $result_11_33['responseMessage'] : ''
    ];
    
    echo "Request: " . $test_11_33['request'] . "\n";
    echo "Response: " . $test_11_33['response'] . "\n";
    echo "Result: " . $test_11_33['result'] . "\n\n";
    
    $results[] = $test_11_33;
    
    // Test invalid transaction status
    echo "TEST 11.33b: Transaction Status Inquiry - Invalid Transaction\n";
    echo "-------------------------------------------------------------\n";
    
    $result_11_33b = $api->inquiry_status('INVALID-TRX-999999');
    
    $test_11_33b = [
        'test_id' => '11.33b',
        'service' => 'Transaction Status Inquiry',
        'scenario' => 'Invalid Transaction ID',
        'expected' => 'responseCode 4045400 or 4042712 - Not Found',
        'request' => json_encode([
            'originalPartnerReferenceNo' => 'INVALID-TRX-999999',
            'serviceCode' => '15'
        ]),
        'response' => json_encode($result_11_33b),
        'result' => isset($result_11_33b['responseCode']) && in_array($result_11_33b['responseCode'], ['4045400', '4042712']) ? 'PASS' : 'FAIL',
        'notes' => isset($result_11_33b['responseMessage']) ? $result_11_33b['responseMessage'] : ''
    ];
    
    echo "Request: " . $test_11_33b['request'] . "\n";
    echo "Response: " . $test_11_33b['response'] . "\n";
    echo "Result: " . $test_11_33b['result'] . "\n\n";
    
    $results[] = $test_11_33b;
    
    // Test 11.32: Report VA - Success
    echo "TEST 11.32: Report VA - Success\n";
    echo "-------------------------------\n";
    
    // Date range: today to today
    $start_date = date('Y-m-d') . 'T00:00:00+07:00';
    $end_date = date('Y-m-d') . 'T23:59:59+07:00';
    
    $result_11_32 = $api->get_report($start_date, $end_date, $partner_service_id);
    
    $test_11_32 = [
        'test_id' => '11.32',
        'service' => 'Report VA',
        'scenario' => 'Valid Report Request',
        'expected' => 'responseCode 2002700 - Success',
        'request' => json_encode([
            'partnerServiceId' => $partner_service_id,
            'startDate' => $start_date,
            'endDate' => $end_date
        ]),
        'response' => json_encode($result_11_32),
        'result' => isset($result_11_32['responseCode']) && $result_11_32['responseCode'] === '2002700' ? 'PASS' : 'FAIL',
        'notes' => isset($result_11_32['responseMessage']) ? $result_11_32['responseMessage'] : ''
    ];
    
    echo "Request: " . $test_11_32['request'] . "\n";
    echo "Response: " . $test_11_32['response'] . "\n";
    echo "Result: " . $test_11_32['result'] . "\n\n";
    
    $results[] = $test_11_32;
    
    // Test report with invalid date range
    echo "TEST 11.32b: Report VA - Invalid Date Range\n";
    echo "-------------------------------------------\n";
    
    $result_11_32b = $api->get_report('invalid-date', 'invalid-date', $partner_service_id);
    
    $test_11_32b = [
        'test_id' => '11.32b',
        'service' => 'Report VA',
        'scenario' => 'Invalid Date Format',
        'expected' => 'responseCode 4002702 - Invalid Field Format',
        'request' => json_encode([
            'partnerServiceId' => $partner_service_id,
            'startDate' => 'invalid-date',
            'endDate' => 'invalid-date'
        ]),
        'response' => json_encode($result_11_32b),
        'result' => isset($result_11_32b['responseCode']) && $result_11_32b['responseCode'] === '4002702' ? 'PASS' : 'FAIL',
        'notes' => isset($result_11_32b['responseMessage']) ? $result_11_32b['responseMessage'] : ''
    ];
    
    echo "Request: " . $test_11_32b['request'] . "\n";
    echo "Response: " . $test_11_32b['response'] . "\n";
    echo "Result: " . $test_11_32b['result'] . "\n\n";
    
    $results[] = $test_11_32b;
    
    // Test report with invalid partner service ID
    echo "TEST 11.32c: Report VA - Invalid Partner Service ID\n";
    echo "---------------------------------------------------\n";
    
    $result_11_32c = $api->get_report($start_date, $end_date, '999');
    
    $test_11_32c = [
        'test_id' => '11.32c',
        'service' => 'Report VA',
        'scenario' => 'Invalid Partner Service ID',
        'expected' => 'responseCode 4042711 - Partner Not Found',
        'request' => json_encode([
            'partnerServiceId' => '999',
            'startDate' => $start_date,
            'endDate' => $end_date
        ]),
        'response' => json_encode($result_11_32c),
        'result' => isset($result_11_32c['responseCode']) && $result_11_32c['responseCode'] === '4042711' ? 'PASS' : 'FAIL',
        'notes' => isset($result_11_32c['responseMessage']) ? $result_11_32c['responseMessage'] : ''
    ];
    
    echo "Request: " . $test_11_32c['request'] . "\n";
    echo "Response: " . $test_11_32c['response'] . "\n";
    echo "Result: " . $test_11_32c['result'] . "\n\n";
    
    $results[] = $test_11_32c;
    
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
file_put_contents(__DIR__ . '/uat-status-report-results.json', json_encode($results, JSON_PRETTY_PRINT));
echo "Results saved to uat-status-report-results.json\n";
