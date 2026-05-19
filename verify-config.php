<?php
/**
 * Verify Ayolinx Configuration
 * Run: http://localhost/notif/wp/wp-content/plugins/pg-ayolinx/verify-config.php
 */

// Load WordPress
require_once(__DIR__ . '/../../../wp-load.php');

// Get gateway settings
$settings = get_option('woocommerce_ayolinx_settings', array());

header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Ayolinx Configuration Verification</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
            margin: 0;
            padding: 20px;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 { color: #667eea; margin-top: 0; }
        h2 { color: #333; border-bottom: 2px solid #667eea; padding-bottom: 10px; }
        .status { 
            padding: 15px; 
            border-radius: 5px; 
            margin: 15px 0;
            font-weight: bold;
        }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .warning { background: #fff3cd; color: #856404; border: 1px solid #ffeaa7; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background: #667eea;
            color: white;
            font-weight: bold;
        }
        tr:hover { background: #f8f9fa; }
        .value {
            font-family: 'Courier New', monospace;
            background: #f8f9fa;
            padding: 2px 6px;
            border-radius: 3px;
        }
        .check { color: #28a745; font-size: 18px; }
        .cross { color: #dc3545; font-size: 18px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Ayolinx Configuration Verification</h1>
        
        <?php if (empty($settings)): ?>
            <div class="status error">
                ❌ No configuration found! Please run hardcode-credentials.php first.
            </div>
        <?php else: ?>
            <div class="status success">
                ✅ Configuration found in database!
            </div>
            
            <h2>Gateway Settings</h2>
            <table>
                <tr>
                    <th>Setting</th>
                    <th>Value</th>
                    <th>Status</th>
                </tr>
                <tr>
                    <td><strong>Enabled</strong></td>
                    <td><span class="value"><?php echo isset($settings['enabled']) ? $settings['enabled'] : 'N/A'; ?></span></td>
                    <td><?php echo ($settings['enabled'] === 'yes') ? '<span class="check">✓</span>' : '<span class="cross">✗</span>'; ?></td>
                </tr>
                <tr>
                    <td><strong>Environment</strong></td>
                    <td><span class="value"><?php echo isset($settings['environment']) ? $settings['environment'] : 'N/A'; ?></span></td>
                    <td><?php echo ($settings['environment'] === 'sandbox') ? '<span class="check">✓ Sandbox</span>' : '<span class="cross">Check!</span>'; ?></td>
                </tr>
                <tr>
                    <td><strong>Client Key</strong></td>
                    <td><span class="value"><?php echo isset($settings['client_key']) ? substr($settings['client_key'], 0, 15) . '...' : 'NOT SET'; ?></span></td>
                    <td><?php echo (!empty($settings['client_key'])) ? '<span class="check">✓</span>' : '<span class="cross">✗</span>'; ?></td>
                </tr>
                <tr>
                    <td><strong>Client Secret</strong></td>
                    <td><span class="value"><?php echo isset($settings['client_secret']) ? substr($settings['client_secret'], 0, 15) . '...' : 'NOT SET'; ?></span></td>
                    <td><?php echo (!empty($settings['client_secret'])) ? '<span class="check">✓</span>' : '<span class="cross">✗</span>'; ?></td>
                </tr>
                <tr>
                    <td><strong>Partner Service ID</strong></td>
                    <td><span class="value"><?php echo isset($settings['partner_service_id']) ? $settings['partner_service_id'] : 'NOT SET'; ?></span></td>
                    <td><?php echo ($settings['partner_service_id'] === '646') ? '<span class="check">✓</span>' : '<span class="cross">✗</span>'; ?></td>
                </tr>
                <tr>
                    <td><strong>Private Key Path</strong></td>
                    <td><span class="value"><?php echo isset($settings['private_key_path']) ? basename($settings['private_key_path']) : 'NOT SET'; ?></span></td>
                    <td>
                        <?php 
                        $key_exists = !empty($settings['private_key_path']) && file_exists($settings['private_key_path']);
                        echo $key_exists ? '<span class="check">✓ File exists</span>' : '<span class="cross">✗ File not found</span>';
                        ?>
                    </td>
                </tr>
                <tr>
                    <td><strong>Ayolinx Public Key Path</strong></td>
                    <td><span class="value"><?php echo isset($settings['ayolinx_public_key_path']) ? basename($settings['ayolinx_public_key_path']) : 'NOT SET'; ?></span></td>
                    <td>
                        <?php 
                        $webhook_key_exists = !empty($settings['ayolinx_public_key_path']) && file_exists($settings['ayolinx_public_key_path']);
                        echo $webhook_key_exists ? '<span class="check">✓ File exists</span>' : '<span class="cross">✗ File not found</span>';
                        ?>
                    </td>
                </tr>
                <tr>
                    <td><strong>Debug Mode</strong></td>
                    <td><span class="value"><?php echo isset($settings['debug']) ? $settings['debug'] : 'N/A'; ?></span></td>
                    <td><?php echo ($settings['debug'] === 'yes') ? '<span class="check">✓ Enabled</span>' : '<span class="cross">Disabled</span>'; ?></td>
                </tr>
                <tr>
                    <td><strong>Verify Callback</strong></td>
                    <td><span class="value"><?php echo isset($settings['verify_callback']) ? $settings['verify_callback'] : 'N/A'; ?></span></td>
                    <td><?php echo ($settings['verify_callback'] === 'yes') ? '<span class="check">✓ Enabled</span>' : '<span class="cross">Disabled</span>'; ?></td>
                </tr>
            </table>
            
            <h2>System Checks</h2>
            <table>
                <tr>
                    <th>Check</th>
                    <th>Status</th>
                </tr>
                <tr>
                    <td>WooCommerce Active</td>
                    <td>
                        <?php 
                        $wc_active = class_exists('WooCommerce');
                        echo $wc_active ? '<span class="check">✓ Active</span>' : '<span class="cross">✗ Not Active</span>';
                        ?>
                    </td>
                </tr>
                <tr>
                    <td>OpenSSL Extension</td>
                    <td>
                        <?php 
                        $openssl = extension_loaded('openssl');
                        echo $openssl ? '<span class="check">✓ Loaded</span>' : '<span class="cross">✗ Not Loaded</span>';
                        ?>
                    </td>
                </tr>
                <tr>
                    <td>cURL Extension</td>
                    <td>
                        <?php 
                        $curl = extension_loaded('curl');
                        echo $curl ? '<span class="check">✓ Loaded</span>' : '<span class="cross">✗ Not Loaded</span>';
                        ?>
                    </td>
                </tr>
                <tr>
                    <td>PHP Version</td>
                    <td>
                        <?php 
                        $php_ok = version_compare(PHP_VERSION, '7.4', '>=');
                        echo '<span class="value">' . PHP_VERSION . '</span> ' . ($php_ok ? '<span class="check">✓ OK</span>' : '<span class="cross">✗ Need 7.4+</span>');
                        ?>
                    </td>
                </tr>
            </table>
            
            <h2>API Endpoints</h2>
            <table>
                <tr>
                    <th>Environment</th>
                    <th>Base URL</th>
                </tr>
                <tr>
                    <td><strong>Sandbox (Current)</strong></td>
                    <td><span class="value">https://sandbox.ayolinx.id</span></td>
                </tr>
                <tr>
                    <td><strong>Production</strong></td>
                    <td><span class="value">https://openapi.ayolinx.id</span></td>
                </tr>
            </table>
            
            <h2>Webhook URL</h2>
            <div class="status warning">
                Register this URL in Ayolinx Dashboard:<br>
                <strong style="font-size:16px;">http://103.130.16.23/notif/wp/?wc-api=ayolinx_callback</strong>
            </div>
            
            <div style="margin-top: 30px; text-align: center;">
                <a href="/notif/wp/wp-admin/admin.php?page=wc-settings&tab=checkout&section=ayolinx" 
                   style="background:#667eea; color:white; padding:12px 30px; text-decoration:none; border-radius:5px; display:inline-block;">
                    Go to Gateway Settings
                </a>
            </div>
        <?php endif; ?>
        
        <div style="margin-top: 30px; padding: 15px; background: #f8f9fa; border-radius: 5px; font-size: 12px; color: #666;">
            <strong>Debug Info:</strong><br>
            WordPress Version: <?php echo get_bloginfo('version'); ?><br>
            WooCommerce Version: <?php echo defined('WC_VERSION') ? WC_VERSION : 'Not installed'; ?><br>
            PHP Version: <?php echo PHP_VERSION; ?><br>
            Server: <?php echo $_SERVER['SERVER_SOFTWARE']; ?>
        </div>
    </div>
</body>
</html>
