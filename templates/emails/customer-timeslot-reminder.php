<?php
/**
 * YeeMenu Time Slot Reminder Email - HTML Template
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

do_action('woocommerce_email_header', $email_heading, $email);
?>

<p><?php printf(
    /* translators: %s: customer first name */
    esc_html__('Hi %s,', 'yeemenu'),
    esc_html($order->get_billing_first_name())
); ?></p>

<p><?php esc_html_e('This is a friendly reminder that your order is coming up soon!', 'yeemenu'); ?></p>

<table cellspacing="0" cellpadding="8" border="0" style="width: 100%; border-collapse: collapse; margin: 20px 0;">
    <tr>
        <td style="border: 1px solid #e5e5e5; background: #f8f9fa; font-weight: 600; width: 40%;">
            <?php esc_html_e('Order Number', 'yeemenu'); ?>
        </td>
        <td style="border: 1px solid #e5e5e5;">
            #<?php echo esc_html($order->get_order_number()); ?>
        </td>
    </tr>
    <tr>
        <td style="border: 1px solid #e5e5e5; background: #f8f9fa; font-weight: 600;">
            <?php esc_html_e('Service Type', 'yeemenu'); ?>
        </td>
        <td style="border: 1px solid #e5e5e5;">
            <?php echo esc_html($service_label); ?>
        </td>
    </tr>
    <?php if (!empty($branch_name)) : ?>
    <tr>
        <td style="border: 1px solid #e5e5e5; background: #f8f9fa; font-weight: 600;">
            <?php esc_html_e('Location', 'yeemenu'); ?>
        </td>
        <td style="border: 1px solid #e5e5e5;">
            <?php echo esc_html($branch_name); ?>
        </td>
    </tr>
    <?php endif; ?>
    <tr>
        <td style="border: 1px solid #e5e5e5; background: #f8f9fa; font-weight: 600;">
            <?php esc_html_e('Time Slot', 'yeemenu'); ?>
        </td>
        <td style="border: 1px solid #e5e5e5; font-weight: 600; color: #E4002B;">
            <?php echo esc_html($timeslot); ?>
        </td>
    </tr>
</table>

<?php if ($service_type === 'dine_in') : ?>
    <p><?php esc_html_e('Please arrive on time so we can have your table ready.', 'yeemenu'); ?></p>
<?php elseif ($service_type === 'takeaway') : ?>
    <p><?php esc_html_e('Your order will be ready for pickup at the scheduled time.', 'yeemenu'); ?></p>
<?php elseif ($service_type === 'delivery') : ?>
    <p><?php esc_html_e('Your order will be delivered around the scheduled time.', 'yeemenu'); ?></p>
<?php endif; ?>

<?php if ($additional_content) : ?>
    <p><?php echo wp_kses_post(wpautop(wptexturize($additional_content))); ?></p>
<?php endif; ?>

<?php
do_action('woocommerce_email_footer', $email);
