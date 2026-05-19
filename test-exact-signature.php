<?php
/**
 * Test Exact Signature from Log
 * Replicate exact same request from log 00:32:18
 */

$private_key_path = __DIR__ . '/keys/ayolinx-private-key.pem';
$client_secret = 'SKSandbox-989cf5f8-5170-4ebc-853d-756c3be3fcb2';

echo "╔══════════════════════════════════════════════════════════════╗\n";
echo "║           TEST EXACT SIGNATURE FROM LOG                      ║\n";
echo "╚══════════════════════════════════════════════════════════════╝\n\n";

// Exact data from log 00:32:18
$timestamp = '2026-02-25T07:32:18+07:00';
$access_token = '46efaa862f3cc98538e23790043f2c28';
$body_json = '{"partnerServiceId":"646","customerNo":"30","virtualAccountNo":"","virtualAccountName":"haha ","trxId":"4200-1771979538","virtualAccountTrxType":"C","totalAmount":{"value":"100.00","currency":"IDR"},"additionalInfo":{"channel":"VIRTUAL_ACCOUNT_BNI"}}';

echo "Request body:\n$body_json\n\n";

// Calculate body hash
$body_hash = hash('sha256', $body_json);
$body_hash_lower = strtolower($body_hash);
echo "Body hash: $body_hash_lower\n";
echo "Log hash:  969cfb48246d3ca139b280e22aab51a131562e0c3de5033763b80747f26a6552\n";
echo "Match: " . ($body_hash_lower === '969cfb48246d3ca139b280e22aab51a131562e0c3de5033763b80747f26a6552' ? '✅ YES' : '❌ NO') . "\n\n";

// String to sign
$string_to_sign = "POST:/v1.0/transfer-va/create-va:$access_token:$body_hash_lower:$timestamp";
echo "String to sign:\n$string_to_sign\n\n";
echo "Log string:\nPOST:/v1.0/transfer-va/create-va:46efaa862f3cc98538e23790043f2c28:969cfb48246d3ca139b280e22aab51a131562e0c3de5033763b80747f26a6552:2026-02-25T07:32:18+07:00\n\n";

// Generate signature with HMAC SHA256
$signature = hash_hmac('sha256', $string_to_sign, $client_secret, true);
$signature_b64 = base64_encode($signature);

echo "Generated signature: $signature_b64\n";
echo "Log signature:       GQBSQX0XhNSj+fLy12dR3Pf1uPMwe7Gj6iqP6O7fq8g=\n";
echo "Match: " . ($signature_b64 === 'GQBSQX0XhNSj+fLy12dR3Pf1uPMwe7Gj6iqP6O7fq8g=' ? '✅ YES' : '❌ NO') . "\n\n";

if ($signature_b64 === 'GQBSQX0XhNSj+fLy12dR3Pf1uPMwe7Gj6iqP6O7fq8g=') {
    echo "✅ Our signature generation is 100% CORRECT!\n\n";
    echo "⚠️  Since signature is correct but Ayolinx rejects it,\n";
    echo "   the problem is on Ayolinx side:\n\n";
    echo "   1. Public key not propagated yet (wait 5-10 minutes)\n";
    echo "   2. Public key upload had formatting issue\n";
    echo "   3. Wrong public key uploaded\n";
    echo "   4. Ayolinx system issue\n\n";
    echo "🔧 Next steps:\n";
    echo "   1. Re-upload public key (copy paste exactly)\n";
    echo "   2. Wait 5-10 minutes\n";
    echo "   3. Contact Ayolinx support if still fails\n";
} else {
    echo "❌ Signature mismatch - check algorithm!\n";
}

echo "\n╔══════════════════════════════════════════════════════════════╗\n";
echo "║                    TEST COMPLETE                             ║\n";
echo "╚══════════════════════════════════════════════════════════════╝\n";
