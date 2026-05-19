<?php
/**
 * Ayolinx UAT Test Script
 * Automated testing untuk mengisi UAT.md
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);
date_default_timezone_set('Asia/Jakarta');

// Load WordPress
require_once __DIR__ . '/../../../wp-load.php';

// Color output helpers
function echo_header($text) {
    echo "\n" . str_repeat("=", 80) . "\n";
    echo "  " . $text . "\n";
    echo str_repeat("=", 80) . "\n\n";
}

function echo_test($num, $name) {
    echo "\n--- TEST {$num}: {$name} ---\n";
}

function echo_result($pass, $message = '') {
    $status = $pass ? "✓ PASS" : "✗ FAIL";
    echo "{$status}";
    if ($message) echo " - {$message}";
    echo "\n";
}

// Get settings
$settings = get_option('woocommerce_ayolinx_settings', []);
$customer_no = $settings['customer_no'] ?? '';
$client_key = $settings['client_key'] ?? '';
$client_secret = $settings['client_secret'] ?? '';
$environment = $settings['environment'] ?? 'sandbox';
$private_key_path = __DIR__ . '/keys/ayolinx-private-key.pem';

$base_url = ($environment === 'production') 
    ? 'https://openapi.ayolinx.id'
    : 'https://sandbox.ayolinx.id';

// Load private key
$private_key = file_get_contents($private_key_path);
if (!$private_key) {
    die("ERROR: Cannot load private key!\n");
}

// Helper functions
function generate_signature_b2b($client_key, $timestamp, $private_key) {
    $string_to_sign = $client_key . '|' . $timestamp;
    openssl_sign($string_to_sign, $signature, $private_key, OPENSSL_ALGO_SHA256);
    return base64_encode($signature);
}

function generate_signature_b2b2c($method, $endpoint, $token, $body, $timestamp, $client_secret) {
    $body_hash = strtolower(hash('sha256', $body));
    $string_to_sign = "{$method}:{$endpoint}:{$token}:{$body_hash}:{$timestamp}";
    $signature = hash_hmac('sha256', $string_to_sign, $client_secret, true);
    return base64_encode($signature);
}

function get_access_token($base_url, $client_key, $private_key) {
    $timestamp = date('Y-m-d\TH:i:sP');
    $signature = generate_signature_b2b($client_key, $timestamp, $private_key);
    
    $body = json_encode(['grantType' => 'client_credentials']);
    
    $ch = curl_init($base_url . '/v1.0/access-token/b2b');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'X-CLIENT-KEY: ' . $client_key,
            'X-TIMESTAMP: ' . $timestamp,
            'X-SIGNATURE: ' . $signature,
        ],
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_TIMEOUT => 30,
    ]);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    $result = json_decode($response, true);
    return [
        'http_code' => $http_code,
        'response' => $result,
        'token' => $result['accessToken'] ?? null
    ];
}

function create_va_request($base_url, $token, $client_key, $client_secret, $private_key, $options = []) {
    $timestamp = date('Y-m-d\TH:i:sP');
    $external_id = $options['external_id'] ?? 'UAT-' . time() . '-' . rand(1000, 9999);
    
    $body_data = [
        'partnerServiceId' => $options['partner_service_id'] ?? $customer_no ?? '646',
        'customerNo' => $options['customer_no'] ?? $customer_no ?? '646',
        'virtualAccountName' => $options['va_name'] ?? 'UAT Test',
        'virtualAccountEmail' => $options['va_email'] ?? 'uat@test.com',
        'virtualAccountPhone' => $options['va_phone'] ?? '081234567890',
        'trxId' => $options['trx_id'] ?? 'TRX-' . time(),
        'totalAmount' => [
            'value' => $options['amount'] ?? '100000.00',
            'currency' => 'IDR'
        ],
        'additionalInfo' => [
            'channel' => $options['channel'] ?? 'VIRTUAL_ACCOUNT_BNI',
        ]
    ];
    
    // Merge custom body if provided
    if (isset($options['custom_body'])) {
        $body_data = $options['custom_body'];
    }
    
    $body = json_encode($body_data);
    $signature = generate_signature_b2b2c('POST', '/v1.0/transfer-va/create-va', $token, $body, $timestamp, $client_secret);
    
    $headers = [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $token,
        'X-PARTNER-ID: ' . $client_key,
        'X-EXTERNAL-ID: ' . $external_id,
        'X-SIGNATURE: ' . $signature,
    ];
    
    // Add X-TIMESTAMP if specified
    if (isset($options['include_timestamp']) && $options['include_timestamp']) {
        $headers[] = 'X-TIMESTAMP: ' . $timestamp;
    }
    
    // Custom headers
    if (isset($options['custom_headers'])) {
        $headers = array_merge($headers, $options['custom_headers']);
    }
    
    $ch = curl_init($base_url . '/v1.0/transfer-va/create-va');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_TIMEOUT => 30,
    ]);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return [
        'http_code' => $http_code,
        'request_body' => $body_data,
        'request_headers' => $headers,
        'response' => json_decode($response, true),
        'response_raw' => $response,
        'external_id' => $external_id
    ];
}

// Start testing
echo_header("AYOLINX UAT AUTOMATED TESTING");
echo "Environment: {$environment}\n";
echo "Base URL: {$base_url}\n";
echo "Customer No: {$customer_no}\n";
echo "Client Key: " . substr($client_key, 0, 20) . "...\n";

$test_results = [];

// ============================================================================
// TEST 11.2: Unauthorized Signature (dengan X-TIMESTAMP header)
// ============================================================================
echo_test("11.2", "Unauthorized Signature");
$token_result = get_access_token($base_url, $client_key, $private_key);
if ($token_result['token']) {
    $result = create_va_request($base_url, $token_result['token'], $client_key, $client_secret, $private_key, [
        'include_timestamp' => true // Ini yang bikin unauthorized
    ]);
    
    $pass = ($result['response']['responseCode'] ?? '') === '4017300';
    echo_result($pass, "Response Code: " . ($result['response']['responseCode'] ?? 'N/A'));
    
    $test_results['11.2'] = [
        'pass' => $pass,
        'request' => json_encode($result['request_body'], JSON_PRETTY_PRINT),
        'response' => json_encode($result['response'], JSON_PRETTY_PRINT),
        'notes' => 'X-TIMESTAMP header menyebabkan Unauthorized Signature'
    ];
    
    echo "Response: " . json_encode($result['response'], JSON_PRETTY_PRINT) . "\n";
}

// ============================================================================
// TEST 11.14: Create VA Success (tanpa X-TIMESTAMP)
// ============================================================================
echo_test("11.14", "Create VA - Success");
$token_result = get_access_token($base_url, $client_key, $private_key);
if ($token_result['token']) {
    $result = create_va_request($base_url, $token_result['token'], $client_key, $client_secret, $private_key, [
        'amount' => '150000.00',
        'va_name' => 'UAT Test Create VA',
        'channel' => 'VIRTUAL_ACCOUNT_BNI'
    ]);
    
    $pass = ($result['response']['responseCode'] ?? '') === '2002700';
    echo_result($pass, "Response Code: " . ($result['response']['responseCode'] ?? 'N/A'));
    
    if ($pass) {
        $va_number = $result['response']['virtualAccountData']['virtualAccountNo'] ?? 'N/A';
        echo "VA Number: {$va_number}\n";
    }
    
    $test_results['11.14'] = [
        'pass' => $pass,
        'request' => json_encode($result['request_body'], JSON_PRETTY_PRINT),
        'response' => json_encode($result['response'], JSON_PRETTY_PRINT),
        'notes' => 'Create VA berhasil tanpa X-TIMESTAMP header'
    ];
    
    echo "Response: " . json_encode($result['response'], JSON_PRETTY_PRINT) . "\n";
}

// ============================================================================
// TEST 11.3: Missing Mandatory Field
// ============================================================================
echo_test("11.3", "Missing Mandatory Field");
$token_result = get_access_token($base_url, $client_key, $private_key);
if ($token_result['token']) {
    $result = create_va_request($base_url, $token_result['token'], $client_key, $client_secret, $private_key, [
        'custom_body' => [
            'partnerServiceId' => $customer_no,
            // customerNo hilang (mandatory)
            'virtualAccountName' => 'Test Missing Field',
            'totalAmount' => [
                'value' => '100000.00',
                'currency' => 'IDR'
            ]
        ]
    ]);
    
    $response_code = $result['response']['responseCode'] ?? '';
    $pass = (substr($response_code, 0, 3) === '400');
    echo_result($pass, "Response Code: {$response_code}");
    
    $test_results['11.3'] = [
        'pass' => $pass,
        'request' => json_encode($result['request_body'], JSON_PRETTY_PRINT),
        'response' => json_encode($result['response'], JSON_PRETTY_PRINT),
        'notes' => 'customerNo field dihilangkan'
    ];
    
    echo "Response: " . json_encode($result['response'], JSON_PRETTY_PRINT) . "\n";
}

// ============================================================================
// TEST 11.5: Same X-EXTERNAL-ID (Conflict)
// ============================================================================
echo_test("11.5", "Same X-EXTERNAL-ID");
$token_result = get_access_token($base_url, $client_key, $private_key);
if ($token_result['token']) {
    $external_id = 'DUPLICATE-' . time();
    
    // First request
    $result1 = create_va_request($base_url, $token_result['token'], $client_key, $client_secret, $private_key, [
        'external_id' => $external_id
    ]);
    
    echo "First request: " . ($result1['response']['responseCode'] ?? 'N/A') . "\n";
    
    // Second request with same external ID
    sleep(2);
    $result2 = create_va_request($base_url, $token_result['token'], $client_key, $client_secret, $private_key, [
        'external_id' => $external_id
    ]);
    
    $response_code = $result2['response']['responseCode'] ?? '';
    $pass = (substr($response_code, 0, 3) === '409');
    echo_result($pass, "Response Code: {$response_code}");
    
    $test_results['11.5'] = [
        'pass' => $pass,
        'request' => json_encode($result2['request_body'], JSON_PRETTY_PRINT),
        'response' => json_encode($result2['response'], JSON_PRETTY_PRINT),
        'notes' => "Duplicate X-EXTERNAL-ID: {$external_id}"
    ];
    
    echo "Response: " . json_encode($result2['response'], JSON_PRETTY_PRINT) . "\n";
}

// ============================================================================
// TEST 11.1: Access Token Invalid
// ============================================================================
echo_test("11.1", "Access Token Invalid");
$result = create_va_request($base_url, 'INVALID_TOKEN_12345', $client_key, $client_secret, $private_key, [
    'amount' => '100000.00'
]);

$response_code = $result['response']['responseCode'] ?? '';
$pass = (substr($response_code, 0, 3) === '401');
echo_result($pass, "Response Code: {$response_code}");

$test_results['11.1'] = [
    'pass' => $pass,
    'request' => 'Token: INVALID_TOKEN_12345',
    'response' => json_encode($result['response'], JSON_PRETTY_PRINT),
    'notes' => 'Menggunakan access token palsu'
];

echo "Response: " . json_encode($result['response'], JSON_PRETTY_PRINT) . "\n";

// ============================================================================
// TEST SUMMARY
// ============================================================================
echo_header("TEST SUMMARY");

$total_tests = count($test_results);
$passed = 0;
$failed = 0;

foreach ($test_results as $test_num => $result) {
    $status = $result['pass'] ? "✓ PASS" : "✗ FAIL";
    echo "Test {$test_num}: {$status}\n";
    if ($result['pass']) {
        $passed++;
    } else {
        $failed++;
    }
}

echo "\n";
echo "Total Tests: {$total_tests}\n";
echo "Passed: {$passed}\n";
echo "Failed: {$failed}\n";
echo "\n";

// Save detailed results
$output_file = __DIR__ . '/uat-results.json';
file_put_contents($output_file, json_encode($test_results, JSON_PRETTY_PRINT));
echo "Detailed results saved to: uat-results.json\n";

echo_header("TESTING COMPLETE");
