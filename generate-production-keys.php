<?php
/**
 * Generate Production RSA Key Pair for Ayolinx
 * Run this ONLY when ready for production
 */

echo "╔════════════════════════════════════════════════════════════════╗\n";
echo "║         PRODUCTION RSA KEY PAIR GENERATOR                      ║\n";
echo "╚════════════════════════════════════════════════════════════════╝\n\n";

$plugin_dir = dirname(__FILE__);
$keys_dir = $plugin_dir . '/keys';

if (!file_exists($keys_dir)) {
    mkdir($keys_dir, 0755, true);
    echo "📁 Created keys directory: $keys_dir\n";
}

// Generate 2048-bit RSA key pair
$config = [
    'private_key_bits' => 2048,
    'private_key_type' => OPENSSL_KEYTYPE_RSA,
];

echo "🔐 Generating 2048-bit RSA key pair...\n";

$res = openssl_pkey_new($config);

if (!$res) {
    echo "❌ Failed to generate key pair\n";
    echo "OpenSSL Error: " . openssl_error_string() . "\n";
    die();
}

// Extract private key
$export_success = openssl_pkey_export($res, $private_key);

if (!$export_success) {
    echo "❌ Failed to export private key\n";
    echo "OpenSSL Error: " . openssl_error_string() . "\n";
    die();
}

// Extract public key
$public_key_details = openssl_pkey_get_details($res);
if (!$public_key_details) {
    echo "❌ Failed to get public key details\n";
    echo "OpenSSL Error: " . openssl_error_string() . "\n";
    die();
}
$public_key = $public_key_details['key'];

// Save private key
$private_key_file = $keys_dir . '/production_private_key.pem';
file_put_contents($private_key_file, $private_key);
echo "✅ Private key: $private_key_file\n";

// Save public key (to send to Ayolinx)
$public_key_file = $keys_dir . '/production_public_key.pem';
file_put_contents($public_key_file, $public_key);
echo "✅ Public key: $public_key_file\n\n";

echo "📤 SEND TO AYOLINX:\n";
echo "═══════════════════════════════════════════════════════════════\n";
echo $public_key;
echo "═══════════════════════════════════════════════════════════════\n\n";

echo "📥 REQUEST FROM AYOLINX:\n";
echo "   1. Ayolinx Production Public Key\n";
echo "   2. Production Client Key (without 'Sandbox')\n";
echo "   3. Production Secret Key (without 'Sandbox')\n";
echo "   4. Production Customer Number\n";
echo "   5. Production IP Whitelist confirmation\n\n";

echo "🔒 Security Notes:\n";
echo "   • NEVER share production_private_key.pem\n";
echo "   • production_public_key.pem is safe to share with Ayolinx\n";
echo "   • Keep production keys separate from sandbox keys\n\n";

echo "✔️  Production keys generated!\n";
echo "   Next: Send production_public_key.pem to Ayolinx\n";
?>
