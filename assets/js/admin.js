/**
 * Ayolinx Admin JavaScript
 */
(function($) {
    'use strict';

    $(document).ready(function() {
        // Copy webhook URL functionality
        $('.copy-webhook-url').on('click', function(e) {
            e.preventDefault();
            var url = $(this).data('url');
            copyToClipboard(url);
        });

        // Test connection button
        $('#ayolinx-test-connection').on('click', function(e) {
            e.preventDefault();
            testConnection();
        });

        // Validate private key path on blur
        $('input[name*="private_key_path"]').on('blur', function() {
            validateKeyPath($(this).val(), 'private');
        });

        // Show/hide fields based on environment
        $('select[name*="environment"]').on('change', function() {
            var environment = $(this).val();
            showEnvironmentNotice(environment);
        }).trigger('change');
    });

    function copyToClipboard(text) {
        if (navigator.clipboard) {
            navigator.clipboard.writeText(text).then(function() {
                showNotice('success', 'Webhook URL copied to clipboard!');
            }).catch(function() {
                fallbackCopy(text);
            });
        } else {
            fallbackCopy(text);
        }
    }

    function fallbackCopy(text) {
        var $temp = $('<input>');
        $('body').append($temp);
        $temp.val(text).select();
        document.execCommand('copy');
        $temp.remove();
        showNotice('success', 'Webhook URL copied!');
    }

    function testConnection() {
        var $button = $('#ayolinx-test-connection');
        $button.prop('disabled', true).text('Testing...');

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ayolinx_test_connection',
                nonce: ayolinx_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    showNotice('success', response.data.message);
                } else {
                    showNotice('error', response.data.message);
                }
            },
            error: function() {
                showNotice('error', 'Connection test failed');
            },
            complete: function() {
                $button.prop('disabled', false).text('Test Connection');
            }
        });
    }

    function validateKeyPath(path, type) {
        if (!path) return;

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ayolinx_validate_key',
                path: path,
                type: type,
                nonce: ayolinx_admin.nonce
            },
            success: function(response) {
                var $field = $('input[name*="' + type + '_key_path"]');
                var $row = $field.closest('tr');
                
                $row.find('.ayolinx-key-validation').remove();
                
                if (response.success) {
                    $row.append('<span class="ayolinx-key-validation" style="color: green;">✓ Valid key file</span>');
                } else {
                    $row.append('<span class="ayolinx-key-validation" style="color: red;">✗ ' + response.data.message + '</span>');
                }
            }
        });
    }

    function showEnvironmentNotice(environment) {
        $('.ayolinx-environment-notice').remove();
        
        var message = '';
        var type = 'info';
        
        if (environment === 'sandbox') {
            message = '⚠️ Sandbox mode: Use test credentials only. No real transactions will be processed.';
            type = 'warning';
        } else if (environment === 'production') {
            message = '⚠️ Production mode: Real transactions will be processed. Ensure all credentials are correct.';
            type = 'error';
        }
        
        if (message) {
            var $notice = $('<tr class="ayolinx-environment-notice"><td colspan="2"><div class="notice notice-' + type + ' inline"><p>' + message + '</p></div></td></tr>');
            $('select[name*="environment"]').closest('tr').after($notice);
        }
    }

    function showNotice(type, message) {
        var $notice = $('<div class="notice notice-' + type + ' is-dismissible"><p>' + message + '</p></div>');
        $('.wrap > h1').after($notice);
        
        setTimeout(function() {
            $notice.fadeOut(function() {
                $(this).remove();
            });
        }, 3000);
    }

})(jQuery);
