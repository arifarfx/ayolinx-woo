<?php
/**
 * Check Ayolinx Settings in Database
 */

require_once('../../../wp-load.php');

global $wpdb;

echo "========================================\n";
echo "CHECK DATABASE OPTIONS\n";
echo "========================================\n\n";

// Check exact option name
$options = $wpdb->get_results(
    "SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE '%ayolinx%'"
);

if (empty($options)) {
    echo "❌ No Ayolinx options found in database\n\n";
    echo "Creating new option...\n\n";
} else {
    echo "Found " . count($options) . " Ayolinx option(s):\n\n";
    
    foreach ($options as $option) {
        echo "Option Name: {$option->option_name}\n";
        $value = maybe_unserialize($option->option_value);
        
        if (is_array($value)) {
            echo "Type: Array/Serialized\n";
            echo "Keys: " . implode(', ', array_keys($value)) . "\n";
            if (isset($value['environment'])) {
                echo "Environment: " . $value['environment'] . "\n";
            }
            if (isset($value['client_key'])) {
                echo "Client Key: " . $value['client_key'] . "\n";
            }
        } else {
            echo "Type: String\n";
            echo "Value: " . substr($option->option_value, 0, 100) . "...\n";
        }
        echo "\n" . str_repeat("-", 40) . "\n\n";
    }
}

echo "Checking payment gateways...\n\n";

$gateways = WC()->payment_gateways()->payment_gateways();

if (isset($gateways['ayolinx'])) {
    echo "✅ Ayolinx gateway found\n";
    $gateway = $gateways['ayolinx'];
    echo "ID: " . $gateway->id . "\n";
    echo "Enabled: " . $gateway->enabled . "\n";
    echo "Environment: " . ($gateway->environment ?? 'NOT SET') . "\n";
    echo "Client Key: " . ($gateway->client_key ?? 'NOT SET') . "\n";
} else {
    echo "❌ Ayolinx gateway not found\n";
    echo "Available gateways: " . implode(', ', array_keys($gateways)) . "\n";
}

echo "\n========================================\n";
