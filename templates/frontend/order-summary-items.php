<?php
/**
 * Checkout Summary Items Template
 */

if (! defined('ABSPATH')) {
    exit;
}

//phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>
<tr class="yee-order-summary-row service-type">
    <th><?php esc_html_e('Service Type:', 'yeemenu'); ?></th>
    <td><strong><?php echo esc_html($service_label); ?></strong></td>
</tr>
<?php if ($service_type !== 'delivery' && !empty($branch_name) && $enabled_branches_count > 1) : ?>
    <tr class="yee-order-summary-row location">
        <th><?php esc_html_e('Location:', 'yeemenu'); ?></th>
        <td>
            <div style="font-weight: 600;"><?php echo esc_html($branch_name); ?></div>
            <?php if (!empty($branch_address)) : ?>
                <div style="font-size: 0.9em; opacity: 0.8;"><?php echo esc_html($branch_address); ?></div>
            <?php endif; ?>
            <?php if (!empty($branch_phone)) : ?>
                <div style="font-size: 0.9em; opacity: 0.8;"><?php echo esc_html($branch_phone); ?></div>
            <?php endif; ?>
            <?php if (!empty($branch_email)) : ?>
                <div style="font-size: 0.9em; opacity: 0.8;"><?php echo esc_html($branch_email); ?></div>
            <?php endif; ?>
        </td>
    </tr>
<?php endif; ?>
<?php if (!empty($slot)) : ?>
    <tr class="yee-order-summary-row time-slot">
        <th><?php esc_html_e('Preferred Time:', 'yeemenu'); ?></th>
        <td><?php echo esc_html($full_slot_display); ?></td>
    </tr>
<?php endif; ?>
<?php if ($service_type === 'dine_in' && !empty($guest_count)) : ?>
    <tr class="yee-order-summary-row guests">
        <th><?php esc_html_e('Number of Guests:', 'yeemenu'); ?></th>
        <td><?php echo esc_html($guest_count); ?></td>
    </tr>
<?php endif; ?>
<?php
//phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
