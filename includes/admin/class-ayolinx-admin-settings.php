<?php
defined('ABSPATH') || exit;

class Ayolinx_WooCommerce_Admin_Settings
{
    public function __construct()
    {
        add_action('admin_menu', [$this, 'add_admin_menu'], 60);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('admin_notices', [$this, 'show_admin_notices']);
    }

    public function add_admin_menu()
    {
        add_submenu_page(
            'woocommerce',
            __('Ayolinx Settings', 'ayolinx-for-woocommerce'),
            __('Ayolinx', 'ayolinx-for-woocommerce'),
            'manage_woocommerce',
            'ayolinx-settings',
            [$this, 'render_settings_page']
        );
    }

    public function register_settings()
    {
        register_setting('ayolinx_settings', 'ayolinx_woocommerce_settings');
    }

    public function render_settings_page()
    {
        ?>
        <div class="wrap">
            <h1><?php echo esc_html__('Ayolinx Payment Gateway Settings', 'ayolinx-for-woocommerce'); ?></h1>
            
            <div class="ayolinx-admin-header">
                <p><?php echo esc_html__('Configure your Ayolinx payment gateway integration.', 'ayolinx-for-woocommerce'); ?></p>
                <p>
                    <a href="https://merchant.ayolinx.id" target="_blank" class="button">
                        <?php echo esc_html__('Merchant Dashboard', 'ayolinx-for-woocommerce'); ?>
                    </a>
                    <a href="https://doc.ayolinx.id" target="_blank" class="button">
                        <?php echo esc_html__('Documentation', 'ayolinx-for-woocommerce'); ?>
                    </a>
                </p>
            </div>

            <div class="ayolinx-settings-container">
                <div class="ayolinx-settings-main">
                    <h2><?php echo esc_html__('Quick Setup Guide', 'ayolinx-for-woocommerce'); ?></h2>
                    
                    <div class="ayolinx-setup-steps">
                        <ol>
                            <li>
                                <strong><?php echo esc_html__('Register Merchant Account', 'ayolinx-for-woocommerce'); ?></strong>
                                <p><?php echo esc_html__('Register at', 'ayolinx-for-woocommerce'); ?> <a href="https://merchant.ayolinx.id" target="_blank">merchant.ayolinx.id</a> <?php echo esc_html__('and complete KYB verification', 'ayolinx-for-woocommerce'); ?></p>
                            </li>
                            
                            <li>
                                <strong><?php echo esc_html__('Generate RSA Key Pair', 'ayolinx-for-woocommerce'); ?></strong>
                                <div class="code-block">
                                    <code>
                                        # Generate private key<br>
                                        openssl genpkey -algorithm RSA -out private_key.pem -pkeyopt rsa_keygen_bits:2048<br><br>
                                        # Generate public key<br>
                                        openssl rsa -pubout -in private_key.pem -out public_key.pem
                                    </code>
                                </div>
                            </li>
                            
                            <li>
                                <strong><?php echo esc_html__('Upload Public Key', 'ayolinx-for-woocommerce'); ?></strong>
                                <p><?php echo esc_html__('Upload your public_key.pem to Ayolinx merchant dashboard', 'ayolinx-for-woocommerce'); ?></p>
                            </li>
                            
                            <li>
                                <strong><?php echo esc_html__('Get API Credentials', 'ayolinx-for-woocommerce'); ?></strong>
                                <p><?php echo esc_html__('Get X-CLIENT-KEY, Client Secret, and Partner Service ID from merchant dashboard', 'ayolinx-for-woocommerce'); ?></p>
                            </li>
                            
                            <li>
                                <strong><?php echo esc_html__('Configure Payment Gateway', 'ayolinx-for-woocommerce'); ?></strong>
                                <p>
                                    <?php echo esc_html__('Go to', 'ayolinx-for-woocommerce'); ?> 
                                    <a href="<?php echo admin_url('admin.php?page=wc-settings&tab=checkout&section=ayolinx'); ?>">
                                        <?php echo esc_html__('WooCommerce > Settings > Payments > Ayolinx', 'ayolinx-for-woocommerce'); ?>
                                    </a>
                                </p>
                            </li>
                            
                            <li>
                                <strong><?php echo esc_html__('Setup Webhook', 'ayolinx-for-woocommerce'); ?></strong>
                                <p><?php echo esc_html__('Add this webhook URL to your Ayolinx dashboard:', 'ayolinx-for-woocommerce'); ?></p>
                                <div class="code-block">
                                    <code><?php echo esc_url(WC()->api_request_url('ayolinx')); ?></code>
                                    <button type="button" class="button button-small copy-webhook-url" data-url="<?php echo esc_url(WC()->api_request_url('ayolinx')); ?>">
                                        <?php echo esc_html__('Copy', 'ayolinx-for-woocommerce'); ?>
                                    </button>
                                </div>
                            </li>
                        </ol>
                    </div>

                    <h2><?php echo esc_html__('System Status', 'ayolinx-for-woocommerce'); ?></h2>
                    <?php $this->render_system_status(); ?>
                </div>

                <div class="ayolinx-settings-sidebar">
                    <div class="ayolinx-info-box">
                        <h3><?php echo esc_html__('Need Help?', 'ayolinx-for-woocommerce'); ?></h3>
                        <ul>
                            <li><a href="https://doc.ayolinx.id" target="_blank"><?php echo esc_html__('Documentation', 'ayolinx-for-woocommerce'); ?></a></li>
                            <li><a href="mailto:support@ayolinx.id"><?php echo esc_html__('Email Support', 'ayolinx-for-woocommerce'); ?></a></li>
                        </ul>
                    </div>

                    <div class="ayolinx-info-box">
                        <h3><?php echo esc_html__('Plugin Info', 'ayolinx-for-woocommerce'); ?></h3>
                        <ul>
                            <li><strong><?php echo esc_html__('Version:', 'ayolinx-for-woocommerce'); ?></strong> <?php echo AYOLINX_WOOCOMMERCE_VERSION; ?></li>
                            <li><strong><?php echo esc_html__('Status:', 'ayolinx-for-woocommerce'); ?></strong> <?php echo $this->get_gateway_status(); ?></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <script>
        jQuery(document).ready(function($) {
            $('.copy-webhook-url').on('click', function() {
                var url = $(this).data('url');
                navigator.clipboard.writeText(url).then(function() {
                    alert('<?php echo esc_js(__('Webhook URL copied!', 'ayolinx-for-woocommerce')); ?>');
                });
            });
        });
        </script>
        <?php
    }

    protected function render_system_status()
    {
        $gateway = WC()->payment_gateways()->payment_gateways()['ayolinx'] ?? null;
        
        if (!$gateway) {
            echo '<p>' . esc_html__('Gateway not initialized', 'ayolinx-for-woocommerce') . '</p>';
            return;
        }

        ?>
        <table class="widefat ayolinx-system-status">
            <tbody>
                <tr>
                    <td><?php echo esc_html__('Environment', 'ayolinx-for-woocommerce'); ?></td>
                    <td>
                        <span class="status-badge <?php echo $gateway->environment === 'production' ? 'production' : 'sandbox'; ?>">
                            <?php echo esc_html(strtoupper($gateway->environment)); ?>
                        </span>
                    </td>
                </tr>
                <tr>
                    <td><?php echo esc_html__('Client Key', 'ayolinx-for-woocommerce'); ?></td>
                    <td><?php echo $gateway->client_key ? '✓ ' . esc_html__('Configured', 'ayolinx-for-woocommerce') : '✗ ' . esc_html__('Not configured', 'ayolinx-for-woocommerce'); ?></td>
                </tr>
                <tr>
                    <td><?php echo esc_html__('Private Key', 'ayolinx-for-woocommerce'); ?></td>
                    <td><?php echo $this->check_private_key($gateway) ? '✓ ' . esc_html__('Valid', 'ayolinx-for-woocommerce') : '✗ ' . esc_html__('Invalid or missing', 'ayolinx-for-woocommerce'); ?></td>
                </tr>
                <tr>
                    <td><?php echo esc_html__('Webhook URL', 'ayolinx-for-woocommerce'); ?></td>
                    <td><code><?php echo esc_url(WC()->api_request_url('ayolinx')); ?></code></td>
                </tr>
                <tr>
                    <td><?php echo esc_html__('Debug Mode', 'ayolinx-for-woocommerce'); ?></td>
                    <td><?php echo $gateway->debug ? '✓ ' . esc_html__('Enabled', 'ayolinx-for-woocommerce') : '✗ ' . esc_html__('Disabled', 'ayolinx-for-woocommerce'); ?></td>
                </tr>
            </tbody>
        </table>
        <?php
    }

    protected function check_private_key($gateway)
    {
        if (empty($gateway->private_key_path)) {
            return false;
        }

        if (!file_exists($gateway->private_key_path)) {
            return false;
        }

        $key_content = file_get_contents($gateway->private_key_path);
        return openssl_pkey_get_private($key_content) !== false;
    }

    protected function get_gateway_status()
    {
        $gateway = WC()->payment_gateways()->payment_gateways()['ayolinx'] ?? null;
        
        if (!$gateway) {
            return '<span style="color: red;">' . esc_html__('Not Available', 'ayolinx-for-woocommerce') . '</span>';
        }

        if ($gateway->enabled === 'yes') {
            return '<span style="color: green;">' . esc_html__('Enabled', 'ayolinx-for-woocommerce') . '</span>';
        }

        return '<span style="color: orange;">' . esc_html__('Disabled', 'ayolinx-for-woocommerce') . '</span>';
    }

    public function show_admin_notices()
    {
        $screen = get_current_screen();
        
        if ($screen->id !== 'woocommerce_page_ayolinx-settings') {
            return;
        }

        $gateway = WC()->payment_gateways()->payment_gateways()['ayolinx'] ?? null;
        
        if (!$gateway) {
            return;
        }

        // Check if credentials are configured
        if (empty($gateway->client_key) || empty($gateway->client_secret) || empty($gateway->private_key_path)) {
            ?>
            <div class="notice notice-warning">
                <p>
                    <strong><?php echo esc_html__('Ayolinx Payment Gateway:', 'ayolinx-for-woocommerce'); ?></strong>
                    <?php echo esc_html__('Please configure your API credentials to start accepting payments.', 'ayolinx-for-woocommerce'); ?>
                    <a href="<?php echo admin_url('admin.php?page=wc-settings&tab=checkout&section=ayolinx'); ?>">
                        <?php echo esc_html__('Configure Now', 'ayolinx-for-woocommerce'); ?>
                    </a>
                </p>
            </div>
            <?php
        }
    }
}
