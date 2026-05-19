# 🚨 TROUBLESHOOTING GUIDE - Database Injection

## Problem: "No configuration found" Error

**Root Cause:**  
The `hardcode-credentials.php` script failed because WordPress couldn't load properly via `wp-load.php`.

---

## Solution 1: Direct MySQL Injection ✅ (RECOMMENDED)

### Files Created:
1. **inject-direct.php** - Direct MySQL connection, bypasses WordPress
2. **inject-credentials.sql** - Raw SQL query (manual phpMyAdmin)
3. **verify-config.php** - Verification tool

### Steps:
1. Open: http://localhost/notif/wp/wp-content/plugins/pg-ayolinx/inject-direct.php
2. Should see: **"✅ Inserted Successfully!"**
3. Verify: http://localhost/notif/wp/wp-content/plugins/pg-ayolinx/verify-config.php
4. Should see: **"✅ Configuration found in database!"**

---

## Solution 2: Manual SQL (If inject-direct.php fails)

### Use phpMyAdmin:
1. Open: http://localhost/phpmyadmin
2. Select database: `notif_wp`
3. Click "SQL" tab
4. Paste content from `inject-credentials.sql`
5. Click "Go"

### SQL Query (Copy-Paste):
```sql
DELETE FROM `wp_options` WHERE `option_name` = 'woocommerce_ayolinx_settings';

INSERT INTO `wp_options` (`option_name`, `option_value`, `autoload`) 
VALUES (
    'woocommerce_ayolinx_settings',
    'a:11:{s:7:"enabled";s:3:"yes";s:5:"title";s:24:"Ayolinx Payment Gateway";s:11:"description";s:70:"Bayar dengan QRIS, Virtual Account, E-Wallet, atau Convenience Store";s:11:"environment";s:7:"sandbox";s:10:"client_key";s:45:"CKSandbox-b50ed43d-3a1f-4f7b-8f10-b916ff9cfeb7";s:13:"client_secret";s:45:"SKSandbox-989cf5f8-5170-4ebc-853d-756c3be3fcb2";s:16:"private_key_path";s:86:"C:\\laragon\\www\\notif\\wp\\wp-content\\plugins\\pg-ayolinx\\keys\\ayolinx-private-key.pem";s:15:"public_key_path";s:0:"";s:24:"ayolinx_public_key_path";s:93:"C:\\laragon\\www\\notif\\wp\\wp-content\\plugins\\pg-ayolinx\\keys\\ayolinx-webhook-public-key.pem";s:18:"partner_service_id";s:3:"3646";s:15:"verify_callback";s:3:"yes";s:5:"debug";s:3:"yes";}',
    'yes'
);
```

---

## Solution 3: WP-CLI (Advanced)

If WP-CLI is installed:
```bash
cd C:\laragon\www\notif\wp
wp option update woocommerce_ayolinx_settings '{"enabled":"yes","environment":"sandbox","client_key":"CKSandbox-b50ed43d-3a1f-4f7b-8f10-b916ff9cfeb7","client_secret":"SKSandbox-989cf5f8-5170-4ebc-853d-756c3be3fcb2","partner_service_id":"646","private_key_path":"C:\\laragon\\www\\notif\\wp\\wp-content\\plugins\\pg-ayolinx\\keys\\ayolinx-private-key.pem","ayolinx_public_key_path":"C:\\laragon\\www\\notif\\wp\\wp-content\\plugins\\pg-ayolinx\\keys\\ayolinx-webhook-public-key.pem","debug":"yes","verify_callback":"yes"}' --format=json
```

---

## Verification Checklist

After injection, verify these:

### 1. Database Check (phpMyAdmin)
- [ ] Table: `wp_options`
- [ ] Row with `option_name` = `woocommerce_ayolinx_settings` exists
- [ ] `option_value` contains serialized data starting with `a:11:{s:7:"enabled";s:3:"yes"`
- [ ] `autoload` = `yes`

### 2. verify-config.php Check
- [ ] Shows "✅ Configuration found in database!"
- [ ] All settings show green checkmarks ✓
- [ ] System checks pass (WooCommerce, OpenSSL, cURL)

### 3. WooCommerce Admin Check
- [ ] Go to: WooCommerce → Settings → Payments
- [ ] "Ayolinx Payment Gateway" appears in list
- [ ] Click "Manage" - all fields are filled
- [ ] Gateway is ENABLED (toggle switch ON)

---

## Common Errors & Fixes

| Error | Cause | Fix |
|-------|-------|-----|
| **Connection failed** | Database credentials wrong | Check wp-config.php for DB_NAME, DB_USER, DB_PASSWORD |
| **Table doesn't exist** | Wrong table prefix | Check wp-config.php for $table_prefix (default: wp_) |
| **Access denied** | MySQL user permissions | Grant ALL privileges to 'root'@'localhost' |
| **mysqli not found** | PHP extension missing | Enable php_mysqli in php.ini |

---

## File Locations

**Injection Scripts:**
- `inject-direct.php` - http://localhost/notif/wp/wp-content/plugins/pg-ayolinx/inject-direct.php
- `inject-credentials.sql` - C:\laragon\www\notif\wp\wp-content\plugins\pg-ayolinx\inject-credentials.sql

**Verification:**
- `verify-config.php` - http://localhost/notif/wp/wp-content/plugins/pg-ayolinx/verify-config.php

**Documentation:**
- `TROUBLESHOOTING.md` - This file
- `CREDENTIALS-BACKUP.md` - Backup of all credentials

---

## Database Connection Details

From `wp-config.php`:
```
DB_NAME: notif_wp
DB_USER: root
DB_PASSWORD: #Bismillah1
DB_HOST: localhost
Table Prefix: wp_
```

---

## Success Indicators

✅ inject-direct.php shows:
- "✅ Inserted Successfully!" or "✅ Updated Successfully!"
- Table with 9 green checkmarks
- Database Record info displayed

✅ verify-config.php shows:
- "✅ Configuration found in database!"
- Gateway Settings table fully populated
- All system checks green

✅ WooCommerce shows:
- Ayolinx gateway visible in payment methods
- All config fields filled (Client Key, Secret, paths)
- Gateway enabled and ready

---

## Next Steps After Success

1. ✅ Verify both scripts show success
2. ✅ Login to WordPress admin
3. ✅ Check WooCommerce → Settings → Payments
4. ✅ Create test order on front-end
5. ✅ Test payment with QRIS or Virtual Account

---

**Last Updated:** 2026-02-25  
**Status:** Ready for Testing 🚀
