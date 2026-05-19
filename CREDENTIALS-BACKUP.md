# 🔐 HARDCODED CREDENTIALS - BACKUP REFERENCE

**Environment:** Sandbox  
**Date Configured:** 2026-02-25  
**Status:** ✅ Active & Configured

---

## 📋 Credentials (Already in Database)

```
Environment:              Sandbox
Client Key:               CKSandbox-b50ed43d-3a1f-4f7b-8f10-b916ff9cfeb7
Client Secret:            SKSandbox-989cf5f8-5170-4ebc-853d-756c3be3fcb2
Partner Service ID:       646
Private Key Path:         C:\laragon\www\notif\wp\wp-content\plugins\pg-ayolinx\keys\ayolinx-private-key.pem
Ayolinx Public Key Path:  C:\laragon\www\notif\wp\wp-content\plugins\pg-ayolinx\keys\ayolinx-webhook-public-key.pem
Gateway Enabled:          Yes
Debug Mode:               Yes
Verify Callback:          Yes
```

---

## 🔗 URLs

**Website:**  
http://localhost/notif/wp

**WordPress Admin:**  
http://localhost/notif/wp/wp-admin

**WooCommerce Payments:**  
WooCommerce → Settings → Payments → Ayolinx Payment Gateway

**Webhook URL (Register in Ayolinx Dashboard):**  
```
http://103.130.16.23/notif/wp/?wc-api=ayolinx_callback
```

**Verify Configuration:**  
http://localhost/notif/wp/wp-content/plugins/pg-ayolinx/verify-config.php

---

## 🧪 Testing Instructions

### 1. Create Test Order
1. Open: http://localhost/notif/wp
2. Add product to cart
3. Go to checkout
4. Select payment method: **Ayolinx Payment Gateway**
5. Choose payment type:
   - QRIS (QR Code)
   - Virtual Account (BCA/Mandiri/BNI/BRI/Permata)
   - E-Wallet (OVO/DANA/LinkAja/ShopeePay)
   - Convenience Store (Alfamart/Indomaret)
6. Click **Place Order**

### 2. Expected Result
- Order created with status: **Pending payment**
- Redirect to payment page
- Display QR code or VA number
- Payment instructions shown

### 3. Debug Logs Location
- **WooCommerce Logs:** WooCommerce → Status → Logs → `ayolinx-*.log`
- **WordPress Debug Log:** `wp-content/debug.log`

---

## 📊 API Information

**Sandbox API Base URL:**  
```
https://sandbox.ayolinx.id
```

**Production API Base URL (Future):**  
```
https://openapi.ayolinx.id
```

**Server IP (Whitelisted):**  
```
103.130.16.23
```

---

## 🔑 RSA Keys Location

```
Private Key:        keys/ayolinx-private-key.pem        (2048-bit, 1.69 KB)
Public Key:         keys/ayolinx-public-key.pem         (2048-bit, 0.45 KB)
Ayolinx Public Key: keys/ayolinx-webhook-public-key.pem (for webhook verification)
```

---

## ⚠️ Security Reminders

1. ✅ Private keys are in `.gitignore`
2. ✅ Never commit credentials to version control
3. ✅ Delete `hardcode-credentials.php` after use
4. ✅ Keep this file secure (not in public folder)
5. ✅ Use HTTPS in production
6. ✅ Rotate keys every 12 months

---

## 🐛 Common Issues & Solutions

| Error | Solution |
|-------|----------|
| **401 Unauthorized** | Verify Client Key & Secret are correct |
| **Signature Mismatch** | Check private key path exists |
| **IP Not Whitelisted** | Wait for Ayolinx approval or contact support |
| **QR Code Not Showing** | Check debug.log for API errors |
| **Webhook Not Working** | Verify URL in Ayolinx dashboard |
| **Payment Status Not Updating** | Check webhook signature verification |

---

## 📞 Support

**Ayolinx Support:**  
Email: support@ayolinx.id  
Customer No: 646

**Documentation Files:**
- `SETUP-GUIDE.md` - Complete setup guide
- `QUICK-REFERENCE.md` - Quick configuration reference
- `readme.md` - Plugin overview
- `keys/README.md` - Key management guide

---

## ✅ Setup Checklist

- [x] Plugin installed
- [x] RSA keys generated (2048-bit)
- [x] Public key uploaded to Ayolinx
- [x] IP whitelist approved
- [x] Credentials hardcoded to database
- [x] Gateway enabled in WooCommerce
- [x] Debug mode enabled
- [ ] Webhook URL registered in Ayolinx dashboard
- [ ] Test order completed
- [ ] Payment successful
- [ ] Webhook callback received

---

**Last Updated:** 2026-02-25  
**Status:** Ready for Testing 🚀
