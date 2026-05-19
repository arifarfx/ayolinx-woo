<?php
/**
 * Debug Signature Generation
 * Test signature generation untuk debug "Unauthorized Signature" error
 */

require_once __DIR__ . '/../../../wp-load.php';

// Simulasi data yang sama seperti saat create payment
$client_key = 'CKSandbox-b50ed43d-3a1f-4f7b-8f10-b916ff9cfeb7';
$client_secret = 'SKSandbox-989cf5f8-5170-4ebc-853d-756c3be3fcb2';
$private_key_path = __DIR__ . '/keys/ayolinx-private-key.pem';

// Load private key
$private_key_content = file_get_contents($private_key_path);
$private_key = openssl_pkey_get_private($private_key_content);

echo "╔══════════════════════════════════════════════════════════════╗\n";
echo "║           DEBUG SIGNATURE GENERATION                         ║\n";
echo "╚══════════════════════════════════════════════════════════════╝\n\n";

// 1. Test B2B Signature (Access Token)
echo "🔍 TEST 1: B2B Signature (Access Token)\n";
echo "─────────────────────────────────────────────────────────────\n";

$timestamp = date('c'); // ISO 8601 format
echo "Timestamp: $timestamp\n";
echo "Format: " . date('Y-m-d\TH:i:sP') . "\n\n";

$string_to_sign_b2b = $client_key . '|' . $timestamp;
echo "String to Sign (B2B):\n";
echo "$string_to_sign_b2b\n\n";

$signature_b2b = '';
openssl_sign($string_to_sign_b2b, $signature_b2b, $private_key, OPENSSL_ALGO_SHA256);
$signature_b2b_b64 = base64_encode($signature_b2b);

echo "Signature (base64):\n";
echo "$signature_b2b_b64\n\n";

// 2. Test actual API call untuk get access token
echo "🌐 TEST 2: Actual API Call - Get Access Token\n";
echo "─────────────────────────────────────────────────────────────\n";

$body = json_encode(['grantType' => 'client_credentials']);
echo "Request Body:\n$body\n\n";

$headers = [
    'Content-Type' => 'application/json',
    'X-CLIENT-KEY' => $client_key,
    'X-TIMESTAMP' => $timestamp,
    'X-SIGNATURE' => $signature_b2b_b64,
];

echo "Request Headers:\n";
foreach ($headers as $key => $value) {
    $display_value = strlen($value) > 100 ? substr($value, 0, 100) . '...' : $value;
    echo "  $key: $display_value\n";
}
echo "\n";

$ch = curl_init('https://sandbox.ayolinx.id/v1.0/access-token/b2b');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $body,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'X-CLIENT-KEY: ' . $client_key,
        'X-TIMESTAMP: ' . $timestamp,
        'X-SIGNATURE: ' . $signature_b2b_b64,
    ],
]);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "Response Code: $http_code\n";
echo "Response Body:\n";
$response_data = json_decode($response, true);
echo json_encode($response_data, JSON_PRETTY_PRINT) . "\n\n";

if (isset($response_data['accessToken'])) {
    $access_token = $response_data['accessToken'];
    echo "✅ Access Token obtained successfully!\n\n";
    
    // 3. Test B2B2C Signature (Create Payment)
    echo "🔍 TEST 3: B2B2C Signature (Create Payment)\n";
    echo "─────────────────────────────────────────────────────────────\n";
    
    $timestamp_b2b2c = date('c');
    echo "Timestamp: $timestamp_b2b2c\n\n";
    
    $body_payment = [
        'partnerServiceId' => '646',
        'customerNo' => '1234567890',
        'virtualAccountNo' => '6461234567890',
        'virtualAccountName' => 'Test Customer',
        'virtualAccountEmail' => 'test@example.com',
        'virtualAccountPhone' => '081234567890',
        'trxId' => 'TEST-' . time(),
        'totalAmount' => [
            'value' => '100000.00',
            'currency' => 'IDR'
        ],
        'additionalInfo' => [
            'channel' => 'VIRTUAL_ACCOUNT_BNI',
            'orderId' => 'ORDER-' . time()
        ]
    ];
    
    $body_payment_json = json_encode($body_payment);
    echo "Request Body:\n" . json_encode($body_payment, JSON_PRETTY_PRINT) . "\n\n";
    
    // Generate body hash
    $body_hash = hash('sha256', $body_payment_json);
    $body_hash_lower = strtolower($body_hash);
    echo "Body Hash (SHA256 lowercase):\n$body_hash_lower\n\n";
    
    // Generate string to sign for B2B2C
    $http_method = 'POST';
    $endpoint = '/v1.0/transfer-va/create-va';
    $string_to_sign_b2b2c = $http_method . ':' . $endpoint . ':' . $access_token . ':' . $body_hash_lower . ':' . $timestamp_b2b2c;
    
    echo "String to Sign (B2B2C):\n";
    echo "Method: $http_method\n";
    echo "Endpoint: $endpoint\n";
    echo "Token: " . substr($access_token, 0, 50) . "...\n";
    echo "BodyHash: $body_hash_lower\n";
    echo "Timestamp: $timestamp_b2b2c\n\n";
    echo "Full String to Sign:\n$string_to_sign_b2b2c\n\n";
    
    // Generate HMAC signature with client_secret
    $signature_b2b2c = hash_hmac('sha256', $string_to_sign_b2b2c, $client_secret, true);
    $signature_b2b2c_b64 = base64_encode($signature_b2b2c);
    
    echo "Client Secret: $client_secret\n";
    echo "Signature Algorithm: HMAC SHA256\n";
    echo "Signature (base64):\n$signature_b2b2c_b64\n\n";
    
    // 4. Test actual API call untuk create payment
    echo "🌐 TEST 4: Actual API Call - Create Payment\n";
    echo "─────────────────────────────────────────────────────────────\n";
    
    $headers_payment = [
        'Content-Type' => 'application/json',
        'Authorization' => 'Bearer ' . $access_token,
        'X-PARTNER-ID' => $client_key,
        'X-EXTERNAL-ID' => 'EXT-' . time(),
        'X-TIMESTAMP' => $timestamp_b2b2c,
        'X-SIGNATURE' => $signature_b2b2c_b64,
    ];
    
    echo "Request Headers:\n";
    foreach ($headers_payment as $key => $value) {
        if ($key === 'Authorization') {
            echo "  $key: Bearer " . substr($access_token, 0, 30) . "...\n";
        } elseif ($key === 'X-SIGNATURE') {
            echo "  $key: " . substr($value, 0, 50) . "...\n";
        } else {
            echo "  $key: $value\n";
        }
    }
    echo "\n";
    
    $ch_payment = curl_init('https://sandbox.ayolinx.id/v1.0/transfer-va/create-va');
    curl_setopt_array($ch_payment, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body_payment_json,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $access_token,
            'X-PARTNER-ID: ' . $client_key,
            'X-EXTERNAL-ID: EXT-' . time(),
            'X-TIMESTAMP: ' . $timestamp_b2b2c,
            'X-SIGNATURE: ' . $signature_b2b2c_b64,
        ],
    ]);
    
    $response_payment = curl_exec($ch_payment);
    $http_code_payment = curl_getinfo($ch_payment, CURLINFO_HTTP_CODE);
    curl_close($ch_payment);
    
    echo "Response Code: $http_code_payment\n";
    echo "Response Body:\n";
    $response_payment_data = json_decode($response_payment, true);
    echo json_encode($response_payment_data, JSON_PRETTY_PRINT) . "\n\n";
    
    if ($http_code_payment == 200) {
        echo "✅ Payment created successfully!\n";
    } else {
        echo "❌ Payment creation failed!\n";
        echo "Error: " . ($response_payment_data['responseMessage'] ?? 'Unknown error') . "\n";
    }
    
} else {
    echo "❌ Failed to get access token!\n";
    echo "Error: " . ($response_data['responseMessage'] ?? 'Unknown error') . "\n";
}

echo "\n╔══════════════════════════════════════════════════════════════╗\n";
echo "║                    DEBUG COMPLETE                            ║\n";
echo "╚══════════════════════════════════════════════════════════════╝\n";
