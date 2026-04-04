<?php

/**
 * Admin Order Notification Template
 *
 * @package YeeMenu
 */

if (! defined('ABSPATH')) {
    exit;
}
?>

<div id="yeemenu-admin-order-notification" class="yeemenu-notification" style="display: none;">
    <div class="yeemenu-notification-content">
        <div class="yeemenu-notification-icon">
            <span class="dashicons dashicons-cart"></span>
        </div>
        <div class="yeemenu-notification-body">
            <h4 class="yeemenu-notification-title"><?php esc_html_e('New Order Received!', 'yeemenu'); ?></h4>
            <p class="yeemenu-notification-message"></p>
            <a href="#" class="yeemenu-notification-link button button-primary"><?php esc_html_e('View Order', 'yeemenu'); ?></a>
        </div>
        <button type="button" class="yeemenu-notification-close">
            <span class="dashicons dashicons-no-alt"></span>
        </button>
    </div>
    <?php if (get_option('yeemenu_notify_admin_sound', 'yes') === 'yes') : ?>
        <?php
        $custom_sound = get_option('yeemenu_notify_admin_sound_url', ''); //phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
        $sound_url    = !empty($custom_sound) ? $custom_sound : YEEKIT_MENU_URL . 'assets/audio/notification.mp3'; //phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
        ?>
        <audio id="yeemenu-notification-sound" preload="auto">
            <source src="<?php echo esc_url($sound_url); ?>" type="audio/mpeg">
        </audio>
    <?php endif; ?>
</div>