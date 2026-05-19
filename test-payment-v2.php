<?php
/**
 * Test Payment Creation v2 - Sesuai Petunjuk Ayolinx Support
 * 
 * Perubahan:
 * 1. virtualAccountNo dihapus dari body (bukan empty string)
 * 2. Test 2 versi: dengan dan tanpa X-TIMESTAMP
 * 3. Log lengkap untuk analisis support
 */

// Load WordPress
require_once(__DIR__ . '/../../../wp-load.php');

// Load settings
$settings = get_option('woocommerce_ayolinx_settings', []);
$client_key = $settings['client_key'] ?? '';
$client_secret = $settings['client_secret'] ?? '';
$partner_service_id = $settings['partner_service_id'] ?? '';
$private_key_path = $settings['private_key_path'] ?? '';
$environment = $settings['environment'] ?? 'sandbox';

$api_url = $environment === 'production' ? 'https://openapi.ayolinx.id' : 'https://sandbox.ayolinx.id';

// Helper functions
function get_timestamp_jakarta() {
    $tz = new DateTimeZone('Asia/Jakarta');
    $dt = new DateTime('now', $tz);
    return $dt->format('Y-m-d\TH:i:sP');
}

function generate_signature_b2b($client_key, $timestamp, $private_key_path) {
    $string_to_sign = $client_key . '|' . $timestamp;
    $private_key = openssl_pkey_get_private('file://' . $private_key_path);
    openssl_sign($string_to_sign, $signature, $private_key, OPENSSL_ALGO_SHA256);
    openssl_free_key($private_key);
    return base64_encode($signature);
}

function generate_signature_b2b2c($method, $endpoint, $token, $body_json, $timestamp, $client_secret) {
    $body_hash = strtolower(hash('sha256', $body_json));
    $string_to_sign = $method . ':' . $endpoint . ':' . $token . ':' . $body_hash . ':' . $timestamp;
    $signature = hash_hmac('sha256', $string_to_sign, $client_secret, true);
    return base64_encode($signature);
}

echo "======================================================================\n";
echo "TEST PAYMENT CREATION v2 - SESUAI PETUNJUK AYOLINX SUPPORT\n";
echo "======================================================================\n\n";

echo "Perubahan yang diterapkan:\n";
echo "1. virtualAccountNo DIHAPUS dari body (bukan empty string)\n";
echo "2. Test dengan 2 versi: dengan dan tanpa X-TIMESTAMP\n";
echo "3. Format sesuai dokumentasi: https://doc.ayolinx.id/doc-5866155\n\n";

echo "======================================================================\n";
echo "STEP 1: GET ACCESS TOKEN (B2B)\n";
echo "======================================================================\n\n";

$timestamp_b2b = get_timestamp_jakarta();
$signature_b2b = generate_signature_b2b($client_key, $timestamp_b2b, $private_key_path);

$body_b2b = json_encode(['grantType' => 'client_credentials']);

echo "[REQUEST]\n";
echo "URL: {$api_url}/v1.0/access-token/b2b\n";
echo "Method: POST\n\n";

echo "[HEADERS]\n";
echo "Content-Type: application/json\n";
echo "X-CLIENT-KEY: {$client_key}\n";
echo "X-TIMESTAMP: {$timestamp_b2b}\n";
echo "X-SIGNATURE: {$signature_b2b}\n\n";

echo "[BODY]\n";
echo "{$body_b2b}\n\n";

echo "[STRING TO SIGN]\n";
echo "{$client_key}|{$timestamp_b2b}\n\n";

// Call B2B API
$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => $api_url . '/v1.0/access-token/b2b',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $body_b2b,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'X-CLIENT-KEY: ' . $client_key,
        'X-TIMESTAMP: ' . $timestamp_b2b,
        'X-SIGNATURE: ' . $signature_b2b,
    ],
]);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "[RESPONSE]\n";
echo "HTTP Status: {$http_code}\n";
echo $response . "\n\n";

$result = json_decode($response, true);
if (!isset($result['accessToken'])) {
    echo "GAGAL! Tidak dapat access token.\n";
    exit;
}

$access_token = $result['accessToken'];
echo "HASIL: BERHASIL - Access Token: {$access_token}\n\n";

// ======================================================================
// TEST 1: DENGAN X-TIMESTAMP (Normal)
// ======================================================================

echo "======================================================================\n";
echo "TEST 1: CREATE PAYMENT DENGAN X-TIMESTAMP\n";
echo "======================================================================\n\n";

$timestamp_b2b2c = get_timestamp_jakarta();
$external_id = 'EXT-' . time() . '-' . substr(md5(uniqid()), 0, 6);
$trx_id = 'TRX-' . time();

// Body TANPA virtualAccountNo (DIHAPUS, bukan empty string)
$body = [
    'partnerServiceId' => $partner_service_id,
    'customerNo' => '30',
    'virtualAccountName' => 'Test Customer',
    'trxId' => $trx_id,
    'virtualAccountTrxType' => 'C',
    'totalAmount' => [
        'value' => '100.00',
        'currency' => 'IDR',
    ],
    'additionalInfo' => [
        'channel' => 'VIRTUAL_ACCOUNT_BNI',
    ],
];

$body_json = json_encode($body, JSON_UNESCAPED_SLASHES);
$signature = generate_signature_b2b2c('POST', '/v1.0/transfer-va/create-va', $access_token, $body_json, $timestamp_b2b2c, $client_secret);

echo "[REQUEST]\n";
echo "URL: {$api_url}/v1.0/transfer-va/create-va\n";
echo "Method: POST\n\n";

echo "[HEADERS]\n";
echo "Content-Type: application/json\n";
echo "Authorization: Bearer {$access_token}\n";
echo "X-PARTNER-ID: {$client_key}\n";
echo "X-EXTERNAL-ID: {$external_id}\n";
echo "X-TIMESTAMP: {$timestamp_b2b2c}\n";
echo "X-SIGNATURE: {$signature}\n\n";

echo "[BODY]\n";
echo $body_json . "\n\n";

echo "[BODY (FORMATTED)]\n";
echo json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n\n";

$body_hash = strtolower(hash('sha256', $body_json));
echo "[SIGNATURE DETAILS]\n";
echo "Algorithm: HMAC SHA256 dengan client_secret\n";
echo "Client Secret: {$client_secret}\n";
echo "Body Hash: {$body_hash}\n";
echo "String to Sign: POST:/v1.0/transfer-va/create-va:{$access_token}:{$body_hash}:{$timestamp_b2b2c}\n\n";

// Call API dengan X-TIMESTAMP
$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => $api_url . '/v1.0/transfer-va/create-va',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $body_json,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $access_token,
        'X-PARTNER-ID: ' . $client_key,
        'X-EXTERNAL-ID: ' . $external_id,
        'X-TIMESTAMP: ' . $timestamp_b2b2c,
        'X-SIGNATURE: ' . $signature,
    ],
]);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "[RESPONSE]\n";
echo "HTTP Status: {$http_code}\n";
echo $response . "\n\n";

$result = json_decode($response, true);
if (isset($result['responseCode']) && $result['responseCode'] == '2007300') {
    echo "HASIL: BERHASIL!\n";
    if (isset($result['virtualAccountData']['virtualAccountNo'])) {
        echo "Virtual Account Number: " . $result['virtualAccountData']['virtualAccountNo'] . "\n";
    }
} else {
    echo "HASIL: GAGAL - " . ($result['responseMessage'] ?? 'Unknown error') . "\n";
    echo "\nMelanjutkan ke TEST 2 (tanpa X-TIMESTAMP)...\n";
}

echo "\n";

// ======================================================================
// TEST 2: TANPA X-TIMESTAMP (Fallback)
// ======================================================================

echo "======================================================================\n";
echo "TEST 2: CREATE PAYMENT TANPA X-TIMESTAMP\n";
echo "======================================================================\n\n";

echo "Catatan: Sesuai petunjuk Ayolinx support, coba tanpa X-TIMESTAMP\n";
echo "jika TEST 1 gagal.\n\n";

$external_id_2 = 'EXT-' . time() . '-' . substr(md5(uniqid()), 0, 6);
$trx_id_2 = 'TRX-' . time();

// Body sama, tapi trxId baru
$body_2 = [
    'partnerServiceId' => $partner_service_id,
    'customerNo' => '30',
    'virtualAccountName' => 'Test Customer',
    'trxId' => $trx_id_2,
    'virtualAccountTrxType' => 'C',
    'totalAmount' => [
        'value' => '100.00',
        'currency' => 'IDR',
    ],
    'additionalInfo' => [
        'channel' => 'VIRTUAL_ACCOUNT_BNI',
    ],
];

$body_json_2 = json_encode($body_2, JSON_UNESCAPED_SLASHES);

// Signature TANPA timestamp? Atau pakai timestamp tapi tidak kirim header?
// Berdasarkan dokumentasi, string to sign tetap butuh timestamp
// Jadi kita generate timestamp tapi TIDAK kirim di header
$timestamp_internal = get_timestamp_jakarta();
$signature_2 = generate_signature_b2b2c('POST', '/v1.0/transfer-va/create-va', $access_token, $body_json_2, $timestamp_internal, $client_secret);

echo "[REQUEST]\n";
echo "URL: {$api_url}/v1.0/transfer-va/create-va\n";
echo "Method: POST\n\n";

echo "[HEADERS]\n";
echo "Content-Type: application/json\n";
echo "Authorization: Bearer {$access_token}\n";
echo "X-PARTNER-ID: {$client_key}\n";
echo "X-EXTERNAL-ID: {$external_id_2}\n";
echo "X-TIMESTAMP: (TIDAK DIKIRIM)\n";
echo "X-SIGNATURE: {$signature_2}\n\n";

echo "[BODY]\n";
echo $body_json_2 . "\n\n";

$body_hash_2 = strtolower(hash('sha256', $body_json_2));
echo "[SIGNATURE DETAILS]\n";
echo "Algorithm: HMAC SHA256 dengan client_secret\n";
echo "Timestamp (internal): {$timestamp_internal}\n";
echo "Body Hash: {$body_hash_2}\n";
echo "String to Sign: POST:/v1.0/transfer-va/create-va:{$access_token}:{$body_hash_2}:{$timestamp_internal}\n\n";

// Call API TANPA X-TIMESTAMP header
$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => $api_url . '/v1.0/transfer-va/create-va',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $body_json_2,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $access_token,
        'X-PARTNER-ID: ' . $client_key,
        'X-EXTERNAL-ID: ' . $external_id_2,
        // X-TIMESTAMP TIDAK DIKIRIM
        'X-SIGNATURE: ' . $signature_2,
    ],
]);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "[RESPONSE]\n";
echo "HTTP Status: {$http_code}\n";
echo $response . "\n\n";

$result_2 = json_decode($response, true);
if (isset($result_2['responseCode']) && $result_2['responseCode'] == '2007300') {
    echo "HASIL: BERHASIL!\n";
    if (isset($result_2['virtualAccountData']['virtualAccountNo'])) {
        echo "Virtual Account Number: " . $result_2['virtualAccountData']['virtualAccountNo'] . "\n";
    }
} else {
    echo "HASIL: GAGAL - " . ($result_2['responseMessage'] ?? 'Unknown error') . "\n";
}

echo "\n======================================================================\n";
echo "KESIMPULAN\n";
echo "======================================================================\n\n";
echo "TEST 1 (dengan X-TIMESTAMP): " . (isset($result['responseCode']) && $result['responseCode'] == '2007300' ? 'BERHASIL' : 'GAGAL') . "\n";
echo "TEST 2 (tanpa X-TIMESTAMP): " . (isset($result_2['responseCode']) && $result_2['responseCode'] == '2007300' ? 'BERHASIL' : 'GAGAL') . "\n\n";

echo "Jika kedua test gagal, kirim output ini ke Ayolinx support.\n";
echo "======================================================================\n";
