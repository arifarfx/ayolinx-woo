<?php
/**
 * Quick Check Production Settings
 */

require_once('../../../wp-load.php');

$settings = get_option('woocommerce_ayolinx_settings', false);

if (!$settings) {
    echo "❌ No settings found\n";
    exit(1);
}

echo "Environment: " . ($settings['environment'] ?? 'NOT SET') . "\n";
echo "Client Key: " . ($settings['client_key'] ?? 'NOT SET') . "\n";
echo "Customer No: " . ($settings['customer_no'] ?? 'NOT SET') . "\n";
echo "Private Key: " . (isset($settings['private_key']) && strlen($settings['private_key']) > 0 ? "✅ " . strlen($settings['private_key']) . " bytes" : "❌ NOT SET") . "\n";
echo "Ayolinx Key: " . (isset($settings['ayolinx_public_key']) && strlen($settings['ayolinx_public_key']) > 0 ? "✅ " . strlen($settings['ayolinx_public_key']) . " bytes" : "❌ NOT SET") . "\n";

if ($settings['environment'] === 'production' && strlen($settings['client_key'] ?? '') > 0) {
    echo "\n✅ PRODUCTION CONFIGURED!\n";
} else {
    echo "\n❌ Configuration incomplete\n";
}
