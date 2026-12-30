<?php

/**
 * Reservation Form Template.
 *
 * Rendered by the [yeemenu_reservation] shortcode.
 *
 * Variables available:
 * @var array  $atts             Shortcode attributes (title).
 * @var array  $enabled_branches Array of enabled branches.
 * @var array  $available_days   Day names that have timings (e.g. ['Monday', 'Tuesday']).
 * @var int    $guest_max        Maximum guests allowed.
 * @var string $main_color       Plugin primary color.
 */
defined('ABSPATH') || exit;
//phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
$current_user = wp_get_current_user();
$user_first = $current_user->ID ? $current_user->first_name : '';
$user_last  = $current_user->ID ? $current_user->last_name : '';
$user_email = $current_user->ID ? $current_user->user_email : '';
$user_phone = $current_user->ID ? (string) get_user_meta($current_user->ID, 'billing_phone', true) : '';
$date_min = isset($date_min) ? $date_min : gmdate('Y-m-d', Yeemenu_Init::now());
$date_max = isset($date_max) ? $date_max : '';
$branch_count = count($enabled_branches);
?>
<div class="yeemenu-reservation-wrapper" data-available-days="<?php echo esc_attr(wp_json_encode($available_days)); ?>">
    <div class="yeemenu-reservation-card">
        <form id="yeemenu-reservation-form" class="yeemenu-reservation-form" novalidate>
            <?php wp_nonce_field('yeemenu-nonce', 'yeemenu_reservation_nonce'); ?>
            <?php if ($branch_count > 1) : ?>
                <!-- Branch -->
                <div class="yeemenu-field-group">
                    <label for="yeemenu-res-branch">
                        <?php esc_html_e('Location', 'yeemenu'); ?>
                    </label>
                    <select id="yeemenu-res-branch" name="branch" required>
                        <option value=""><?php esc_html_e('-- Choose a store --', 'yeemenu'); ?></option>
                        <?php foreach ($enabled_branches as $val => $data) : ?>
                            <option value="<?php echo esc_attr($val); ?>"
                                data-name="<?php echo esc_attr($data['name'] ?? ''); ?>"
                                data-address="<?php echo esc_attr($data['address'] ?? ''); ?>"
                                data-phone="<?php echo esc_attr($data['phone'] ?? ''); ?>"
                                data-email="<?php echo esc_attr($data['email'] ?? ''); ?>">
                                <?php echo esc_html($data['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div id="yeemenu-res-branch-detail" class="yeemenu-single-store-display yeemenu-selected-store-address-box" style="display:none;">
                        <div class="branch-card-name yeemenu-store-name">
                            <span class="material-icons-outlined yeemenu-store-name-icon">storefront</span>
                            <span class="name-text"></span>
                        </div>
                        <div class="branch-card-address yeemenu-store-address">
                        </div>
                        <div class="branch-card-phone yeemenu-store-phone" style="display:none;">
                            <span class="material-icons-outlined yeemenu-slot-info-icon">phone</span>
                            <span class="phone-text"></span>
                        </div>
                        <div class="branch-card-email yeemenu-store-email" style="display:none;">
                            <span class="material-icons-outlined yeemenu-slot-info-icon">email</span>
                            <span class="email-text"></span>
                        </div>
                    </div>
                </div>
            <?php else :
                $single_key = array_key_first($enabled_branches);
                $single_store = $enabled_branches[$single_key];
            ?>
                <input type="hidden" name="branch" value="<?php echo esc_attr($single_key); ?>">
                <div class="yeemenu-single-store-display yeemenu-selected-store-address-box">
                    <div class="branch-card-name yeemenu-store-name">
                        <span class="material-icons-outlined yeemenu-store-name-icon">storefront</span>
                        <span class="name-text"><?php echo esc_html($single_store['name']); ?></span>
                    </div>
                    <div class="branch-card-address yeemenu-store-address">
                        <?php echo wp_kses_post(nl2br($single_store['address'] ?? '')); ?>
                    </div>
                    <?php if (!empty($single_store['phone'])) : ?>
                        <div class="branch-card-phone yeemenu-store-phone" style="display: flex;">
                            <span class="material-icons-outlined yeemenu-slot-info-icon">phone</span>
                            <span class="phone-text"><?php echo esc_html($single_store['phone']); ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($single_store['email'])) : ?>
                        <div class="branch-card-email yeemenu-store-email" style="display: flex;">
                            <span class="material-icons-outlined yeemenu-slot-info-icon">email</span>
                            <span class="email-text"><?php echo esc_html($single_store['email']); ?></span>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <!-- Date & Time Row -->
            <div class="yeemenu-field-row">
                <div class="yeemenu-field-group yeemenu-field-half">
                    <label for="yeemenu-res-date">
                        <?php esc_html_e('Date', 'yeemenu'); ?>
                    </label>
                    <input type="date" id="yeemenu-res-date" name="date" required
                        min="<?php echo esc_attr($date_min); ?>" max="<?php echo esc_attr($date_max); ?>">
                </div>
                <div class="yeemenu-field-group yeemenu-field-half">
                    <label for="yeemenu-res-slot">
                        <?php esc_html_e('Time', 'yeemenu'); ?>
                    </label>
                    <select id="yeemenu-res-slot" name="slot" required disabled>
                        <option value=""><?php esc_html_e('Select date first', 'yeemenu'); ?></option>
                    </select>
                </div>
            </div>
            <!-- Guests -->
            <div class="yeemenu-field-group">
                <label>
                    <?php esc_html_e('Number of Guests', 'yeemenu'); ?>
                </label>
                <div class="yeemenu-res-guest-controls" data-guest-max="<?php echo intval($guest_max); ?>">
                    <button type="button" class="yeemenu-res-guest-btn" data-action="minus">−</button>
                    <input type="number" id="yeemenu-res-guests" name="guests" value="<?php echo esc_attr(min(2, intval($guest_max))); ?>" min="1" max="<?php echo esc_attr($guest_max); ?>" readonly>
                    <button type="button" class="yeemenu-res-guest-btn" data-action="plus">+</button>
                </div>
            </div>
            <!-- Contact Info -->
            <div class="yeemenu-field-row">
                <div class="yeemenu-field-group yeemenu-field-half">
                    <label for="yeemenu-res-first-name">
                        <?php esc_html_e('First Name', 'yeemenu'); ?>
                    </label>
                    <input type="text" id="yeemenu-res-first-name" name="first_name" required maxlength="60"
                        value="<?php echo esc_attr($user_first); ?>"
                        placeholder="<?php esc_attr_e('John', 'yeemenu'); ?>">
                </div>
                <div class="yeemenu-field-group yeemenu-field-half">
                    <label for="yeemenu-res-last-name">
                        <?php esc_html_e('Last Name', 'yeemenu'); ?>
                    </label>
                    <input type="text" id="yeemenu-res-last-name" name="last_name" required maxlength="60"
                        value="<?php echo esc_attr($user_last); ?>"
                        placeholder="<?php esc_attr_e('Doe', 'yeemenu'); ?>">
                </div>
            </div>
            <div class="yeemenu-field-row">
                <div class="yeemenu-field-group yeemenu-field-half">
                    <label for="yeemenu-res-phone">
                        <?php esc_html_e('Phone', 'yeemenu'); ?>
                    </label>
                    <input type="tel" id="yeemenu-res-phone" name="phone" required maxlength="25"
                        value="<?php echo esc_attr($user_phone); ?>"
                        placeholder="<?php esc_attr_e('+1 234 567 890', 'yeemenu'); ?>">
                </div>
            </div>
            <div class="yeemenu-field-group">
                <label for="yeemenu-res-email">
                    <?php esc_html_e('Email', 'yeemenu'); ?>
                </label>
                <input type="email" id="yeemenu-res-email" name="email" required
                    value="<?php echo esc_attr($user_email); ?>"
                    placeholder="<?php esc_attr_e('you@example.com', 'yeemenu'); ?>">
            </div>
            <!-- Notes -->
            <div class="yeemenu-field-group">
                <label for="yeemenu-res-notes">
                    <?php esc_html_e('Special Requests', 'yeemenu'); ?> <span class="yeemenu-optional">(<?php esc_html_e('optional', 'yeemenu'); ?>)</span>
                </label>
                <textarea id="yeemenu-res-notes" name="notes" rows="3" maxlength="500"
                    placeholder="<?php esc_attr_e('Allergies, birthday celebration, high chair needed...', 'yeemenu'); ?>"></textarea>
            </div>
            <!-- Notices -->
            <div id="yeemenu-reservation-notice" class="yeemenu-reservation-notice" style="display:none;"></div>
            <!-- Submit -->
            <button type="submit" id="yeemenu-res-submit" class="yeemenu-reservation-submit">
                <span class="yeemenu-res-btn-text">
                    <span class="material-icons-outlined">event_available</span>
                    <?php esc_html_e('Reserve Now', 'yeemenu'); ?>
                </span>
                <span class="wc-block-components-spinner" style="display:none;"></span>
            </button>
        </form>
        <!-- Success State -->
        <div id="yeemenu-reservation-success" class="yeemenu-reservation-success" style="display:none;">
            <div class="yeemenu-success-icon-wrap">
                <span class="material-icons-outlined yeemenu-success-icon">check_circle</span>
            </div>
            <h3 class="yeemenu-success-title"><?php esc_html_e('Reservation Confirmed!', 'yeemenu'); ?></h3>
            <p class="yeemenu-success-message"></p>
            <button type="button" class="yeemenu-reservation-new-btn">
                <span class="material-icons-outlined">add</span>
                <?php esc_html_e('Make Another Reservation', 'yeemenu'); ?>
            </button>
        </div>
    </div>
</div>
<?php //phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound 
?>