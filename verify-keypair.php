<?php
/**
 * Verify Private and Public Key Match
 */

$private_key_path = __DIR__ . '/keys/ayolinx-private-key.pem';
$public_key_path = __DIR__ . '/keys/ayolinx-public-key.pem';

echo "╔══════════════════════════════════════════════════════════════╗\n";
echo "║              VERIFY KEY PAIR MATCH                           ║\n";
echo "╚══════════════════════════════════════════════════════════════╝\n\n";

// Load keys
$private_key_content = file_get_contents($private_key_path);
$public_key_content = file_get_contents($public_key_path);

$private_key = openssl_pkey_get_private($private_key_content);
$public_key = openssl_pkey_get_public($public_key_content);

if (!$private_key) {
    die("❌ Failed to load private key!\n");
}

if (!$public_key) {
    die("❌ Failed to load public key!\n");
}

echo "✅ Private key loaded successfully\n";
echo "✅ Public key loaded successfully\n\n";

// Test sign and verify
$test_data = "TEST_STRING_TO_SIGN_" . time();
echo "Test data: $test_data\n\n";

// Sign with private key
$signature = '';
openssl_sign($test_data, $signature, $private_key, OPENSSL_ALGO_SHA256);
$signature_b64 = base64_encode($signature);

echo "Signature (base64): " . substr($signature_b64, 0, 50) . "...\n\n";

// Verify with public key
$verify_result = openssl_verify($test_data, $signature, $public_key, OPENSSL_ALGO_SHA256);

if ($verify_result === 1) {
    echo "✅ SUCCESS! Private and Public keys MATCH!\n";
    echo "   Signature verified correctly.\n\n";
} else if ($verify_result === 0) {
    echo "❌ FAILED! Private and Public keys DO NOT MATCH!\n";
    echo "   Signature verification failed.\n\n";
    echo "⚠️  This is the problem! Public key uploaded to Ayolinx\n";
    echo "   cannot verify signatures from your private key.\n\n";
    echo "🔧 Solution: Generate new key pair and upload again.\n";
} else {
    echo "❌ ERROR! Verification error.\n";
}

echo "\n╔══════════════════════════════════════════════════════════════╗\n";
echo "║                    VERIFICATION COMPLETE                     ║\n";
echo "╚══════════════════════════════════════════════════════════════╝\n";
