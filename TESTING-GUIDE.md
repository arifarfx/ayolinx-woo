# 🧪 TESTING GUIDE - Ayolinx Payment Gateway

## ✅ Pre-Test Checklist

- [x] Plugin installed & activated
- [x] RSA keys generated (2048-bit)
- [x] Credentials configured in database
- [x] Gateway enabled
- [x] Debug mode enabled
- [ ] **Webhook URL registered in Ayolinx dashboard** ⚠️
- [ ] Test order created
- [ ] Payment successful

---

## 🔔 Step 1: Register Webhook URL (IMPORTANT!)

**Login to Ayolinx Dashboard**, then register this webhook URL:

```
http://103.130.16.23/notif/wp/?wc-api=ayolinx_callback
```

**Purpose:** This URL allows Ayolinx to send payment status notifications (success/failed) back to your website to auto-update order status.

**Where to register:**
- Ayolinx Dashboard → Settings/Configuration
- Look for "Webhook URL" or "Callback URL" field
- Paste the URL above
- Save/Submit

---

## 🛒 Step 2: Create Test Order

### 2.1 Access Your Website
Open: http://localhost/notif/wp

### 2.2 Add Product to Cart
1. Browse shop/products page
2. Click "Add to Cart" on any product
3. View cart

### 2.3 Proceed to Checkout
1. Click "Proceed to Checkout"
2. Fill billing details (name, email, address)
3. Scroll to **Payment Methods** section

### 2.4 Select Ayolinx Payment Gateway
You should see:
```
○ Ayolinx Payment Gateway
  Bayar dengan QRIS, Virtual Account, E-Wallet, atau Convenience Store
```

**If you DON'T see it:**
- Go to: WP Admin → WooCommerce → Settings → Payments
- Find "Ayolinx Payment Gateway"
- Make sure toggle switch is ON (enabled)

### 2.5 Choose Payment Type
After selecting Ayolinx, you'll see options:
- **QRIS** - Universal QR code for all Indonesian banks/e-wallets
- **Virtual Account** - Bank transfer (BCA/Mandiri/BNI/BRI/Permata)
- **E-Wallet** - OVO, DANA, LinkAja, ShopeePay
- **Convenience Store** - Alfamart, Indomaret

**Recommendation for first test:** Choose **QRIS** (easiest to test with sandbox)

### 2.6 Place Order
Click **"Place Order"** button

---

## 📱 Step 3: Expected Results

### Success Scenario:
1. **Order created** with status: "Pending payment"
2. **Redirected** to payment page
3. **Display shows:**
   - Order number
   - Total amount
   - **QR Code** (if QRIS selected)
   - **VA Number** (if Virtual Account selected)
   - **Payment instructions**
   - Expiration time

### Example Payment Page (QRIS):
```
═══════════════════════════════════════
  Order #12345
  Total: Rp 150.000
  
  [QR CODE IMAGE]
  
  Scan this QR code with your banking app
  
  Payment will expire in: 15:00
  
  Waiting for payment...
═══════════════════════════════════════
```

### Example Payment Page (Virtual Account):
```
═══════════════════════════════════════
  Order #12345
  Total: Rp 150.000
  
  Bank: BCA
  VA Number: 7012312345678
  
  Instructions:
  1. Open BCA mobile banking
  2. Select Transfer → Virtual Account
  3. Enter VA number: 7012312345678
  4. Verify amount: Rp 150.000
  5. Confirm transfer
  
  Payment will expire in: 24:00:00
═══════════════════════════════════════
```

---

## 🐛 Troubleshooting

### Issue 1: Ayolinx Not Showing in Payment Methods

**Check:**
- WooCommerce → Settings → Payments
- Find "Ayolinx Payment Gateway"
- Toggle switch must be ON (blue/green)

**If still not showing:**
- Clear browser cache (Ctrl+Shift+Delete)
- Clear WordPress cache (if using cache plugin)
- Refresh checkout page

---

### Issue 2: Error on Place Order

**Check debug logs:**

1. **WooCommerce Logs:**
   - Go to: WP Admin → WooCommerce → Status → Logs
   - Find file: `ayolinx-*.log` (e.g., `ayolinx-2026-02-25-abc123.log`)
   - Look for error messages

2. **WordPress Debug Log:**
   - File: `wp-content/debug.log`
   - Open in text editor
   - Search for "ayolinx" or "error"

**Common errors:**

| Error Message | Cause | Solution |
|---------------|-------|----------|
| `401 Unauthorized` | Wrong Client Key/Secret | Verify credentials in verify-config.php |
| `Signature mismatch` | Wrong private key | Check private key path exists |
| `IP not whitelisted` | IP not approved yet | Wait for Ayolinx approval |
| `Network error` | Cannot connect to API | Check internet connection |
| `Invalid API response` | API endpoint wrong | Environment should be "sandbox" |

---

### Issue 3: Order Created But No Payment Page

**Possible causes:**
1. API call failed (check logs)
2. JavaScript error (open browser console: F12)
3. Theme compatibility issue

**Check:**
- Browser Console (F12 → Console tab)
- Look for JavaScript errors (red text)
- Check network tab for failed API calls

---

### Issue 4: Payment Status Not Updating

**This means webhook is not working.**

**Check:**
1. Webhook URL registered in Ayolinx dashboard?
   ```
   http://103.130.16.23/notif/wp/?wc-api=ayolinx_callback
   ```

2. Server accessible from internet?
   - Public IP: 103.130.16.23
   - If local dev, use ngrok/localtunnel

3. Webhook logs:
   - WooCommerce → Status → Logs → `ayolinx-*.log`
   - Look for "Received webhook" or "Signature verification"

---

## 🎯 Testing Checklist

### Basic Flow Test
- [ ] Ayolinx appears in payment methods
- [ ] Can select payment type (QRIS/VA/E-Wallet)
- [ ] Order creates successfully
- [ ] Payment page displays QR/VA number
- [ ] Order status is "Pending payment"

### Payment Success Test (Sandbox)
- [ ] Simulate payment in Ayolinx dashboard
- [ ] Order status changes to "Processing"
- [ ] Customer receives email notification
- [ ] Webhook log shows successful callback

### Error Handling Test
- [ ] Test with invalid amount
- [ ] Test with expired payment
- [ ] Check error messages display correctly

---

## 📊 What to Check After Testing

### 1. Order Details (WP Admin)
- WooCommerce → Orders → [Your Test Order]
- Check order notes for API responses
- Check payment status
- Check transaction ID saved

### 2. Logs
- WooCommerce → Status → Logs
- Check `ayolinx-*.log` for API calls
- Look for:
  - `[INFO] Creating payment for order #123`
  - `[SUCCESS] Payment created: payment_id_xxx`
  - `[INFO] Received webhook from Ayolinx`
  - `[SUCCESS] Order #123 status updated`

### 3. Database
- Check: `wp_options` → `woocommerce_ayolinx_settings`
- Check: `wp_postmeta` → Order meta data
  - `_ayolinx_payment_id`
  - `_ayolinx_transaction_id`

---

## 🎓 Tips for Sandbox Testing

1. **No real money needed** - Sandbox is 100% free testing
2. **Use test credentials** - All payments are simulated
3. **Unlimited testing** - Test as many times as you want
4. **Same API as production** - Code works exactly the same
5. **Debug freely** - Enable debug mode without worry

---

## 🚀 After Successful Test

1. ✅ Ayolinx payment works in sandbox
2. ✅ Orders created correctly
3. ✅ QR/VA displayed properly
4. ✅ Webhook updates order status

**Next steps:**
- Test all payment types (QRIS, VA, E-Wallet)
- Test edge cases (expired payment, cancelled order)
- Prepare for production:
  - Get production credentials
  - Change environment to "Production"
  - Test with small real amount first

---

## 📞 Need Help?

**Ayolinx Support:**
- Email: support@ayolinx.id
- Customer No: 646

**Plugin Documentation:**
- `SETUP-GUIDE.md` - Complete setup
- `TROUBLESHOOTING.md` - Error solutions
- `QUICK-REFERENCE.md` - Config reference
- `readme.md` - Plugin overview

**Debug Logs:**
- WooCommerce → Status → Logs → `ayolinx-*.log`
- `wp-content/debug.log`

---

**Good luck with testing! 🎉**
