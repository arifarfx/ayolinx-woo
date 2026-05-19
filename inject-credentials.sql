-- Ayolinx Payment Gateway Configuration
-- Direct SQL Insert untuk inject credentials ke WordPress database
-- Run via phpMyAdmin atau MySQL command line

-- 1. Cek database name dulu (biasanya: wp_notif atau sejenisnya)
-- 2. Replace 'wp_' prefix jika berbeda
-- 3. Run query ini

-- Delete existing settings (jika ada)
DELETE FROM `wp_options` WHERE `option_name` = 'woocommerce_ayolinx_settings';

-- Insert new settings with all credentials
INSERT INTO `wp_options` (`option_name`, `option_value`, `autoload`) 
VALUES (
    'woocommerce_ayolinx_settings',
    'a:11:{s:7:"enabled";s:3:"yes";s:5:"title";s:24:"Ayolinx Payment Gateway";s:11:"description";s:70:"Bayar dengan QRIS, Virtual Account, E-Wallet, atau Convenience Store";s:11:"environment";s:7:"sandbox";s:10:"client_key";s:45:"CKSandbox-b50ed43d-3a1f-4f7b-8f10-b916ff9cfeb7";s:13:"client_secret";s:45:"SKSandbox-989cf5f8-5170-4ebc-853d-756c3be3fcb2";s:16:"private_key_path";s:86:"C:\\laragon\\www\\notif\\wp\\wp-content\\plugins\\pg-ayolinx\\keys\\ayolinx-private-key.pem";s:15:"public_key_path";s:0:"";s:24:"ayolinx_public_key_path";s:93:"C:\\laragon\\www\\notif\\wp\\wp-content\\plugins\\pg-ayolinx\\keys\\ayolinx-webhook-public-key.pem";s:18:"partner_service_id";s:3:"646";s:15:"verify_callback";s:3:"yes";s:5:"debug";s:3:"yes";}',
    'yes'
);

-- Verify insertion
SELECT * FROM `wp_options` WHERE `option_name` = 'woocommerce_ayolinx_settings';
