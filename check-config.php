<?php
/**
 * Check Configuration
 * Verify all settings are loaded correctly
 */

require_once __DIR__ . '/../../../wp-load.php';

// Load WooCommerce gateway
$gateways = WC()->payment_gateways->payment_gateways();
$ayolinx = isset($gateways['ayolinx']) ? $gateways['ayolinx'] : null;

if (!$ayolinx) {
    die("❌ Ayolinx gateway not found!\n");
}

echo "╔══════════════════════════════════════════════════════════════╗\n";
echo "║              CHECK AYOLINX CONFIGURATION                     ║\n";
echo "╚══════════════════════════════════════════════════════════════╝\n\n";

echo "🔍 Gateway Settings:\n";
echo "─────────────────────────────────────────────────────────────\n";
echo "Enabled: " . ($ayolinx->enabled === 'yes' ? '✅ YES' : '❌ NO') . "\n";
echo "Environment: " . ($ayolinx->environment ?? 'NOT SET') . "\n";
echo "Debug Mode: " . ($ayolinx->debug === 'yes' ? '✅ YES' : '❌ NO') . "\n\n";

echo "🔑 Credentials:\n";
echo "─────────────────────────────────────────────────────────────\n";
echo "Client Key: " . ($ayolinx->client_key ?? 'NOT SET') . "\n";
echo "Client Secret: " . ($ayolinx->client_secret ?? 'NOT SET') . "\n";
echo "Partner Service ID: " . ($ayolinx->partner_service_id ?? 'NOT SET') . "\n\n";

echo "📁 File Paths:\n";
echo "─────────────────────────────────────────────────────────────\n";
echo "Private Key Path: " . ($ayolinx->private_key_path ?? 'NOT SET') . "\n";
echo "Private Key Exists: " . (file_exists($ayolinx->private_key_path ?? '') ? '✅ YES' : '❌ NO') . "\n";
echo "Public Key Path: " . ($ayolinx->public_key_path ?? 'NOT SET') . "\n";
echo "Public Key Exists: " . (file_exists($ayolinx->public_key_path ?? '') ? '✅ YES' : '❌ NO') . "\n";
echo "Ayolinx Public Key Path: " . ($ayolinx->ayolinx_public_key_path ?? 'NOT SET') . "\n";
echo "Ayolinx Public Key Exists: " . (file_exists($ayolinx->ayolinx_public_key_path ?? '') ? '✅ YES' : '❌ NO') . "\n\n";

echo "🧪 Test Signature Generation:\n";
echo "─────────────────────────────────────────────────────────────\n";

$test_timestamp = '2026-02-25T07:22:05+07:00';
$test_token = '9e553af610681690bd8e54c6d5525912';
$test_body = '{"partnerServiceId":"646","customerNo":"30","virtualAccountNo":"","virtualAccountName":"haha ","trxId":"4199-1771978925","virtualAccountTrxType":"C","totalAmount":{"value":"100.00","currency":"IDR"},"additionalInfo":{"channel":"VIRTUAL_ACCOUNT_BNI","orderId":4199}}';

echo "Test Body:\n$test_body\n\n";

$body_hash = hash('sha256', $test_body);
$body_hash_lower = strtolower($body_hash);
echo "Body Hash: $body_hash_lower\n\n";

$string_to_sign = 'POST:/v1.0/transfer-va/create-va:' . $test_token . ':' . $body_hash_lower . ':' . $test_timestamp;
echo "String to Sign:\n$string_to_sign\n\n";

echo "Client Secret from gateway: " . $ayolinx->client_secret . "\n";
$signature = hash_hmac('sha256', $string_to_sign, $ayolinx->client_secret, true);
$signature_b64 = base64_encode($signature);
echo "Signature (base64): $signature_b64\n\n";

// Now compare with what should be expected from the correct client_secret
$correct_secret = 'SKSandbox-989cf5f8-5170-4ebc-853d-756c3be3fcb2';
echo "Expected Client Secret: $correct_secret\n";
$correct_signature = hash_hmac('sha256', $string_to_sign, $correct_secret, true);
$correct_signature_b64 = base64_encode($correct_signature);
echo "Expected Signature: $correct_signature_b64\n\n";

if ($ayolinx->client_secret === $correct_secret) {
    echo "✅ Client Secret MATCHES!\n";
} else {
    echo "❌ Client Secret MISMATCH!\n";
    echo "   Loaded: " . $ayolinx->client_secret . "\n";
    echo "   Expected: $correct_secret\n";
}

if ($signature_b64 === $correct_signature_b64) {
    echo "✅ Signature generation is CORRECT!\n";
} else {
    echo "❌ Signature generation MISMATCH!\n";
}

echo "\n╔══════════════════════════════════════════════════════════════╗\n";
echo "║                    CHECK COMPLETE                            ║\n";
echo "╚══════════════════════════════════════════════════════════════╝\n";
