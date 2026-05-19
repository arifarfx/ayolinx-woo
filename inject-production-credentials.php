<?php
/**
 * Update Production Credentials - wp.naziq.id
 * Run this once to inject production credentials
 */

require_once('../../../wp-load.php');

global $wpdb;

echo "========================================\n";
echo "PRODUCTION CREDENTIALS INJECTION\n";
echo "wp.naziq.id\n";
echo "========================================\n\n";

// Production credentials
$production_settings = array(
    'enabled' => 'yes',
    'title' => 'Ayolinx Payment',
    'description' => 'Bayar menggunakan Virtual Account via Ayolinx',
    'environment' => 'production',
    'client_key' => 'CK-6997c277-4697-4d22-806f-dc1ae648fc5c',
    'secret_key' => 'SK-118e20b9-f5e2-4dd9-90cf-b80f1a6948ec',
    'customer_no' => '646',
    'private_key' => '',
    'ayolinx_public_key' => '',
    'debug' => 'no'
);

// Load keys
$private_key_path = __DIR__ . '/keys/production_private_key.pem';
$ayolinx_public_key_path = __DIR__ . '/keys/ayolinx_production_public_key.pem';

echo "Loading keys...\n";

if (!file_exists($private_key_path)) {
    echo "❌ Private key not found: $private_key_path\n";
    exit(1);
}

if (!file_exists($ayolinx_public_key_path)) {
    echo "❌ Ayolinx public key not found: $ayolinx_public_key_path\n";
    exit(1);
}

$production_settings['private_key'] = file_get_contents($private_key_path);
$production_settings['ayolinx_public_key'] = file_get_contents($ayolinx_public_key_path);

echo "✅ Private key: " . strlen($production_settings['private_key']) . " bytes\n";
echo "✅ Ayolinx public key: " . strlen($production_settings['ayolinx_public_key']) . " bytes\n\n";

// Update database
$option_name = 'woocommerce_ayolinx_settings';

echo "Updating database...\n";

// Delete existing option first (to ensure clean insert)
wp_cache_delete($option_name, 'options');

// Update or insert
$updated = update_option($option_name, $production_settings, true);

if ($updated) {
    echo "✅ Database updated successfully\n\n";
} else {
    echo "⚠️ No changes or update failed\n\n";
}

// Clear cache
wp_cache_flush();

// Verify
echo "========================================\n";
echo "VERIFICATION\n";
echo "========================================\n\n";

$saved = get_option($option_name, false);

if (!$saved) {
    echo "❌ Failed to read option\n";
    exit(1);
}

echo "Environment: " . ($saved['environment'] ?? 'NOT SET') . "\n";
echo "Client Key: " . ($saved['client_key'] ?? 'NOT SET') . "\n";
echo "Secret Key: " . (isset($saved['secret_key']) ? substr($saved['secret_key'], 0, 20) . "..." : 'NOT SET') . "\n";
echo "Customer No: " . ($saved['customer_no'] ?? 'NOT SET') . "\n";
echo "Private Key Length: " . (isset($saved['private_key']) ? strlen($saved['private_key']) : 0) . " bytes\n";
echo "Ayolinx Public Key Length: " . (isset($saved['ayolinx_public_key']) ? strlen($saved['ayolinx_public_key']) : 0) . " bytes\n\n";

if ($saved['environment'] === 'production' && 
    $saved['client_key'] === 'CK-6997c277-4697-4d22-806f-dc1ae648fc5c' &&
    strlen($saved['private_key']) > 1000) {
    echo "========================================\n";
    echo "✅ PRODUCTION MODE ACTIVATED!\n";
    echo "========================================\n\n";
    echo "Plugin ready at: https://wp.naziq.id\n";
    echo "Webhook URL: https://wp.naziq.id/?wc-api=ayolinx\n\n";
    echo "⚠️ IMPORTANT:\n";
    echo "Request IP whitelist to Ayolinx: 103.130.16.23\n\n";
} else {
    echo "❌ Verification failed\n";
    exit(1);
}
