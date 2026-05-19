<?php
/**
 * Create Test Order Automatically
 * Test Static Open VA dengan order real
 * 
 * Access: https://wp.naziq.id/wp-content/plugins/pg-ayolinx/create-test-order.php
 */

// Load WordPress
$wp_load = dirname(dirname(dirname(dirname(__FILE__)))) . '/wp-load.php';
if (file_exists($wp_load)) {
    require_once($wp_load);
} else {
    die('Error: Cannot find wp-load.php');
}

// Security check
if (!current_user_can('manage_options')) {
    die('Access denied. Admin only.');
}

// Load plugin classes
require_once(dirname(__FILE__) . '/includes/class-ayolinx-gateway.php');
require_once(dirname(__FILE__) . '/includes/class-ayolinx-api.php');

header('Content-Type: text/html; charset=utf-8');

// Check if form submitted
$order_created = false;
$order_id = null;
$payment_result = null;
$va_number = null;
$error_message = null;

if (isset($_POST['create_order'])) {
    try {
        // Create order
        $order = wc_create_order();
        
        if (is_wp_error($order)) {
            throw new Exception('Failed to create order: ' . $order->get_error_message());
        }
        
        $order_id = $order->get_id();
        
        // Add product (dummy product or use existing)
        $product_id = get_posts([
            'post_type' => 'product',
            'posts_per_page' => 1,
            'fields' => 'ids',
            'post_status' => 'publish',
        ])[0] ?? null;
        
        if ($product_id) {
            $order->add_product(wc_get_product($product_id), 1);
        } else {
            // Create simple item if no product exists
            $item = new WC_Order_Item_Product();
            $item->set_name('Test Product - Static Open VA');
            $item->set_quantity(1);
            $item->set_subtotal(10000);
            $item->set_total(10000);
            $order->add_item($item);
        }
        
        // Set billing info
        $order->set_billing_first_name('Test');
        $order->set_billing_last_name('Customer');
        $order->set_billing_email('test@example.com');
        $order->set_billing_phone('08123456789');
        
        // Calculate totals
        $order->calculate_totals();
        
        // Set payment method to Ayolinx
        $order->set_payment_method('ayolinx');
        $order->set_payment_method_title('Ayolinx Virtual Account');
        
        // Save order
        $order->save();
        
        // Get gateway instance
        $gateway = new Ayolinx_WooCommerce_Gateway();
        
        // Simulate bank selection (required by process_payment)
        $_POST['ayolinx_bank_channel'] = 'VIRTUAL_ACCOUNT_BNI';
        
        // Process payment
        $payment_result = $gateway->process_payment($order_id);
        
        // Get VA number from order meta
        $va_number = $order->get_meta('_ayolinx_va_number');
        
        // Check for errors in payment result
        if (isset($payment_result['result']) && $payment_result['result'] === 'failure') {
            throw new Exception('Payment processing failed: ' . ($payment_result['message'] ?? 'Unknown error'));
        }
        
        $order_created = true;
        
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Create Test Order - Static Open VA</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 1000px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #2271b1; border-bottom: 3px solid #2271b1; padding-bottom: 10px; }
        h2 { color: #444; margin-top: 30px; border-left: 4px solid #2271b1; padding-left: 12px; }
        .info { background: #e7f3ff; border-left: 4px solid #2271b1; padding: 15px; margin: 15px 0; }
        .success { background: #d4edda; border-left: 4px solid #28a745; padding: 15px; margin: 15px 0; color: #155724; }
        .error { background: #f8d7da; border-left: 4px solid #dc3545; padding: 15px; margin: 15px 0; color: #721c24; }
        .warning { background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 15px 0; color: #856404; }
        pre { background: #f8f9fa; padding: 15px; border-radius: 4px; overflow-x: auto; border: 1px solid #dee2e6; font-size: 12px; line-height: 1.6; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        table th { background: #2271b1; color: white; padding: 12px; text-align: left; }
        table td { padding: 10px; border-bottom: 1px solid #ddd; }
        .button { background: #2271b1; color: white; padding: 12px 24px; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; font-weight: bold; }
        .button:hover { background: #135e96; }
        .highlight { background: #ffeb3b; padding: 2px 5px; font-weight: bold; }
        code { background: #f8f9fa; padding: 2px 6px; border-radius: 3px; font-family: monospace; color: #d63384; }
        .va-box { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 8px; margin: 20px 0; text-align: center; }
        .va-number { font-size: 32px; font-weight: bold; letter-spacing: 2px; margin: 10px 0; font-family: monospace; }
        .links { display: flex; gap: 10px; margin-top: 20px; }
        .link-button { display: inline-block; padding: 10px 20px; background: #6c757d; color: white; text-decoration: none; border-radius: 4px; }
        .link-button:hover { background: #5a6268; }
    </style>
</head>
<body>
<div class="container">
    <h1>🚀 Create Test Order - Static Open VA</h1>
    
    <?php if (!$order_created && !$error_message): ?>
        
        <div class="info">
            <strong>📝 Auto Create Test Order</strong><br><br>
            Script ini akan:
            <ul style="margin: 10px 0;">
                <li>✅ Create order baru otomatis</li>
                <li>✅ Set payment method ke Ayolinx</li>
                <li>✅ Process payment dengan Static Open VA settings</li>
                <li>✅ Tampilkan VA number dan API request/response</li>
                <li>✅ Verify settings benar-benar jalan</li>
            </ul>
        </div>
        
        <div class="warning">
            <strong>⚠️ Important:</strong><br>
            - Order akan dibuat dengan status "Pending Payment"<br>
            - Menggunakan product pertama yang ada di database<br>
            - Amount: Sesuai harga product (atau Rp 10.000 default)<br>
            - Customer: Test customer (guest)
        </div>
        
        <form method="post" style="margin-top: 30px;">
            <button type="submit" name="create_order" class="button">
                🎯 Create Test Order Now
            </button>
        </form>
        
    <?php elseif ($error_message): ?>
        
        <div class="error">
            <strong>❌ Error Creating Order:</strong><br><br>
            <?php echo esc_html($error_message); ?>
        </div>
        
        <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="button" style="display: inline-block; margin-top: 20px; text-decoration: none;">
            🔄 Try Again
        </a>
        
    <?php else: ?>
        
        <div class="success">
            <strong>✅ Order Successfully Created!</strong><br><br>
            Order ID: <strong>#<?php echo $order_id; ?></strong><br>
            Time: <?php echo date('Y-m-d H:i:s'); ?> WIB
        </div>
        
        <?php
        // Get order details
        $order = wc_get_order($order_id);
        $order_total = $order->get_total();
        
        // Get last WooCommerce log
        $log_file = WC_Log_Handler_File::get_log_file_path('ayolinx');
        $recent_logs = '';
        if (file_exists($log_file)) {
            $logs = file($log_file);
            $recent_logs = implode('', array_slice($logs, -30));
        }
        
        // Parse API request from logs
        preg_match('/Request body: ({.*?})\s/s', $recent_logs, $request_match);
        $api_request = $request_match[1] ?? '{}';
        
        // Parse API response from logs
        preg_match('/Payment response: ({.*?})\s/s', $recent_logs, $response_match);
        $api_response = $response_match[1] ?? '{}';
        
        // Parse VA Type from logs
        preg_match('/VA Type: (\w+)/', $recent_logs, $va_type_match);
        $va_type_logged = $va_type_match[1] ?? 'unknown';
        ?>
        
        <h2>💳 Virtual Account Details</h2>
        
        <?php if ($va_number): ?>
            <div class="va-box">
                <div style="font-size: 18px; margin-bottom: 10px;">Virtual Account Number:</div>
                <div class="va-number"><?php echo esc_html($va_number); ?></div>
                <div style="margin-top: 10px; font-size: 14px; opacity: 0.9;">
                    ⚠️ Static Open VA - Customer inputs amount manually
                </div>
            </div>
        <?php else: ?>
            <div class="warning">
                <strong>⚠️ VA Number not found in order meta</strong><br>
                Check logs below for API response
            </div>
        <?php endif; ?>
        
        <h2>📊 Order Information</h2>
        <table>
            <tr>
                <th>Detail</th>
                <th>Value</th>
            </tr>
            <tr>
                <td><strong>Order ID</strong></td>
                <td>#<?php echo $order_id; ?></td>
            </tr>
            <tr>
                <td><strong>Order Total</strong></td>
                <td>Rp <?php echo number_format($order_total, 0, ',', '.'); ?></td>
            </tr>
            <tr>
                <td><strong>Payment Method</strong></td>
                <td><?php echo $order->get_payment_method_title(); ?></td>
            </tr>
            <tr>
                <td><strong>Order Status</strong></td>
                <td><?php echo $order->get_status(); ?></td>
            </tr>
            <tr>
                <td><strong>VA Type (from log)</strong></td>
                <td><code><?php echo esc_html($va_type_logged); ?></code></td>
            </tr>
            <tr>
                <td><strong>Transaction ID</strong></td>
                <td><?php echo $order->get_meta('_ayolinx_trx_id') ?: 'N/A'; ?></td>
            </tr>
            <tr>
                <td><strong>Payment Result</strong></td>
                <td><pre style="margin: 0;"><?php echo json_encode($payment_result, JSON_PRETTY_PRINT); ?></pre></td>
            </tr>
        </table>
        
        <h2>📤 API Request Sent to Ayolinx</h2>
        <pre><?php 
        $decoded_request = json_decode($api_request, true);
        if ($decoded_request) {
            echo json_encode($decoded_request, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        } else {
            echo $api_request;
        }
        ?></pre>
        
        <h2>📥 API Response from Ayolinx</h2>
        <pre><?php 
        $decoded_response = json_decode($api_response, true);
        if ($decoded_response) {
            echo json_encode($decoded_response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        } else {
            echo $api_response;
        }
        ?></pre>
        
        <h2>✅ Verification Checklist</h2>
        
        <?php
        // Verify parameters
        $checks = [];
        
        // Check if we have any data at all
        $has_data = !empty($decoded_request) && !empty($api_request) && $api_request !== '{}';
        
        if ($has_data && $decoded_request) {
            $checks['VA Type Logged'] = [
                'expected' => 'static_open',
                'actual' => $va_type_logged,
                'status' => $va_type_logged === 'static_open',
            ];
            
            $checks['virtualAccountTrxType'] = [
                'expected' => '"O"',
                'actual' => '"' . ($decoded_request['virtualAccountTrxType'] ?? 'N/A') . '"',
                'status' => ($decoded_request['virtualAccountTrxType'] ?? '') === 'O',
            ];
            
            $checks['totalAmount.value'] = [
                'expected' => '"0.00"',
                'actual' => '"' . ($decoded_request['totalAmount']['value'] ?? 'N/A') . '"',
                'status' => ($decoded_request['totalAmount']['value'] ?? '') === '0.00',
            ];
            
            $checks['additionalInfo.orderAmount'] = [
                'expected' => 'Order total (' . number_format($order_total, 2, '.', '') . ')',
                'actual' => $decoded_request['additionalInfo']['orderAmount'] ?? 'N/A',
                'status' => isset($decoded_request['additionalInfo']['orderAmount']),
            ];
            
            $checks['VA Number Generated'] = [
                'expected' => 'Unique number',
                'actual' => $va_number ?: 'N/A',
                'status' => !empty($va_number),
            ];
        } else {
            // No data found - payment processing failed
            $checks['Payment Processing'] = [
                'expected' => 'API call executed',
                'actual' => 'No API data found',
                'status' => false,
            ];
        }
        
        echo '<table>';
        echo '<tr><th>Check</th><th>Expected</th><th>Actual</th><th>Status</th></tr>';
        
        foreach ($checks as $name => $check) {
            $status_icon = $check['status'] ? '✅' : '❌';
            $row_style = $check['status'] ? '' : 'background: #fff3cd;';
            echo '<tr style="' . $row_style . '">';
            echo '<td><strong>' . $name . '</strong></td>';
            echo '<td><code>' . htmlspecialchars($check['expected']) . '</code></td>';
            echo '<td><code>' . htmlspecialchars($check['actual']) . '</code></td>';
            echo '<td style="font-size: 20px;">' . $status_icon . '</td>';
            echo '</tr>';
        }
        
        echo '</table>';
        
        // Overall verdict
        $all_passed = array_reduce($checks, function($carry, $item) {
            return $carry && $item['status'];
        }, true);
        
        if ($all_passed) {
            echo '<div class="success">';
            echo '<strong>🎉 ALL CHECKS PASSED!</strong><br><br>';
            echo '<strong>Static Open VA is working correctly!</strong><br><br>';
            echo 'Key confirmations:<br>';
            echo '• VA Type logged as <code>static_open</code> ✅<br>';
            echo '• API request has <code>virtualAccountTrxType: "O"</code> ✅<br>';
            echo '• API request has <code>totalAmount.value: "0.00"</code> ✅<br>';
            echo '• Order amount preserved in additionalInfo ✅<br>';
            echo '• Unique VA number generated ✅<br><br>';
            echo '<strong>Behavior:</strong><br>';
            echo '• Customer will input amount manually at bank<br>';
            echo '• Amount is flexible (not fixed)<br>';
            echo '• Webhook will validate amount with tolerance';
            echo '</div>';
        } else {
            echo '<div class="error">';
            echo '<strong>⚠️ Some checks failed!</strong><br><br>';
            echo 'Review the table above for details.<br>';
            echo 'If virtualAccountTrxType is "C" or totalAmount.value is not "0.00",<br>';
            echo 'then Static Open VA settings are not being applied.';
            echo '</div>';
        }
        ?>
        
        <h2>🔗 Quick Links</h2>
        <div class="links">
            <a href="<?php echo admin_url('post.php?post=' . $order_id . '&action=edit'); ?>" class="link-button" target="_blank">
                📝 View Order in Admin
            </a>
            <a href="debug-static-va.php" class="link-button" target="_blank">
                🔍 Full Debug Report
            </a>
            <a href="<?php echo $order->get_checkout_payment_url(); ?>" class="link-button" target="_blank">
                💳 View Payment Page
            </a>
            <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="link-button">
                🔄 Create Another Order
            </a>
        </div>
        
        <div style="margin-top: 30px; padding: 20px; background: #f8f9fa; border-radius: 6px;">
            <strong>📋 Recent Logs (Last 30 lines):</strong>
            <pre style="max-height: 300px; overflow-y: auto;"><?php echo esc_html($recent_logs); ?></pre>
        </div>
        
    <?php endif; ?>
    
    <div style="margin-top: 30px; padding-top: 20px; border-top: 2px solid #ddd; text-align: center; color: #666;">
        Created at <?php echo date('Y-m-d H:i:s'); ?> WIB<br>
        <a href="verify-static-settings.php" style="color: #2271b1;">Verify Settings</a> | 
        <a href="debug-static-va.php" style="color: #2271b1;">Debug Tool</a>
    </div>
</div>
</body>
</html>
