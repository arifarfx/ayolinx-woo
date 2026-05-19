<?php
/**
 * Simple Production Test
 */

echo "Step 1: Loading WordPress...\n";

try {
    require_once('../../../wp-load.php');
    echo "✅ WordPress loaded\n\n";
} catch (Exception $e) {
    echo "❌ Failed to load WordPress: " . $e->getMessage() . "\n";
    exit(1);
}

echo "Step 2: Checking WooCommerce...\n";
if (!function_exists('WC')) {
    echo "❌ WooCommerce not found\n";
    exit(1);
}
echo "✅ WooCommerce found\n\n";

echo "Step 3: Loading plugin files...\n";
$gateway_file = __DIR__ . '/includes/class-ayolinx-gateway.php';
$api_file = __DIR__ . '/includes/class-ayolinx-api.php';

if (!file_exists($gateway_file)) {
    echo "❌ Gateway file not found: $gateway_file\n";
    exit(1);
}
if (!file_exists($api_file)) {
    echo "❌ API file not found: $api_file\n";
    exit(1);
}

require_once($gateway_file);
require_once($api_file);
echo "✅ Files loaded\n\n";

echo "Step 4: Creating gateway instance...\n";
try {
    $gateway = new WC_Gateway_Ayolinx();
    echo "✅ Gateway created\n";
    echo "Environment: " . $gateway->environment . "\n";
    echo "Client Key: " . $gateway->client_key . "\n\n";
} catch (Exception $e) {
    echo "❌ Failed: " . $e->getMessage() . "\n";
    exit(1);
}

echo "Step 5: Creating API instance...\n";
try {
    $api = new Ayolinx_API($gateway);
    echo "✅ API created\n\n";
} catch (Exception $e) {
    echo "❌ Failed: " . $e->getMessage() . "\n";
    exit(1);
}

echo "Step 6: Getting access token...\n";
try {
    $token = $api->get_access_token();
    if ($token) {
        echo "✅ Access token: " . substr($token, 0, 50) . "...\n\n";
    } else {
        echo "❌ No token returned\n";
        exit(1);
    }
} catch (Exception $e) {
    echo "❌ Failed: " . $e->getMessage() . "\n";
    exit(1);
}

echo "========================================\n";
echo "✅ ALL TESTS PASSED!\n";
echo "Production API is working!\n";
echo "========================================\n";
