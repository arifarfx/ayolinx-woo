<?php
/**
 * Test Production - Create VA
 */

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once('../../../wp-load.php');

// Load plugin classes
require_once(__DIR__ . '/includes/class-ayolinx-gateway.php');
require_once(__DIR__ . '/includes/class-ayolinx-api.php');

// Get settings
$settings = get_option('woocommerce_ayolinx_settings');

if (!$settings || $settings['environment'] !== 'production') {
    echo "❌ Plugin not in production mode\n";
    echo "Run: php switch-to-production.php\n";
    exit(1);
}

echo "========================================\n";
echo "PRODUCTION TEST - CREATE VA\n";
echo "========================================\n\n";

echo "Environment: " . $settings['environment'] . "\n";
echo "API URL: https://openapi.ayolinx.id\n";
echo "Client Key: " . $settings['client_key'] . "\n";
echo "Customer No: " . $settings['customer_no'] . "\n\n";

echo "Loading classes...\n";

// Create gateway instance
try {
    if (!class_exists('WC_Gateway_Ayolinx')) {
        throw new Exception('WC_Gateway_Ayolinx class not found');
    }
    if (!class_exists('Ayolinx_API')) {
        throw new Exception('Ayolinx_API class not found');
    }
    
    $gateway = new WC_Gateway_Ayolinx();
    echo "✅ Gateway created\n";
    
    $api = new Ayolinx_API($gateway);
    echo "✅ API instance created\n\n";
} catch (Exception $e) {
    echo "❌ Failed: " . $e->getMessage() . "\n";
    echo "Trace: " . $e->getTraceAsString() . "\n";
    exit(1);
}

// Test data
$test_data = array(
    'partnerServiceId' => $settings['customer_no'],
    'customerNo' => $settings['customer_no'],
    'virtualAccountNo' => $settings['customer_no'] . '9999999999',
    'virtualAccountName' => 'PRODUCTION TEST',
    'trxId' => 'PROD-TEST-' . time(),
    'totalAmount' => array(
        'value' => '10000.00',
        'currency' => 'IDR'
    ),
    'virtualAccountTrxType' => 'C',
    'expiredDate' => date('Y-m-d\TH:i:sP', strtotime('+1 day'))
);

echo "Creating test VA (Rp 10.000)...\n";
echo "Bank: BNI\n\n";

$result = $api->create_payment_raw($test_data, 'VIRTUAL_ACCOUNT_BNI');

echo "Response:\n";
echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n\n";

if (isset($result['responseCode']) && $result['responseCode'] === '2002700') {
    echo "✅ SUCCESS!\n";
    echo "VA Number: " . $result['virtualAccountData']['virtualAccountNo'] . "\n";
    echo "VA Name: " . $result['virtualAccountData']['virtualAccountName'] . "\n";
    echo "Amount: Rp " . number_format($result['virtualAccountData']['totalAmount']['value'], 0, ',', '.') . "\n";
    echo "Expired: " . $result['virtualAccountData']['expiredDate'] . "\n\n";
    echo "🎯 Production API Working!\n";
    echo "Next: Pay this VA via mobile banking to test webhook\n";
} else {
    echo "❌ FAILED\n";
    echo "Code: " . ($result['responseCode'] ?? 'N/A') . "\n";
    echo "Message: " . ($result['responseMessage'] ?? 'N/A') . "\n";
}

echo "\n========================================\n";
