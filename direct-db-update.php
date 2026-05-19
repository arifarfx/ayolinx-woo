<?php
/**
 * Direct Database Update - Production Credentials
 * Bypass WordPress and update database directly
 */

// Database credentials from wp-config.php
$db_name = 'sql_wp_naziq_id';
$db_user = 'sql_wp_naziq_id';
$db_pass = '30e0d4659d595';
$db_host = 'localhost';
$table_prefix = 'wp_'; // Default, update if different

echo "========================================\n";
echo "DIRECT DATABASE UPDATE\n";
echo "wp.naziq.id Production Setup\n";
echo "========================================\n\n";

// Connect to database
echo "Connecting to database...\n";
$mysqli = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($mysqli->connect_error) {
    die("❌ Connection failed: " . $mysqli->connect_error . "\n");
}

echo "✅ Database connected\n\n";

// Load keys
$keys_dir = __DIR__ . '/keys/';
$private_key_path = $keys_dir . 'production_private_key.pem';
$ayolinx_public_key_path = $keys_dir . 'ayolinx_production_public_key.pem';

echo "Loading keys...\n";

if (!file_exists($private_key_path)) {
    die("❌ Private key not found: $private_key_path\n");
}

if (!file_exists($ayolinx_public_key_path)) {
    die("❌ Ayolinx public key not found: $ayolinx_public_key_path\n");
}

$private_key = file_get_contents($private_key_path);
$ayolinx_public_key = file_get_contents($ayolinx_public_key_path);

echo "✅ Private key: " . strlen($private_key) . " bytes\n";
echo "✅ Ayolinx public key: " . strlen($ayolinx_public_key) . " bytes\n\n";

// Production settings
$settings = array(
    'enabled' => 'yes',
    'title' => 'Ayolinx Payment',
    'description' => 'Bayar menggunakan Virtual Account via Ayolinx',
    'environment' => 'production',
    'client_key' => 'CK-6997c277-4697-4d22-806f-dc1ae648fc5c',
    'secret_key' => 'SK-118e20b9-f5e2-4dd9-90cf-b80f1a6948ec',
    'customer_no' => '646',
    'private_key' => $private_key,
    'ayolinx_public_key' => $ayolinx_public_key,
    'debug' => 'no'
);

// Serialize settings (WordPress format)
$serialized = serialize($settings);

// Check if option exists
$option_name = 'woocommerce_ayolinx_settings';
$check_query = "SELECT option_id FROM {$table_prefix}options WHERE option_name = ?";
$stmt = $mysqli->prepare($check_query);
$stmt->bind_param("s", $option_name);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    // Update existing
    echo "Updating existing option...\n";
    $update_query = "UPDATE {$table_prefix}options SET option_value = ?, autoload = 'yes' WHERE option_name = ?";
    $stmt = $mysqli->prepare($update_query);
    $stmt->bind_param("ss", $serialized, $option_name);
    
    if ($stmt->execute()) {
        echo "✅ Settings updated\n\n";
    } else {
        die("❌ Update failed: " . $stmt->error . "\n");
    }
} else {
    // Insert new
    echo "Inserting new option...\n";
    $insert_query = "INSERT INTO {$table_prefix}options (option_name, option_value, autoload) VALUES (?, ?, 'yes')";
    $stmt = $mysqli->prepare($insert_query);
    $stmt->bind_param("ss", $option_name, $serialized);
    
    if ($stmt->execute()) {
        echo "✅ Settings inserted\n\n";
    } else {
        die("❌ Insert failed: " . $stmt->error . "\n");
    }
}

// Verify
echo "========================================\n";
echo "VERIFICATION\n";
echo "========================================\n\n";

$verify_query = "SELECT option_value FROM {$table_prefix}options WHERE option_name = ?";
$stmt = $mysqli->prepare($verify_query);
$stmt->bind_param("s", $option_name);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

if ($row) {
    $saved = unserialize($row['option_value']);
    
    echo "Environment: " . ($saved['environment'] ?? 'NOT SET') . "\n";
    echo "Client Key: " . ($saved['client_key'] ?? 'NOT SET') . "\n";
    echo "Secret Key: " . (isset($saved['secret_key']) ? substr($saved['secret_key'], 0, 20) . "..." : 'NOT SET') . "\n";
    echo "Customer No: " . ($saved['customer_no'] ?? 'NOT SET') . "\n";
    echo "Private Key: " . (isset($saved['private_key']) ? strlen($saved['private_key']) . " bytes" : 'NOT SET') . "\n";
    echo "Ayolinx Key: " . (isset($saved['ayolinx_public_key']) ? strlen($saved['ayolinx_public_key']) . " bytes" : 'NOT SET') . "\n\n";
    
    if ($saved['environment'] === 'production' && 
        $saved['client_key'] === 'CK-6997c277-4697-4d22-806f-dc1ae648fc5c' &&
        strlen($saved['private_key']) > 1000) {
        echo "========================================\n";
        echo "✅ PRODUCTION MODE ACTIVATED!\n";
        echo "========================================\n\n";
        echo "Site: https://wp.naziq.id\n";
        echo "Webhook: https://wp.naziq.id/?wc-api=ayolinx\n";
        echo "Status: Ready for testing (IP whitelist needed)\n\n";
    } else {
        echo "❌ Verification failed\n";
    }
} else {
    echo "❌ Could not verify settings\n";
}

$mysqli->close();
