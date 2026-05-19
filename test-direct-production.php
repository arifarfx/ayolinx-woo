<?php
/**
 * Direct Production API Test - No WC dependencies
 */

echo "========================================\n";
echo "DIRECT PRODUCTION API TEST\n";
echo "========================================\n\n";

// Production credentials
$client_key = 'CK-6997c277-4697-4d22-806f-dc1ae648fc5c';
$secret_key = 'SK-118e20b9-f5e2-4dd9-90cf-b80f1a6948ec';
$customer_no = '646';
$api_url = 'https://openapi.ayolinx.id';

// Load keys
$private_key_file = __DIR__ . '/keys/production_private_key.pem';
if (!file_exists($private_key_file)) {
    echo "❌ Private key not found: $private_key_file\n";
    exit(1);
}

$private_key = file_get_contents($private_key_file);
echo "✅ Private key loaded (" . strlen($private_key) . " bytes)\n\n";

// Generate timestamp
function get_timestamp() {
    return gmdate('Y-m-d\TH:i:sP');
}

// Generate B2B signature
function generate_signature_b2b($client_key, $timestamp, $private_key) {
    $string_to_sign = $client_key . '|' . $timestamp;
    
    $key_resource = openssl_pkey_get_private($private_key);
    if (!$key_resource) {
        throw new Exception('Failed to load private key: ' . openssl_error_string());
    }
    
    openssl_sign($string_to_sign, $signature, $key_resource, OPENSSL_ALGO_SHA256);
    openssl_free_key($key_resource);
    
    return base64_encode($signature);
}

// Step 1: Get Access Token
echo "========================================\n";
echo "STEP 1: GET ACCESS TOKEN\n";
echo "========================================\n\n";

$timestamp = get_timestamp();
echo "Timestamp: $timestamp\n";

try {
    $signature = generate_signature_b2b($client_key, $timestamp, $private_key);
    echo "✅ Signature generated\n\n";
} catch (Exception $e) {
    echo "❌ Failed to generate signature: " . $e->getMessage() . "\n";
    exit(1);
}

$headers = array(
    'Content-Type: application/json',
    'X-CLIENT-KEY: ' . $client_key,
    'X-TIMESTAMP: ' . $timestamp,
    'X-SIGNATURE: ' . $signature
);

$body = array(
    'grantType' => 'client_credentials'
);

$ch = curl_init($api_url . '/v1.0/access-token/b2b');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

echo "Calling: $api_url/v1.0/access-token/b2b\n\n";

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curl_error = curl_error($ch);
curl_close($ch);

if ($curl_error) {
    echo "❌ cURL Error: $curl_error\n";
    exit(1);
}

echo "HTTP Code: $http_code\n";
echo "Response: $response\n\n";

$result = json_decode($response, true);

if (!$result || !isset($result['responseCode'])) {
    echo "❌ Invalid response\n";
    exit(1);
}

if ($result['responseCode'] !== '2002700' && $result['responseCode'] !== '2007300') {
    echo "❌ FAILED\n";
    echo "Code: " . $result['responseCode'] . "\n";
    echo "Message: " . $result['responseMessage'] . "\n";
    exit(1);
}

$access_token = $result['accessToken'];
echo "✅ SUCCESS!\n";
echo "Access Token: " . substr($access_token, 0, 50) . "...\n";
echo "Expires In: " . $result['expiresIn'] . "\n\n";

// Step 2: Create VA
echo "========================================\n";
echo "STEP 2: CREATE VIRTUAL ACCOUNT\n";
echo "========================================\n\n";

// Generate B2B2C signature
function generate_signature_b2b2c($method, $endpoint, $token, $body, $timestamp, $secret_key) {
    $body_hash = strtolower(hash('sha256', $body));
    $string_to_sign = "$method:$endpoint:$token:$body_hash:$timestamp";
    $signature = hash_hmac('sha256', $string_to_sign, $secret_key);
    return base64_encode($signature);
}

$timestamp_b2b2c = get_timestamp();
$endpoint = '/v1.0/transfer-va/create-va';

$va_body = array(
    'partnerServiceId' => $customer_no,
    'customerNo' => $customer_no,
    'virtualAccountNo' => $customer_no . '9999999999',
    'virtualAccountName' => 'PRODUCTION TEST',
    'trxId' => 'PROD-' . time(),
    'totalAmount' => array(
        'value' => '10000.00',
        'currency' => 'IDR'
    ),
    'virtualAccountTrxType' => 'C',
    'expiredDate' => gmdate('Y-m-d\TH:i:sP', strtotime('+1 day')),
    'additionalInfo' => array(
        'channel' => 'VIRTUAL_ACCOUNT_BNI'
    )
);

$va_body_json = json_encode($va_body);
$signature_b2b2c = generate_signature_b2b2c('POST', $endpoint, $access_token, $va_body_json, $timestamp_b2b2c, $secret_key);

$headers_b2b2c = array(
    'Content-Type: application/json',
    'Authorization: Bearer ' . $access_token,
    'X-PARTNER-ID: ' . $customer_no,
    'X-EXTERNAL-ID: ' . time(),
    'X-SIGNATURE: ' . $signature_b2b2c,
    'CHANNEL-ID: 95221'
);

$ch = curl_init($api_url . $endpoint);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, $headers_b2b2c);
curl_setopt($ch, CURLOPT_POSTFIELDS, $va_body_json);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

echo "Calling: $api_url$endpoint\n";
echo "Bank: BNI\n";
echo "Amount: Rp 10.000\n\n";

$response_va = curl_exec($ch);
$http_code_va = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curl_error_va = curl_error($ch);
curl_close($ch);

if ($curl_error_va) {
    echo "❌ cURL Error: $curl_error_va\n";
    exit(1);
}

echo "HTTP Code: $http_code_va\n";
echo "Response:\n";
echo json_encode(json_decode($response_va), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n\n";

$result_va = json_decode($response_va, true);

if (!$result_va || !isset($result_va['responseCode'])) {
    echo "❌ Invalid response\n";
    exit(1);
}

if ($result_va['responseCode'] !== '2002700') {
    echo "❌ FAILED\n";
    echo "Code: " . $result_va['responseCode'] . "\n";
    echo "Message: " . $result_va['responseMessage'] . "\n";
    exit(1);
}

echo "✅ SUCCESS!\n";
echo "VA Number: " . $result_va['virtualAccountData']['virtualAccountNo'] . "\n";
echo "VA Name: " . $result_va['virtualAccountData']['virtualAccountName'] . "\n";
echo "Amount: Rp " . number_format($result_va['virtualAccountData']['totalAmount']['value'], 0, ',', '.') . "\n";
echo "Expired: " . $result_va['virtualAccountData']['expiredDate'] . "\n\n";

echo "========================================\n";
echo "✅ PRODUCTION API WORKING!\n";
echo "========================================\n\n";

echo "Next: Pay this VA via mobile banking to test webhook\n";
echo "Webhook URL: https://wp.naziq.id/wc-api/ayolinx\n\n";
