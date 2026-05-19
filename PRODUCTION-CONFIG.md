# PRODUCTION CONFIGURATION - AYOLINX

## Received from Ayolinx (February 26, 2026)

### API Credentials
```
Client Key: CK-6997c277-4697-4d22-806f-dc1ae648fc5c
Secret Key: SK-118e20b9-f5e2-4dd9-90cf-b80f1a6948ec
Environment: Production
API URL: https://openapi.ayolinx.id
```

### RSA Keys (Ours)
```
Private Key: keys/production_private_key.pem (ALREADY GENERATED)
Public Key: keys/production_public_key.pem (SENT TO AYOLINX)
```

---

### Ayolinx Public Key (Theirs)
```
File: keys/ayolinx_production_public_key.pem ✅ RECEIVED (Feb 26, 2026)
Purpose: Webhook signature verification
```

---

## PENDING FROM AYOLINX:

- [ ] **Production Customer Number** (646 or different?)
- [ ] **IP Whitelist Confirmation**
- [ ] **Webhook URL Registration Confirmation**

---

## NEXT STEPS - AFTER RECEIVING ALL:

### 1. Update WooCommerce Settings

Login: https://wp.naziq.id/wp-admin
Navigate: WooCommerce > Settings > Payments > Ayolinx

**Update fields:**
```
Environment: Production
Client Key: CK-6997c277-4697-4d22-806f-dc1ae648fc5c
Secret Key: SK-118e20b9-f5e2-4dd9-90cf-b80f1a6948ec
Customer Number: 646
Private Key: Upload production_private_key.pem
Ayolinx Public Key: Paste content dari keys/ayolinx_production_public_key.pem
```

### 2. Test Production Endpoints

Run test script:
```bash
php test-production-access.php
```

Expected:
- ✅ Access Token: 2002700 (Success)
- ✅ Create VA: 2002700 (Success with VA number)
- ❌ NOT 4017300 (Unauthorized Signature)

### 3. Test Real Payment

- Create test order Rp 10,000
- Get VA number
- Pay via mobile banking
- Verify webhook received
- Verify order status updated

### 4. Monitor First 24 Hours

- Check error logs
- Monitor transaction success rate
- Track webhook delivery rate

---

## ROLLBACK PLAN (If Issues)

1. Switch back to Sandbox in WooCommerce settings
2. Restore sandbox credentials
3. Contact Ayolinx support
4. Investigate error logs

---

**Status:** ⏳ WAITING for Ayolinx Production Public Key & Customer Number
**Created:** February 26, 2026
**Last Updated:** February 26, 2026
