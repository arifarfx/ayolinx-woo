<?php
/**
 * Direct Database Injection - Ayolinx Credentials
 * Run: http://localhost/notif/wp/wp-content/plugins/pg-ayolinx/inject-direct.php
 * 
 * This bypasses WordPress and injects directly to MySQL
 */

// Database credentials from wp-config.php
$db_host = 'localhost';
$db_name = 'notif_wp';
$db_user = 'root';
$db_pass = '#Bismillah1';
$table_prefix = 'wp_';

// Connect to database
$mysqli = new mysqli($db_host, $db_user, $db_pass, $db_name);

// Check connection
if ($mysqli->connect_error) {
    die("❌ Connection failed: " . $mysqli->connect_error);
}

// Set charset
$mysqli->set_charset("utf8mb4");

// Prepare settings array
$settings = array(
    'enabled' => 'yes',
    'title' => 'Ayolinx Payment Gateway',
    'description' => 'Bayar dengan QRIS, Virtual Account, E-Wallet, atau Convenience Store',
    'environment' => 'sandbox',
    'client_key' => 'CKSandbox-b50ed43d-3a1f-4f7b-8f10-b916ff9cfeb7',
    'client_secret' => 'SKSandbox-989cf5f8-5170-4ebc-853d-756c3be3fcb2',
    'private_key_path' => 'C:\\laragon\\www\\notif\\wp\\wp-content\\plugins\\pg-ayolinx\\keys\\ayolinx-private-key.pem',
    'public_key_path' => '',
    'ayolinx_public_key_path' => 'C:\\laragon\\www\\notif\\wp\\wp-content\\plugins\\pg-ayolinx\\keys\\ayolinx-webhook-public-key.pem',
    'partner_service_id' => '646',
    'verify_callback' => 'yes',
    'debug' => 'yes'
);

// Serialize settings (WordPress format)
$serialized = serialize($settings);

// Escape for SQL
$option_name = $mysqli->real_escape_string('woocommerce_ayolinx_settings');
$option_value = $mysqli->real_escape_string($serialized);

// Check if option exists
$check_sql = "SELECT option_id FROM {$table_prefix}options WHERE option_name = '{$option_name}'";
$result = $mysqli->query($check_sql);

if ($result->num_rows > 0) {
    // Update existing
    $sql = "UPDATE {$table_prefix}options 
            SET option_value = '{$option_value}', autoload = 'yes' 
            WHERE option_name = '{$option_name}'";
    $action = "Updated";
} else {
    // Insert new
    $sql = "INSERT INTO {$table_prefix}options (option_name, option_value, autoload) 
            VALUES ('{$option_name}', '{$option_value}', 'yes')";
    $action = "Inserted";
}

// Execute query
$success = $mysqli->query($sql);

// Verify
$verify_sql = "SELECT * FROM {$table_prefix}options WHERE option_name = '{$option_name}'";
$verify_result = $mysqli->query($verify_sql);
$data = $verify_result->fetch_assoc();

// Close connection
$mysqli->close();

// HTML Output
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Ayolinx Direct Database Injection</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .container {
            background: white;
            border-radius: 15px;
            padding: 40px;
            max-width: 700px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        h1 {
            color: #667eea;
            margin-bottom: 20px;
            font-size: 28px;
        }
        .status {
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
            font-size: 16px;
            font-weight: bold;
        }
        .success {
            background: #d4edda;
            border: 2px solid #28a745;
            color: #155724;
        }
        .error {
            background: #f8d7da;
            border: 2px solid #dc3545;
            color: #721c24;
        }
        .info {
            background: #d1ecf1;
            border: 2px solid #17a2b8;
            color: #0c5460;
            font-weight: normal;
            font-size: 14px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            font-size: 13px;
        }
        th, td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background: #667eea;
            color: white;
            font-weight: bold;
        }
        .code {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
            font-family: 'Courier New', monospace;
            font-size: 12px;
            overflow-x: auto;
            margin: 10px 0;
        }
        .btn {
            display: inline-block;
            background: #667eea;
            color: white;
            padding: 12px 30px;
            border-radius: 5px;
            text-decoration: none;
            margin: 10px 5px;
            font-weight: bold;
            transition: all 0.3s;
        }
        .btn:hover {
            background: #5568d3;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102,126,234,0.4);
        }
        .btn-success { background: #28a745; }
        .btn-success:hover { background: #218838; }
        .btn-danger { background: #dc3545; }
        .btn-danger:hover { background: #c82333; }
        .check { color: #28a745; font-size: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>⚡ Direct Database Injection</h1>
        
        <?php if ($success): ?>
            <div class="status success">
                ✅ <?php echo $action; ?> Successfully!<br>
                Credentials have been injected directly into MySQL database.
            </div>
            
            <table>
                <tr>
                    <th>Setting</th>
                    <th>Status</th>
                </tr>
                <tr><td>Gateway Enabled</td><td><span class="check">✓</span> Yes</td></tr>
                <tr><td>Environment</td><td><span class="check">✓</span> Sandbox</td></tr>
                <tr><td>Client Key</td><td><span class="check">✓</span> CKSandbox-b50e...cfeb7</td></tr>
                <tr><td>Client Secret</td><td><span class="check">✓</span> SKSandbox-989c...fcb2</td></tr>
                <tr><td>Customer No</td><td><span class="check">✓</span> 646</td></tr>
                <tr><td>Private Key Path</td><td><span class="check">✓</span> Set</td></tr>
                <tr><td>Ayolinx Public Key</td><td><span class="check">✓</span> Set</td></tr>
                <tr><td>Debug Mode</td><td><span class="check">✓</span> Enabled</td></tr>
                <tr><td>Verify Callback</td><td><span class="check">✓</span> Enabled</td></tr>
            </table>
            
            <div class="info">
                <strong>📊 Database Record:</strong><br>
                Table: <code><?php echo $table_prefix; ?>options</code><br>
                Option Name: <code>woocommerce_ayolinx_settings</code><br>
                Option ID: <code><?php echo $data['option_id']; ?></code><br>
                Autoload: <code><?php echo $data['autoload']; ?></code>
            </div>
            
            <div class="code">
                <strong>Serialized Data Sample:</strong><br>
                <?php echo htmlspecialchars(substr($data['option_value'], 0, 200)) . '...'; ?>
            </div>
            
            <div style="text-align: center; margin-top: 30px;">
                <a href="verify-config.php" class="btn btn-success">
                    🔍 Verify Configuration
                </a>
                <a href="/notif/wp/wp-admin/admin.php?page=wc-settings&tab=checkout&section=ayolinx" class="btn">
                    ⚙️ Gateway Settings
                </a>
                <a href="/notif/wp/wp-admin/admin.php?page=wc-settings&tab=checkout" class="btn">
                    💳 Payment Methods
                </a>
            </div>
            
            <div style="margin-top: 30px; padding: 15px; background: #fff3cd; border: 1px solid #ffc107; border-radius: 5px;">
                <strong>🎯 Next Steps:</strong>
                <ol style="margin-left: 20px; margin-top: 10px;">
                    <li>Click "Verify Configuration" button above</li>
                    <li>Go to WooCommerce → Settings → Payments</li>
                    <li>Verify "Ayolinx Payment Gateway" is enabled</li>
                    <li>Create test order on your website</li>
                    <li>Test QRIS or Virtual Account payment</li>
                </ol>
            </div>
            
        <?php else: ?>
            <div class="status error">
                ❌ Injection Failed!<br>
                Error: <?php echo $mysqli->error; ?>
            </div>
        <?php endif; ?>
        
        <div style="margin-top: 30px; padding: 15px; background: #f8f9fa; border-radius: 5px; font-size: 12px; color: #666;">
            <strong>Debug Info:</strong><br>
            Database: <?php echo $db_name; ?><br>
            Table: <?php echo $table_prefix; ?>options<br>
            Action: <?php echo $action; ?><br>
            Success: <?php echo $success ? 'Yes' : 'No'; ?>
        </div>
    </div>
</body>
</html>
