<?php
/**
 * Production Access Token Test
 */

require_once('../../../wp-load.php');
require_once('includes/class-ayolinx-api.php');

// Production credentials
$client_key = 'CK-6997c277-4697-4d22-806f-dc1ae648fc5c';
$secret_key = 'SK-118e20b9-f5e2-4dd9-90cf-b80f1a6948ec';
$customer_no = '646';
$private_key_path = __DIR__ . '/keys/production_private_key.pem';

// Create API instance
$api = new PG_Ayolinx_API($client_key, $secret_key, $customer_no, $private_key_path, 'production');

echo "========================================\n";
echo "PRODUCTION ACCESS TOKEN TEST\n";
echo "========================================\n\n";

echo "API URL: " . $api->api_url . "\n";
echo "Client Key: $client_key\n";
echo "Customer No: $customer_no\n\n";

echo "Testing get_access_token()...\n\n";

$result = $api->get_access_token();

echo "Response:\n";
echo json_encode($result, JSON_PRETTY_PRINT) . "\n\n";

if (isset($result['responseCode']) && $result['responseCode'] === '2002700') {
    echo "✅ SUCCESS - Production access token acquired!\n";
    echo "Token: " . substr($result['accessToken'], 0, 50) . "...\n";
    echo "Expires: " . $result['expiresIn'] . "\n";
} else {
    echo "❌ FAILED\n";
    echo "Response Code: " . ($result['responseCode'] ?? 'N/A') . "\n";
    echo "Message: " . ($result['responseMessage'] ?? 'N/A') . "\n";
}

echo "\n========================================\n";
