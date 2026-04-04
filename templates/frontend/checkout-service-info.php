<?php
/**
 * Checkout Service Info Template
 *
 * @var string $service_label
 * @var string $branch_name
 * @var string $slot
 * @var string $guest_count
 * @var string $service_type
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<?php if (!empty($service_type)) : ?>
    <tr class="yeemenu-checkout-service-row">
        <th><?php echo esc_html__('Service Type', 'yeemenu'); ?></th>
        <td><?php echo esc_html($service_label); ?></td>
    </tr>
<?php endif; ?>

<?php if (in_array($service_type, array('takeaway', 'dine_in')) && !empty($branch_name)) : ?>
    <tr class="yeemenu-checkout-branch-row">
        <th><?php echo esc_html__('Store Branch', 'yeemenu'); ?></th>
        <td><?php echo esc_html($branch_name); ?></td>
    </tr>
<?php endif; ?>

<?php if (!empty($slot)) : ?>
    <tr class="yeemenu-checkout-slot-row">
        <th><?php echo esc_html__('Time Slot', 'yeemenu'); ?></th>
        <td><?php echo esc_html(Yeemenu_Init::format_stored_slot($slot)); ?></td>
    </tr>
<?php endif; ?>

<?php if ($service_type === 'dine_in' && !empty($guest_count)) : ?>
    <tr class="yeemenu-checkout-guests-row">
        <th><?php echo esc_html__('Guests', 'yeemenu'); ?></th>
        <td><?php echo esc_html($guest_count); ?></td>
    </tr>
<?php endif; ?>
