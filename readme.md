# Ayolinx Payment Gateway untuk WooCommerce

Plugin WooCommerce Payment Gateway yang terintegrasi dengan Ayolinx untuk menerima pembayaran melalui berbagai metode: QRIS, Virtual Account (VA), E-Wallet, Convenience Store, dan Payment Link.

## Dokumentasi API
- **API Documentation**: [https://doc.ayolinx.id](https://doc.ayolinx.id)
- **API Reference**: [https://doc.ayolinx.id/api-255569335](https://doc.ayolinx.id/api-255569335)
- **Merchant Dashboard**: [https://merchant.ayolinx.id](https://merchant.ayolinx.id)

---

## Kredensial yang Dibutuhkan

Untuk mengintegrasikan WooCommerce dengan Ayolinx Payment Gateway, Anda memerlukan kredensial berikut:

### 1. **X-CLIENT-KEY / X-PARTNER-ID** ⚠️ **WAJIB**
- **Deskripsi**: String unik yang dimulai dengan prefix `CK`
- **Contoh**: `CKSandbox-154dc98b-f8ea-4a68-a9f7-6f4e8963b86c` (Sandbox)
- **Contoh**: `CK-11111abc-0000-2222-bbcc-dd55555ee666` (Production)
- **Cara Mendapatkan**: 
  1. Login ke [Merchant Dashboard Ayolinx](https://merchant.ayolinx.id)
  2. Setelah registrasi dan complete KYB (Know Your Business)
  3. Lihat di bagian API Credentials atau Settings
  4. String ini sama untuk `X-CLIENT-KEY` dan `X-PARTNER-ID`

### 2. **Client Secret** ⚠️ **WAJIB**
- **Deskripsi**: Secret key untuk autentikasi dan generate access token
- **Cara Mendapatkan**: 
  - Dari Merchant Dashboard Ayolinx bersamaan dengan Client Key
  - Simpan dengan aman, jangan dibagikan ke publik

### 3. **RSA Private Key (2048-bit)** ⚠️ **WAJIB**
- **Deskripsi**: Private key untuk signature generation
- **Format**: File `.pem` (2048-bit RSA key)
- **Cara Generate**:
  ```bash
  # Generate private key
  openssl genpkey -algorithm RSA -out private_key.pem -pkeyopt rsa_keygen_bits:2048
  
  # Generate public key dari private key
  openssl rsa -pubout -in private_key.pem -out public_key.pem
  ```
- **Lokasi**: Simpan di server Anda di lokasi yang aman (di luar public folder)
  - Contoh: `/var/www/secure-keys/ayolinx-private-key.pem`
  - Windows: `C:\secure-keys\ayolinx-private-key.pem`
- **Permissions**: Set permission 600 (read/write owner only)
  ```bash
  chmod 600 /path/to/private_key.pem
  ```

### 4. **RSA Public Key (2048-bit)** ⚠️ **WAJIB UPLOAD**
- **Deskripsi**: Public key yang di-upload ke Ayolinx untuk verifikasi signature
- **Format**: File `.pem`
- **Cara Upload**:
  1. Generate dari private key (lihat command di atas)
  2. Login ke [Merchant Dashboard](https://merchant.ayolinx.id)
  3. Masuk ke menu Configuration atau Secret Key Settings
  4. Upload file `public_key.pem` Anda
  5. Klik Save

### 5. **Partner Service ID** ⚠️ **WAJIB**
- **Deskripsi**: ID unik untuk setiap payment channel (VA, QRIS, dll)
- **Contoh**: `98829172`
- **Cara Mendapatkan**:
  - Diberikan oleh tim Ayolinx setelah melakukan registrasi
  - Setiap channel payment memiliki Partner Service ID berbeda
  - Hubungi support Ayolinx untuk mendapatkan ID untuk channel yang diinginkan

### 6. **Server IP Address** ⚠️ **WAJIB WHITELIST**
- **Deskripsi**: IP address server WordPress Anda
- **Fungsi**: Ayolinx akan whitelist IP ini untuk keamanan
- **Required untuk**: **Sandbox DAN Production** (bukan hanya production!)
- **Cara Mendapatkan IP Server**:
  ```bash
  curl ifconfig.me
  # atau
  curl icanhazip.com
  ```
- **Submit ke**: Kirim IP address Anda ke tim development Ayolinx melalui:
  - Email: support@ayolinx.id
  - Include info: Merchant ID, Environment (Sandbox/Production)
  - Tunggu konfirmasi whitelist sebelum mulai development
  
> 💡 **Tips**: Jika IP development sama dengan IP production server, Anda hanya perlu submit 1 IP untuk kedua environment.

### 7. **Environment URLs**
- **Sandbox (Testing)**: `https://sandbox.ayolinx.id`
- **Production (Live)**: `https://openapi.ayolinx.id`

---

## Ringkasan Kredensial

| Kredensial | Wajib? | Cara Mendapatkan |
|------------|--------|------------------|
| X-CLIENT-KEY / X-PARTNER-ID | ✅ Ya | Merchant Dashboard |
| Client Secret | ✅ Ya | Merchant Dashboard |
| Private Key (RSA 2048-bit) | ✅ Ya | Generate dengan OpenSSL |
| Public Key (RSA 2048-bit) | ✅ Ya | Generate & Upload ke Dashboard |
| Partner Service ID | ✅ Ya | Dari tim Ayolinx |
| Server IP Address | ✅ Ya | Whitelist ke Ayolinx |

---

## Instalasi & Konfigurasi

### Langkah 1: Register & Setup Merchant Account
1. Register di [https://merchant.ayolinx.id](https://merchant.ayolinx.id)
2. Complete proses KYB (Know Your Business)
3. Dapatkan IP address server Anda:
   ```bash
   curl ifconfig.me
   # atau
   curl icanhazip.com
   ```
4. **PENTING**: Hubungi tim development Ayolinx untuk:
   - Aktivasi akun merchant
   - **Submit IP address untuk whitelist** (required untuk sandbox & production)
   - Request API credentials
5. Tunggu konfirmasi IP sudah di-whitelist sebelum mulai development

> 💡 **Catatan**: Jika IP development sama dengan IP server production, Anda hanya perlu submit 1 IP untuk kedua environment.

### Langkah 2: Generate RSA Key Pair
```bash
# Generate private key
openssl genpkey -algorithm RSA -out private_key.pem -pkeyopt rsa_keygen_bits:2048

# Generate public key
openssl rsa -pubout -in private_key.pem -out public_key.pem

# Set permission (Linux/Mac)
chmod 600 private_key.pem
chmod 644 public_key.pem
```

### Langkah 3: Upload Public Key ke Ayolinx
1. Login ke Merchant Dashboard
2. Masuk ke menu **Configuration** → **Secret Key**
3. Upload file `public_key.pem`
4. Klik **Save**

### Langkah 4: Install Plugin WordPress
1. Upload folder plugin ke `wp-content/plugins/`
2. Aktifkan plugin melalui WordPress Admin → Plugins
3. Atau upload file ZIP melalui WordPress Admin → Plugins → Add New → Upload

### Langkah 5: Konfigurasi Plugin
1. Masuk ke **WooCommerce** → **Settings** → **Payments**
2. Klik **Ayolinx Payment Gateway**
3. Enable plugin
4. Isi form konfigurasi:

#### Environment Settings
- **Environment**: Pilih `Sandbox` untuk testing atau `Production` untuk live

#### API Credentials
- **X-CLIENT-KEY / X-PARTNER-ID**: Paste dari Merchant Dashboard
- **Client Secret**: Paste dari Merchant Dashboard

#### RSA Key Configuration
- **Private Key Path**: Path absolut ke file private key Anda
  - Linux/Mac: `/var/www/secure-keys/private_key.pem`
  - Windows: `C:\secure-keys\private_key.pem`
- **Public Key Path** (Optional): Path ke public key untuk verifikasi lokal

#### Partner Service Configuration
- **Partner Service ID**: ID dari Ayolinx (contoh: `98829172`)

#### Security & Advanced
- **Verify Webhook Callback**: ✅ Enabled (Recommended)
- **Debug Mode**: ☐ Disabled (Enable hanya untuk debugging)

### Langkah 6: Setup Webhook
1. Copy Webhook URL dari settings page:
   ```
   https://yourdomain.com/?wc-api=ayolinx
   ```
2. Login ke Ayolinx Merchant Dashboard
3. Masuk ke menu **Webhook Settings**
4. Paste Webhook URL
5. Save configuration

### Langkah 7: Testing di Sandbox
> ⚠️ **PENTING**: Pastikan IP address Anda sudah di-whitelist oleh Ayolinx sebelum testing. Tanpa IP whitelist, request akan gagal dengan error 403 atau "IP not whitelisted".

1. Pastikan environment setting = **Sandbox**
2. Pastikan IP sudah di-whitelist (lihat Langkah 1)
3. Enable **Debug Mode** untuk melihat detail error
4. Test access token generation dulu
5. Jika ada error "IP not whitelisted":
   - Contact support@ayolinx.id
   - Confirm IP Anda sudah di-whitelist di sandbox environment

### Langkah 8: Testing Order
1. Set environment ke **Sandbox**
2. Buat test order di WooCommerce
3. Pilih Ayolinx sebagai payment method
4. Complete pembayaran test
5. Verifikasi webhook callback berfungsi
6. Cek order status di WooCommerce admin

---

## Header Parameters yang Digunakan

Plugin ini secara otomatis mengirim header berikut ke Ayolinx API:

### Untuk Access Token (B2B):
```
Content-Type: application/json
X-CLIENT-KEY: CKSandbox-xxxx-xxxx-xxxx
X-TIMESTAMP: 2024-09-18T06:36:36+07:00
X-SIGNATURE: <generated_signature>
```

### Untuk API Calls (B2B2C):
```
Content-Type: application/json
Authorization: Bearer <access_token>
X-PARTNER-ID: CKSandbox-xxxx-xxxx-xxxx
X-EXTERNAL-ID: <unique_request_id>
X-TIMESTAMP: 2024-09-18T06:36:36+07:00
X-SIGNATURE: <generated_signature>
```

---

## Signature Generation

### B2B Signature (Access Token):
```
String to Sign: {X-CLIENT-KEY}|{X-TIMESTAMP}
Algorithm: RSA SHA-256
Encoding: Base64
```

### B2B2C Signature (API Calls):
```
String to Sign: {HTTP_METHOD}:{ENDPOINT}:{ACCESS_TOKEN}:{LOWERCASE_HEX_OF_SHA256_BODY}:{X-TIMESTAMP}
Algorithm: RSA SHA-256
Encoding: Base64
```

---

## Payment Flow

1. **Customer Checkout** → Pilih Ayolinx Payment
2. **Create Payment Request** → Plugin request ke Ayolinx API
3. **Get Payment Details** → Terima VA number / QR Code / Payment URL
4. **Display Payment Info** → Tampilkan ke customer
5. **Customer Pay** → Customer bayar via channel yang dipilih
6. **Webhook Callback** → Ayolinx kirim notifikasi ke webhook URL
7. **Verify & Update** → Plugin verifikasi signature & update order status
8. **Order Complete** → Status order berubah menjadi completed

---

## Metode Pembayaran yang Didukung

- ✅ **QRIS** - Quick Response Code Indonesian Standard
- ✅ **Virtual Account** - BNI, BRI, Mandiri, BCA, dll
- ✅ **E-Wallet** - GoPay, OVO, DANA, ShopeePay, LinkAja
- ✅ **Convenience Store** - Indomaret, Alfamart
- ✅ **Payment Link** - Link pembayaran custom

---

## Troubleshooting

### Error: "IP not whitelisted" atau 403 Forbidden
> ⚠️ **Paling sering terjadi saat pertama kali setup!**

**Penyebab**: IP address server Anda belum di-whitelist oleh Ayolinx

**Solusi**:
1. Confirm IP server Anda:
   ```bash
   curl ifconfig.me
   ```
2. Contact support Ayolinx (support@ayolinx.id) dengan info:
   - IP address yang perlu di-whitelist
   - Environment: Sandbox atau Production (atau keduanya)
   - Merchant ID / Client Key Anda
3. Tunggu konfirmasi dari Ayolinx (biasanya 1-2 hari kerja)
4. Setelah di-whitelist, test kembali

**Catatan**:
- Whitelist IP diperlukan untuk **sandbox DAN production**
- Jika IP development = IP production, submit 1 IP untuk keduanya
- Jika IP berbeda, submit IP development dulu untuk testing sandbox

### Error: "Failed to get access token"
- ✅ Cek X-CLIENT-KEY dan Client Secret sudah benar
- ✅ Cek private key path sudah benar dan file exists
- ✅ Cek signature generation berfungsi
- ✅ **Cek server IP sudah di-whitelist** (lihat error di atas)

### Error: "Invalid signature"
- ✅ Cek private key dan public key adalah pasangan yang benar
- ✅ Cek public key sudah di-upload ke Ayolinx dashboard
- ✅ Re-generate key pair jika perlu

### Webhook tidak berfungsi
- ✅ Cek webhook URL sudah di-set di Ayolinx dashboard
- ✅ Cek verify callback signature di-enable
- ✅ Enable Debug Mode untuk melihat log
- ✅ Cek WordPress tidak block incoming requests

### Debug Mode
Enable Debug Mode di plugin settings untuk melihat log:
- Log location: **WooCommerce** → **Status** → **Logs**
- Log source: `ayolinx`

---

## Security Best Practices

1. **Private Key**:
   - Jangan commit ke Git repository
   - Simpan di luar web root folder
   - Set permission 600 (owner read/write only)
   - Backup secara teratur

2. **Credentials**:
   - Jangan hardcode di code
   - Gunakan environment variables jika memungkinkan
   - Jangan share client secret ke publik

3. **Webhook**:
   - Selalu enable signature verification
   - Monitor webhook logs secara regular

4. **Environment**:
   - Gunakan Sandbox untuk testing
   - Pastikan semua test passed sebelum switch ke Production
   - Never use production credentials di Sandbox environment

---

## FAQ (Frequently Asked Questions)

### 1. Apakah bisa test di Sandbox tanpa whitelist IP terlebih dahulu?
**Jawaban**: **TIDAK**. Berdasarkan dokumentasi Ayolinx, IP whitelist diperlukan untuk **sandbox DAN production**. Tanpa IP whitelist, request Anda akan gagal dengan error `403 Forbidden` atau `IP not whitelisted`.

**Workflow yang benar**:
1. Register merchant account
2. **Submit IP untuk whitelist** (contact support@ayolinx.id)
3. **Tunggu konfirmasi whitelist**
4. Baru mulai development & testing

### 2. IP development saya sama dengan IP server, apakah harus submit 2 kali?
**Jawaban**: **TIDAK**. Jika IP development sama dengan IP production server, Anda hanya perlu submit **1 IP** ke Ayolinx. IP tersebut akan di-whitelist untuk sandbox dan production sekaligus.

### 3. Berapa lama proses whitelist IP?
**Jawaban**: Biasanya **1-2 hari kerja**. Contact tim Ayolinx via email support@ayolinx.id dengan info:
- IP address yang perlu di-whitelist
- Merchant ID / Client Key
- Environment yang dibutuhkan (Sandbox, Production, atau keduanya)

### 4. Apakah bisa menggunakan localhost untuk testing?
**Jawaban**: **TIDAK**. Ayolinx API ada di internet, jadi server Anda harus punya public IP address yang bisa diakses dari internet. Anda tidak bisa test dari `localhost` atau `127.0.0.1`.

**Alternatif untuk local development**:
- Deploy ke server staging dengan public IP
- Gunakan tunneling service (ngrok, localtunnel) - tapi IP akan berubah
- Gunakan VPS dengan static IP untuk development

### 5. Apakah IP saya berubah-ubah (dynamic IP)?
**Jawaban**: Jika Anda menggunakan dynamic IP, Anda perlu:
- Upgrade ke static IP dari provider hosting Anda, atau
- Update whitelist setiap kali IP berubah (tidak disarankan)

**Rekomendasi**: Gunakan VPS atau hosting dengan **static IP address** untuk integrasi payment gateway.

### 6. Bagaimana cara test tanpa submit IP ke production?
**Jawaban**: 
1. Submit IP untuk **sandbox only** terlebih dahulu
2. Complete testing di sandbox environment
3. Setelah semua OK, baru submit IP untuk **production** environment
4. Jika IP sama, cukup inform Ayolinx untuk enable production access

### 7. Webhook callback juga perlu IP whitelist?
**Jawaban**: **TIDAK**. Webhook adalah request **dari Ayolinx ke server Anda**, jadi tidak terhalang IP whitelist. Yang perlu whitelist adalah request **dari server Anda ke Ayolinx**.

---

## Support & Documentation

- **Email Support**: support@ayolinx.id
- **API Documentation**: [https://doc.ayolinx.id](https://doc.ayolinx.id)
- **Merchant Dashboard**: [https://merchant.ayolinx.id](https://merchant.ayolinx.id)

---

## Requirements

- WordPress 5.8 atau lebih tinggi
- WooCommerce 3.1.0 atau lebih tinggi
- PHP 7.4 atau lebih tinggi
- PHP OpenSSL extension
- cURL extension

---

## Changelog

### Version 1.0.0
- Initial release
- Support untuk QRIS, Virtual Account, E-Wallet
- RSA signature generation & verification
- Webhook callback handler
- Admin settings page
- Debug logging

---

## License

GNU General Public License v3.0

---

## Credits

Developed for Ayolinx Payment Gateway integration.
