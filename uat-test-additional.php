<?php
/**
 * Additional UAT Tests - Test 11.4 (Invalid Field Format)
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);
date_default_timezone_set('Asia/Jakarta');

// Load WordPress
require_once __DIR__ . '/../../../wp-load.php';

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

$private_key = file_get_contents($private_key_path);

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
    curl_close($ch);
    
    $result = json_decode($response, true);
    return $result['accessToken'] ?? null;
}

function test_invalid_format($base_url, $token, $client_key, $client_secret, $private_key, $body_data, $test_name) {
    $timestamp = date('Y-m-d\TH:i:sP');
    $external_id = 'UAT-INVALID-' . time() . '-' . rand(1000, 9999);
    
    $body = json_encode($body_data);
    $signature = generate_signature_b2b2c('POST', '/v1.0/transfer-va/create-va', $token, $body, $timestamp, $client_secret);
    
    $ch = curl_init($base_url . '/v1.0/transfer-va/create-va');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $token,
            'X-PARTNER-ID: ' . $client_key,
            'X-EXTERNAL-ID: ' . $external_id,
            'X-SIGNATURE: ' . $signature,
        ],
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_TIMEOUT => 30,
    ]);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    $result = json_decode($response, true);
    
    echo "\n--- TEST: {$test_name} ---\n";
    echo "Request Body: " . json_encode($body_data, JSON_PRETTY_PRINT) . "\n";
    echo "HTTP Code: {$http_code}\n";
    echo "Response: " . json_encode($result, JSON_PRETTY_PRINT) . "\n";
    
    $response_code = $result['responseCode'] ?? '';
    $is_error = (substr($response_code, 0, 3) === '400' || substr($response_code, 0, 3) === '500');
    echo "Status: " . ($is_error ? "✓ DETECTED" : "✗ NOT DETECTED") . "\n";
    
    return [
        'test_name' => $test_name,
        'http_code' => $http_code,
        'response_code' => $response_code,
        'response_message' => $result['responseMessage'] ?? '',
        'detected' => $is_error,
        'request' => $body_data,
        'response' => $result
    ];
}

echo str_repeat("=", 80) . "\n";
echo "  UAT TEST 11.4 - INVALID FIELD FORMAT\n";
echo str_repeat("=", 80) . "\n\n";

echo "Environment: {$environment}\n";
echo "Base URL: {$base_url}\n\n";

// Get access token
echo "Getting access token...\n";
$token = get_access_token($base_url, $client_key, $private_key);
if (!$token) {
    die("ERROR: Cannot get access token!\n");
}
echo "Access token obtained: " . substr($token, 0, 20) . "...\n\n";

$test_results = [];

// ============================================================================
// TEST 1: Invalid Amount Format (text instead of number)
// ============================================================================
$test_results[] = test_invalid_format($base_url, $token, $client_key, $client_secret, $private_key, [
    'partnerServiceId' => $customer_no,
    'customerNo' => $customer_no,
    'virtualAccountName' => 'Invalid Amount Test',
    'virtualAccountEmail' => 'test@test.com',
    'virtualAccountPhone' => '081234567890',
    'trxId' => 'TRX-INVALID-' . time(),
    'totalAmount' => [
        'value' => 'INVALID_AMOUNT_TEXT', // Invalid: should be numeric
        'currency' => 'IDR'
    ],
    'additionalInfo' => [
        'channel' => 'VIRTUAL_ACCOUNT_BNI'
    ]
], '11.4a - Invalid Amount Format (Text)');

sleep(2);

// ============================================================================
// TEST 2: Invalid Email Format
// ============================================================================
$test_results[] = test_invalid_format($base_url, $token, $client_key, $client_secret, $private_key, [
    'partnerServiceId' => $customer_no,
    'customerNo' => $customer_no,
    'virtualAccountName' => 'Invalid Email Test',
    'virtualAccountEmail' => 'INVALID_EMAIL_NO_AT_SIGN', // Invalid email format
    'virtualAccountPhone' => '081234567890',
    'trxId' => 'TRX-INVALID-' . time(),
    'totalAmount' => [
        'value' => '100000.00',
        'currency' => 'IDR'
    ],
    'additionalInfo' => [
        'channel' => 'VIRTUAL_ACCOUNT_BNI'
    ]
], '11.4b - Invalid Email Format');

sleep(2);

// ============================================================================
// TEST 3: Invalid Phone Format
// ============================================================================
$test_results[] = test_invalid_format($base_url, $token, $client_key, $client_secret, $private_key, [
    'partnerServiceId' => $customer_no,
    'customerNo' => $customer_no,
    'virtualAccountName' => 'Invalid Phone Test',
    'virtualAccountEmail' => 'test@test.com',
    'virtualAccountPhone' => 'INVALID-PHONE-ABC123', // Invalid phone format
    'trxId' => 'TRX-INVALID-' . time(),
    'totalAmount' => [
        'value' => '100000.00',
        'currency' => 'IDR'
    ],
    'additionalInfo' => [
        'channel' => 'VIRTUAL_ACCOUNT_BNI'
    ]
], '11.4c - Invalid Phone Format');

sleep(2);

// ============================================================================
// TEST 4: Invalid Currency
// ============================================================================
$test_results[] = test_invalid_format($base_url, $token, $client_key, $client_secret, $private_key, [
    'partnerServiceId' => $customer_no,
    'customerNo' => $customer_no,
    'virtualAccountName' => 'Invalid Currency Test',
    'virtualAccountEmail' => 'test@test.com',
    'virtualAccountPhone' => '081234567890',
    'trxId' => 'TRX-INVALID-' . time(),
    'totalAmount' => [
        'value' => '100000.00',
        'currency' => 'USD' // Invalid: should be IDR
    ],
    'additionalInfo' => [
        'channel' => 'VIRTUAL_ACCOUNT_BNI'
    ]
], '11.4d - Invalid Currency (USD instead of IDR)');

sleep(2);

// ============================================================================
// TEST 5: Invalid Channel
// ============================================================================
$test_results[] = test_invalid_format($base_url, $token, $client_key, $client_secret, $private_key, [
    'partnerServiceId' => $customer_no,
    'customerNo' => $customer_no,
    'virtualAccountName' => 'Invalid Channel Test',
    'virtualAccountEmail' => 'test@test.com',
    'virtualAccountPhone' => '081234567890',
    'trxId' => 'TRX-INVALID-' . time(),
    'totalAmount' => [
        'value' => '100000.00',
        'currency' => 'IDR'
    ],
    'additionalInfo' => [
        'channel' => 'INVALID_CHANNEL_XYZ' // Invalid channel
    ]
], '11.4e - Invalid Channel Name');

// ============================================================================
// SUMMARY
// ============================================================================
echo "\n" . str_repeat("=", 80) . "\n";
echo "  TEST SUMMARY\n";
echo str_repeat("=", 80) . "\n\n";

$detected_count = 0;
$not_detected_count = 0;
$validation_works = [];
$validation_missing = [];

foreach ($test_results as $result) {
    $status = $result['detected'] ? "✓" : "✗";
    echo "{$status} {$result['test_name']}: ";
    echo "Code {$result['response_code']} - {$result['response_message']}\n";
    
    if ($result['detected']) {
        $detected_count++;
        $validation_works[] = $result['test_name'];
    } else {
        $not_detected_count++;
        $validation_missing[] = $result['test_name'];
    }
}

echo "\n";
echo "Total Tests: " . count($test_results) . "\n";
echo "Detected as Invalid: {$detected_count}\n";
echo "Not Detected (Passed): {$not_detected_count}\n\n";

if ($detected_count > 0) {
    echo "✓ API Validation Working For:\n";
    foreach ($validation_works as $test) {
        echo "  - {$test}\n";
    }
    echo "\n";
}

if ($not_detected_count > 0) {
    echo "⚠ API Validation Missing For:\n";
    foreach ($validation_missing as $test) {
        echo "  - {$test}\n";
    }
    echo "\n";
}

// Save results
$output_file = __DIR__ . '/uat-11.4-results.json';
file_put_contents($output_file, json_encode($test_results, JSON_PRETTY_PRINT));
echo "Results saved to: uat-11.4-results.json\n";

echo "\n" . str_repeat("=", 80) . "\n";
echo "  TESTING COMPLETE\n";
echo str_repeat("=", 80) . "\n";
