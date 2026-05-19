<?php
/**
 * Generate Detailed Request Log for Ayolinx Support
 */

require_once __DIR__ . '/../../../wp-load.php';

$client_key = 'CKSandbox-b50ed43d-3a1f-4f7b-8f10-b916ff9cfeb7';
$client_secret = 'SKSandbox-989cf5f8-5170-4ebc-853d-756c3be3fcb2';
$private_key_path = __DIR__ . '/keys/ayolinx-private-key.pem';

echo "╔══════════════════════════════════════════════════════════════════════════════╗\n";
echo "║              DETAILED REQUEST LOG FOR AYOLINX SUPPORT                        ║\n";
echo "╚══════════════════════════════════════════════════════════════════════════════╝\n\n";

// ========== STEP 1: GET ACCESS TOKEN (B2B) ==========
echo "═══════════════════════════════════════════════════════════════════════════════\n";
echo "STEP 1: GET ACCESS TOKEN (B2B)\n";
echo "═══════════════════════════════════════════════════════════════════════════════\n\n";

$timezone = new DateTimeZone('Asia/Jakarta');
$datetime = new DateTime('now', $timezone);
$timestamp_b2b = $datetime->format('Y-m-d\TH:i:sP');

echo "1.1 REQUEST DETAILS:\n";
echo "-------------------\n";
echo "URL: https://sandbox.ayolinx.id/v1.0/access-token/b2b\n";
echo "Method: POST\n";
echo "Content-Type: application/json\n\n";

echo "1.2 HEADERS:\n";
echo "-----------\n";
echo "X-CLIENT-KEY: $client_key\n";
echo "X-TIMESTAMP: $timestamp_b2b\n\n";

echo "1.3 BODY:\n";
echo "--------\n";
$body_b2b = json_encode(['grantType' => 'client_credentials']);
echo "$body_b2b\n\n";

echo "1.4 SIGNATURE GENERATION (B2B):\n";
echo "-------------------------------\n";
echo "Algorithm: RSA SHA256 with private key\n";
echo "String to Sign: {client_key}|{timestamp}\n\n";

$string_to_sign_b2b = $client_key . '|' . $timestamp_b2b;
echo "Actual String to Sign:\n";
echo "$string_to_sign_b2b\n\n";

$private_key_content = file_get_contents($private_key_path);
$private_key = openssl_pkey_get_private($private_key_content);
$signature_b2b = '';
openssl_sign($string_to_sign_b2b, $signature_b2b, $private_key, OPENSSL_ALGO_SHA256);
$signature_b2b_b64 = base64_encode($signature_b2b);

echo "X-SIGNATURE (base64):\n";
echo "$signature_b2b_b64\n\n";

// Call API
echo "1.5 API CALL:\n";
echo "------------\n";
$ch = curl_init('https://sandbox.ayolinx.id/v1.0/access-token/b2b');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $body_b2b,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'X-CLIENT-KEY: ' . $client_key,
        'X-TIMESTAMP: ' . $timestamp_b2b,
        'X-SIGNATURE: ' . $signature_b2b_b64,
    ],
]);

$response_b2b = curl_exec($ch);
$http_code_b2b = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP Status: $http_code_b2b\n";
echo "Response:\n";
echo json_encode(json_decode($response_b2b, true), JSON_PRETTY_PRINT) . "\n\n";

$response_data_b2b = json_decode($response_b2b, true);
if (!isset($response_data_b2b['accessToken'])) {
    die("❌ Failed to get access token! Cannot continue.\n\n");
}

$access_token = $response_data_b2b['accessToken'];
echo "✅ Access Token Obtained: $access_token\n\n";

// ========== STEP 2: CREATE PAYMENT (B2B2C) ==========
echo "\n═══════════════════════════════════════════════════════════════════════════════\n";
echo "STEP 2: CREATE PAYMENT (B2B2C)\n";
echo "═══════════════════════════════════════════════════════════════════════════════\n\n";

$datetime2 = new DateTime('now', $timezone);
$timestamp_b2b2c = $datetime2->format('Y-m-d\TH:i:sP');
$external_id = 'EXT-' . time() . '-' . substr(uniqid(), -6);

echo "2.1 REQUEST DETAILS:\n";
echo "-------------------\n";
echo "URL: https://sandbox.ayolinx.id/v1.0/transfer-va/create-va\n";
echo "Method: POST\n";
echo "Content-Type: application/json\n\n";

echo "2.2 HEADERS:\n";
echo "-----------\n";
echo "Authorization: Bearer $access_token\n";
echo "X-PARTNER-ID: $client_key\n";
echo "X-EXTERNAL-ID: $external_id\n";
echo "X-TIMESTAMP: $timestamp_b2b2c\n\n";

echo "2.3 BODY:\n";
echo "--------\n";
$body_payment = [
    'partnerServiceId' => '646',
    'customerNo' => '30',
    'virtualAccountNo' => '',
    'virtualAccountName' => 'Test Customer',
    'trxId' => 'TRX-' . time(),
    'virtualAccountTrxType' => 'C',
    'totalAmount' => [
        'value' => '100.00',
        'currency' => 'IDR',
    ],
    'additionalInfo' => [
        'channel' => 'VIRTUAL_ACCOUNT_BNI',
    ],
];
$body_payment_json = json_encode($body_payment, JSON_UNESCAPED_SLASHES);
echo "$body_payment_json\n\n";
echo "Body (Pretty Print):\n";
echo json_encode($body_payment, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n\n";

echo "2.4 SIGNATURE GENERATION (B2B2C):\n";
echo "---------------------------------\n";
echo "Algorithm: HMAC SHA256 with client_secret\n";
echo "Client Secret: $client_secret\n";
echo "String to Sign Format: {method}:{endpoint}:{token}:{body_hash}:{timestamp}\n\n";

$body_hash = hash('sha256', $body_payment_json);
$body_hash_lower = strtolower($body_hash);

echo "Body SHA256 Hash (lowercase):\n";
echo "$body_hash_lower\n\n";

$http_method = 'POST';
$endpoint = '/v1.0/transfer-va/create-va';
$string_to_sign_b2b2c = $http_method . ':' . $endpoint . ':' . $access_token . ':' . $body_hash_lower . ':' . $timestamp_b2b2c;

echo "String to Sign Components:\n";
echo "  Method: $http_method\n";
echo "  Endpoint: $endpoint\n";
echo "  Access Token: $access_token\n";
echo "  Body Hash: $body_hash_lower\n";
echo "  Timestamp: $timestamp_b2b2c\n\n";

echo "Complete String to Sign:\n";
echo "$string_to_sign_b2b2c\n\n";

$signature_b2b2c = hash_hmac('sha256', $string_to_sign_b2b2c, $client_secret, true);
$signature_b2b2c_b64 = base64_encode($signature_b2b2c);

echo "X-SIGNATURE (base64):\n";
echo "$signature_b2b2c_b64\n\n";

// Call API
echo "2.5 API CALL:\n";
echo "------------\n";
$ch_payment = curl_init('https://sandbox.ayolinx.id/v1.0/transfer-va/create-va');
curl_setopt_array($ch_payment, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $body_payment_json,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $access_token,
        'X-PARTNER-ID: ' . $client_key,
        'X-EXTERNAL-ID: ' . $external_id,
        'X-TIMESTAMP: ' . $timestamp_b2b2c,
        'X-SIGNATURE: ' . $signature_b2b2c_b64,
    ],
]);

$response_payment = curl_exec($ch_payment);
$http_code_payment = curl_getinfo($ch_payment, CURLINFO_HTTP_CODE);
curl_close($ch_payment);

echo "HTTP Status: $http_code_payment\n";
echo "Response:\n";
echo json_encode(json_decode($response_payment, true), JSON_PRETTY_PRINT) . "\n\n";

if ($http_code_payment == 200 && json_decode($response_payment, true)['responseCode'] !== '4017300') {
    echo "✅ SUCCESS! Payment created!\n";
} else {
    echo "❌ FAILED! Unauthorized Signature error.\n";
}

echo "\n╔══════════════════════════════════════════════════════════════════════════════╗\n";
echo "║                           LOG GENERATION COMPLETE                            ║\n";
echo "║          Kirim output ini ke Ayolinx support untuk analisis                 ║\n";
echo "╚══════════════════════════════════════════════════════════════════════════════╝\n";
