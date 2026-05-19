<?php
defined('ABSPATH') || exit;

class Ayolinx_WooCommerce_Gateway extends WC_Payment_Gateway
{
    public static $log_enabled = false;
    public static $log = false;

    public $environment;
    public $client_key;
    public $client_secret;
    public $private_key_path;
    public $public_key_path;
    public $ayolinx_public_key_path;
    public $partner_service_id;
    public $va_type;
    public $va_expired_days;
    public $static_va_number;
    public $verify_callback;
    public $debug;
    public $api_handler;

    public function __construct()
    {
        $this->id = 'ayolinx';
        $this->icon = apply_filters('ayolinx_woocommerce_gateway_icon', '');
        $this->has_fields = true;
        $this->method_title = __('Ayolinx Payment Gateway', 'ayolinx-for-woocommerce');
        $this->method_description = __('Payment gateway yang terintegrasi dengan Ayolinx untuk QRIS, Virtual Account, E-Wallet, dan metode pembayaran lainnya.', 'ayolinx-for-woocommerce');
        $this->supports = array('products', 'refunds');

        $this->init_form_fields();
        $this->init_settings();

        // Gateway settings
        $this->title = $this->get_option('title', __('Ayolinx - Multi Payment', 'ayolinx-for-woocommerce'));
        $this->description = $this->get_option('description', __('Bayar dengan QRIS, Virtual Account, E-Wallet, dan metode lainnya', 'ayolinx-for-woocommerce'));
        $this->enabled = $this->get_option('enabled', 'yes');
        
        // API credentials
        $this->environment = $this->get_option('environment', 'sandbox');
        $this->client_key = $this->get_option('client_key');
        $this->client_secret = $this->get_option('client_secret');
        $this->customer_no = $this->get_option('customer_no');
        
        // RSA Keys - support both direct content and file path (backward compatibility)
        $this->private_key = $this->get_option('private_key');
        $this->public_key = $this->get_option('public_key');
        $this->ayolinx_public_key = $this->get_option('ayolinx_public_key');
        
        // Fallback to path-based if content is empty (backward compatibility)
        if (empty($this->private_key)) {
            $this->private_key_path = $this->get_option('private_key_path');
        }
        if (empty($this->public_key)) {
            $this->public_key_path = $this->get_option('public_key_path');
        }
        if (empty($this->ayolinx_public_key)) {
            $this->ayolinx_public_key_path = $this->get_option('ayolinx_public_key_path');
        }
        
        $this->partner_service_id = $this->get_option('partner_service_id');
        
        // VA Settings
        $this->va_type = $this->get_option('va_type', 'dynamic');
        $this->va_expired_days = (int) $this->get_option('va_expired_days', 30);
        $this->static_va_number = $this->get_option('static_va_number', '');
        
        // Security & Debug
        $this->verify_callback = 'yes' === $this->get_option('verify_callback', 'yes');
        $this->debug = 'yes' === $this->get_option('debug', 'no');

        self::$log_enabled = $this->debug;

        // Initialize API handler
        $this->api_handler = new Ayolinx_API($this);

        // Hooks
        add_action('woocommerce_update_options_payment_gateways_' . $this->id, [$this, 'process_admin_options']);
        add_action('woocommerce_api_' . $this->id, [$this, 'webhook_handler']);
        add_action('woocommerce_receipt_' . $this->id, [$this, 'receipt_page']);
        add_action('woocommerce_email_before_order_table', [$this, 'email_instructions'], 10, 3);
        
        // Scripts
        add_action('wp_enqueue_scripts', [$this, 'frontend_scripts']);
        add_action('admin_enqueue_scripts', [$this, 'admin_scripts']);
    }

    /**
     * Display bank selection at checkout
     */
    public function payment_fields()
    {
        // Show description
        if ($this->description) {
            echo wpautop(wp_kses_post($this->description));
        }
        
        // Bank selection form
        echo '<fieldset id="ayolinx-payment-form" style="background: transparent; padding: 0; margin: 20px 0; border: 0;">';
        
        echo '<div class="ayolinx-bank-selection" style="margin: 10px 0;">';
        echo '<label style="display: block; margin-bottom: 10px; font-weight: 600; color: #333;">' . __('Pilih Bank Virtual Account:', 'ayolinx-for-woocommerce') . ' <span class="required" style="color: #d63638;">*</span></label>';
        
        $banks = [
            'VIRTUAL_ACCOUNT_BNI' => [
                'name' => 'Bank BNI',
                'logo' => 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 40"%3E%3Crect fill="%23ED7D31" width="100" height="40"/%3E%3Ctext x="50" y="25" font-family="Arial" font-size="16" font-weight="bold" fill="white" text-anchor="middle"%3EBNI%3C/text%3E%3C/svg%3E'
            ],
            'VIRTUAL_ACCOUNT_BRI' => [
                'name' => 'Bank BRI',
                'logo' => 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 40"%3E%3Crect fill="%230066AE" width="100" height="40"/%3E%3Ctext x="50" y="25" font-family="Arial" font-size="16" font-weight="bold" fill="white" text-anchor="middle"%3EBRI%3C/text%3E%3C/svg%3E'
            ],
            'VIRTUAL_ACCOUNT_MANDIRI' => [
                'name' => 'Bank Mandiri',
                'logo' => 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 40"%3E%3Crect fill="%23003D79" width="100" height="40"/%3E%3Ctext x="50" y="25" font-family="Arial" font-size="14" font-weight="bold" fill="white" text-anchor="middle"%3EMANDIRI%3C/text%3E%3C/svg%3E'
            ],
            'VIRTUAL_ACCOUNT_BSS' => [
                'name' => 'Bank BSS',
                'logo' => 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 40"%3E%3Crect fill="%2300A651" width="100" height="40"/%3E%3Ctext x="50" y="25" font-family="Arial" font-size="16" font-weight="bold" fill="white" text-anchor="middle"%3EBSS%3C/text%3E%3C/svg%3E'
            ],
            'VIRTUAL_ACCOUNT_CIMB' => [
                'name' => 'Bank CIMB Niaga',
                'logo' => 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 40"%3E%3Crect fill="%23B71C1C" width="100" height="40"/%3E%3Ctext x="50" y="25" font-family="Arial" font-size="16" font-weight="bold" fill="white" text-anchor="middle"%3ECIMB%3C/text%3E%3C/svg%3E'
            ],
        ];
        
        echo '<div class="ayolinx-bank-options" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 12px; margin-top: 12px;">';
        
        $is_first = true;
        foreach ($banks as $channel => $bank) {
            echo '<label class="ayolinx-bank-option" style="display: flex; align-items: center; padding: 12px 15px; border: 2px solid #ddd; border-radius: 8px; cursor: pointer; transition: all 0.2s; background: white;">';
            echo '<input type="radio" name="ayolinx_bank_channel" value="' . esc_attr($channel) . '" ' . ($is_first ? 'checked' : '') . ' style="margin-right: 12px;" />';
            echo '<img src="' . esc_attr($bank['logo']) . '" alt="' . esc_attr($bank['name']) . '" style="width: 60px; height: 24px; margin-right: 10px; object-fit: contain;" />';
            echo '<span style="font-size: 14px; font-weight: 500; color: #333;">' . esc_html($bank['name']) . '</span>';
            echo '</label>';
            $is_first = false;
        }
        
        echo '</div>';
        echo '</div>';
        
        echo '</fieldset>';
        
        // Add CSS for hover effects
        echo '<style>
            .ayolinx-bank-option:hover {
                border-color: #0073aa !important;
                box-shadow: 0 2px 8px rgba(0, 115, 170, 0.15);
                transform: translateY(-1px);
            }
            .ayolinx-bank-option input[type="radio"]:checked + img {
                opacity: 1;
            }
            .ayolinx-bank-option input[type="radio"]:checked ~ span {
                color: #0073aa;
                font-weight: 600;
            }
            .ayolinx-bank-option:has(input[type="radio"]:checked) {
                border-color: #0073aa !important;
                background: #f0f8ff !important;
            }
        </style>';
    }

    public function init_form_fields()
    {
        $this->form_fields = [
            'enabled' => [
                'title' => __('Enable/Disable', 'ayolinx-for-woocommerce'),
                'type' => 'checkbox',
                'label' => __('Enable Ayolinx Payment Gateway', 'ayolinx-for-woocommerce'),
                'default' => 'yes',
            ],
            'title' => [
                'title' => __('Title', 'ayolinx-for-woocommerce'),
                'type' => 'text',
                'description' => __('This controls the title which the user sees during checkout.', 'ayolinx-for-woocommerce'),
                'default' => __('Ayolinx - Multi Payment', 'ayolinx-for-woocommerce'),
                'desc_tip' => true,
            ],
            'description' => [
                'title' => __('Description', 'ayolinx-for-woocommerce'),
                'type' => 'textarea',
                'description' => __('Payment method description that the customer will see on your checkout.', 'ayolinx-for-woocommerce'),
                'default' => __('Bayar dengan QRIS, Virtual Account, E-Wallet, dan metode lainnya', 'ayolinx-for-woocommerce'),
                'desc_tip' => true,
            ],
            
            // Environment Settings
            'environment_settings' => [
                'title' => __('Environment Settings', 'ayolinx-for-woocommerce'),
                'type' => 'title',
                'description' => __('Configure your Ayolinx environment.', 'ayolinx-for-woocommerce'),
            ],
            'environment' => [
                'title' => __('Environment', 'ayolinx-for-woocommerce'),
                'type' => 'select',
                'description' => __('Select Sandbox for testing or Production for live transactions.', 'ayolinx-for-woocommerce'),
                'default' => 'sandbox',
                'desc_tip' => true,
                'options' => [
                    'sandbox' => __('Sandbox (Testing)', 'ayolinx-for-woocommerce'),
                    'production' => __('Production (Live)', 'ayolinx-for-woocommerce'),
                ],
            ],
            
            // API Credentials
            'api_credentials' => [
                'title' => __('API Credentials', 'ayolinx-for-woocommerce'),
                'type' => 'title',
                'description' => __('Enter your Ayolinx API credentials. You can get these from <a href="https://merchant.ayolinx.id" target="_blank">Ayolinx Merchant Dashboard</a>.', 'ayolinx-for-woocommerce'),
            ],
            'client_key' => [
                'title' => __('X-CLIENT-KEY / X-PARTNER-ID', 'ayolinx-for-woocommerce'),
                'type' => 'text',
                'description' => __('Your unique client key starting with "CK" (e.g., CKSandbox-154dc98b-f8ea-4a68-a9f7-6f4e8963b86c). Get this from Ayolinx merchant dashboard.', 'ayolinx-for-woocommerce'),
                'desc_tip' => true,
                'placeholder' => 'CKSandbox-xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx',
            ],
            'client_secret' => [
                'title' => __('Client Secret', 'ayolinx-for-woocommerce'),
                'type' => 'password',
                'description' => __('Your Ayolinx client secret for API authentication.', 'ayolinx-for-woocommerce'),
                'desc_tip' => true,
            ],
            'customer_no' => [
                'title' => __('Customer Number', 'ayolinx-for-woocommerce'),
                'type' => 'text',
                'description' => __('Your Ayolinx Customer Number (e.g., 646). Biasanya sama dengan Partner Service ID.', 'ayolinx-for-woocommerce'),
                'desc_tip' => true,
                'placeholder' => '646',
            ],
            
            // RSA Keys
            'rsa_keys' => [
                'title' => __('RSA Key Configuration', 'ayolinx-for-woocommerce'),
                'type' => 'title',
                'description' => __('Paste your RSA keys directly (including BEGIN and END lines). Generate dengan OpenSSL dan upload public key ke Ayolinx dashboard.<br><code>openssl genpkey -algorithm RSA -out private_key.pem -pkeyopt rsa_keygen_bits:2048</code><br><code>openssl rsa -pubout -in private_key.pem -out public_key.pem</code>', 'ayolinx-for-woocommerce'),
            ],
            'private_key' => [
                'title' => __('Private Key', 'ayolinx-for-woocommerce'),
                'type' => 'textarea',
                'description' => __('Paste your RSA private key content here (including -----BEGIN RSA PRIVATE KEY----- and -----END RSA PRIVATE KEY-----)', 'ayolinx-for-woocommerce'),
                'desc_tip' => true,
                'placeholder' => '-----BEGIN RSA PRIVATE KEY-----
...
-----END RSA PRIVATE KEY-----',
                'css' => 'min-height: 200px; font-family: monospace; font-size: 12px;',
            ],
            'public_key' => [
                'title' => __('Your Public Key (Optional)', 'ayolinx-for-woocommerce'),
                'type' => 'textarea',
                'description' => __('Paste YOUR RSA public key for local verification (optional).', 'ayolinx-for-woocommerce'),
                'desc_tip' => true,
                'placeholder' => '-----BEGIN PUBLIC KEY-----
...
-----END PUBLIC KEY-----',
                'css' => 'min-height: 150px; font-family: monospace; font-size: 12px;',
            ],
            'ayolinx_public_key' => [
                'title' => __('Ayolinx Public Key (For Webhook)', 'ayolinx-for-woocommerce'),
                'type' => 'textarea',
                'description' => __('Paste AYOLINX public key received from Ayolinx for webhook signature verification.', 'ayolinx-for-woocommerce'),
                'desc_tip' => true,
                'placeholder' => '-----BEGIN PUBLIC KEY-----
...
-----END PUBLIC KEY-----',
                'css' => 'min-height: 150px; font-family: monospace; font-size: 12px;',
            ],
            
            // Partner Service ID
            'partner_service_settings' => [
                'title' => __('Partner Service Configuration', 'ayolinx-for-woocommerce'),
                'type' => 'title',
                'description' => __('Configure partner service ID for payment channels.', 'ayolinx-for-woocommerce'),
            ],
            'partner_service_id' => [
                'title' => __('Partner Service ID', 'ayolinx-for-woocommerce'),
                'type' => 'text',
                'description' => __('Partner Service ID untuk Virtual Account atau channel lainnya (e.g., 98829172). Get this from Ayolinx.', 'ayolinx-for-woocommerce'),
                'desc_tip' => true,
                'placeholder' => '98829172',
            ],
            
            // VA Type Settings
            'va_settings' => [
                'title' => __('Virtual Account Configuration', 'ayolinx-for-woocommerce'),
                'type' => 'title',
                'description' => __('Configure Virtual Account type and behavior.', 'ayolinx-for-woocommerce'),
            ],
            'va_type' => [
                'title' => __('VA Type', 'ayolinx-for-woocommerce'),
                'type' => 'select',
                'description' => __('<strong>Dynamic VA (Recommended):</strong> Auto-generated unique VA per order, fixed amount (virtualAccountTrxType=C).<br><strong>Static VA Open:</strong> Auto-generated unique VA per order, customer manually inputs amount (virtualAccountTrxType=O, value=0). Suitable for top-up/donation scenarios.', 'ayolinx-for-woocommerce'),
                'default' => 'dynamic',
                'options' => [
                    'dynamic' => __('Dynamic VA (Auto-generated, Amount Fixed) - Recommended', 'ayolinx-for-woocommerce'),
                    'static_open' => __('Static VA Open (Auto-generated, Customer Input Amount)', 'ayolinx-for-woocommerce'),
                ],
            ],
            'static_va_number' => [
                'title' => __('Static VA Number (Legacy)', 'ayolinx-for-woocommerce'),
                'type' => 'text',
                'description' => __('Not used - Ayolinx auto-generates VA numbers. This field can be left empty. VA type only affects virtualAccountTrxType (C=Closed/Fixed vs O=Open/Flexible amount).', 'ayolinx-for-woocommerce'),
                'desc_tip' => true,
                'placeholder' => '(not required)',
                'class' => 'static-va-field',
            ],
            'va_expired_days' => [
                'title' => __('VA Expired Duration (Hari)', 'ayolinx-for-woocommerce'),
                'type' => 'number',
                'description' => __('Durasi berlaku Virtual Account dalam hari. Default: 30 hari. Kosongkan untuk menggunakan default Ayolinx (1 hari).', 'ayolinx-for-woocommerce'),
                'default' => '30',
                'desc_tip' => true,
                'placeholder' => '30',
                'custom_attributes' => [
                    'min' => '1',
                    'step' => '1',
                ],
            ],

            // Security Settings
            'security_settings' => [
                'title' => __('Security & Advanced', 'ayolinx-for-woocommerce'),
                'type' => 'title',
                'description' => __('Security and debugging options.', 'ayolinx-for-woocommerce'),
            ],
            'verify_callback' => [
                'title' => __('Verify Webhook Callback', 'ayolinx-for-woocommerce'),
                'type' => 'checkbox',
                'label' => __('Enable webhook signature verification', 'ayolinx-for-woocommerce'),
                'default' => 'yes',
                'description' => __('Verify callback signatures untuk keamanan. Recommended: enabled', 'ayolinx-for-woocommerce'),
                'desc_tip' => true,
            ],
            'debug' => [
                'title' => __('Debug Mode', 'ayolinx-for-woocommerce'),
                'type' => 'checkbox',
                'label' => __('Enable debug logging', 'ayolinx-for-woocommerce'),
                'default' => 'no',
                'description' => __('Log API requests and responses to WooCommerce logs for debugging.', 'ayolinx-for-woocommerce'),
                'desc_tip' => true,
            ],
            'webhook_info' => [
                'title' => __('Webhook URL', 'ayolinx-for-woocommerce'),
                'type' => 'title',
                'description' => sprintf(
                    __('Set this URL as your webhook in Ayolinx dashboard: <br><code>%s</code>', 'ayolinx-for-woocommerce'),
                    WC()->api_request_url('ayolinx')
                ),
            ],
        ];
    }

    /**
     * Admin options output with custom JavaScript
     */
    public function admin_options()
    {
        echo '<h2>' . esc_html($this->get_method_title());
        wc_back_link(__('Return to payments', 'woocommerce'), admin_url('admin.php?page=wc-settings&tab=checkout'));
        echo '</h2>';
        echo wp_kses_post(wpautop($this->get_method_description()));
        echo '<table class="form-table">' . $this->generate_settings_html($this->get_form_fields(), false) . '</table>';
        
        // JavaScript to toggle Static VA Number field visibility
        ?>
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            function toggleStaticVAField() {
                var vaType = $('#woocommerce_ayolinx_va_type').val();
                var staticVARow = $('#woocommerce_ayolinx_static_va_number').closest('tr');
                
                if (vaType === 'static_open') {
                    staticVARow.show();
                } else {
                    staticVARow.hide();
                }
            }
            
            // Initial toggle
            toggleStaticVAField();
            
            // On change
            $('#woocommerce_ayolinx_va_type').on('change', toggleStaticVAField);
        });
        </script>
        <?php
    }

    public function process_payment($order_id)
    {
        $order = wc_get_order($order_id);
        $customer_id = $order->get_customer_id();
        $is_guest = ($customer_id == 0);
        
        $this->log('=== PROCESS PAYMENT START ===');
        $this->log('Order ID: ' . $order_id);
        $this->log('Customer ID: ' . $customer_id . ($is_guest ? ' (GUEST)' : ' (LOGGED IN)'));
        $this->log('Customer Email: ' . $order->get_billing_email());
        
        try {
            // Validate credentials are configured
            if (empty($this->client_key) || empty($this->client_secret)) {
                $this->log('ERROR: Client credentials not configured');
                throw new Exception(__('Ayolinx payment gateway is not configured properly. Please contact store administrator.', 'ayolinx-for-woocommerce'));
            }
            
            if (empty($this->private_key) && empty($this->private_key_path)) {
                $this->log('ERROR: Private key not configured');
                throw new Exception(__('Ayolinx private key is not configured. Please contact store administrator.', 'ayolinx-for-woocommerce'));
            }
            
            if (empty($this->partner_service_id)) {
                $this->log('ERROR: Partner Service ID not configured');
                throw new Exception(__('Ayolinx partner service ID is not configured. Please contact store administrator.', 'ayolinx-for-woocommerce'));
            }
            
            // Get selected bank channel from POST
            $bank_channel = isset($_POST['ayolinx_bank_channel']) ? sanitize_text_field($_POST['ayolinx_bank_channel']) : 'VIRTUAL_ACCOUNT_BNI';
            
            // Validate channel
            $valid_channels = ['VIRTUAL_ACCOUNT_BNI', 'VIRTUAL_ACCOUNT_BRI', 'VIRTUAL_ACCOUNT_MANDIRI', 'VIRTUAL_ACCOUNT_BSS', 'VIRTUAL_ACCOUNT_CIMB'];
            if (!in_array($bank_channel, $valid_channels)) {
                throw new Exception(__('Invalid bank selection', 'ayolinx-for-woocommerce'));
            }
            
            // Save selected bank to order meta
            $order->update_meta_data('_ayolinx_bank_channel', $bank_channel);
            $order->save();
            
            // Create payment via Ayolinx API
            $this->log('Calling create_payment for bank: ' . $bank_channel);
            $payment_data = $this->api_handler->create_payment($order, $bank_channel);
            
            if (isset($payment_data['error'])) {
                $this->log('ERROR: API returned error: ' . $payment_data['message']);
                throw new Exception($payment_data['message']);
            }
            
            // Validate response has required fields
            if (empty($payment_data['virtualAccountNo'])) {
                $this->log('ERROR: No virtualAccountNo in response');
                $this->log('Response data: ' . json_encode($payment_data));
                throw new Exception('Invalid payment response: Missing virtual account number');
            }
            
            // Save payment data to order meta
            $this->log('Saving payment data to order meta');
            $order->update_meta_data('_ayolinx_transaction_id', $payment_data['trxId']);
            $order->update_meta_data('_ayolinx_virtual_account_no', $payment_data['virtualAccountNo'] ?? '');
            $order->update_meta_data('_ayolinx_expired_date', $payment_data['expiredDate'] ?? '');
            $order->update_meta_data('_ayolinx_payment_url', $payment_data['paymentUrl']);
            $order->update_meta_data('_ayolinx_qr_code', $payment_data['qrCode']);
            $order->save();
            $this->log('Payment data saved successfully');
            
            // Reduce stock levels
            $this->log('Reducing stock levels');
            wc_reduce_stock_levels($order_id);
            
            // Remove cart
            $this->log('Emptying cart');
            WC()->cart->empty_cart();
            
            // Return success and redirect to payment page
            $redirect_url = $order->get_checkout_payment_url(true);
            $this->log('=== PROCESS PAYMENT SUCCESS ===');
            $this->log('Redirect URL: ' . $redirect_url);
            
            return [
                'result' => 'success',
                'redirect' => $redirect_url,
            ];
            
        } catch (Exception $e) {
            $error_msg = $e->getMessage();
            $this->log('=== PROCESS PAYMENT FAILED ===');
            $this->log('Error: ' . $error_msg);
            $this->log('Stack trace: ' . $e->getTraceAsString());
            
            wc_add_notice(__('Payment error: ', 'ayolinx-for-woocommerce') . $error_msg, 'error');
            
            return [
                'result' => 'failure',
                'messages' => $error_msg
            ];
        }
    }

    public function receipt_page($order_id)
    {
        $order = wc_get_order($order_id);
        $va_number = $order->get_meta('_ayolinx_virtual_account_no');
        $expired_date = $order->get_meta('_ayolinx_expired_date');
        $bank_channel = $order->get_meta('_ayolinx_bank_channel');
        $payment_url = $order->get_meta('_ayolinx_payment_url');
        $qr_code = $order->get_meta('_ayolinx_qr_code');
        
        // Map channel to bank name and color
        $bank_info = [
            'VIRTUAL_ACCOUNT_BNI' => [
                'name' => 'Bank BNI',
                'color' => '#ED7D31',
                'instructions' => [
                    'Buka aplikasi BNI Mobile Banking atau kunjungi ATM BNI',
                    'Pilih menu Transfer > Virtual Account Billing',
                    'Masukkan nomor Virtual Account yang tertera di atas',
                    'Masukkan jumlah pembayaran sesuai tagihan',
                    'Periksa detail transaksi dan konfirmasi pembayaran',
                    'Simpan bukti pembayaran sebagai referensi'
                ]
            ],
            'VIRTUAL_ACCOUNT_BRI' => [
                'name' => 'Bank BRI',
                'color' => '#0066AE',
                'instructions' => [
                    'Buka aplikasi BRI Mobile atau kunjungi ATM BRI',
                    'Pilih menu Pembayaran > BRIVA',
                    'Masukkan nomor Virtual Account yang tertera di atas',
                    'Masukkan jumlah pembayaran sesuai tagihan',
                    'Periksa detail transaksi dan konfirmasi pembayaran',
                    'Simpan bukti pembayaran sebagai referensi'
                ]
            ],
            'VIRTUAL_ACCOUNT_MANDIRI' => [
                'name' => 'Bank Mandiri',
                'color' => '#003D79',
                'instructions' => [
                    'Buka aplikasi Livin by Mandiri atau kunjungi ATM Mandiri',
                    'Pilih menu Bayar > Multi Payment',
                    'Masukkan kode perusahaan: 70012',
                    'Masukkan nomor Virtual Account yang tertera di atas',
                    'Masukkan jumlah pembayaran sesuai tagihan',
                    'Periksa detail transaksi dan konfirmasi pembayaran',
                    'Simpan bukti pembayaran sebagai referensi'
                ]
            ],
            'VIRTUAL_ACCOUNT_BSS' => [
                'name' => 'Bank BSS',
                'color' => '#00A651',
                'instructions' => [
                    'Buka aplikasi BSS Mobile atau kunjungi ATM BSS',
                    'Pilih menu Transfer > Virtual Account',
                    'Masukkan nomor Virtual Account yang tertera di atas',
                    'Masukkan jumlah pembayaran sesuai tagihan',
                    'Periksa detail transaksi dan konfirmasi pembayaran',
                    'Simpan bukti pembayaran sebagai referensi'
                ]
            ],
            'VIRTUAL_ACCOUNT_CIMB' => [
                'name' => 'Bank CIMB Niaga',
                'color' => '#B71C1C',
                'instructions' => [
                    'Buka aplikasi CIMB Niaga Mobile atau kunjungi ATM CIMB',
                    'Pilih menu Transfer > Virtual Account',
                    'Masukkan nomor Virtual Account yang tertera di atas',
                    'Masukkan jumlah pembayaran sesuai tagihan',
                    'Periksa detail transaksi dan konfirmasi pembayaran',
                    'Simpan bukti pembayaran sebagai referensi'
                ]
            ],
        ];
        
        $current_bank = $bank_info[$bank_channel] ?? $bank_info['VIRTUAL_ACCOUNT_BNI'];
        
        echo '<div class="ayolinx-payment-container" style="max-width: 650px; margin: 20px auto; padding: 0; font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Oxygen, Ubuntu, sans-serif; box-sizing: border-box;">';
        
        // Header
        echo '<div class="ayolinx-header" style="background: ' . $current_bank['color'] . '; padding: 25px; border-radius: 8px 8px 0 0; text-align: center;">';
        echo '<svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 8px;"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line></svg>';
        echo '<h2 style="margin: 0; color: white; font-size: 22px; font-weight: 600;">Selesaikan Pembayaran</h2>';
        echo '<p style="margin: 6px 0 0; color: white; font-size: 14px; opacity: 0.95;">' . esc_html($current_bank['name']) . '</p>';
        echo '</div>';
        
        // Virtual Account Display
        if ($va_number) {
            echo '<div class="ayolinx-va-info" style="background: white; padding: 30px; border-bottom: 1px solid #e5e7eb;">';
            
            // VA Number with Copy Button
            echo '<div style="background: #f9fafb; padding: 20px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #e5e7eb;">';
            echo '<p style="margin: 0 0 10px; color: #6b7280; font-size: 13px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Nomor Virtual Account</p>';
            echo '<div class="ayolinx-va-number-container" style="display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;">';
            echo '<p id="ayolinx-va-number" class="ayolinx-va-text" style="margin: 0; font-size: 26px; font-weight: 700; color: ' . $current_bank['color'] . '; letter-spacing: 2px; font-family: \'Courier New\', monospace; flex: 1; min-width: 200px; word-break: break-all;">' . esc_html($va_number) . '</p>';
            echo '<button onclick="ayolinxCopyVA()" class="ayolinx-copy-btn" style="background: ' . $current_bank['color'] . '; color: white; border: none; padding: 10px 18px; border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 13px; display: flex; align-items: center; gap: 6px; transition: all 0.2s; white-space: nowrap; flex-shrink: 0;">';
            echo '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>';
            echo '<span id="copy-btn-text">SALIN</span>';
            echo '</button>';
            echo '</div>';
            echo '</div>';
            
            // Payment Details Card
            echo '<div class="ayolinx-payment-details" style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 20px;">';
            echo '<div style="background: #f9fafb; padding: 15px; border-radius: 6px; border: 1px solid #e5e7eb;">';
            echo '<p style="margin: 0 0 5px; color: #6b7280; font-size: 12px; font-weight: 600; text-transform: uppercase;">Total Pembayaran</p>';
            echo '<p style="margin: 0; font-size: 20px; font-weight: 700; color: #111827;">Rp ' . number_format($order->get_total(), 0, ',', '.') . '</p>';
            echo '</div>';
            if ($expired_date) {
                $exp_dt = new DateTime($expired_date);
                $now = new DateTime();
                $interval = $now->diff($exp_dt);
                $hours_left = ($interval->days * 24) + $interval->h;
                echo '<div style="background: #fffbeb; padding: 15px; border-radius: 6px; border: 1px solid #fcd34d;">';
                echo '<p style="margin: 0 0 5px; color: #92400e; font-size: 12px; font-weight: 600; text-transform: uppercase;">Berlaku Sampai</p>';
                echo '<p style="margin: 0; font-size: 14px; font-weight: 600; color: #92400e;">' . $exp_dt->format('d M Y, H:i') . ' WIB</p>';
                echo '<p style="margin: 5px 0 0; font-size: 11px; color: #92400e;">(≈ ' . $hours_left . ' jam lagi)</p>';
                echo '</div>';
            }
            echo '</div>';
            
            // Static Open VA Notice
            $va_type = get_option('woocommerce_ayolinx_settings')['va_type'] ?? 'dynamic';
            if ($va_type === 'static_open') {
                echo '<div style="background: #fef3c7; border: 2px solid #f59e0b; border-radius: 8px; padding: 18px; margin-bottom: 15px;">';
                echo '<div style="display: flex; gap: 12px;">';
                echo '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0;"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>';
                echo '<div>';
                echo '<p style="margin: 0 0 10px; font-size: 14px; font-weight: 700; color: #92400e;">⚠️ PERHATIAN - Virtual Account Open (Flexible Amount)</p>';
                echo '<p style="margin: 0; font-size: 13px; line-height: 1.7; color: #78350f;">';
                echo '• Nomor VA di atas adalah <strong>unik untuk order ini</strong><br>';
                echo '• Saat transfer, bank akan meminta Anda <strong>input nominal manual</strong><br>';
                echo '• <strong style="font-size: 14px; color: #92400e;">DISARANKAN input: Rp ' . number_format($order->get_total(), 0, ',', '.') . '</strong><br>';
                echo '• Jika nominal berbeda, order akan di-hold untuk verifikasi manual<br>';
                echo '• Setelah transfer, tunggu beberapa saat untuk konfirmasi otomatis';
                echo '</p>';
                echo '</div>';
                echo '</div>';
                echo '</div>';
            }
            
            // Instructions
            echo '<div style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 16px; margin-bottom: 15px;">';
            echo '<div style="display: flex; align-items: center; gap: 10px; margin-bottom: 12px;">';
            echo '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="' . $current_bank['color'] . '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>';
            echo '<p style="margin: 0; font-size: 14px; font-weight: 600; color: #374151;">Cara Pembayaran</p>';
            echo '</div>';
            echo '<ol style="margin: 0; padding-left: 24px; font-size: 13px; line-height: 1.8; color: #4b5563; text-align: left;">';
            foreach ($current_bank['instructions'] as $step) {
                echo '<li style="margin-bottom: 6px; padding-left: 6px; text-align: left;">' . esc_html($step) . '</li>';
            }
            echo '</ol>';
            echo '</div>';
            
            echo '</div>';
        }
        
        // QR Code Display
        if ($qr_code) {
            echo '<div class="ayolinx-qr-code" style="background: white; padding: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); text-align: center;">';
            echo '<h3 style="margin: 0 0 20px; color: #212529; font-size: 18px; font-weight: 600;">Atau Scan QR Code</h3>';
            echo '<div style="background: white; display: inline-block; padding: 15px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">';
            echo '<img src="' . esc_url($qr_code) . '" alt="QR Code" style="width: 250px; height: 250px; display: block;" />';
            echo '</div>';
            echo '<p style="color: #6c757d; margin: 15px 0 0; font-size: 14px;">Scan dengan aplikasi e-wallet Anda</p>';
            echo '</div>';
        }
        
        // Payment URL Button
        if ($payment_url) {
            echo '<div style="background: white; padding: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); text-align: center;">';
            echo '<a href="' . esc_url($payment_url) . '" target="_blank" style="display: inline-block; background: ' . $current_bank['color'] . '; color: white; padding: 15px 40px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 16px; transition: all 0.2s; box-shadow: 0 4px 12px rgba(0,0,0,0.15);">Bayar Sekarang</a>';
            echo '</div>';
        }
        
        // Footer Info
        echo '<div style="background: #f8f9fa; padding: 20px 30px; border-radius: 0 0 12px 12px; text-align: center; border-top: 1px solid #dee2e6;">';
        echo '<p style="margin: 0; font-size: 13px; color: #6c757d; display: flex; align-items: center; justify-content: center; gap: 8px;">';
        echo '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>';
        echo 'Status pembayaran akan otomatis terupdate setelah transfer berhasil. ';
        echo '<a href="' . esc_url($order->get_view_order_url()) . '" style="color: ' . $current_bank['color'] . '; text-decoration: none; font-weight: 600;">Cek Status Order →</a>';
        echo '</p>';
        echo '</div>';
        
        echo '</div>';
        
        // Responsive CSS for mobile
        echo '<style>
        .ayolinx-payment-container {
            overflow-x: hidden;
        }
        
        @media (max-width: 768px) {
            .ayolinx-payment-container {
                max-width: 100% !important;
                margin: 10px 5px !important;
                padding: 0 !important;
            }
            
            .ayolinx-header {
                padding: 20px 15px !important;
                border-radius: 6px 6px 0 0 !important;
            }
            
            .ayolinx-header h2 {
                font-size: 18px !important;
            }
            
            .ayolinx-va-info {
                padding: 20px 15px !important;
            }
            
            .ayolinx-va-number-container {
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 12px !important;
            }
            
            .ayolinx-va-text {
                font-size: 20px !important;
                letter-spacing: 1px !important;
                text-align: center !important;
                min-width: 100% !important;
                word-break: break-all !important;
            }
            
            .ayolinx-copy-btn {
                width: 100% !important;
                justify-content: center !important;
                padding: 12px 20px !important;
                font-size: 14px !important;
            }
            
            .ayolinx-payment-details {
                grid-template-columns: 1fr !important;
            }
        }
        
        @media (max-width: 480px) {
            .ayolinx-payment-container {
                margin: 5px 2px !important;
            }
            
            .ayolinx-header {
                padding: 15px 10px !important;
            }
            
            .ayolinx-header h2 {
                font-size: 16px !important;
            }
            
            .ayolinx-va-text {
                font-size: 18px !important;
                letter-spacing: 0.5px !important;
            }
            
            .ayolinx-va-info {
                padding: 15px 10px !important;
            }
            
            .ayolinx-payment-container > div {
                padding-left: 15px !important;
                padding-right: 15px !important;
            }
        }
        </style>';
        
        // Copy to clipboard JavaScript
        echo '<script>
        function ayolinxCopyVA() {
            var vaNumber = document.getElementById("ayolinx-va-number").innerText;
            var btnText = document.getElementById("copy-btn-text");
            
            // Modern copy method
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(vaNumber).then(function() {
                    btnText.textContent = "✓ TERSALIN";
                    setTimeout(function() {
                        btnText.textContent = "SALIN";
                    }, 2000);
                }).catch(function(err) {
                    // Fallback
                    fallbackCopy(vaNumber);
                });
            } else {
                // Fallback untuk browser lama
                fallbackCopy(vaNumber);
            }
        }
        
        function fallbackCopy(text) {
            var textArea = document.createElement("textarea");
            textArea.value = text;
            textArea.style.position = "fixed";
            textArea.style.top = "-9999px";
            document.body.appendChild(textArea);
            textArea.focus();
            textArea.select();
            
            try {
                document.execCommand("copy");
                var btnText = document.getElementById("copy-btn-text");
                btnText.textContent = "✓ TERSALIN";
                setTimeout(function() {
                    btnText.textContent = "SALIN";
                }, 2000);
            } catch (err) {
                alert("Gagal menyalin. Silakan salin manual: " + text);
            }
            
            document.body.removeChild(textArea);
        }
        </script>';
    }

    public function webhook_handler()
    {
        $raw_body = file_get_contents('php://input');
        $data = json_decode($raw_body, true);
        
        $this->log('=== WEBHOOK RECEIVED ===');
        $this->log('Raw body: ' . $raw_body);
        
        // Verify signature if enabled
        if ($this->verify_callback) {
            $signature = isset($_SERVER['HTTP_X_SIGNATURE']) ? $_SERVER['HTTP_X_SIGNATURE'] : '';
            if (!$this->api_handler->verify_signature($raw_body, $signature)) {
                $this->log('ERROR: Invalid signature');
                status_header(403);
                exit;
            }
            $this->log('Signature verified successfully');
        }
        
        // Process webhook
        if (isset($data['trxId']) && isset($data['responseCode'])) {
            $order_id = $this->get_order_id_by_transaction_id($data['trxId']);
            
            if ($order_id) {
                $order = wc_get_order($order_id);
                $order_total = (float) $order->get_total();
                
                $this->log('Order found: #' . $order_id . ', Expected amount: ' . $order_total);
                
                // Get paid amount from webhook
                $paid_amount = 0;
                if (isset($data['paidAmount']['value'])) {
                    $paid_amount = (float) $data['paidAmount']['value'];
                } elseif (isset($data['totalAmount']['value'])) {
                    $paid_amount = (float) $data['totalAmount']['value'];
                }
                
                $this->log('Paid amount: ' . $paid_amount . ', Response code: ' . $data['responseCode']);
                
                // Success codes: 2002700 (VA created), 2002800 (Payment success), 2005400 (Inquiry success)
                if (in_array($data['responseCode'], ['2002700', '2002800', '2005400'])) {
                    
                    // Amount validation for Static Open VA
                    $va_type = isset($this->va_type) ? $this->va_type : 'dynamic';
                    if ($va_type === 'static_open' && $paid_amount > 0) {
                        $amount_diff = abs($paid_amount - $order_total);
                        
                        // Allow 1 IDR tolerance for rounding
                        if ($amount_diff > 1) {
                            $this->log('WARNING: Amount mismatch! Expected: ' . $order_total . ', Paid: ' . $paid_amount . ', Diff: ' . $amount_diff);
                            $order->add_order_note(
                                sprintf(__('Payment received with amount mismatch. Expected: Rp %s, Paid: Rp %s', 'ayolinx-for-woocommerce'),
                                    number_format($order_total, 0, ',', '.'),
                                    number_format($paid_amount, 0, ',', '.')
                                )
                            );
                            
                            // Mark as on-hold for manual review
                            $order->update_status('on-hold', __('Payment amount mismatch - requires manual verification', 'ayolinx-for-woocommerce'));
                            
                            status_header(200);
                            echo json_encode(['status' => 'on-hold', 'message' => 'Amount mismatch']);
                            exit;
                        }
                    }
                    
                    // Complete payment
                    $order->payment_complete($data['trxId']);
                    $order->add_order_note(
                        sprintf(__('Payment completed via Ayolinx. Amount: Rp %s', 'ayolinx-for-woocommerce'),
                            number_format($paid_amount, 0, ',', '.')
                        )
                    );
                    
                    $this->log('Payment completed successfully for Order #' . $order_id);
                    status_header(200);
                    echo json_encode(['status' => 'success']);
                    exit;
                    
                } else {
                    $this->log('Payment failed with response code: ' . $data['responseCode']);
                    $order->update_status('failed', __('Payment failed via Ayolinx. Response code: ' . $data['responseCode'], 'ayolinx-for-woocommerce'));
                }
                
                status_header(200);
                echo json_encode(['status' => 'processed']);
                exit;
            } else {
                $this->log('ERROR: Order not found for trxId: ' . $data['trxId']);
            }
        } else {
            $this->log('ERROR: Missing required fields (trxId or responseCode)');
        }
        
        status_header(400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid webhook data']);
        exit;
    }

    public function email_instructions($order, $sent_to_admin, $plain_text = false)
    {
        if ($this->id !== $order->get_payment_method() || $sent_to_admin) {
            return;
        }
        
        if ($order->has_status('on-hold')) {
            echo wpautop(wptexturize(__('Silakan selesaikan pembayaran Anda melalui Ayolinx.', 'ayolinx-for-woocommerce')));
        }
    }

    public function frontend_scripts()
    {
        if (is_checkout() || is_checkout_pay_page()) {
            wp_enqueue_style('ayolinx-checkout', AYOLINX_WOOCOMMERCE_PLUGIN_URL . 'assets/css/checkout.css', [], AYOLINX_WOOCOMMERCE_VERSION);
            wp_enqueue_script('ayolinx-checkout', AYOLINX_WOOCOMMERCE_PLUGIN_URL . 'assets/js/checkout.js', ['jquery'], AYOLINX_WOOCOMMERCE_VERSION, true);
        }
    }

    public function admin_scripts($hook)
    {
        if ('woocommerce_page_wc-settings' === $hook) {
            wp_enqueue_style('ayolinx-admin', AYOLINX_WOOCOMMERCE_PLUGIN_URL . 'assets/css/admin.css', [], AYOLINX_WOOCOMMERCE_VERSION);
            wp_enqueue_script('ayolinx-admin', AYOLINX_WOOCOMMERCE_PLUGIN_URL . 'assets/js/admin.js', ['jquery'], AYOLINX_WOOCOMMERCE_VERSION, true);
        }
    }

    protected function get_order_id_by_transaction_id($transaction_id)
    {
        global $wpdb;
        
        $order_id = $wpdb->get_var($wpdb->prepare(
            "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_ayolinx_transaction_id' AND meta_value = %s",
            $transaction_id
        ));
        
        return $order_id;
    }

    public static function log($message)
    {
        if (self::$log_enabled) {
            if (empty(self::$log)) {
                self::$log = wc_get_logger();
            }
            self::$log->info($message, ['source' => 'ayolinx']);
        }
    }
}
