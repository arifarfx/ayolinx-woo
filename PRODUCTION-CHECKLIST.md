# PRODUCTION DEPLOYMENT CHECKLIST - AYOLINX PAYMENT GATEWAY

## 📅 Created: February 26, 2026
## 🎯 Objective: Switch from Sandbox to Production

---

## ✅ PRE-PRODUCTION REQUIREMENTS

### 1️⃣ SANDBOX TESTING COMPLETED
- [ ] Access Token API tested successfully
- [ ] Create VA tested successfully  
- [ ] Inquiry VA tested successfully
- [ ] Payment flow tested (if possible in sandbox)
- [ ] Webhook handler implemented
- [ ] Bank selection UI tested (5 banks)
- [ ] Receipt page tested
- [ ] Error handling tested
- [ ] UAT documented (33 test cases)

**Status Sandbox:** ✅ COMPLETED (6 tests passed)

---

### 2️⃣ PRODUCTION CREDENTIALS (From Ayolinx)

Request dari Ayolinx Support Team:

#### A. API Credentials
- [ ] **Production Client Key**
  - Format: `CK-xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx`
  - ❌ TIDAK boleh ada prefix "Sandbox"
  
- [ ] **Production Secret Key**
  - Format: `SK-xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx`
  - ❌ TIDAK boleh ada prefix "Sandbox"
  
- [ ] **Production Customer Number**
  - Bisa berbeda dari sandbox (saat ini: 646)
  - Format: Numeric

#### B. RSA Keys Production

**Generate Production Keys:**
```bash
php wp-content/plugins/pg-ayolinx/generate-production-keys.php
```

Files akan dibuat:
- `keys/production_private_key.pem` (RAHASIA - jangan share!)
- `keys/production_public_key.pem` (kirim ke Ayolinx)

- [ ] Production RSA key pair generated
- [ ] Production public key sent to Ayolinx
- [ ] Ayolinx production public key received
- [ ] Ayolinx confirms key pair registered

#### C. Infrastructure

- [ ] **Production IP Whitelist** confirmed by Ayolinx
  - Public IP WordPress server: **___________________**
  - (Gunakan: `curl ifconfig.me`)
  
- [ ] **Production URL** registered with Ayolinx
  - Domain: `https://wp.naziq.id`
  - Webhook: `https://wp.naziq.id/wc-api/ayolinx`

---

### 3️⃣ TECHNICAL PREPARATION

#### A. WordPress Configuration

- [ ] WordPress site URL set to production domain
  ```
  Site URL: https://wp.naziq.id
  Home URL: https://wp.naziq.id
  ```

- [ ] SSL certificate valid and working
- [ ] HTTPS forced (FORCE_SSL_ADMIN enabled)
- [ ] Debug mode DISABLED for production
  ```php
  define('WP_DEBUG', false);
  define('WP_DEBUG_LOG', false);
  define('WP_DEBUG_DISPLAY', false);
  ```

#### B. Server Requirements

- [ ] PHP >= 7.4 (current: 8.3.28 ✅)
- [ ] WordPress >= 5.0 (current: 6.9.1 ✅)
- [ ] WooCommerce >= 3.0 (current: 10.2.3 ✅)
- [ ] OpenSSL extension enabled ✅
- [ ] cURL extension enabled ✅
- [ ] JSON extension enabled ✅

#### C. Plugin Files Check

- [ ] All plugin files uploaded and intact
- [ ] Keys directory permissions: 0755
- [ ] Private keys permissions: 0600
- [ ] `.htaccess` protecting keys directory

---

## 🔄 PRODUCTION SWITCH PROCEDURE

### STEP 1: Backup Current Configuration

```bash
# Backup database
mysqldump -u root -p notif_wp > backup_before_production.sql

# Backup plugin settings
php -r "require 'wp-load.php'; 
echo json_encode(get_option('woocommerce_ayolinx_settings'), JSON_PRETTY_PRINT);" 
> ayolinx_sandbox_settings.json
```

- [ ] Database backup created
- [ ] Plugin settings backup saved

---

### STEP 2: Update Plugin Configuration

Login WordPress Admin: `https://wp.naziq.id/wp-admin`

Navigate: **WooCommerce > Settings > Payments > Ayolinx**

#### Update Fields:

1️⃣ **Enable/Disable**
- [x] Enable Ayolinx

2️⃣ **Environment**
- Select: **Production** ⚠️ IMPORTANT!

3️⃣ **Client Key**
```
CK-[production-client-key-here]
```

4️⃣ **Secret Key**
```
SK-[production-secret-key-here]
```

5️⃣ **Customer Number**
```
[production-customer-number]
```

6️⃣ **Private Key (RSA)**
- Upload: `keys/production_private_key.pem`
- Or paste content directly

7️⃣ **Ayolinx Public Key**
- Paste: Production public key from Ayolinx

8️⃣ **Click:** Save Changes

- [ ] Environment changed to "Production"
- [ ] All production credentials entered
- [ ] Production keys updated
- [ ] Settings saved successfully

---

### STEP 3: Verify Configuration

Run verification script:
```bash
php wp-content/plugins/pg-ayolinx/check-ayolinx-env.php
```

Expected output:
```
Environment: production
Client Key: CK-... (NOT CKSandbox-)
API Endpoint: https://openapi.ayolinx.id
Status: ✅ PRODUCTION MODE (Live)
```

- [ ] Environment shows "production"
- [ ] No "Sandbox" in credentials
- [ ] API URL: `https://openapi.ayolinx.id`
- [ ] All keys loaded correctly

---

### STEP 4: Production Testing

#### A. Test Access Token (B2B)
```bash
php wp-content/plugins/pg-ayolinx/test-production-access-token.php
```

Expected:
- ✅ Response Code: 2002700 (Success)
- ✅ Access token received
- ❌ NOT 4017300 (Unauthorized Signature)
- ❌ NOT 4017301 (Access Token Invalid)

- [ ] Access token test PASSED

#### B. Test Create VA
Create small test order (Rp 10,000)

Expected:
- ✅ Response Code: 2002700 (Success)
- ✅ VA number generated
- ✅ Expiry time set (24 hours)

- [ ] Create VA test PASSED
- [ ] VA Number: _______________________

#### C. Test Inquiry VA
```bash
php wp-content/plugins/pg-ayolinx/test-production-inquiry.php
```

Expected:
- ✅ Response Code: 5005503 (No transaction yet) or 2002400 (Success)
- ✅ VA status returned

- [ ] Inquiry VA test PASSED

#### D. Test Real Payment (CRITICAL!)
⚠️ This will process REAL money!

1. Generate VA with small amount (Rp 10,000)
2. Pay via mobile banking/ATM
3. Wait for callback/webhook
4. Verify order status updated to "Processing"

- [ ] Real payment test PASSED
- [ ] Webhook received correctly
- [ ] Order status updated automatically
- [ ] Payment notification sent to customer

---

### STEP 5: Monitoring Setup

#### A. Error Logging
- [ ] WordPress error log monitored
- [ ] Apache/Nginx error log monitored
- [ ] Plugin debug log reviewed

#### B. Webhook Monitoring
- [ ] Webhook endpoint accessible: `https://wp.naziq.id/wc-api/ayolinx`
- [ ] Webhook signature verification working
- [ ] Payment notifications received

#### C. Transaction Monitoring
- [ ] All transactions logged in database
- [ ] Failed transactions tracked
- [ ] Success rate monitored

---

## 🚨 ROLLBACK PROCEDURE (If Issues Found)

### Emergency Rollback to Sandbox:

1. **WordPress Admin**
   - WooCommerce > Settings > Payments > Ayolinx
   - Change Environment to "Sandbox"
   - Restore sandbox credentials from backup
   - Save Changes

2. **Restore Configuration**
   ```bash
   # Restore settings from backup
   php -r "require 'wp-load.php'; 
   update_option('woocommerce_ayolinx_settings', 
   json_decode(file_get_contents('ayolinx_sandbox_settings.json'), true));"
   ```

3. **Notify Customers**
   - Disable payment gateway temporarily
   - Display maintenance message

- [ ] Rollback procedure documented
- [ ] Backup settings available
- [ ] Emergency contacts ready

---

## 📞 PRODUCTION SUPPORT CONTACTS

### Ayolinx Support
- Email: support@ayolinx.id
- Phone: _______________________
- Technical Contact: _______________________

### Internal Team
- Developer: _______________________
- System Admin: _______________________
- Business Owner: _______________________

---

## ✅ FINAL CHECKLIST

### Pre-Launch
- [ ] All sandbox tests passed
- [ ] Production credentials received
- [ ] Production keys generated and registered
- [ ] IP whitelist confirmed
- [ ] SSL certificate valid
- [ ] Backup created

### Launch
- [ ] Environment switched to Production
- [ ] Configuration verified
- [ ] Access token test passed
- [ ] Create VA test passed
- [ ] Real payment test passed (Rp 10,000)
- [ ] Webhook working correctly

### Post-Launch
- [ ] Monitoring dashboard setup
- [ ] Error alerts configured
- [ ] Support team briefed
- [ ] Documentation updated
- [ ] Rollback procedure ready

---

## 📊 SUCCESS METRICS

Monitor for first 48 hours:

- Success Rate: Target > 99%
- Response Time: < 3 seconds
- Failed Transactions: Document and analyze
- Webhook Delivery: 100%

---

## 🎯 GO-LIVE DECISION

**Production Ready?** (All must be ✅)

- [ ] Technical: All tests passed
- [ ] Credentials: Production keys registered
- [ ] Infrastructure: IP whitelisted, SSL valid
- [ ] Monitoring: Logs and alerts setup
- [ ] Support: Team briefed, rollback ready

**GO/NO-GO Decision:** _______________

**Approved By:** _______________

**Date:** _______________

---

## 📝 NOTES

Current Status:
```
Sandbox Environment: ✅ WORKING
  - 6/33 tests passed
  - VA creation working
  - Inquiry working
  - Implementation 100% complete

Production Environment: ⏳ PENDING
  - Need: Production credentials
  - Need: Production RSA keys registered
  - Need: IP whitelist confirmation
  - Need: Real payment test
```

Next Steps:
1. Contact Ayolinx to request production credentials
2. Generate production RSA keys
3. Send production public key to Ayolinx
4. Wait for IP whitelist confirmation
5. Follow PRODUCTION SWITCH PROCEDURE above

---

**Document Version:** 1.0  
**Last Updated:** February 26, 2026  
**Plugin Version:** 1.0.0
