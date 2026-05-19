<?php
defined('ABSPATH') || exit;

class Ayolinx_API
{
    protected $gateway;
    protected $api_url;
    protected $access_token;
    protected $token_expires_at;

    public function __construct($gateway)
    {
        $this->gateway = $gateway;
        
        // Set API URL based on environment
        if ($gateway->environment === 'production') {
            $this->api_url = 'https://openapi.ayolinx.id';
        } else {
            $this->api_url = 'https://sandbox.ayolinx.id';
        }
    }

    /**
     * Get access token (B2B)
     */
    public function get_access_token()
    {
        // Check if token is still valid
        if ($this->access_token && $this->token_expires_at && time() < $this->token_expires_at) {
            return $this->access_token;
        }

        $timestamp = $this->get_timestamp();
        $signature = $this->generate_signature_b2b($timestamp);

        $headers = [
            'Content-Type' => 'application/json',
            'X-CLIENT-KEY' => $this->gateway->client_key,
            'X-TIMESTAMP' => $timestamp,
            'X-SIGNATURE' => $signature,
        ];

        $body = [
            'grantType' => 'client_credentials',
        ];

        $response = wp_remote_post($this->api_url . '/v1.0/access-token/b2b', [
            'headers' => $headers,
            'body' => json_encode($body),
            'timeout' => 30,
        ]);

        if (is_wp_error($response)) {
            $this->gateway->log('Error getting access token: ' . $response->get_error_message());
            return false;
        }

        $result = json_decode(wp_remote_retrieve_body($response), true);
        
        if (isset($result['accessToken'])) {
            $this->access_token = $result['accessToken'];
            // Token expires in expiresIn seconds, cache 5 minutes before expiry
            $this->token_expires_at = time() + ($result['expiresIn'] ?? 3600) - 300;
            return $this->access_token;
        }

        $this->gateway->log('Failed to get access token: ' . wp_remote_retrieve_body($response));
        return false;
    }

    /**
     * Get the correct partnerServiceId based on bank channel and VA type.
     * Each bank has a different partnerServiceId per Ayolinx documentation:
     * https://doc.ayolinx.id/doc-5921986
     */
    private function get_partner_service_id($bank_channel, $va_type = 'dynamic')
    {
        $is_open = ($va_type === 'static_open');
        $env = $this->gateway->environment ?? 'production';

        $map = [
            'VIRTUAL_ACCOUNT_BNI' => [
                'sandbox'    => '98829172',
                'production' => '98828222',
            ],
            'VIRTUAL_ACCOUNT_BRI' => [
                // Open VA → 15572, Close VA → 15573
                'open_sandbox'    => '15572',
                'open_production' => '15572',
                'close_sandbox'   => '15573',
                'close_production'=> '15573',
            ],
            'VIRTUAL_ACCOUNT_MANDIRI' => [
                'open_sandbox'    => '86140',
                'open_production' => '86140',
                'close_sandbox'   => '87319',
                'close_production'=> '87319',
            ],
            'VIRTUAL_ACCOUNT_CIMB' => [
                'sandbox'    => '2056',
                'production' => '2056',
            ],
            'VIRTUAL_ACCOUNT_BSS' => [
                'sandbox'    => '10415',
                'production' => '01500',
            ],
        ];

        if (!isset($map[$bank_channel])) {
            // Fallback to merchant-level partner_service_id
            return $this->gateway->partner_service_id;
        }

        $bank_map = $map[$bank_channel];

        // Banks with separate Open/Close IDs (BRI, Mandiri)
        if (isset($bank_map['open_production'])) {
            $type_key = $is_open ? 'open_' : 'close_';
            return $bank_map[$type_key . $env] ?? $this->gateway->partner_service_id;
        }

        // Banks with single ID regardless of VA type (BNI, CIMB, BSI)
        return $bank_map[$env] ?? $this->gateway->partner_service_id;
    }

    /**
     * Create payment (QRIS, VA, E-Wallet, etc)
     * For use with WooCommerce orders
     */
    public function create_payment($order, $bank_channel = 'VIRTUAL_ACCOUNT_BNI')
    {
        $access_token = $this->get_access_token();
        
        if (!$access_token) {
            return ['error' => true, 'message' => 'Failed to get access token'];
        }

        $timestamp = $this->get_timestamp();
        $external_id = $this->generate_external_id();
        $trx_id = $order->get_id() . '-' . time();
        
        // Get customer number - use order ID for guest customers (ID = 0)
        $customer_id = $order->get_customer_id();
        $customer_no = ($customer_id > 0) ? (string) $customer_id : 'guest-' . $order->get_id();
        
        $this->gateway->log('Processing payment for Order #' . $order->get_id() . ', Customer ID: ' . $customer_id . ', Customer No: ' . $customer_no);
        
        // Get VA type setting (default to dynamic)
        $va_type = isset($this->gateway->va_type) ? $this->gateway->va_type : 'dynamic';
        $this->gateway->log('VA Type: ' . $va_type);

        // Get correct partnerServiceId for this bank + va_type combination
        $partner_service_id = $this->get_partner_service_id($bank_channel, $va_type);
        $this->gateway->log('PartnerServiceId: ' . $partner_service_id . ' (bank: ' . $bank_channel . ')');

        // Prepare request body based on VA type
        // Hitung expiredDate berdasarkan setting va_expired_days
        $expired_days = !empty($this->gateway->va_expired_days) ? (int) $this->gateway->va_expired_days : 30;
        $expired_dt = new DateTime('now', new DateTimeZone('Asia/Jakarta'));
        $expired_dt->modify('+' . $expired_days . ' days');
        $expired_date = $expired_dt->format('Y-m-d\TH:i:sP');

        if ($va_type === 'static_open') {
            // Static Open VA - virtualAccountTrxType = O (customer can pay any amount)
            // Note: VA number is still auto-generated by Ayolinx, not fixed/static

            $this->gateway->log('Using Static Open VA (virtualAccountTrxType=O)');
            $this->gateway->log('Order Total (reference only): Rp ' . number_format($order->get_total(), 0, ',', '.'));

            $body = [
                'partnerServiceId' => $partner_service_id,
                'customerNo' => $customer_no,
                'virtualAccountName' => $this->sanitize_name($order->get_billing_first_name() . ' ' . $order->get_billing_last_name()),
                'trxId' => $trx_id,
                'virtualAccountTrxType' => 'O',  // Open - customer can pay any amount
                'expiredDate' => $expired_date,
                'totalAmount' => [
                    'value' => '0.00',  // Must be 0 for Open VA (per Ayolinx documentation)
                    'currency' => 'IDR',
                ],
                'additionalInfo' => [
                    'channel' => $bank_channel,
                    'orderAmount' => number_format($order->get_total(), 2, '.', ''),  // Reference amount for internal tracking
                ],
            ];
        } else {
            // Dynamic VA - Auto-generated unique VA per order (default)
            $this->gateway->log('Using Dynamic VA (Auto-generated)');

            $body = [
                'partnerServiceId' => $partner_service_id,
                'customerNo' => $customer_no,
                'virtualAccountName' => $this->sanitize_name($order->get_billing_first_name() . ' ' . $order->get_billing_last_name()),
                'trxId' => $trx_id,
                'virtualAccountTrxType' => 'C',  // Closed - fixed amount
                'expiredDate' => $expired_date,
                'totalAmount' => [
                    'value' => number_format($order->get_total(), 2, '.', ''),
                    'currency' => 'IDR',
                ],
                'additionalInfo' => [
                    'channel' => $bank_channel,
                ],
            ];
        }

        // Note: virtualAccountNo is omitted for Dynamic VA (Ayolinx generates it)
        
        return $this->do_create_payment($body, $bank_channel);
    }

    /**
     * Create payment with raw data array
     * For use with direct API calls and testing
     */
    public function create_payment_raw($data, $bank_channel = 'VIRTUAL_ACCOUNT_BNI')
    {
        $access_token = $this->get_access_token();
        
        if (!$access_token) {
            return ['error' => true, 'message' => 'Failed to get access token'];
        }

        return $this->do_create_payment($data, $bank_channel);
    }

    /**
     * Internal method to handle actual API call for payment creation
     */
    private function do_create_payment($body, $bank_channel)
    {
        $access_token = $this->get_access_token();
        
        if (!$access_token) {
            return ['error' => true, 'message' => 'Failed to get access token'];
        }

        $timestamp = $this->get_timestamp();
        $external_id = $this->generate_external_id();
        
        // Encode body WITHOUT JSON_UNESCAPED_SLASHES to match exact encoding
        $body_json = json_encode($body, JSON_UNESCAPED_SLASHES);
        $signature = $this->generate_signature_b2b2c($timestamp, $access_token, $body_json, 'POST', '/v1.0/transfer-va/create-va');

        // PENTING: X-TIMESTAMP TIDAK dikirim di header B2B2C (sesuai petunjuk Ayolinx support)
        // Timestamp hanya dipakai untuk generate signature, tidak dikirim sebagai header
        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer ' . $access_token,
            'X-PARTNER-ID' => $this->gateway->client_key,
            'X-EXTERNAL-ID' => $external_id,
            'X-SIGNATURE' => $signature,
        ];

        $this->gateway->log('Creating payment...');
        $this->gateway->log('Request body: ' . $body_json);
        $this->gateway->log('Body hash: ' . strtolower(hash('sha256', $body_json)));
        $this->gateway->log('String to sign: POST:/v1.0/transfer-va/create-va:' . $access_token . ':' . strtolower(hash('sha256', $body_json)) . ':' . $timestamp);
        $this->gateway->log('X-SIGNATURE: ' . $signature);
        $this->gateway->log('Timestamp (internal only): ' . $timestamp);
        $this->gateway->log('X-PARTNER-ID: ' . $this->gateway->client_key);
        $this->gateway->log('Authorization: Bearer ' . substr($access_token, 0, 20) . '...');
        $this->gateway->log('NOTE: X-TIMESTAMP tidak dikirim di header (hanya untuk signature generation)');

        // Use cURL for more control over request
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $this->api_url . '/v1.0/transfer-va/create-va',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body_json,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $access_token,
                'X-PARTNER-ID: ' . $this->gateway->client_key,
                'X-EXTERNAL-ID: ' . $external_id,
                // X-TIMESTAMP TIDAK DIKIRIM (sesuai Ayolinx support guidance)
                'X-SIGNATURE: ' . $signature,
            ],
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
        ]);

        $response_body = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        $curl_errno = curl_errno($ch);
        curl_close($ch);
        
        // Check for cURL errors
        if ($curl_errno) {
            $this->gateway->log('cURL Error (' . $curl_errno . '): ' . $curl_error);
            return [
                'error' => true,
                'message' => 'Network error: Unable to connect to payment gateway. Please try again.',
            ];
        }

        $this->gateway->log('Payment response (HTTP ' . $http_code . '): ' . $response_body);

        $result = json_decode($response_body, true);
        
        // Check for JSON decode error
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->gateway->log('ERROR: Failed to decode JSON response: ' . json_last_error_msg());
            return [
                'error' => true,
                'message' => 'Invalid response from payment gateway',
            ];
        }

        // For testing and debugging, add full result to response
        if ($http_code === 200 && isset($result['virtualAccountData'])) {
            return array_merge([
                'responseCode' => $result['responseCode'] ?? '2002700',
                'responseMessage' => $result['responseMessage'] ?? 'Success',
                'trxId' => $result['virtualAccountData']['trxId'],
                'virtualAccountNo' => $result['virtualAccountData']['virtualAccountNo'],
                'virtualAccountData' => $result['virtualAccountData'],
                'paymentUrl' => $this->get_payment_url($result['virtualAccountData']),
                'qrCode' => $this->get_qr_code($result['virtualAccountData']),
                'expiredDate' => $result['virtualAccountData']['expiredDate'] ?? null,
            ], $result);
        }
        
        // Handle error responses
        $error_message = $result['responseMessage'] ?? 'Unknown error occurred';
        $error_code = $result['responseCode'] ?? 'UNKNOWN';
        $this->gateway->log('ERROR: API returned non-success response. Code: ' . $error_code . ', Message: ' . $error_message);

        return [
            'error' => true,
            'message' => $error_message . ' (Code: ' . $error_code . ')',
            'responseCode' => $error_code,
        ];
    }

    /**
     * Inquiry VA - Check Virtual Account status
     */
    public function inquiry_va($virtual_account_no, $partner_service_id, $customer_no, $trx_id = null)
    {
        $access_token = $this->get_access_token();
        
        if (!$access_token) {
            return ['error' => true, 'message' => 'Failed to get access token'];
        }

        $timestamp = $this->get_timestamp();
        $external_id = $this->generate_external_id();
        
        $body = [
            'partnerServiceId' => $partner_service_id,
            'customerNo' => $customer_no,
            'virtualAccountNo' => $virtual_account_no,
            'inquiryRequestId' => 'INQ-' . time(),
            'additionalInfo' => [
                'channel' => 'VIRTUAL_ACCOUNT_BNI', // Required field
            ],
        ];
        
        // Add originalPartnerReferenceNo if trx_id provided
        if ($trx_id) {
            $body['originalPartnerReferenceNo'] = $trx_id;
        }

        $body_json = json_encode($body);
        $signature = $this->generate_signature_b2b2c($timestamp, $access_token, $body_json, 'POST', '/v1.0/transfer-va/inquiry-va');

        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer ' . $access_token,
            'X-PARTNER-ID' => $this->gateway->client_key,
            'X-EXTERNAL-ID' => $external_id,
            // X-TIMESTAMP NOT sent for B2B2C
            'X-SIGNATURE' => $signature,
        ];

        $response = wp_remote_post($this->api_url . '/v1.0/transfer-va/inquiry-va', [
            'headers' => $headers,
            'body' => $body_json,
            'timeout' => 30,
        ]);

        if (is_wp_error($response)) {
            return ['error' => true, 'message' => $response->get_error_message()];
        }

        $result = json_decode(wp_remote_retrieve_body($response), true);
        $this->gateway->log('Inquiry VA response: ' . wp_remote_retrieve_body($response));
        
        return $result;
    }

    /**
     * Payment VA - Process payment
     */
    public function payment_va($virtual_account_no, $partner_service_id, $customer_no, $amount, $trx_id = null)
    {
        $access_token = $this->get_access_token();
        
        if (!$access_token) {
            return ['error' => true, 'message' => 'Failed to get access token'];
        }

        $timestamp = $this->get_timestamp();
        $external_id = $this->generate_external_id();
        
        $body = [
            'partnerServiceId' => $partner_service_id,
            'customerNo' => $customer_no,
            'virtualAccountNo' => $virtual_account_no,
            'trxId' => $trx_id ?? ('PAY-' . time()),
            'totalAmount' => [
                'value' => $amount,
                'currency' => 'IDR'
            ],
        ];

        $body_json = json_encode($body);
        $signature = $this->generate_signature_b2b2c($timestamp, $access_token, $body_json, 'POST', '/v1.0/transfer-va/payment-va');

        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer ' . $access_token,
            'X-PARTNER-ID' => $this->gateway->client_key,
            'X-EXTERNAL-ID' => $external_id,
            'X-SIGNATURE' => $signature,
        ];

        $response = wp_remote_post($this->api_url . '/v1.0/transfer-va/payment-va', [
            'headers' => $headers,
            'body' => $body_json,
            'timeout' => 30,
        ]);

        if (is_wp_error($response)) {
            return ['error' => true, 'message' => $response->get_error_message()];
        }

        $result = json_decode(wp_remote_retrieve_body($response), true);
        $this->gateway->log('Payment VA response: ' . wp_remote_retrieve_body($response));
        
        return $result;
    }

    /**
     * Update VA - Update Virtual Account details
     */
    public function update_va($virtual_account_no, $partner_service_id, $customer_no, $data)
    {
        $access_token = $this->get_access_token();
        
        if (!$access_token) {
            return ['error' => true, 'message' => 'Failed to get access token'];
        }

        $timestamp = $this->get_timestamp();
        $external_id = $this->generate_external_id();
        
        $body = array_merge([
            'partnerServiceId' => $partner_service_id,
            'customerNo' => $customer_no,
            'virtualAccountNo' => $virtual_account_no,
        ], $data);

        $body_json = json_encode($body);
        $signature = $this->generate_signature_b2b2c($timestamp, $access_token, $body_json, 'PUT', '/v1.0/transfer-va/update-va');

        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer ' . $access_token,
            'X-PARTNER-ID' => $this->gateway->client_key,
            'X-EXTERNAL-ID' => $external_id,
            'X-SIGNATURE' => $signature,
        ];

        // Use cURL for PUT request
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $this->api_url . '/v1.0/transfer-va/update-va',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => 'PUT',
            CURLOPT_POSTFIELDS => $body_json,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $access_token,
                'X-PARTNER-ID: ' . $this->gateway->client_key,
                'X-EXTERNAL-ID: ' . $external_id,
                'X-SIGNATURE: ' . $signature,
            ],
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_TIMEOUT => 30,
        ]);

        $response_body = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        curl_close($ch);

        if ($response_body === false) {
            $this->gateway->log('Update VA cURL error: ' . $curl_error);
            return ['error' => true, 'message' => 'cURL error: ' . $curl_error];
        }

        $this->gateway->log('Update VA response (HTTP ' . $http_code . '): ' . $response_body);

        $result = json_decode($response_body, true);
        
        if ($result === null) {
            return ['error' => true, 'message' => 'Invalid JSON response', 'raw_response' => $response_body];
        }
        
        return $result;
    }

    /**
     * Delete VA - Delete Virtual Account
     */
    public function delete_va($virtual_account_no, $partner_service_id, $customer_no, $trx_id)
    {
        $access_token = $this->get_access_token();
        
        if (!$access_token) {
            return ['error' => true, 'message' => 'Failed to get access token'];
        }

        $timestamp = $this->get_timestamp();
        $external_id = $this->generate_external_id();
        
        $body = [
            'partnerServiceId' => $partner_service_id,
            'customerNo' => $customer_no,
            'virtualAccountNo' => $virtual_account_no,
            'trxId' => $trx_id,
        ];

        $body_json = json_encode($body);
        $signature = $this->generate_signature_b2b2c($timestamp, $access_token, $body_json, 'DELETE', '/v1.0/transfer-va/delete-va');

        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer ' . $access_token,
            'X-PARTNER-ID' => $this->gateway->client_key,
            'X-EXTERNAL-ID' => $external_id,
            'X-SIGNATURE' => $signature,
        ];

        // Use cURL for DELETE request
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $this->api_url . '/v1.0/transfer-va/delete-va',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => 'DELETE',
            CURLOPT_POSTFIELDS => $body_json,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $access_token,
                'X-PARTNER-ID: ' . $this->gateway->client_key,
                'X-EXTERNAL-ID: ' . $external_id,
                'X-SIGNATURE: ' . $signature,
            ],
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_TIMEOUT => 30,
        ]);

        $response_body = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        curl_close($ch);

        if ($response_body === false) {
            $this->gateway->log('Delete VA cURL error: ' . $curl_error);
            return ['error' => true, 'message' => 'cURL error: ' . $curl_error];
        }

        $this->gateway->log('Delete VA response (HTTP ' . $http_code . '): ' . $response_body);

        $result = json_decode($response_body, true);
        
        if ($result === null) {
            return ['error' => true, 'message' => 'Invalid JSON response', 'raw_response' => $response_body];
        }
        
        return $result;
    }

    /**
     * Transaction Status Inquiry
     */
    public function inquiry_status($original_partner_reference_no, $original_reference_no = null, $service_code = '15')
    {
        $access_token = $this->get_access_token();
        
        if (!$access_token) {
            return ['error' => true, 'message' => 'Failed to get access token'];
        }

        $timestamp = $this->get_timestamp();
        $external_id = $this->generate_external_id();
        
        $body = [
            'originalPartnerReferenceNo' => $original_partner_reference_no,
            'serviceCode' => $service_code,
        ];
        
        if ($original_reference_no) {
            $body['originalReferenceNo'] = $original_reference_no;
        }

        $body_json = json_encode($body);
        $signature = $this->generate_signature_b2b2c($timestamp, $access_token, $body_json, 'POST', '/v1.0/transfer-va/status');

        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer ' . $access_token,
            'X-PARTNER-ID' => $this->gateway->client_key,
            'X-EXTERNAL-ID' => $external_id,
            'X-SIGNATURE' => $signature,
        ];

        $response = wp_remote_post($this->api_url . '/v1.0/transfer-va/status', [
            'headers' => $headers,
            'body' => $body_json,
            'timeout' => 30,
        ]);

        if (is_wp_error($response)) {
            return ['error' => true, 'message' => $response->get_error_message()];
        }

        $result = json_decode(wp_remote_retrieve_body($response), true);
        $this->gateway->log('Transaction status response: ' . wp_remote_retrieve_body($response));
        
        return $result;
    }

    /**
     * Get Report - Retrieve transaction reports
     */
    public function get_report($start_date, $end_date, $partner_service_id)
    {
        $access_token = $this->get_access_token();
        
        if (!$access_token) {
            return ['error' => true, 'message' => 'Failed to get access token'];
        }

        $timestamp = $this->get_timestamp();
        $external_id = $this->generate_external_id();
        
        $body = [
            'partnerServiceId' => $partner_service_id,
            'startDate' => $start_date,
            'endDate' => $end_date,
        ];

        $body_json = json_encode($body);
        $signature = $this->generate_signature_b2b2c($timestamp, $access_token, $body_json, 'POST', '/v1.0/report-va');

        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer ' . $access_token,
            'X-PARTNER-ID' => $this->gateway->client_key,
            'X-EXTERNAL-ID' => $external_id,
            'X-SIGNATURE' => $signature,
        ];

        $response = wp_remote_post($this->api_url . '/v1.0/report-va', [
            'headers' => $headers,
            'body' => $body_json,
            'timeout' => 30,
        ]);

        if (is_wp_error($response)) {
            return ['error' => true, 'message' => $response->get_error_message()];
        }

        $result = json_decode(wp_remote_retrieve_body($response), true);
        $this->gateway->log('Report response: ' . wp_remote_retrieve_body($response));
        
        return $result;
    }

    /**
     * Generate signature for B2B (Access Token)
     */
    protected function generate_signature_b2b($timestamp)
    {
        $string_to_sign = $this->gateway->client_key . '|' . $timestamp;
        
        $private_key = $this->load_private_key();
        if (!$private_key) {
            return '';
        }

        $signature = '';
        openssl_sign($string_to_sign, $signature, $private_key, OPENSSL_ALGO_SHA256);
        
        return base64_encode($signature);
    }

    /**
     * Generate signature for B2B2C (API calls)
     */
    protected function generate_signature_b2b2c($timestamp, $access_token, $body, $http_method, $endpoint)
    {
        $body_hash = hash('sha256', $body);
        $body_hash_lower = strtolower($body_hash);
        
        $string_to_sign = $http_method . ':' . $endpoint . ':' . $access_token . ':' . $body_hash_lower . ':' . $timestamp;
        
        // B2B2C signature uses HMAC SHA256 with client_secret, not RSA signature
        $signature = hash_hmac('sha256', $string_to_sign, $this->gateway->client_secret, true);
        
        return base64_encode($signature);
    }

    /**
     * Verify webhook signature from Ayolinx
     */
    public function verify_signature($payload, $signature)
    {
        $public_key = $this->load_ayolinx_public_key();
        if (!$public_key) {
            $this->gateway->log('Warning: Ayolinx public key not loaded for webhook verification');
            return false;
        }

        $decoded_signature = base64_decode($signature);
        $result = openssl_verify($payload, $decoded_signature, $public_key, OPENSSL_ALGO_SHA256);
        
        return $result === 1;
    }

    /**
     * Load private key
     */
    protected function load_private_key()
    {
        // Try direct content first (new method)
        if (!empty($this->gateway->private_key)) {
            $private_key_content = $this->gateway->private_key;
        }
        // Fallback to file path (backward compatibility)
        elseif (!empty($this->gateway->private_key_path) && file_exists($this->gateway->private_key_path)) {
            $private_key_content = file_get_contents($this->gateway->private_key_path);
        }
        else {
            $this->gateway->log('Private key not found (neither content nor valid path provided)');
            return false;
        }

        $key = openssl_pkey_get_private($private_key_content);
        if ($key === false) {
            $this->gateway->log('Failed to load private key. OpenSSL error: ' . openssl_error_string());
            return false;
        }
        return $key;
    }

    /**
     * Load public key (YOUR public key - for local verification if needed)
     */
    protected function load_public_key()
    {
        // Try direct content first (new method)
        if (!empty($this->gateway->public_key)) {
            $public_key_content = $this->gateway->public_key;
        }
        // Fallback to file path (backward compatibility)
        elseif (!empty($this->gateway->public_key_path) && file_exists($this->gateway->public_key_path)) {
            $public_key_content = file_get_contents($this->gateway->public_key_path);
        }
        else {
            return false;
        }

        return openssl_pkey_get_public($public_key_content);
    }

    /**
     * Load Ayolinx public key for webhook verification
     */
    protected function load_ayolinx_public_key()
    {
        // Try direct content first (new method)
        if (!empty($this->gateway->ayolinx_public_key)) {
            $public_key_content = $this->gateway->ayolinx_public_key;
        }
        // Fallback to file path (backward compatibility)
        elseif (!empty($this->gateway->ayolinx_public_key_path) && file_exists($this->gateway->ayolinx_public_key_path)) {
            $public_key_content = file_get_contents($this->gateway->ayolinx_public_key_path);
        }
        else {
            $this->gateway->log('Ayolinx public key not found (neither content nor valid path provided)');
            return false;
        }

        $public_key = openssl_pkey_get_public($public_key_content);
        
        if ($public_key === false) {
            $this->gateway->log('Failed to load Ayolinx public key. OpenSSL error: ' . openssl_error_string());
            return false;
        }
        
        return $public_key;
    }

    /**
     * Get timestamp in ISO8601 format
     */
    protected function get_timestamp()
    {
        // Use Asia/Jakarta timezone (WIB/+07:00) as Ayolinx is Indonesian payment gateway
        $timezone = new DateTimeZone('Asia/Jakarta');
        $datetime = new DateTime('now', $timezone);
        return $datetime->format('Y-m-d\TH:i:sP');
    }

    /**
     * Generate unique external ID
     */
    protected function generate_external_id()
    {
        return substr(uniqid() . bin2hex(random_bytes(8)), 0, 36);
    }

    /**
     * Sanitize customer name
     */
    protected function sanitize_name($name)
    {
        return substr(preg_replace('/[^a-zA-Z0-9\s]/', '', $name), 0, 50);
    }

    /**
     * Get payment URL (customize as needed)
     */
    protected function get_payment_url($payment_data)
    {
        // Return custom payment page or deep link
        return ''; // Implement based on your needs
    }

    /**
     * Get QR code (if available)
     */
    protected function get_qr_code($payment_data)
    {
        // Return QR code image URL if available
        return ''; // Implement based on your needs
    }
}
