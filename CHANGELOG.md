# Changelog

All notable changes to Ayolinx Payment Gateway for WooCommerce will be documented in this file.

## [1.0.0] - 2026-02-24

### Added
- Initial release of Ayolinx Payment Gateway plugin
- Integration with Ayolinx API (https://openapi.ayolinx.id)
- Support for multiple payment methods:
  - QRIS (Quick Response Code Indonesian Standard)
  - Virtual Account (BNI, BRI, Mandiri, BCA, etc)
  - E-Wallet (GoPay, OVO, DANA, ShopeePay, LinkAja)
  - Convenience Store (Indomaret, Alfamart)
  - Payment Link
- RSA signature generation and verification (2048-bit)
- Secure API authentication with access token (B2B)
- Webhook callback handler with signature verification
- Admin settings page with comprehensive configuration
- System status check and validation
- Debug logging functionality for troubleshooting
- Sandbox and Production environment support
- WooCommerce HPOS (High-Performance Order Storage) compatibility
- Responsive checkout page design
- Payment status auto-checking via JavaScript
- Copy-to-clipboard functionality for VA numbers and webhook URL
- Complete documentation in readme.md

### Security
- Private key encryption for API signature
- Webhook signature verification
- IP whitelist requirement
- Secure credential storage

### Developer
- Clean code structure following WordPress coding standards
- Modular architecture with separate classes:
  - `Ayolinx_WooCommerce_Gateway` - Main gateway class
  - `Ayolinx_API` - API handler and signature generation
  - `Ayolinx_WooCommerce_Admin_Settings` - Admin interface
- WordPress hooks and filters support
- Comprehensive inline documentation
- Error handling and logging

---

## Future Enhancements (Planned)

### [1.1.0] - Planned
- [ ] Support for refund via Ayolinx API
- [ ] Installment payment options
- [ ] Recurring payments for subscriptions
- [ ] Payment reminder notifications
- [ ] Enhanced payment method selection UI
- [ ] Multi-language support (ID, EN)

### [1.2.0] - Planned
- [ ] Payment analytics dashboard
- [ ] Export transaction reports
- [ ] Bulk payment status update
- [ ] Custom payment expiry time
- [ ] Email customization for payment instructions

### [2.0.0] - Planned
- [ ] Multi-currency support
- [ ] Advanced fraud detection
- [ ] Custom payment channels configuration
- [ ] GraphQL API support
- [ ] REST API endpoints for external integrations

---

## Version History

- **1.0.0** (2026-02-24) - Initial Release
