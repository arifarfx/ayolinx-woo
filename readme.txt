=== Ayolinx Payment Gateway ===
Contributors: ayolinx
Tags: woocommerce, payment gateway, ayolinx, qris, virtual account, e-wallet
Requires at least: 5.8
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv3
License URI: http://www.gnu.org/licenses/gpl-3.0.html

Payment Gateway untuk WooCommerce yang terintegrasi dengan Ayolinx untuk QRIS, Virtual Account, E-Wallet, dan metode pembayaran lainnya.

== Description ==

Ayolinx Payment Gateway adalah plugin WooCommerce yang memungkinkan Anda menerima pembayaran melalui berbagai metode pembayaran populer di Indonesia:

* **QRIS** - Quick Response Code Indonesian Standard
* **Virtual Account** - BNI, BRI, Mandiri, BCA, dan bank lainnya
* **E-Wallet** - GoPay, OVO, DANA, ShopeePay, LinkAja
* **Convenience Store** - Indomaret, Alfamart
* **Payment Link** - Link pembayaran custom

= Fitur Utama =

* ✅ Integrasi penuh dengan Ayolinx API
* ✅ Support multiple payment methods
* ✅ RSA signature generation & verification untuk keamanan
* ✅ Webhook callback handler otomatis
* ✅ Sandbox & Production environment
* ✅ Debug logging untuk troubleshooting
* ✅ Admin interface yang user-friendly
* ✅ Responsive checkout page

= Kredensial yang Dibutuhkan =

Untuk menggunakan plugin ini, Anda memerlukan:
1. X-CLIENT-KEY / X-PARTNER-ID
2. Client Secret
3. RSA Private Key (2048-bit)
4. RSA Public Key (upload ke Ayolinx)
5. Partner Service ID
6. Server IP (untuk whitelist)

Detail lengkap cara mendapatkan kredensial ada di [Documentation](https://doc.ayolinx.id).

= Requirements =

* WordPress 5.8+
* WooCommerce 3.1.0+
* PHP 7.4+
* PHP OpenSSL extension
* cURL extension

== Installation ==

1. Upload folder plugin ke `/wp-content/plugins/` atau install via WordPress Plugin Manager
2. Aktifkan plugin melalui menu 'Plugins' di WordPress
3. Register merchant account di [Ayolinx Merchant Dashboard](https://merchant.ayolinx.id)
4. Generate RSA key pair menggunakan OpenSSL
5. Upload public key ke Ayolinx dashboard
6. Konfigurasi plugin di WooCommerce > Settings > Payments > Ayolinx
7. Setup webhook URL di Ayolinx dashboard
8. Whitelist server IP Anda ke Ayolinx

== Frequently Asked Questions ==

= Bagaimana cara mendapatkan API credentials? =

Anda perlu register di [Ayolinx Merchant Dashboard](https://merchant.ayolinx.id), complete KYB verification, dan hubungi tim Ayolinx untuk mendapatkan credentials.

= Apakah ada biaya untuk menggunakan plugin ini? =

Plugin ini gratis, namun Anda perlu account merchant Ayolinx dan akan ada fee per transaksi sesuai dengan pricing Ayolinx.

= Bagaimana cara generate RSA key pair? =

Gunakan OpenSSL:
```
openssl genpkey -algorithm RSA -out private_key.pem -pkeyopt rsa_keygen_bits:2048
openssl rsa -pubout -in private_key.pem -out public_key.pem
```

= Apakah support multi-currency? =

Saat ini hanya support IDR (Indonesian Rupiah).

= Bagaimana cara testing sebelum go live? =

Set environment ke "Sandbox" di plugin settings dan gunakan test credentials dari Ayolinx.

= Webhook tidak berfungsi, apa yang harus dilakukan? =

1. Cek webhook URL sudah benar di Ayolinx dashboard
2. Cek verify callback enabled di plugin settings
3. Enable Debug Mode untuk melihat log
4. Pastikan WordPress tidak block incoming requests

== Screenshots ==

1. Plugin settings page
2. Payment gateway configuration
3. Checkout page with Ayolinx
4. Payment instruction page
5. Admin panel with system status

== Changelog ==

= 1.0.0 =
* Initial release
* Support QRIS, Virtual Account, E-Wallet
* RSA signature generation & verification
* Webhook callback handler
* Admin settings & system status page
* Debug logging functionality
* Sandbox & Production environment support

== Upgrade Notice ==

= 1.0.0 =
Initial release of Ayolinx Payment Gateway for WooCommerce.

== Support ==

For support, please contact:
* Email: support@ayolinx.id
* Documentation: https://doc.ayolinx.id
* Merchant Dashboard: https://merchant.ayolinx.id
