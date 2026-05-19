# Ayolinx Payment Gateway - Environment Configuration

## Example Environment Variables

Jika Anda ingin menggunakan environment variables untuk menyimpan credentials (lebih aman), tambahkan ke `wp-config.php`:

```php
/**
 * Ayolinx Payment Gateway Configuration
 */

// Environment
define('AYOLINX_ENVIRONMENT', 'sandbox'); // 'sandbox' or 'production'

// API Credentials
define('AYOLINX_CLIENT_KEY', 'CKSandbox-xxxx-xxxx-xxxx-xxxx');
define('AYOLINX_CLIENT_SECRET', 'your-client-secret-here');

// RSA Keys
define('AYOLINX_PRIVATE_KEY_PATH', '/var/www/secure-keys/ayolinx-private-key.pem');
define('AYOLINX_PUBLIC_KEY_PATH', '/var/www/secure-keys/ayolinx-public-key.pem');

// Partner Service
define('AYOLINX_PARTNER_SERVICE_ID', '98829172');

// Security
define('AYOLINX_VERIFY_CALLBACK', true);
define('AYOLINX_DEBUG_MODE', false);
```

## Menggunakan Environment Variables di Plugin

Jika Anda ingin memodifikasi plugin untuk menggunakan environment variables, edit file `includes/class-ayolinx-gateway.php`:

```php
// Dalam __construct(), ganti:
$this->client_key = $this->get_option('client_key');

// Menjadi:
$this->client_key = defined('AYOLINX_CLIENT_KEY') 
    ? AYOLINX_CLIENT_KEY 
    : $this->get_option('client_key');
```

## Security Best Practices

### 1. File Permissions
```bash
# Set permission untuk private key (Linux/Mac)
chmod 600 /path/to/private_key.pem
chown www-data:www-data /path/to/private_key.pem

# Jangan simpan key di web root
# Baik: /var/www/secure-keys/private_key.pem
# Buruk: /var/www/html/wp-content/private_key.pem
```

### 2. Exclude Keys from Git
Pastikan file `.gitignore` sudah include:
```
*.pem
*.key
keys/
```

### 3. Environment-Specific Configs
```
Development: Use sandbox credentials
Staging: Use sandbox credentials
Production: Use production credentials
```

## Example Directory Structure for Keys

```
/var/www/
├── html/
│   └── wp-content/
│       └── plugins/
│           └── pg-ayolinx/
└── secure-keys/
    ├── ayolinx-private-key.pem (chmod 600)
    ├── ayolinx-public-key.pem (chmod 644)
    └── backup/
        ├── ayolinx-private-key-backup.pem
        └── ayolinx-public-key-backup.pem
```

## Backup Credentials

Selalu backup credentials Anda:
1. Private key - simpan di secure location
2. Public key - backup bersama dengan private key
3. Client credentials - simpan di password manager

## Rotating Keys

Jika perlu rotate keys:
1. Generate new key pair
2. Upload new public key ke Ayolinx dashboard
3. Update private key path di plugin
4. Test di sandbox dulu
5. Deploy ke production
6. Simpan old keys sebagai backup

## Testing Credentials

```bash
# Test apakah private key valid
openssl rsa -in private_key.pem -check

# Test apakah public key match dengan private key
openssl rsa -in private_key.pem -pubout -outform PEM | sha256sum
openssl rsa -pubin -in public_key.pem -pubout -outform PEM | sha256sum
# Output harus sama
```
