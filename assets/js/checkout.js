/**
 * Ayolinx Checkout JavaScript
 */
(function($) {
    'use strict';

    var AyolinxCheckout = {
        init: function() {
            this.bindEvents();
            this.checkPaymentStatus();
        },

        bindEvents: function() {
            // Copy VA number
            $(document).on('click', '.ayolinx-copy-button', function(e) {
                e.preventDefault();
                var text = $(this).data('copy');
                AyolinxCheckout.copyToClipboard(text);
            });

            // Payment method selection
            $(document).on('click', '.ayolinx-payment-method', function() {
                $('.ayolinx-payment-method').removeClass('selected');
                $(this).addClass('selected');
                var method = $(this).data('method');
                $('#ayolinx_payment_method').val(method);
            });
        },

        checkPaymentStatus: function() {
            if (!$('.ayolinx-payment-container').length) {
                return;
            }

            var orderId = this.getOrderIdFromUrl();
            if (!orderId) {
                return;
            }

            var checkInterval = setInterval(function() {
                $.ajax({
                    url: wc_checkout_params.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'ayolinx_check_payment_status',
                        order_id: orderId
                    },
                    success: function(response) {
                        if (response.success) {
                            if (response.data.status === 'completed') {
                                clearInterval(checkInterval);
                                AyolinxCheckout.showSuccess();
                                setTimeout(function() {
                                    window.location.href = response.data.redirect_url;
                                }, 2000);
                            } else if (response.data.status === 'failed') {
                                clearInterval(checkInterval);
                                AyolinxCheckout.showError('Payment failed');
                            }
                        }
                    }
                });
            }, 5000); // Check every 5 seconds

            // Stop checking after 30 minutes
            setTimeout(function() {
                clearInterval(checkInterval);
            }, 1800000);
        },

        getOrderIdFromUrl: function() {
            var match = window.location.href.match(/order-pay\/(\d+)/);
            return match ? match[1] : null;
        },

        copyToClipboard: function(text) {
            if (navigator.clipboard) {
                navigator.clipboard.writeText(text).then(function() {
                    AyolinxCheckout.showNotice('Copied to clipboard!');
                });
            } else {
                var $temp = $('<input>');
                $('body').append($temp);
                $temp.val(text).select();
                document.execCommand('copy');
                $temp.remove();
                AyolinxCheckout.showNotice('Copied!');
            }
        },

        showNotice: function(message) {
            var $notice = $('<div class="woocommerce-message">' + message + '</div>');
            $('.ayolinx-payment-container').prepend($notice);
            
            setTimeout(function() {
                $notice.fadeOut(function() {
                    $(this).remove();
                });
            }, 3000);
        },

        showSuccess: function() {
            $('.ayolinx-checking-status').html('✓ Payment successful! Redirecting...').css('color', 'green');
        },

        showError: function(message) {
            $('.ayolinx-checking-status').html('✗ ' + message).css('color', 'red');
        }
    };

    $(document).ready(function() {
        AyolinxCheckout.init();
    });

})(jQuery);
