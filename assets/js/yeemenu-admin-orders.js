/**
 * Admin Order Notification JavaScript
 *
 * @package YeeMenu
 */

(function ($) {
    'use strict';

    var YeeMenuAdminOrders = {
        last_id: yeemenu_admin_orders.last_id,
        poll_interval: 30000, // 30 seconds

        init: function () {
            this.container = $('#yeemenu-admin-order-notification');
            this.audio = $('#yeemenu-notification-sound')[0];
            this.closeBtn = this.container.find('.yeemenu-notification-close');

            // The buttons and filters of the orders list work with or without the new order alert.
            this.bindEvents();

            // No alert box on the page: the alert is switched off, nothing to poll for.
            if (!this.container.length) return;

            this.startPolling();
        },

        bindEvents: function () {
            var self = this;
            this.closeBtn.on('click', function () {
                self.container.fadeOut();
            });

            // Toggle custom date input visibility
            $('#yeemenu_timeslot_filter').on('change', function () {
                if ($(this).val() === 'custom') {
                    $('#yeemenu_timeslot_date').show().css('display', 'inline-block');
                } else {
                    $('#yeemenu_timeslot_date').hide();
                }
            });

            // Quick Actions AJAX
            $(document).on('click', '.yeemenu-quick-action', function (e) {
                e.preventDefault();
                var $btn = $(this);
                var orderId = $btn.data('order-id');
                var status = $btn.data('status');
                var $row = $btn.closest('tr');

                if ($btn.hasClass('working')) return;

                if (!confirm(yeemenu_admin_orders.confirm_text || 'Are you sure?')) return;

                $btn.addClass('working').prop('disabled', true);

                $.ajax({
                    url: yeemenu_admin_orders.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'yeemenu_mark_order_status',
                        nonce: yeemenu_admin_orders.nonce,
                        order_id: orderId,
                        status: status
                    },
                    success: function (response) {
                        if (response.success) {
                            $row.css('background', '#f0fdf4').fadeOut(500, function () {
                                $(this).remove();
                            });
                        } else {
                            alert(response.data.message || 'Error updating order.');
                            $btn.removeClass('working').prop('disabled', false);
                        }
                    },
                    error: function () {
                        alert('AJAX error.');
                        $btn.removeClass('working').prop('disabled', false);
                    }
                });
            });
        },

        startPolling: function () {
            var self = this;
            setInterval(function () {
                self.checkNewOrders();
            }, this.poll_interval);
        },

        checkNewOrders: function () {
            var self = this;
            $.ajax({
                url: yeemenu_admin_orders.ajax_url,
                type: 'POST',
                data: {
                    action: 'yeemenu_check_new_orders',
                    nonce: yeemenu_admin_orders.nonce,
                    last_id: self.last_id
                },
                success: function (response) {
                    if (response.success && response.data.new_order) {
                        self.last_id = response.data.last_id;
                        self.showNotification(response.data);
                    }
                }
            });
        },

        showNotification: function (data) {
            this.container.find('.yeemenu-notification-message').text(data.message);
            this.container.find('.yeemenu-notification-link').attr('href', data.order_url);
            this.container.fadeIn();

            if (this.audio) {
                this.audio.play().catch(function (error) {

                });
            }

            // Auto-hide after 10 seconds
            var self = this;
            setTimeout(function () {
                self.container.fadeOut();
            }, 10000);
        }
    };

    $(document).ready(function () {
        YeeMenuAdminOrders.init();
    });

})(jQuery);
