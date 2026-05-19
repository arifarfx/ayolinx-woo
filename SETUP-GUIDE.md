# 🚀 QUICK START GUIDE - SANDBOX DEVELOPMENT

Panduan cepat untuk mulai development dengan Ayolinx Sandbox Environment.

---

## ✅ Apa yang Sudah Siap:

1. ✅ **RSA Key Pair** - Generated
   - Private key: `keys/ayolinx-private-key.pem`
   - Public key: `keys/ayolinx-public-key.pem`

2. ✅ **Ayolinx Integration Material** - Received
   - Customer No: **646**
   - Ayolinx Public Key: `keys/ayolinx-webhook-public-key.pem`

3. ✅ **Server IP**: **103.130.16.23**

4. ✅ **Plugin Code** - Updated untuk webhook verification

---

## 📋 CONFIGURATION STEPS

### Step 1: Upload YOUR Public Key to Ayolinx Dashboard

1. Buka file: `keys/PUBLIC-KEY-FOR-AYOLINX.txt`
2. Copy seluruh content (termasuk BEGIN dan END lines)
3. Login ke: https://merchant.ayolinx.id
4. Navigate: **Configuration** → **Secret Key Settings**
5. Paste public key di field "Merchant Public Key"
6. Klik **Save**

**Public Key Content**:
```
-----BEGIN PUBLIC KEY-----
MIIBIjANBgkqhkiG9w0BAQEFAAOCAQ8AMIIBCgKCAQEA6wYdEo4GBgxsIcRAUSvs
O6yFM6GjBGYJj7C39S36M4BkSIuon42WZoVbeSb11EKTzJ4FOh7xIIoIS5WYEDoh
I91u6vUgR85CfMgeMzhxbPNdYnJDzV4+RlZR1nLLSgOEMPni58Zox0xq2HU0faGO
elrcYYqefTUmg+5otOo4C7ouyNWzuGk8PX9tGgyctCNCfxWXlek7m9s86UU5mOUr
ND1o/fkMMSvvPiPoWRrAiodRi0/fwiLjCw0XIsKv7TBp3I2zAObC2QZ6nMPa2/AR
oBfbKc+q2ATAmjmLtELyGBursNJWgGKHuaEfW5hIDBoN8PYwsLL5Oaj6w3CPlcNI
iQIDAQAB
-----END PUBLIC KEY-----
```

---

### Step 2: Submit IP Address for Whitelist

**Email to**: support@ayolinx.id

**Subject**: IP Whitelist Request - Sandbox Environment

**Email Content**:
```
Dear Ayolinx Support,

Saya memerlukan whitelist IP address untuk sandbox environment.

Details:
- Merchant Name: [Your merchant name]
- Customer No: 646
- Environment: Sandbox
- Server IP Address: 103.130.16.23

Mohon untuk whitelist IP tersebut agar saya bisa mulai development dan testing.

Terima kasih.

Best regards,
[Your Name]
```

⏳ **Wait Time**: Biasanya 1-2 hari kerja

---

### Step 3: Configure WooCommerce Plugin

1. Login ke WordPress Admin
2. Navigate: **WooCommerce** → **Settings** → **Payments**
3. Klik **Ayolinx Payment Gateway**
4. Enable plugin: ✅ Check "Enable Ayolinx Payment Gateway"

#### Fill Configuration Fields:

**Basic Settings:**
- **Title**: `Ayolinx - Multi Payment` (default OK)
- **Description**: `Bayar dengan QRIS, Virtual Account, E-Wallet` (default OK)

**Environment:**
- **Environment**: Select `Sandbox (Testing)` ⚠️ **PENTING!**

**API Credentials:**
- **X-CLIENT-KEY / X-PARTNER-ID**: `[Get from Ayolinx Dashboard]`
  - Format: `CKSandbox-xxxx-xxxx-xxxx`
- **Client Secret**: `[Get from Ayolinx Dashboard]`
  - ⚠️ Keep secret, jangan dibagikan

**RSA Keys:**
- **Private Key Path** (YOUR key for signing requests):
  ```
  C:\laragon\www\notif\wp\wp-content\plugins\pg-ayolinx\keys\ayolinx-private-key.pem
  ```
  
- **Your Public Key Path** (optional):
  ```
  C:\laragon\www\notif\wp\wp-content\plugins\pg-ayolinx\keys\ayolinx-public-key.pem
  ```

- **Ayolinx Public Key Path** (for webhook verification):
  ```
  C:\laragon\www\notif\wp\wp-content\plugins\pg-ayolinx\keys\ayolinx-webhook-public-key.pem
  ```

**Partner Service:**
- **Partner Service ID**: `646`

**Security & Debug:**
- **Verify Webhook Callback**: ✅ Enabled (Recommended)
- **Debug Mode**: ✅ Enabled (untuk testing)

**Save Changes**

---

### Step 4: Verify Webhook URL

Plugin akan auto-generate webhook URL. Note this URL:

```
https://your-domain.com/?wc-api=ayolinx
```

Example (Laragon local):
```
http://localhost/?wc-api=ayolinx
```

⚠️ **Note**: Untuk local development, webhook callback mungkin tidak work kecuali server accessible dari internet.

---

## 🧪 TESTING CHECKLIST

### Pre-Testing (Wait for these first):
- [ ] ✅ Public key uploaded to Ayolinx Dashboard
- [ ] ⏳ IP address whitelisted (wait for confirmation)
- [ ] ✅ Plugin configured di WooCommerce
- [ ] ✅ Debug mode enabled

### Testing Steps:

#### 1. Test Access Token Generation
```
Action: Create any test order
Expected: Plugin akan request access token
Check: WooCommerce → Status → Logs → ayolinx

Look for:
✅ "Getting access token"
✅ "Access token received"
❌ "IP not whitelisted" → Wait for IP whitelist
```

#### 2. Test Payment Creation
```
Action: Complete checkout dengan Ayolinx payment
Expected: Payment request sent to Ayolinx API
Check: Debug logs

Look for:
✅ "Creating payment for order X"
✅ "Payment response received"
✅ VA number or payment URL returned
```

#### 3. Test Webhook Callback (Optional)
```
Note: Ini hanya work jika server accessible dari internet
Expected: Ayolinx send callback when payment completed
Check: Debug logs

Look for:
✅ "Webhook received"
✅ "Signature verified"
✅ "Order status updated"
```

---

## 🔍 Common Issues & Solutions

### Issue 1: "IP not whitelisted" atau 403 Forbidden
**Cause**: IP belum di-whitelist  
**Solution**: Wait for Ayolinx support to whitelist your IP (1-2 days)

### Issue 2: "Failed to get access token"
**Possible causes**:
- IP not whitelisted (most common)
- Wrong Client Key/Secret
- Private key path incorrect
- Private key file permission issue

**Check**:
```powershell
# Verify private key file exists
Test-Path "C:\laragon\www\notif\wp\wp-content\plugins\pg-ayolinx\keys\ayolinx-private-key.pem"

# Should return: True
```

### Issue 3: "Invalid signature"
**Possible causes**:
- Wrong key pair (public key uploaded doesn't match private key)
- Public key not uploaded to Ayolinx dashboard

**Solution**:
- Re-upload public key to dashboard
- Verify keys are correct pair

### Issue 4: Webhook signature verification failed
**Possible causes**:
- Ayolinx public key path incorrect
- Wrong Ayolinx public key file

**Check**:
```powershell
# Verify Ayolinx public key exists
Test-Path "C:\laragon\www\notif\wp\wp-content\plugins\pg-ayolinx\keys\ayolinx-webhook-public-key.pem"

# Should return: True
```

---

## 📊 Key Files Summary

| File | Purpose | Keep Secret? |
|------|---------|--------------|
| `ayolinx-private-key.pem` | Sign your API requests | ⛔ YES - Never share |
| `ayolinx-public-key.pem` | Upload to Ayolinx | ✅ Safe to share |
| `ayolinx-webhook-public-key.pem` | Verify Ayolinx webhooks | ✅ Safe |
| `PUBLIC-KEY-FOR-AYOLINX.txt` | Easy copy for upload | ✅ Safe |
| `INTEGRATION-MATERIAL.md` | Documentation | ✅ Safe |

---

## 💡 Development Tips

### 1. Use Debug Mode
Always enable Debug Mode during development:
- See all API requests and responses
- Track errors easily
- Monitor webhook callbacks

**View logs**: WooCommerce → Status → Logs → Select "ayolinx"

### 2. Test in Sandbox First
- ✅ No real money involved
- ✅ Unlimited testing
- ✅ Safe to experiment
- ✅ Same API as production

### 3. Document Your Tests
Keep track of:
- Test scenarios
- Expected results
- Actual results
- Issues found

### 4. Monitor Logs Regularly
Check logs for:
- API errors
- Signature verification issues
- Webhook callbacks
- Payment status updates

---

## 🎯 Next Actions

### Immediate (Now):
1. [ ] Upload YOUR public key to Ayolinx Dashboard
2. [ ] Email Ayolinx support to whitelist IP: 103.130.16.23

### After IP Whitelist Confirmation:
1. [ ] Configure plugin in WooCommerce
2. [ ] Enable Debug Mode
3. [ ] Test access token generation
4. [ ] Create test order
5. [ ] Verify payment creation works
6. [ ] Check webhook logs

### Before Going to Production:
1. [ ] Complete all test scenarios in Sandbox
2. [ ] Fix all bugs found
3. [ ] Test error handling
4. [ ] Test webhook callbacks
5. [ ] Document integration flow
6. [ ] Get production credentials from Ayolinx
7. [ ] Switch environment to Production
8. [ ] Do final testing in Production

---

## 📞 Support Contacts

**Ayolinx Support**:
- Email: support@ayolinx.id
- Dashboard: https://merchant.ayolinx.id
- Docs: https://doc.ayolinx.id

**For Questions**:
- IP whitelist status
- API credentials
- Technical issues
- Integration questions

---

## ✅ Status Checklist

**Current Status**:
```
[✅] RSA Keys Generated
[✅] Ayolinx Material Received
[✅] Plugin Code Updated
[⏳] Public Key Upload - Pending
[⏳] IP Whitelist - Pending
[⏳] Plugin Configuration - Pending
[⏳] Testing - Pending
```

**You are here**: Ready to upload public key and request IP whitelist! 🚀

---

**Last Updated**: February 25, 2026  
**Environment**: Sandbox  
**Customer No**: 646  
**Server IP**: 103.130.16.23

---

Good luck with your development! 🎉
```