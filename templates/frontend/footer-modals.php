<?php

/**
 * Footer Modals Template
 */

if (! defined('ABSPATH')) {
    exit;
}

//phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>
<!-- Product Quick View Modal -->
<div class="yeemenu-quickview-overlay" style="display: none;"></div>
<div class="yeemenu-quickview-modal" id="yeemenu-quickview-modal" style="display: none;">
    <div class="yeemenu-quickview-content">
        <button class="yeemenu-quickview-close">
            <span class="material-icons-outlined">close</span>
        </button>
        <div class="yeemenu-quickview-body">
            <!-- AJAX content loads here -->
        </div>
    </div>
</div>

<?php if (get_option('yeemenu_enable_service_modal', true)) : ?>
    <!-- Service Type Selection Modal -->
    <div class="yeemenu-service-overlay" id="yeemenu-service-overlay" style="display: none;"></div>
    <div class="yeemenu-service-modal" id="yeemenu-service-modal" style="display: none;">
        <div class="yeemenu-service-content">
            <button class="yeemenu-service-close" type="button" aria-label="<?php esc_attr_e('Close', 'yeemenu'); ?>">
                <span class="material-icons-outlined">close</span>
            </button>
            <h3 class="yeemenu-service-title"><?php esc_html_e('How would you like your order?', 'yeemenu'); ?></h3>
            <div class="yeemenu-service-tabs">
                <?php
                $stored_service = (WC()->session) ? WC()->session->get('yeemenu_service_type') : '';
                $stored_branch  = (WC()->session) ? WC()->session->get('yeemenu_branch') : '';
                $active_tab = !empty($stored_service) ? $stored_service : 'delivery';
                ?>
                <button class="yeemenu-service-tab <?php echo ($active_tab === 'delivery') ? 'active' : ''; ?>" data-service="delivery">
                    <span class="material-icons-outlined">two_wheeler</span>
                    <span><?php esc_html_e('Delivery', 'yeemenu'); ?></span>
                </button>
                <button class="yeemenu-service-tab <?php echo ($active_tab === 'takeaway') ? 'active' : ''; ?>" data-service="takeaway">
                    <span class="material-icons-outlined">shopping_bag</span>
                    <span><?php esc_html_e('Takeaway', 'yeemenu'); ?></span>
                </button>
                <button class="yeemenu-service-tab <?php echo ($active_tab === 'dine_in') ? 'active' : ''; ?>" data-service="dine_in">
                    <span class="material-icons-outlined">restaurant</span>
                    <span><?php esc_html_e('Dine-In', 'yeemenu'); ?></span>
                </button>
            </div>
            <div class="yeemenu-service-branch" style="<?php echo ($active_tab === 'takeaway' || $active_tab === 'dine_in') ? 'display: block;' : 'display: none;'; ?>">
                <label for="yeemenu-branch-select"><?php esc_html_e('Select Store', 'yeemenu'); ?></label>
                <select id="yeemenu-branch-select" class="yeemenu-branch-select">
                    <?php
                    $branches = get_option('yeemenu_store_branches', array());
                    $enabled_branches = array();
                    if (is_array($branches) && !empty($branches)) {
                        foreach ($branches as $index => $branch) {
                            $is_enabled = isset($branch['enabled']) ? wc_string_to_bool($branch['enabled']) : false;
                            if ($is_enabled && !empty($branch['name'])) {
                                $enabled_branches['branch_' . $index] = $branch;
                            }
                        }
                    }
                    if (empty($enabled_branches)) {
                        $store_city = get_option('woocommerce_store_city', '');
                        $store_address = get_option('woocommerce_store_address', '');
                        $fallback_name = trim($store_address . (!empty($store_city) ? ', ' . $store_city : ''));
                        $fallback_name = !empty($fallback_name) ? $fallback_name : esc_html__('Main Branch', 'yeemenu');
                        $enabled_branches['main_branch'] = array('name' => $fallback_name, 'address' => $store_address);
                    }

                    // If no branch is stored, pick the first one as default
                    if (empty($stored_branch) && !empty($enabled_branches)) {
                        $stored_branch = array_key_first($enabled_branches);
                    }

                    foreach ($enabled_branches as $val => $data) {
                        $selected = selected($stored_branch === $val, true, false);
                    ?>
                        <option value="<?php echo esc_attr($val); ?>" data-name="<?php echo esc_attr($data['name']); ?>" data-address="<?php echo esc_attr($data['address'] ?? ''); ?>" data-phone="<?php echo esc_attr($data['phone'] ?? ''); ?>" data-email="<?php echo esc_attr($data['email'] ?? ''); ?>" <?php echo esc_attr($selected); ?>><?php echo esc_html($data['name']); ?></option>
                    <?php
                    }
                    ?>
                </select>

                <!-- Inline Store Address Display -->
                <div id="yeemenu-modal-store-address" class="yeemenu-single-store-display" style="display: <?php echo !empty($stored_branch) ? 'block' : 'none'; ?>; margin-top: 16px;">
                    <?php $current_branch = $enabled_branches[$stored_branch] ?? null; ?>
                    <div class="yeemenu-store-name">
                        <span class="material-icons-outlined yeemenu-store-name-icon">storefront</span>
                        <span class="name-text"><?php echo esc_html($current_branch['name'] ?? ''); ?></span>
                    </div>
                    <div class="yeemenu-store-address branch-card-address">
                        <?php echo nl2br(esc_html($current_branch['address'] ?? '')); ?>
                    </div>
                    <div class="yeemenu-store-phone branch-card-phone" style="display: <?php echo !empty($current_branch['phone']) ? 'flex' : 'none'; ?>;">
                        <span class="material-icons-outlined yeemenu-store-contact-icon">phone</span>
                        <span class="phone-text"><?php echo esc_html($current_branch['phone'] ?? ''); ?></span>
                    </div>
                    <div class="yeemenu-store-email branch-card-email" style="display: <?php echo !empty($current_branch['email']) ? 'flex' : 'none'; ?>;">
                        <span class="material-icons-outlined yeemenu-store-contact-icon">email</span>
                        <span class="email-text"><?php echo esc_html($current_branch['email'] ?? ''); ?></span>
                    </div>
                </div>
            </div>

            <!-- Inline Delivery Notice -->
            <div class="yeemenu-delivery-notice yeemenu-modal-delivery-notice" style="<?php echo ($active_tab === 'delivery') ? 'display: block;' : 'display: none;'; ?> margin-top: 16px; margin-bottom: 0;">
                <span class="material-icons-outlined">info</span>
                <span><?php esc_html_e('Delivery address and shipping cost will be calculated at checkout.', 'yeemenu'); ?></span>
            </div>

            <button class="yeemenu-service-confirm" style="margin-top: 24px;"><?php esc_html_e('Continue', 'yeemenu'); ?></button>
        </div>
    </div>
<?php endif; ?>
<?php
//phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
