<?php

/**
 * Checkout Preferences Template
 */

if (!defined('ABSPATH')) {
    exit;
}

//phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>
<div class="yeemenu-checkout-fallback-container">
    <!-- 1. Summary View (Shown if selection exists) -->
    <div id="yeemenu-checkout-summary-view"
        style="display: <?php echo esc_attr($has_selection ? 'block' : 'none'); ?>;">
        <div class="yeemenu-checkout-summary-view-inner">
            <div class="yeemenu-checkout-summary-view-inner-header">
                <span class="material-icons-outlined">check_circle</span>
                <h3><?php esc_html_e('Your Order Preferences', 'yeemenu'); ?></h3>
            </div>
            <button type="button" class="button yeemenu-checkout-edit-btn">
                <span class="material-icons-outlined">edit</span>
                <?php esc_html_e('Edit', 'yeemenu'); ?>
            </button>
        </div>
        <div class="yeemenu-checkout-summary-view-content">
            <div>
                <label class="yeemenu-checkout-label"><?php esc_html_e('Service', 'yeemenu'); ?></label>
                <span class="yeemenu-checkout-value highlight"><?php echo esc_html($service_label); ?></span>
            </div>
            <?php if (!empty($branch_name)): ?>
                <div>
                    <label class="yeemenu-checkout-label"><?php esc_html_e('Location', 'yeemenu'); ?></label>
                    <span class="yeemenu-checkout-value"><?php echo esc_html($branch_name); ?></span>
                </div>
            <?php endif; ?>
            <?php if (!empty($stored_slot)): ?>
                <div>
                    <label class="yeemenu-checkout-label"><?php esc_html_e('Time', 'yeemenu'); ?></label>
                    <span
                        class="yeemenu-checkout-value"><?php echo esc_html(Yeemenu_Init::format_stored_slot($stored_slot)); ?></span>
                </div>
            <?php endif; ?>
            <?php if ($stored_service === 'dine_in' && !empty($stored_guests)): ?>
                <div>
                    <label class="yeemenu-checkout-label"><?php esc_html_e('Guests', 'yeemenu'); ?></label>
                    <span class="yeemenu-checkout-value"><?php echo esc_html($stored_guests); ?></span>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <!-- 2. Editable Form (Shown if no selection or Edit clicked) -->
    <div id="yeemenu-checkout-edit-view" style="display: <?php echo $has_selection ? 'none' : 'block'; ?>;">
        <div class="yeemenu-checkout-header-wrapper">
            <div>
                <div class="yeemenu-checkout-header-info">
                    <span class="material-icons-outlined">info</span>
                    <h3><?php esc_html_e('Complete Your Order Details', 'yeemenu'); ?></h3>
                </div>
                <p class="yeemenu-checkout-header-desc">
                    <?php esc_html_e('Please select how you would like to receive your order.', 'yeemenu'); ?>
                </p>
            </div>
            <?php if ($has_selection): ?>
                <button type="button"
                    class="button-link yeemenu-checkout-cancel-btn yeemenu-text-error"><?php esc_html_e('Cancel', 'yeemenu'); ?></button>
            <?php endif; ?>
        </div>
        <div class="yeemenu-cart-service-selector yeemenu-checkout-selector">
            <div class="yeemenu-service-tabs yeemenu-flex-gap yeemenu-mb-20">
                <?php
                $first_active_set = false;
                ?>
                <?php if (get_option('yeemenu_enable_delivery', true)): ?>
                    <?php $is_active = ($stored_service === 'delivery' || (!$stored_service && !$first_active_set)) ? 'active' : ''; ?>
                    <button type="button" class="yeemenu-service-tab <?php echo esc_attr($is_active); ?>"
                        data-service="delivery">
                        <span class="material-icons-outlined">two_wheeler</span>
                        <span class="yeemenu-font-600"><?php esc_html_e('Delivery', 'yeemenu'); ?></span>
                    </button>
                    <?php if ($is_active)
                        $first_active_set = true; ?>
                <?php endif; ?>
                <?php if (get_option('yeemenu_enable_takeaway', true)): ?>
                    <?php $is_active = ($stored_service === 'takeaway' || (!$stored_service && !$first_active_set)) ? 'active' : ''; ?>
                    <button type="button" class="yeemenu-service-tab <?php echo esc_attr($is_active); ?>"
                        data-service="takeaway">
                        <span class="material-icons-outlined">shopping_bag</span>
                        <span class="yeemenu-font-600"><?php esc_html_e('Takeaway', 'yeemenu'); ?></span>
                    </button>
                    <?php if ($is_active)
                        $first_active_set = true; ?>
                <?php endif; ?>
                <?php if (get_option('yeemenu_enable_dinein', true)): ?>
                    <?php $is_active = ($stored_service === 'dine_in' || (!$stored_service && !$first_active_set)) ? 'active' : ''; ?>
                    <button type="button" class="yeemenu-service-tab <?php echo esc_attr($is_active); ?>"
                        data-service="dine_in">
                        <span class="material-icons-outlined">restaurant</span>
                        <span class="yeemenu-font-600"><?php esc_html_e('Dine-In', 'yeemenu'); ?></span>
                    </button>
                    <?php if ($is_active)
                        $first_active_set = true; ?>
                <?php endif; ?>
            </div>
            <div class="yeemenu-delivery-notice yeemenu-mb-20"
                style="display: <?php echo ($stored_service === 'delivery' || !$stored_service) ? 'block' : 'none'; ?>;">
                <div class="yeemenu-delivery-notice-inner">
                    <span class="material-icons-outlined yeemenu-delivery-notice-icon">local_shipping</span>
                    <span><?php esc_html_e('Delivery address and shipping cost will be calculated below.', 'yeemenu'); ?></span>
                </div>
            </div>
            <div class="yeemenu-checkout-grid">
                <!-- Branch Selection -->
                <?php $branch_display = ($stored_service === 'takeaway' || $stored_service === 'dine_in') ? 'block' : 'none'; ?>
                <div class="yeemenu-cart-service-branch" style="display: <?php echo esc_attr($branch_display); ?>;">
                    <label
                        class="yeemenu-checkout-field-label"><?php esc_html_e('Store Location', 'yeemenu'); ?></label>
                    <?php
                    $branches = get_option('yeemenu_store_branches', array());
                    $enabled_branches = array();
                    if (is_array($branches)) {
                        foreach ($branches as $idx => $br) {
                            if (isset($br['enabled']) && $br['enabled'] === 'yes') {
                                $val = 'branch_' . $idx;
                                $enabled_branches[$val] = $br;
                            }
                        }
                    }
                    if (empty($enabled_branches)) {
                        $enabled_branches['main_branch'] = array('name' => __('Main Branch', 'yeemenu'), 'address' => '');
                    }
                    ?>
                    <select id="yeemenu-checkout-branch-select"
                        class="yeemenu-cart-branch-select yeemenu-checkout-select">
                        <option value=""><?php esc_html_e('-- Choose a store --', 'yeemenu'); ?></option>
                        <?php foreach ($enabled_branches as $val => $data): ?>
                            <option value="<?php echo esc_attr($val); ?>" data-name="<?php echo esc_attr($data['name']); ?>"
                                data-address="<?php echo esc_attr($data['address'] ?? ''); ?>"
                                data-phone="<?php echo esc_attr($data['phone'] ?? ''); ?>"
                                data-email="<?php echo esc_attr($data['email'] ?? ''); ?>" <?php selected($stored_branch, $val); ?>>
                                <?php echo esc_html($data['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div id="yeemenu-selected-store-address" class="yeemenu-single-store-display"
                        style="display: <?php echo !empty($stored_branch) ? 'block' : 'none'; ?>;">
                        <?php
                        $current_branch = $enabled_branches[$stored_branch] ?? null;
                        ?>
                        <div class="yeemenu-store-name">
                            <span class="material-icons-outlined yeemenu-store-name-icon">storefront</span>
                            <span class="name-text"><?php echo esc_html($current_branch['name'] ?? ''); ?></span>
                        </div>
                        <div class="yeemenu-store-address branch-card-address">
                            <?php echo nl2br(esc_html($current_branch['address'] ?? '')); ?>
                        </div>
                        <div class="yeemenu-store-phone branch-card-phone"
                            style="display: <?php echo !empty($current_branch['phone']) ? 'flex' : 'none'; ?>;">
                            <span class="material-icons-outlined yeemenu-store-contact-icon">phone</span>
                            <span class="phone-text"><?php echo esc_html($current_branch['phone'] ?? ''); ?></span>
                        </div>
                        <div class="yeemenu-store-email branch-card-email"
                            style="display: <?php echo !empty($current_branch['email']) ? 'flex' : 'none'; ?>;">
                            <span class="material-icons-outlined yeemenu-store-contact-icon">email</span>
                            <span class="email-text"><?php echo esc_html($current_branch['email'] ?? ''); ?></span>
                        </div>
                    </div>
                </div>
                <!-- Time Slot -->
                <div class="yeemenu-cart-slot-time">
                    <label
                        class="yeemenu-checkout-field-label"><?php esc_html_e('Preferred Time Slot', 'yeemenu'); ?></label>
                    <?php $slots = Yeemenu_Init::get_all_available_slots(); ?>
                    <select id="yeemenu-checkout-slot-select" class="yeemenu-cart-slot-select yeemenu-checkout-select">
                        <option value=""><?php esc_html_e('-- Select a time slot --', 'yeemenu'); ?></option>
                        <?php foreach ($slots as $val => $label): ?>
                            <option value="<?php echo esc_attr($val); ?>" <?php selected($stored_slot, $val); ?>>
                                <?php echo esc_html($label); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <!-- Guest Count -->
                <?php if (get_option('yeemenu_dinein_guest_count', 'yes') == 'yes'): ?>
                    <?php $guest_display = ($stored_service === 'dine_in') ? 'block' : 'none'; ?>
                    <div class="yeemenu-guest-count-wrapper" style="display: <?php echo esc_attr($guest_display); ?>;">
                        <label
                            class="yeemenu-checkout-field-label"><?php esc_html_e('Number of Guests', 'yeemenu'); ?></label>
                        <div class="yeemenu-guest-controls">
                            <a href="#" class="yeemenu-guest-btn yeemenu-guest-minus">-</a>
                            <input type="number" id="yeemenu-checkout-guest-count" class="yeemenu-guest-count-input"
                                value="<?php echo esc_attr($stored_guests); ?>" min="1" max="20" readonly>
                            <a href="#" class="yeemenu-guest-btn yeemenu-guest-plus">+</a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php
//phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
