<?php
/**
 * Update Ayolinx Plugin to Production - Direct Database Update
 */

require_once('../../../wp-load.php');

global $wpdb;

// Production credentials
$production_settings = array(
    'enabled' => 'yes',
    'title' => 'Ayolinx Payment',
    'description' => 'Bayar menggunakan Virtual Account via Ayolinx',
    'environment' => 'production',
    'client_key' => 'CK-6997c277-4697-4d22-806f-dc1ae648fc5c',
    'secret_key' => 'SK-118e20b9-f5e2-4dd9-90cf-b80f1a6948ec',
    'customer_no' => '646',
    'private_key' => file_get_contents(__DIR__ . '/keys/production_private_key.pem'),
    'ayolinx_public_key' => file_get_contents(__DIR__ . '/keys/ayolinx_production_public_key.pem'),
    'debug' => 'no'
);

echo "========================================\n";
echo "SWITCH TO PRODUCTION - HARDCODED\n";
echo "========================================\n\n";

echo "Reading production keys...\n";
echo "✅ Private key: " . strlen($production_settings['private_key']) . " bytes\n";
echo "✅ Ayolinx public key: " . strlen($production_settings['ayolinx_public_key']) . " bytes\n\n";

echo "Updating database...\n";

$option_name = 'woocommerce_ayolinx_settings';
$serialized = maybe_serialize($production_settings);

$result = $wpdb->query(
    $wpdb->prepare(
        "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s",
        $serialized,
        $option_name
    )
);

if ($result === false) {
    echo "❌ FAILED to update database\n";
    echo "Error: " . $wpdb->last_error . "\n";
    exit(1);
}

if ($result === 0) {
    // Option doesn't exist, insert it
    echo "Option not found, inserting...\n";
    $inserted = $wpdb->insert(
        $wpdb->options,
        array(
            'option_name' => $option_name,
            'option_value' => $serialized,
            'autoload' => 'yes'
        ),
        array('%s', '%s', '%s')
    );
    
    if ($inserted) {
        echo "✅ Inserted new option\n";
    } else {
        echo "❌ FAILED to insert\n";
        exit(1);
    }
} else {
    echo "✅ Updated existing option\n";
}

// Clear cache
wp_cache_delete($option_name, 'options');

// Verify
$saved = get_option($option_name, false);

if (!$saved) {
    echo "❌ Failed to read back option\n";
    exit(1);
}

echo "\n========================================\n";
echo "VERIFICATION\n";
echo "========================================\n\n";

echo "Environment: " . ($saved['environment'] ?? 'NOT SET') . "\n";
echo "Client Key: " . ($saved['client_key'] ?? 'NOT SET') . "\n";
echo "Secret Key: " . (isset($saved['secret_key']) ? substr($saved['secret_key'], 0, 20) . "..." : 'NOT SET') . "\n";
echo "Customer No: " . ($saved['customer_no'] ?? 'NOT SET') . "\n";
echo "Private Key Length: " . (isset($saved['private_key']) ? strlen($saved['private_key']) : 0) . " bytes\n";
echo "Ayolinx Public Key Length: " . (isset($saved['ayolinx_public_key']) ? strlen($saved['ayolinx_public_key']) : 0) . " bytes\n";

echo "\n========================================\n";
echo "✅ PRODUCTION MODE ACTIVATED!\n";
echo "========================================\n\n";

echo "Next: Test production endpoints\n";
echo "Run: php test-production-create-va.php\n\n";
