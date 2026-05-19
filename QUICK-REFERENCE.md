# 🚀 AYOLINX PAYMENT GATEWAY - QUICK REFERENCE

## 📋 Configuration Values (Copy-Paste Ready)

### WooCommerce Plugin Settings

| Field | Value |
|-------|-------|
| **Environment** | `Sandbox` |
| **Client Key** | *(Copy from dashboard: "Client Key(For Snap)")* |
| **Client Secret** | *(Copy from dashboard: "Secret Key(For Snap)")* |
| **Private Key Path** | `C:\laragon\www\notif\wp\wp-content\plugins\pg-ayolinx\keys\ayolinx-private-key.pem` |
| **Public Key Path** | *(Leave EMPTY)* |
| **Ayolinx Public Key Path** | `C:\laragon\www\notif\wp\wp-content\plugins\pg-ayolinx\keys\ayolinx-webhook-public-key.pem` |
| **Partner Service ID** | `646` |
| **Verify Callback** | `✓ Yes` |
| **Debug Mode** | `✓ Yes` (for testing) |

---

## 🔑 Credentials Summary

| Credential | Location | Purpose |
|------------|----------|---------|
| **Customer No** | `646` | Partner Service ID |
| **Server IP** | `103.130.16.23` | Whitelisted di Ayolinx |
| **Environment** | `Sandbox` | Testing mode |
| **Client Key** | Ayolinx Dashboard | API Authentication (X-CLIENT-KEY) |
| **Client Secret** | Ayolinx Dashboard | API Authentication |
| **Merchant Private Key** | `keys/ayolinx-private-key.pem` | Sign API requests |
| **Merchant Public Key** | `keys/ayolinx-public-key.pem` | Uploaded to Ayolinx |
| **Ayolinx Public Key** | `keys/ayolinx-webhook-public-key.pem` | Verify webhooks |

---

## 🌐 Important URLs

### Sandbox (Testing)
- **API Base URL:** `https://sandbox.ayolinx.id`
- **Dashboard:** *(Check your Ayolinx account)*

### Production (Future)
- **API Base URL:** `https://openapi.ayolinx.id`
- **Support:** `support@ayolinx.id`

---

## 🔗 WordPress Admin Paths

```
WooCommerce Settings:
├── Dashboard → WooCommerce → Settings → Payments
├── Plugin Config: Click "Ayolinx Payment Gateway" → Manage
└── Logs: WooCommerce → Status → Logs → ayolinx-*.log

WordPress Settings:
├── Debug Log: wp-content/debug.log
└── Plugin Files: wp-content/plugins/pg-ayolinx/
```

---

## 🧪 Testing Checklist

### Pre-Test Requirements
- [ ] IP whitelist approved by Ayolinx
- [ ] Public key uploaded to Ayolinx dashboard
- [ ] Plugin configured in WooCommerce
- [ ] Plugin enabled (toggle switch ON)
- [ ] Debug mode enabled

### Test Transaction
1. [ ] Add product to cart
2. [ ] Go to checkout
3. [ ] Select "Ayolinx Payment Gateway"
4. [ ] Choose payment type (QRIS/VA/E-Wallet)
5. [ ] Click "Place Order"
6. [ ] Verify order created (status: Pending)
7. [ ] Check payment page displays QR/VA number
8. [ ] Make test payment
9. [ ] Verify order status changes to "Processing"
10. [ ] Check webhook received (check logs)

---

## 🐛 Troubleshooting Quick Guide

| Error | Possible Cause | Solution |
|-------|---------------|----------|
| **401 Unauthorized** | Wrong Client Key/Secret | Re-check credentials from dashboard |
| **Signature Mismatch** | Wrong private key path | Verify: `ayolinx-private-key.pem` exists |
| **IP Not Whitelisted** | IP approval pending | Contact Ayolinx support |
| **Network Error** | API endpoint down | Check internet, verify sandbox URL |
| **QR Not Displayed** | Payment creation failed | Check debug.log for API response |
| **Webhook Not Working** | Ayolinx public key wrong | Verify: `ayolinx-webhook-public-key.pem` |

---

## 📞 Support Contacts

| Issue Type | Contact |
|------------|---------|
| **Ayolinx API Issues** | support@ayolinx.id |
| **IP Whitelist Request** | support@ayolinx.id (Customer No: 646) |
| **Plugin Code Issues** | Check SETUP-GUIDE.md |
| **WordPress Debug** | Check wp-content/debug.log |

---

## 🎯 Payment Methods Supported

| Method | Code | Banks/Providers |
|--------|------|-----------------|
| **QRIS** | `qris` | Universal QR Code |
| **Virtual Account** | `va` | BCA, Mandiri, BNI, BRI, Permata |
| **E-Wallet** | `ewallet` | OVO, DANA, LinkAja, ShopeePay |
| **Convenience Store** | `cstore` | Alfamart, Indomaret |

---

## 🔐 Security Notes

1. **NEVER commit private key** to version control
   - Already in `.gitignore`
   - Set permissions: `chmod 600 keys/*.pem` (Linux/Mac)

2. **Verify webhook signatures** in production
   - Keep "Verify Callback Signature" = Yes

3. **Use HTTPS** in production
   - HTTP only acceptable in sandbox

4. **Rotate keys** periodically
   - Generate new RSA keys every 12 months
   - Update in Ayolinx dashboard

---

## 📚 Documentation Files

| File | Purpose |
|------|---------|
| `SETUP-GUIDE.md` | Complete setup instructions |
| `QUICK-REFERENCE.md` | This file (quick access) |
| `readme.md` | Plugin overview & installation |
| `CHANGELOG.md` | Version history |
| `keys/README.md` | Key management guide |
| `keys/INTEGRATION-MATERIAL.md` | Credentials documentation |

---

**Last Updated:** 2026-02-25  
**Environment:** Sandbox  
**Status:** ✅ Ready for Testing
