<?php
/**
 * YeeMenu Time Slot Reminder Email - Plain Text Template
 *
 * @package YeeMenu
 * @var WC_Order $order
 * @var string   $email_heading
 * @var string   $service_type
 * @var string   $service_label
 * @var string   $branch_name
 * @var string   $timeslot
 * @var string   $additional_content
 * @var bool     $sent_to_admin
 * @var bool     $plain_text
 * @var WC_Email $email
 */

if (! defined('ABSPATH')) {
    exit;
}

echo "=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=\n";
echo esc_html(wp_strip_all_tags($email_heading));
echo "\n=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=\n\n";

printf(
    /* translators: %s: customer first name */
    esc_html__('Hi %s,', 'yeemenu'),
    esc_html($order->get_billing_first_name())
);
echo "\n\n";

echo esc_html__('This is a friendly reminder that your order is coming up soon!', 'yeemenu') . "\n\n";

echo esc_html__('Order Number', 'yeemenu') . ': #' . esc_html($order->get_order_number()) . "\n";
echo esc_html__('Service Type', 'yeemenu') . ': ' . esc_html($service_label) . "\n";

if (!empty($branch_name)) {
    echo esc_html__('Location', 'yeemenu') . ': ' . esc_html($branch_name) . "\n";
}

echo esc_html__('Time Slot', 'yeemenu') . ': ' . esc_html($timeslot) . "\n\n";

if ($service_type === 'dine_in') {
    echo esc_html__('Please arrive on time so we can have your table ready.', 'yeemenu') . "\n\n";
} elseif ($service_type === 'takeaway') {
    echo esc_html__('Your order will be ready for pickup at the scheduled time.', 'yeemenu') . "\n\n";
} elseif ($service_type === 'delivery') {
    echo esc_html__('Your order will be delivered around the scheduled time.', 'yeemenu') . "\n\n";
}

if ($additional_content) {
    echo esc_html(wp_strip_all_tags(wptexturize($additional_content))) . "\n\n";
}

echo wp_kses_post(apply_filters('woocommerce_email_footer_text', get_option('woocommerce_email_footer_text')));
