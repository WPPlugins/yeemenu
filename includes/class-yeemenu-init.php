<?php

/**
 * Yeekit Menu Init.
 */
if (!defined('ABSPATH')) {
    exit;
}
/**
 * Initialization class.
 */
class Yeemenu_Init
{
    /**
     * Init function.
     */
    public static function init()
    {
        self::includes();
        self::init_hooks();
    }
    /**
     * Include necessary files.
     */
    private static function includes()
    {
        require_once YEEKIT_MENU_PATH . 'includes/class-yeemenu-shortcode.php';
        require_once YEEKIT_MENU_PATH . 'includes/class-yeemenu-reservation.php';
        Yeemenu_Reservation::init();
        if (is_admin()) {
            require_once YEEKIT_MENU_PATH . 'includes/admin/class-yeemenu-product-addons.php';
        }
    }
    /**
     * Hook into actions and filters.
     */
    private static function init_hooks()
    {
        add_action('wp_enqueue_scripts', array(__CLASS__, 'enqueue_frontend_scripts'));
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue_admin_scripts'), 99);
        // Admin notifications

        // AJAX endpoints for filtering products
        add_action('wp_ajax_yeemenu_filter_products', array(__CLASS__, 'ajax_filter_products'));
        add_action('wp_ajax_nopriv_yeemenu_filter_products', array(__CLASS__, 'ajax_filter_products'));
        // AJAX Quickview
        add_action('wp_ajax_yeemenu_quickview', array(__CLASS__, 'ajax_quickview'));
        add_action('wp_ajax_nopriv_yeemenu_quickview', array(__CLASS__, 'ajax_quickview'));
        // Custom AJAX Add to Cart (for variations specifically)
        add_action('wp_ajax_yeemenu_add_to_cart', array(__CLASS__, 'ajax_add_to_cart'));
        add_action('wp_ajax_nopriv_yeemenu_add_to_cart', array(__CLASS__, 'ajax_add_to_cart'));
        // Add Tip via AJAX
        add_action('wp_ajax_yeemenu_add_tip', array(__CLASS__, 'ajax_add_tip'));
        add_action('wp_ajax_nopriv_yeemenu_add_tip', array(__CLASS__, 'ajax_add_tip'));
        // Sync Session via AJAX
        add_action('wp_ajax_yeemenu_sync_session', array(__CLASS__, 'ajax_sync_session'));
        add_action('wp_ajax_nopriv_yeemenu_sync_session', array(__CLASS__, 'ajax_sync_session'));
        // Save Order Note via AJAX
        add_action('wp_ajax_yeemenu_save_note', array(__CLASS__, 'ajax_save_note'));
        add_action('wp_ajax_nopriv_yeemenu_save_note', array(__CLASS__, 'ajax_save_note'));
        // Calculate Fees (for adding tips)
        add_action('woocommerce_cart_calculate_fees', array(__CLASS__, 'add_tip_fee'), 10, 1);
        // Override WooCommerce templates
        add_filter('wc_get_template', array(__CLASS__, 'locate_woocommerce_template'), 999, 5);
        // Prevent add to cart if restaurant is closed
        add_filter('woocommerce_is_purchasable', array(__CLASS__, 'check_restaurant_is_open'), 10, 2);
        // Service Selection at Checkout
        add_action('woocommerce_review_order_before_shipping', array(__CLASS__, 'render_checkout_service_info'));
        add_action('woocommerce_checkout_process', array(__CLASS__, 'validate_checkout_service_info'));
        add_action('woocommerce_checkout_update_order_meta', array(__CLASS__, 'save_checkout_service_info'));
        // Hide Shipping for Takeaway/Dine-In
        add_filter('woocommerce_cart_needs_shipping', array(__CLASS__, 'maybe_disable_shipping'));
        // Default checkout notes handled via service meta
        // Pre-order: blocks checkout support
        add_action('woocommerce_store_api_checkout_update_order_meta', array(__CLASS__, 'save_preorder_from_request'));
        add_action('woocommerce_checkout_order_processed', array(__CLASS__, 'migrate_cookie_to_user_meta'));
        add_action('template_redirect', array(__CLASS__, 'restore_customer_preferences'), 5);
        add_action('woocommerce_review_order_after_cart_contents', array(__CLASS__, 'yee_add_text_under_subtotal'));
        add_action('woocommerce_checkout_before_order_review_heading', array(__CLASS__, 'render_checkout_fallback_selection'), 5);
        // Display Order Details in Frontend & Backend
        add_action('woocommerce_process_shop_order_meta', array(__CLASS__, 'save_admin_order_service_details'), 10, 1);
        self::register_display_hooks();
        // Initialization tasks
        // plugin_activated is called via register_activation_hook in yeemenu.php
        // Custom Add-ons Hooks
        add_action('woocommerce_before_calculate_totals', array(__CLASS__, 'calculate_cart_totals_addons'), 10, 1);
        add_filter('woocommerce_get_item_data', array(__CLASS__, 'display_cart_item_addons'), 10, 2);
        add_action('woocommerce_checkout_create_order_line_item', array(__CLASS__, 'save_addons_to_order_items'), 10, 4);
        add_action('woocommerce_store_api_checkout_order_processed', array(__CLASS__, 'clear_data_after_order'), 15, 1);
        // Render Modals in Footer to avoid clipping in shortcodes
        add_action('wp_footer', array(__CLASS__, 'render_modals_in_footer'));
        //note
        add_filter('woocommerce_checkout_get_value', array(__CLASS__, 'get_checkout_note'), 10, 2);

        // Custom Order Status for Reservations
        add_action('init', array(__CLASS__, 'register_reservation_order_status'));
        add_filter('wc_order_statuses', array(__CLASS__, 'add_reservation_to_order_statuses'));

        // Register Custom Emails
        add_filter('woocommerce_email_classes', array(__CLASS__, 'register_custom_emails'));
        // Register Custom Status Transitions for Email System
        add_filter('woocommerce_email_actions', array(__CLASS__, 'register_reservation_email_actions'));

        if (is_admin()) {
            Yeemenu_Product_Addons::init();
        }
    }

    public static function get_checkout_note($value, $key)
    {

        if ($key === 'order_comments') {
            $note = WC()->session->get('yeemenu_order_note');
            if (!empty($note)) {
                return $note;
            }
        }
        return $value;
    }

    /**
     * Register custom order status for Table Reservations.
     */
    public static function register_reservation_order_status()
    {
        register_post_status('wc-yee-reservation', array(
            'label' => _x('Reservation', 'Order status', 'yeemenu'),
            'public' => true,
            'exclude_from_search' => false,
            'show_in_admin_all_list' => true,
            'show_in_admin_status_list' => true,
            /* translators: %s: number of orders */
            'label_count' => _n_noop('Reservation <span class="count">(%s)</span>', 'Reservations <span class="count">(%s)</span>', 'yeemenu')
        ));

        register_post_status('wc-yee-confirmed', array(
            'label' => _x('Confirmed Booking', 'Order status', 'yeemenu'),
            'public' => true,
            'exclude_from_search' => false,
            'show_in_admin_all_list' => true,
            'show_in_admin_status_list' => true,
            /* translators: %s: number of orders */
            'label_count' => _n_noop('Confirmed Booking <span class="count">(%s)</span>', 'Confirmed Bookings <span class="count">(%s)</span>', 'yeemenu')
        ));
    }

    /**
     * Add custom order status to WooCommerce dropdowns.
     */
    public static function add_reservation_to_order_statuses($order_statuses)
    {
        $new_statuses = array();
        foreach ($order_statuses as $key => $status) {
            $new_statuses[$key] = $status;
            if ('wc-processing' === $key) {
                // Insert right after processing
                $new_statuses['wc-yee-reservation'] = _x('Reservation', 'Order status', 'yeemenu');
                $new_statuses['wc-yee-confirmed'] = _x('Confirmed Booking', 'Order status', 'yeemenu');
            }
        }
        return $new_statuses;
    }

    /**
     * Register Custom WooCommerce Emails
     */
    public static function register_custom_emails($email_classes)
    {
        require_once YEEKIT_MENU_PATH . 'includes/emails/class-yeemenu-email-new-reservation.php';
        require_once YEEKIT_MENU_PATH . 'includes/emails/class-yeemenu-email-reservation-confirmed.php';

        $email_classes['Yeemenu_Email_New_Reservation'] = new Yeemenu_Email_New_Reservation();
        $email_classes['Yeemenu_Email_Reservation_Confirmed'] = new Yeemenu_Email_Reservation_Confirmed();

        return $email_classes;
    }

    /**
     * Register custom order status transitions so WooCommerce fires _notification hooks.
     *
     * @param array $actions Existing email actions.
     * @return array
     */
    public static function register_reservation_email_actions($actions)
    {
        $actions[] = 'woocommerce_order_status_pending_to_yee-reservation';
        $actions[] = 'woocommerce_order_status_yee-reservation_to_yee-confirmed';
        $actions[] = 'woocommerce_order_status_yee-reservation_to_processing';
        return $actions;
    }

    public static function yee_add_text_under_subtotal()
    {
        if (!WC()->session)
            return;
        $service_type = WC()->session->get('yeemenu_service_type');
        $branch_id = WC()->session->get('yeemenu_branch');
        $slot = WC()->session->get('yeemenu_preorder_slot');
        $guest_count = WC()->session->get('yeemenu_guest_count');
        if (empty($service_type))
            return;
        $service_label = '';
        switch ($service_type) {
            case 'delivery':
                $service_label = __('Delivery', 'yeemenu');
                break;
            case 'takeaway':
                $service_label = __('Takeaway', 'yeemenu');
                break;
            case 'dine_in':
                $service_label = __('Dine-In', 'yeemenu');
                break;
        }
        $branch_name = '';
        $branch_email = '';
        $branch_phone = '';
        $branch_address = '';
        $branches = get_option('yeemenu_store_branches', array());
        $enabled_branches_count = 0;
        if (is_array($branches)) {
            foreach ($branches as $b) {
                if (isset($b['enabled']) && $b['enabled'] === 'yes') {
                    $enabled_branches_count++;
                }
            }
        }
        if (!empty($branch_id)) {
            if ($branch_id === 'main_branch') {
                $store_city = get_option('woocommerce_store_city', '');
                $store_address = get_option('woocommerce_store_address', '');
                $branch_name = trim($store_address . (!empty($store_city) ? ', ' . $store_city : ''));
                $branch_address = $branch_name;
                if (empty($branch_name)) {
                    $branch_name = __('Main Branch', 'yeemenu');
                }
            } else {
                $index = str_replace('branch_', '', $branch_id);
                if (isset($branches[$index])) {
                    $branch_name = $branches[$index]['name'];
                    $branch_email = $branches[$index]['email'] ?? '';
                    $branch_phone = $branches[$index]['phone'] ?? '';
                    $branch_address = $branches[$index]['address'] ?? '';
                }
            }
        }
        $full_slot_display = !empty($selected_day_string) ? $selected_day_string . ' - ' . $slot : $slot;
        $template = YEEKIT_MENU_PATH . 'templates/frontend/order-summary-items.php';
        if (file_exists($template)) {
            include $template;
        }
    }
    /**
     * AJAX Endpoint to Sync Service Type, Branch, and Slot into WC Session
     */
    public static function ajax_sync_session()
    {
        check_ajax_referer('yeemenu-nonce', 'nonce');
        $service_type = isset($_POST['service_type']) ? sanitize_text_field(wp_unslash($_POST['service_type'])) : '';
        $branch = isset($_POST['branch']) ? sanitize_text_field(wp_unslash($_POST['branch'])) : '';
        $slot = isset($_POST['slot']) ? sanitize_text_field(wp_unslash($_POST['slot'])) : '';
        $guest_count = isset($_POST['guest_count']) ? sanitize_text_field(wp_unslash($_POST['guest_count'])) : '';
        $order_note = isset($_POST['order_note']) ? sanitize_textarea_field(wp_unslash($_POST['order_note'])) : '';
        if (WC()->session) {
            WC()->session->set('yeemenu_service_type', $service_type);
            WC()->session->set('yeemenu_branch', $branch);
            WC()->session->set('yeemenu_preorder_slot', $slot);
            WC()->session->set('yeemenu_guest_count', $guest_count);
            WC()->session->set('yeemenu_order_note', $order_note);
            // Persist to User Meta if logged in
            if (is_user_logged_in()) {
                $user_id = get_current_user_id();
                update_user_meta($user_id, 'yeemenu_customer_preferences', array(
                    'service_type' => $service_type,
                    'branch' => $branch,
                    'slot' => $slot,
                    'guest_count' => $guest_count,
                    'order_note' => $order_note,
                ));
            }
        }
        wp_send_json_success();
    }
    /**
     * Restore Customer Preferences from User Meta or Cookie into WC Session.
     */
    public static function restore_customer_preferences()
    {
        if (!WC()->session || !is_object(WC()->session)) {
            return;
        }
        // Only restore if session is currently empty of our keys
        if (!empty(WC()->session->get('yeemenu_service_type'))) {
            return;
        }
        $prefs = array();
        // 1. Try User Meta first
        if (is_user_logged_in()) {
            $user_id = get_current_user_id();
            $meta_prefs = get_user_meta($user_id, 'yeemenu_customer_preferences', true);
            if (is_array($meta_prefs)) {
                $prefs = $meta_prefs;
            }
        }
        // 2. Try Cookie if meta is empty or not logged in
        if (empty($prefs) && isset($_COOKIE['yeemenu_preferences'])) {
            $cookie_data = json_decode(wp_unslash($_COOKIE['yeemenu_preferences']), true); //phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
            if (is_array($cookie_data)) {
                $prefs = map_deep($cookie_data, 'sanitize_text_field');
            }
        }
        if (!empty($prefs)) {
            if (isset($prefs['service_type']))
                WC()->session->set('yeemenu_service_type', $prefs['service_type']);
            if (isset($prefs['branch']))
                WC()->session->set('yeemenu_branch', $prefs['branch']);
            if (isset($prefs['slot']))
                WC()->session->set('yeemenu_preorder_slot', $prefs['slot']);
            if (isset($prefs['guest_count']))
                WC()->session->set('yeemenu_guest_count', $prefs['guest_count']);
        }
    }
    /**
     * Migrate Cookie preferences to User Meta on Order Processed.
     * 
     * @param int $order_id The Order ID.
     */
    public static function migrate_cookie_to_user_meta($order_id)
    {
        $order = wc_get_order($order_id);
        if (!$order) {
            return;
        }
        $user_id = $order->get_user_id();
        if (!$user_id && is_user_logged_in()) {
            $user_id = get_current_user_id();
        }
        if ($user_id && isset($_COOKIE['yeemenu_preferences'])) {
            $cookie_data = json_decode(wp_unslash($_COOKIE['yeemenu_preferences']), true); //phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
            if (is_array($cookie_data)) {
                $cookie_data = map_deep($cookie_data, 'sanitize_text_field');
                update_user_meta($user_id, 'yeemenu_customer_preferences', $cookie_data);
            }
        }
    }
    public static function render_checkout_fallback_selection()
    {
        if (!WC()->session)
            return;
        $stored_service = WC()->session->get('yeemenu_service_type');
        $stored_branch = WC()->session->get('yeemenu_branch');
        $stored_slot = WC()->session->get('yeemenu_preorder_slot');
        $stored_guests = WC()->session->get('yeemenu_guest_count') ?: '1';
        $has_selection = !empty($stored_service);
        // Prepare labels for summary
        $service_labels = array(
            'delivery' => __('Delivery', 'yeemenu'),
            'takeaway' => __('Takeaway', 'yeemenu'),
            'dine_in' => __('Dine-In', 'yeemenu'),
        );
        $service_label = $service_labels[$stored_service] ?? $stored_service;
        $branch_name = '';
        if (!empty($stored_branch)) {
            $branches = get_option('yeemenu_store_branches', array());
            if ($stored_branch === 'main_branch') {
                $branch_name = __('Main Branch', 'yeemenu');
            } else {
                $idx = str_replace('branch_', '', $stored_branch);
                $branch_name = $branches[$idx]['name'] ?? $stored_branch;
            }
        }
        // Reuse the mini-cart structure but in a standard checkout banner style
        $template = YEEKIT_MENU_PATH . 'templates/frontend/checkout-preferences.php';
        if (file_exists($template)) {
            include $template;
        }
    }
    /**
     * Clear YeeMenu selections from Session, User Meta and Cookies after order completion.
     */
    public static function clear_data_after_order($order_id)
    {

        // 1. Clear Backend Session
        if (WC()->session) {
            $keys_to_clear = array(
                'yeemenu_service_type',
                'yeemenu_branch',
                'yeemenu_preorder_slot',
                'yeemenu_guest_count',
                'yeemenu_order_note',
                'yeemenu_tip_amount'
            );
            foreach ($keys_to_clear as $key) {
                WC()->session->set($key, null);
            }
        }
        $user_id = 0;
        $order = wc_get_order($order_id);
        if ($order) {
            $user_id = $order->get_user_id();
        }
        if (!$user_id && is_user_logged_in()) {
            $user_id = get_current_user_id();
        }
        if ($user_id) {
            delete_user_meta($user_id, 'yeemenu_customer_preferences');
        }
        // 3. Clear Cookies
        setcookie('yeemenu_preferences', '', time() - 3600, COOKIEPATH, COOKIE_DOMAIN);
    }
    /**
     * Handle AJAX Save Note request.
     */
    public static function ajax_save_note()
    {
        check_ajax_referer('yeemenu-nonce', 'nonce');
        $note = isset($_POST['order_note']) ? sanitize_textarea_field(wp_unslash($_POST['order_note'])) : '';
        if (WC()->session) {
            WC()->session->set('yeemenu_order_note', $note);
        }
        wp_send_json_success();
    }
    /**
     * Disable Shipping entirely if Service Type is takeaway or dine_in
     */
    public static function maybe_disable_shipping($needs_shipping)
    {
        if (WC()->session) {
            $service = WC()->session->get('yeemenu_service_type');
            if ($service === 'takeaway' || $service === 'dine_in') {
                return false;
            }
        }
        return $needs_shipping;
    }
    /**
     * Check if the restaurant is currently open based on settings.
     *
     * @param bool $is_purchasable Original purchasable status.
     * @param WC_Product $product The product object.
     * @return bool
     */
    public static function check_restaurant_is_open($is_purchasable, $product)
    {
        // If it's not purchasable to begin with, leave it alone.
        if (!$is_purchasable) {
            return false;
        }
        // Pre-order mode: allow purchase at any time — slot selection is required at checkout.
        if (get_option('yeemenu_allow_preorder', 'yes') === 'yes') {
            return true;
        }

        return self::is_restaurant_open_timer();
    }

    /**
     * Internal helper to check if the restaurant is currently within open hours.
     *
     * @return bool
     */
    private static function is_restaurant_open_timer()
    {
        $timings = get_option('yeemenu_restaurant_timings', self::get_default_restaurant_timings());
        if (empty($timings)) {
            return true; // If no timings are set, assume always open.
        }
        $slot_duration = intval(get_option('yeemenu_slot_duration', 60));
        $current_timestamp = current_time('timestamp');
        $current_day_name = date_i18n('l', $current_timestamp); // e.g., 'Monday'
        $current_minutes = intval(date_i18n('H', $current_timestamp)) * 60 + intval(date_i18n('i', $current_timestamp));

        // New keyed-by-day format
        if (isset($timings[$current_day_name]) && is_array($timings[$current_day_name])) {
            $day_data = $timings[$current_day_name];
            if (!empty($day_data['closed'])) {
                return false;
            }
            $slots = isset($day_data['slots']) ? $day_data['slots'] : $day_data;
            foreach ($slots as $slot) {
                if (empty($slot['open']) || empty($slot['close'])) {
                    continue;
                }
                $open_parts = explode(':', $slot['open']);
                $close_parts = explode(':', $slot['close']);
                $open_minutes = intval($open_parts[0]) * 60 + intval($open_parts[1] ?? 0);
                $close_minutes = intval($close_parts[0]) * 60 + intval($close_parts[1] ?? 0);
                if ($current_minutes >= $open_minutes && ($current_minutes + $slot_duration) <= $close_minutes) {
                    return true;
                }
            }
        } else {
            // Legacy flat format fallback
            foreach ($timings as $timing) {
                if (empty($timing['days']) || empty($timing['open']) || empty($timing['close'])) {
                    continue;
                }
                if (strcasecmp($timing['days'], $current_day_name) === 0) {
                    $open_parts = explode(':', $timing['open']);
                    $close_parts = explode(':', $timing['close']);
                    $open_minutes = intval($open_parts[0]) * 60 + intval($open_parts[1] ?? 0);
                    $close_minutes = intval($close_parts[0]) * 60 + intval($close_parts[1] ?? 0);
                    if ($current_minutes >= $open_minutes && ($current_minutes + $slot_duration) <= $close_minutes) {
                        return true;
                    }
                }
            }
        }
        return false;
    }

    /**
     * Get the current restaurant status for display.
     *
     * @return string 'open', 'pre-order', or 'closed'
     */
    public static function get_restaurant_status()
    {
        if (self::is_restaurant_open_timer()) {
            return 'open';
        }

        if (get_option('yeemenu_allow_preorder', 'yes') === 'yes') {
            return 'pre-order';
        }

        return 'closed';
    }
    /**
     * Helper: Get all available time slots and metadata (is_future, day_string).
     */
    public static function get_checkout_slots_data()
    {
        $timings = get_option('yeemenu_restaurant_timings', self::get_default_restaurant_timings());
        $duration = intval(get_option('yeemenu_slot_duration', 60));
        $time_format = get_option('time_format', 'H:i');
        $date_format = get_option('date_format', 'l, F j, Y');
        $slots = array();
        $current_timestamp_base = current_time('timestamp');
        $allow_preorder = get_option('yeemenu_allow_preorder', 'yes');
        $max_search_days = $allow_preorder ? 7 : 1;
        $info = array(
            'slots' => array(),
            'is_future' => false,
            'day_string' => ''
        );
        // Loop through today and up to 6 days in the future
        for ($i = 0; $i < $max_search_days; $i++) {
            $check_timestamp = $current_timestamp_base + ($i * 86400);
            $check_day = date_i18n('l', $check_timestamp);
            $date_str = date_i18n($date_format, $check_timestamp);
            if (isset($timings[$check_day]) && empty($timings[$check_day]['closed'])) {
                $data = $timings[$check_day];
                $day_slots = isset($data['slots']) ? $data['slots'] : $data;
                foreach ($day_slots as $slot) {
                    if (empty($slot['open']) || empty($slot['close'])) {
                        continue;
                    }
                    $open_parts = explode(':', $slot['open']);
                    $close_parts = explode(':', $slot['close']);
                    $open_min = intval($open_parts[0]) * 60 + intval($open_parts[1] ?? 0);
                    $close_min = intval($close_parts[0]) * 60 + intval($close_parts[1] ?? 0);
                    $t = $open_min;
                    if ($i === 0) {
                        $current_minutes = intval(date_i18n('H', $current_timestamp_base)) * 60 + intval(date_i18n('i', $current_timestamp_base));
                        if ($current_minutes > $open_min) {
                            $passed_slots = floor(($current_minutes - $open_min) / $duration);
                            $t = $open_min + ($passed_slots * $duration);
                        }
                    }
                    while (($t + $duration) <= $close_min) {
                        $start_h = (int) floor($t / 60);
                        $start_m = $t % 60;
                        $end_t = $t + $duration;
                        $end_h = (int) floor($end_t / 60);
                        $end_m = $end_t % 60;
                        $time_label = date_i18n($time_format, mktime($start_h, $start_m, 0))
                            . ' – '
                            . date_i18n($time_format, mktime($end_h, $end_m, 0));
                        $full_value = gmdate('Y-m-d', $check_timestamp) . '|' . sprintf('%02d:%02d-%02d:%02d', $start_h, $start_m, $end_h, $end_m);
                        $info['slots'][$full_value] = $time_label;
                        $t += $duration;
                    }
                }
            }
            if (!empty($info['slots'])) {
                $info['is_future'] = ($i > 0);
                if ($i > 0) {
                    /* translators: 1: Day, 2: Date */
                    $info['day_string'] = sprintf(__('Pre-ordering for %1$s, %2$s', 'yeemenu'), $check_day, $date_str);
                }
                break;
            }
        }
        return $info;
    }
    /**
     * Wrapper for backward compatibility.
     */
    public static function get_all_available_slots()
    {
        $data = self::get_checkout_slots_data();
        return $data['slots'];
    }
    /**
     * Format the standard stored slot string (YYYY-MM-DD|HH:MM-HH:MM) for display.
     */
    public static function format_stored_slot($slot_value)
    {
        if (empty($slot_value) || strpos($slot_value, '|') === false) {
            return $slot_value;
        }
        list($date_part, $time_part) = explode('|', $slot_value);
        $timestamp = strtotime($date_part);
        if (!$timestamp)
            return $slot_value;
        $date_format = get_option('date_format', 'l, F j, Y');
        $time_format = get_option('time_format', 'H:i');
        $formatted_date = date_i18n($date_format, $timestamp);
        $times = explode('-', $time_part);
        if (count($times) === 2) {
            // Re-format both times based on settings
            $start = date_i18n($time_format, strtotime($times[0]));
            $end = date_i18n($time_format, strtotime($times[1]));
            return $formatted_date . ', ' . $start . ' – ' . $end;
        }
        return $formatted_date . ', ' . $time_part;
    }
    /**
     * Render Service Info under Checkout Subtotal
     */
    public static function render_checkout_service_info()
    {
        if (!WC()->session) {
            return;
        }
        $service_type = WC()->session->get('yeemenu_service_type');
        $branch_val = WC()->session->get('yeemenu_branch');
        $slot = WC()->session->get('yeemenu_preorder_slot');
        $guest_count = WC()->session->get('yeemenu_guest_count');
        $service_labels = array(
            'delivery' => __('Delivery', 'yeemenu'),
            'takeaway' => __('Takeaway', 'yeemenu'),
            'dine_in' => __('Dine-In', 'yeemenu'),
        );
        $service_label = isset($service_labels[$service_type]) ? $service_labels[$service_type] : __('Not selected', 'yeemenu');
        $branch_name = $branch_val;
        if (in_array($service_type, array('takeaway', 'dine_in')) && !empty($branch_val)) {
            $branches = get_option('yeemenu_store_branches', array());
            if (strpos($branch_val, 'branch_') === 0) {
                $idx = str_replace('branch_', '', $branch_val);
                if (isset($branches[$idx]['name'])) {
                    $branch_name = $branches[$idx]['name'];
                }
            } else if ($branch_val === 'main_branch') {
                $store_city = get_option('woocommerce_store_city', '');
                $store_address = get_option('woocommerce_store_address', '');
                $fallback_name = trim($store_address . (!empty($store_city) ? ', ' . $store_city : ''));
                $branch_name = !empty($fallback_name) ? $fallback_name : esc_html__('Main Branch', 'yeemenu');
            }
        }
        $template = YEEKIT_MENU_PATH . 'templates/frontend/checkout-service-info.php';
        if (file_exists($template)) {
            include $template;
        }
    }
    /**
     * Validate the Service Info coming from Session.
     */
    public static function validate_checkout_service_info()
    {
        if (!WC()->session) {
            return;
        }
        $service_type = WC()->session->get('yeemenu_service_type');
        $branch = WC()->session->get('yeemenu_branch');
        $slot = WC()->session->get('yeemenu_preorder_slot');
        $allow_preorder = get_option('yeemenu_allow_preorder', 'yes');
        if (empty($service_type)) {
            wc_add_notice(__('Please select a Service Type (Delivery, Takeaway, or Dine-In) from the mini-cart.', 'yeemenu'), 'error');
        }
        if (in_array($service_type, array('takeaway', 'dine_in')) && empty($branch)) {
            wc_add_notice(__('Please select a Store Branch for your order from the mini-cart.', 'yeemenu'), 'error');
        }
        $slots = self::get_all_available_slots();
        if (!empty($slots) && empty($slot)) {
            wc_add_notice(__('Please select a desired dining/delivery Time Slot from the mini-cart.', 'yeemenu'), 'error');
        } else if (empty($slots) && !$allow_preorder) {
            wc_add_notice(__('Sorry, the store is closed currently and not accepting orders.', 'yeemenu'), 'error');
        }
    }
    /**
     * Save Service Info to order meta.
     *
     * @param int $order_id The order ID.
     */
    public static function save_checkout_service_info($order_id)
    {
        if (!WC()->session) {
            return;
        }
        $order = wc_get_order($order_id);
        if (!$order) {
            return;
        }
        $service_type = WC()->session->get('yeemenu_service_type');
        $branch = WC()->session->get('yeemenu_branch');
        $slot = WC()->session->get('yeemenu_preorder_slot');
        $note = WC()->session->get('yeemenu_order_note');
        $tip = WC()->session->get('yeemenu_tip_amount');
        if (!empty($service_type)) {
            $order->update_meta_data('_yeemenu_service_type', sanitize_text_field($service_type));
        }
        if (in_array($service_type, array('takeaway', 'dine_in')) && !empty($branch)) {
            $order->update_meta_data('_yeemenu_branch', sanitize_text_field($branch));
        }
        if (!empty($slot)) {
            $order->update_meta_data('_yeemenu_preorder_slot', sanitize_text_field($slot));
        }
        if ($service_type === 'dine_in') {
            $guest_count = WC()->session->get('yeemenu_guest_count');
            if (!empty($guest_count)) {
                $order->update_meta_data('_yeemenu_guest_count', sanitize_text_field($guest_count));
            }
        }
        if (!empty($note)) {
            $order->update_meta_data('_yeemenu_order_note', sanitize_textarea_field($note));
        }
        if (!empty($tip) && floatval($tip) > 0) {
            $order->update_meta_data('_yeemenu_tip_amount', floatval($tip));
        }
        $order->save();
    }
    /**
     * Save pre-order slot and order note to order meta (blocks store API checkout).
     *
     * @param \WC_Order $order The order object.
     */
    public static function save_preorder_from_request($order)
    {
        if (WC()->session) {
            $service_type = WC()->session->get('yeemenu_service_type');
            $branch = WC()->session->get('yeemenu_branch');
            $guest_count = WC()->session->get('yeemenu_guest_count');
            $note = WC()->session->get('yeemenu_order_note');
            $slot = WC()->session->get('yeemenu_preorder_slot');

            if (!empty($service_type)) {
                $order->update_meta_data('_yeemenu_service_type', sanitize_text_field($service_type));
            }
            if (in_array($service_type, array('takeaway', 'dine_in')) && !empty($branch)) {
                $order->update_meta_data('_yeemenu_branch', sanitize_text_field($branch));
            }
            if (!empty($guest_count)) {
                $order->update_meta_data('_yeemenu_guest_count', absint($guest_count));
            }
            if (!empty($note)) {
                $order->update_meta_data('_yeemenu_order_note', sanitize_textarea_field($note));
            }
            if (!empty($slot)) {
                $order->update_meta_data('_yeemenu_preorder_slot', sanitize_text_field($slot));
            }
        }
        if (get_option('yeemenu_allow_preorder', 'yes')) {
            // phpcs:ignore WordPress.Security.NonceVerification
            $body = json_decode(file_get_contents('php://input'), true);
            $ext_slot = isset($body['extensions']['yeemenu']['preorder_slot']) ? sanitize_text_field($body['extensions']['yeemenu']['preorder_slot']) : '';
            if (!empty($ext_slot)) {
                $order->update_meta_data('_yeemenu_preorder_slot', $ext_slot);
            }
        }
        $order->save();
    }
    /**
     * Display YeeMenu Service details on the Order Details page (Frontend).
     */
    public static function display_order_service_details($order)
    {
        static $rendered_orders = array();
        if (is_numeric($order)) {
            $order = wc_get_order($order);
        }
        if (!$order || !is_a($order, 'WC_Order')) {
            return;
        }
        $order_id = $order->get_id();
        if (in_array($order_id, $rendered_orders)) {
            return;
        }
        $rendered_orders[] = $order_id;
        $service_type = $order->get_meta('_yeemenu_service_type');
        if (empty($service_type))
            return;
        $branch_id = $order->get_meta('_yeemenu_branch');
        $slot = $order->get_meta('_yeemenu_preorder_slot');
        $guest_count = $order->get_meta('_yeemenu_guest_count');
        $order_note = $order->get_meta('_yeemenu_order_note');
        $tip_amount = $order->get_meta('_yeemenu_tip_amount');
        $labels = array(
            'delivery' => __('Delivery', 'yeemenu'),
            'takeaway' => __('Takeaway', 'yeemenu'),
            'dine_in' => __('Dine-In', 'yeemenu'),
        );
        $service_label = $labels[$service_type] ?? $service_type;
        $branch_name = '';
        if (!empty($branch_id)) {
            $branches = get_option('yeemenu_store_branches', array());
            if ($branch_id === 'main_branch') {
                $branch_name = __('Main Branch', 'yeemenu');
            } else {
                $idx = str_replace('branch_', '', $branch_id);
                $branch_name = $branches[$idx]['name'] ?? $branch_id;
            }
        }
        ?>
        <section class="woocommerce-columns woocommerce-columns--boxes col2-set yeemenu-order-details" style="margin-top: 2em;">
            <h2 class="woocommerce-column__title"><?php esc_html_e('Service Type', 'yeemenu'); ?></h2>
            <table class="woocommerce-table woocommerce-table--order-details shop_table order_details">
                <tbody>
                    <tr>
                        <th scope="row"><?php esc_html_e('Service Type:', 'yeemenu'); ?></th>
                        <td><strong><?php echo esc_html($service_label); ?></strong></td>
                    </tr>
                    <?php if (!empty($branch_name)): ?>
                        <tr>
                            <th scope="row"><?php esc_html_e('Location:', 'yeemenu'); ?></th>
                            <td><?php echo esc_html($branch_name); ?></td>
                        </tr>
                    <?php endif; ?>
                    <?php if (!empty($slot)): ?>
                        <tr>
                            <th scope="row"><?php esc_html_e('Preferred Time:', 'yeemenu'); ?></th>
                            <td><?php echo esc_html(self::format_stored_slot($slot)); ?></td>
                        </tr>
                    <?php endif; ?>
                    <?php if ($service_type === 'dine_in' && !empty($guest_count)): ?>
                        <tr>
                            <th scope="row"><?php esc_html_e('Guests:', 'yeemenu'); ?></th>
                            <td><?php echo esc_html($guest_count); ?></td>
                        </tr>
                    <?php endif; ?>
                    <?php if (!empty($order_note)): ?>
                        <tr>
                            <th scope="row"><?php esc_html_e('Note:', 'yeemenu'); ?></th>
                            <td><?php echo nl2br(esc_html($order_note)); ?></td>
                        </tr>
                    <?php endif; ?>
                    <?php if (!empty($tip_amount) && floatval($tip_amount) > 0): ?>
                        <tr>
                            <th scope="row"><?php esc_html_e('Tip:', 'yeemenu'); ?></th>
                            <td><?php echo wp_kses_post(wc_price($tip_amount)); ?></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>
        <?php
    }
    /**
     * Display YeeMenu Service details on the Admin Order page (Editable with Toggle).
     * Now renders inside a custom Meta Box.
     */
    public static function render_admin_order_service_details_metabox($post_or_order_object)
    {
        // Handle both older WP_Post objects and newer HPOS WC_Order objects
        $order = ($post_or_order_object instanceof \WP_Post) ? wc_get_order($post_or_order_object->ID) : $post_or_order_object;
        if (!$order)
            return;
        $service_type = $order->get_meta('_yeemenu_service_type');
        if (empty($service_type)) {
            echo '<p>' . esc_html__('No YeeMenu service selections for this order.', 'yeemenu') . '</p>';
            return;
        }
        $branch_id = $order->get_meta('_yeemenu_branch');
        $slot = $order->get_meta('_yeemenu_preorder_slot');
        $guest_count = $order->get_meta('_yeemenu_guest_count');
        $order_note = $order->get_meta('_yeemenu_order_note');
        $tip_amount = $order->get_meta('_yeemenu_tip_amount');
        $branches = get_option('yeemenu_store_branches', array());
        // Prepare labels for display
        $service_labels = array(
            'delivery' => __('Delivery', 'yeemenu'),
            'takeaway' => __('Takeaway', 'yeemenu'),
            'dine_in' => __('Dine-In', 'yeemenu'),
        );
        $service_label = $service_labels[$service_type] ?? $service_type;
        $branch_name = '';
        if (!empty($branch_id)) {
            if ($branch_id === 'main_branch') {
                $branch_name = __('Main Branch', 'yeemenu');
            } else {
                $idx = str_replace('branch_', '', $branch_id);
                $branch_name = $branches[$idx]['name'] ?? $branch_id;
            }
        }
        ?>
        <div class="yeemenu-admin-order-details-container">
            <?php wp_nonce_field('yeemenu_save_order_details', 'yeemenu_details_nonce'); ?>
            <?php
            $main_color = get_option('yeemenu_main_color', '#E4002B');
            ?>
            <div id="yeemenu-admin-display-box" style="border-top-color: <?php echo esc_attr($main_color); ?>;">
                <button type="button" class="button yeemenu-edit-btn" title="<?php esc_attr_e('Edit', 'yeemenu'); ?>">
                    <span class="dashicons dashicons-edit"></span>
                    <?php esc_html_e('Edit Choice', 'yeemenu'); ?>
                </button>
                <div class="yeemenu-info-grid">
                    <div class="yeemenu-info-item">
                        <label><?php esc_html_e('Service Type', 'yeemenu'); ?></label>
                        <span><?php echo esc_html($service_label); ?></span>
                    </div>
                    <?php if (!empty($branch_name)): ?>
                        <div class="yeemenu-info-item">
                            <label><?php esc_html_e('Location', 'yeemenu'); ?></label>
                            <span><?php echo esc_html($branch_name); ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($slot)): ?>
                        <div class="yeemenu-info-item">
                            <label><?php esc_html_e('Preferred Time', 'yeemenu'); ?></label>
                            <span><?php echo esc_html(self::format_stored_slot($slot)); ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if ($service_type === 'dine_in' && !empty($guest_count)): ?>
                        <div class="yeemenu-info-item">
                            <label><?php esc_html_e('Guests', 'yeemenu'); ?></label>
                            <span><?php echo esc_html($guest_count); ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($order_note)): ?>
                        <div class="yeemenu-info-item" style="width: 100%;">
                            <label><?php esc_html_e('Note', 'yeemenu'); ?></label>
                            <span><?php echo nl2br(esc_html($order_note)); ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($tip_amount) && floatval($tip_amount) > 0): ?>
                        <div class="yeemenu-info-item">
                            <label><?php esc_html_e('Tip', 'yeemenu'); ?></label>
                            <span><?php echo wp_kses_post(wc_price($tip_amount)); ?></span>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="clear"></div>
            </div>
            <div id="yeemenu-admin-edit-box">
                <div class="yeemenu-edit-header">
                    <strong><?php esc_html_e('Edit Service Type', 'yeemenu'); ?></strong>
                    <button type="button" class="button button-link yeemenu-cancel-btn">
                        <?php esc_html_e('Cancel', 'yeemenu'); ?>
                    </button>
                </div>
                <div class="yeemenu-edit-grid">
                    <div class="form-field">
                        <label for="_yeemenu_service_type"><?php esc_html_e('Service Type', 'yeemenu'); ?></label>
                        <select name="_yeemenu_service_type" id="_yeemenu_service_type">
                            <option value="delivery" <?php selected($service_type, 'delivery'); ?>>
                                <?php esc_html_e('Delivery', 'yeemenu'); ?></option>
                            <option value="takeaway" <?php selected($service_type, 'takeaway'); ?>>
                                <?php esc_html_e('Takeaway', 'yeemenu'); ?></option>
                            <option value="dine_in" <?php selected($service_type, 'dine_in'); ?>>
                                <?php esc_html_e('Dine-In', 'yeemenu'); ?></option>
                        </select>
                    </div>
                    <div class="form-field">
                        <label for="_yeemenu_branch"><?php esc_html_e('Location', 'yeemenu'); ?></label>
                        <select name="_yeemenu_branch" id="_yeemenu_branch">
                            <option value="main_branch" <?php selected($branch_id, 'main_branch'); ?>>
                                <?php esc_html_e('Main Branch', 'yeemenu'); ?></option>
                            <?php if (!empty($branches)): ?>
                                <?php foreach ($branches as $index => $br):
                                    $val = 'branch_' . $index; ?>
                                    <option value="<?php echo esc_attr($val); ?>" <?php selected($branch_id, $val); ?>>
                                        <?php echo esc_html($br['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="form-field">
                        <label for="_yeemenu_preorder_slot"><?php esc_html_e('Preferred Time', 'yeemenu'); ?></label>
                        <input type="text" name="_yeemenu_preorder_slot" id="_yeemenu_preorder_slot"
                            value="<?php echo esc_attr($slot); ?>" />
                    </div>
                    <?php $guest_display = ($service_type === 'dine_in') ? 'block' : 'none'; ?>
                    <div class="form-field yeemenu-guest-field" style="display: <?php echo esc_attr($guest_display); ?>;">
                        <label for="_yeemenu_guest_count"><?php esc_html_e('Number of Guests', 'yeemenu'); ?></label>
                        <input type="number" name="_yeemenu_guest_count" id="_yeemenu_guest_count"
                            value="<?php echo esc_attr($guest_count); ?>" />
                    </div>
                    <?php if (!empty($order_note)): ?>
                        <div class="form-field" style="width: 100%;">
                            <label for="_yeemenu_order_note"><?php esc_html_e('Note', 'yeemenu'); ?></label>
                            <textarea name="_yeemenu_order_note" id="_yeemenu_order_note" rows="3"
                                style="width: 100%;"><?php echo esc_textarea($order_note); ?></textarea>
                        </div>
                    <?php endif; ?>
                </div>
                <p class="description yeemenu-admin-order-details-note">
                    <?php esc_html_e('* Note: Please click the main "Update" button in the Order Actions panel (top right) to save your changes.', 'yeemenu'); ?>
                </p>
            </div>
        </div>
        <?php
    }
    /**
     * Save YeeMenu Service details from Admin.
     */
    public static function save_admin_order_service_details($order_id)
    {
        if (!isset($_POST['yeemenu_details_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['yeemenu_details_nonce'])), 'yeemenu_save_order_details')) {
            return;
        }
        if (!current_user_can('edit_shop_order', $order_id)) {
            return;
        }
        $order = wc_get_order($order_id);
        if (!$order)
            return;
        if (isset($_POST['_yeemenu_service_type'])) {
            $order->update_meta_data('_yeemenu_service_type', sanitize_text_field(wp_unslash($_POST['_yeemenu_service_type'])));
        }
        if (isset($_POST['_yeemenu_branch'])) {
            $order->update_meta_data('_yeemenu_branch', sanitize_text_field(wp_unslash($_POST['_yeemenu_branch'])));
        }
        if (isset($_POST['_yeemenu_preorder_slot'])) {
            $order->update_meta_data('_yeemenu_preorder_slot', sanitize_text_field(wp_unslash($_POST['_yeemenu_preorder_slot'])));
        }
        if (isset($_POST['_yeemenu_guest_count'])) {
            $order->update_meta_data('_yeemenu_guest_count', sanitize_text_field(wp_unslash($_POST['_yeemenu_guest_count'])));
        }
        if (isset($_POST['_yeemenu_order_note'])) {
            $order->update_meta_data('_yeemenu_order_note', sanitize_textarea_field(wp_unslash($_POST['_yeemenu_order_note'])));
        }
        if (isset($_POST['_yeemenu_tip_amount'])) {
            $order->update_meta_data('_yeemenu_tip_amount', floatval($_POST['_yeemenu_tip_amount']));
        }
        $order->save();
    }
    /**
     * Register hooks for displaying service details.
     */
    public static function register_display_hooks()
    {
        add_action('woocommerce_order_details_after_order_table', array(__CLASS__, 'display_order_service_details'), 10, 1);
        add_action('woocommerce_thankyou', array(__CLASS__, 'display_order_service_details'), 10, 1);
        add_action('woocommerce_email_order_meta', array(__CLASS__, 'display_email_service_details'), 10, 3);
        add_action('add_meta_boxes', array(__CLASS__, 'admin_order_service_details_metabox'), 10, 2);
        add_action('woocommerce_before_add_to_cart_button', array(__CLASS__, 'render_single_product_addons'));
        add_filter('woocommerce_add_cart_item_data', array(__CLASS__, 'capture_addons_from_form'), 10, 2);
    }
    /**
     * Display YeeMenu Service details in WooCommerce order emails.
     *
     * @param WC_Order $order         The order object.
     * @param bool     $sent_to_admin Whether this email is for admin.
     * @param bool     $plain_text    Whether this is a plain text email.
     */
    public static function display_email_service_details($order, $sent_to_admin = false, $plain_text = false)
    {
        $service_type = $order->get_meta('_yeemenu_service_type');
        if (empty($service_type)) {
            return;
        }
        $branch_id = $order->get_meta('_yeemenu_branch');
        $slot = $order->get_meta('_yeemenu_preorder_slot');
        $guest_count = $order->get_meta('_yeemenu_guest_count');
        $order_note = $order->get_meta('_yeemenu_order_note');
        $tip_amount = $order->get_meta('_yeemenu_tip_amount');
        $labels = array(
            'delivery' => __('Delivery', 'yeemenu'),
            'takeaway' => __('Takeaway', 'yeemenu'),
            'dine_in' => __('Dine-In', 'yeemenu'),
        );
        $service_label = $labels[$service_type] ?? $service_type;
        $branch_name = '';
        if (!empty($branch_id)) {
            $branches = get_option('yeemenu_store_branches', array());
            if ($branch_id === 'main_branch') {
                $branch_name = __('Main Branch', 'yeemenu');
            } else {
                $idx = str_replace('branch_', '', $branch_id);
                $branch_name = $branches[$idx]['name'] ?? $branch_id;
            }
        }
        if ($plain_text) {
            echo "\n" . esc_html__('Service Details', 'yeemenu') . "\n";
            echo esc_html(str_repeat('-', 30)) . "\n";
            echo esc_html__('Service Type:', 'yeemenu') . ' ' . esc_html($service_label) . "\n";
            if (!empty($branch_name)) {
                echo esc_html__('Location:', 'yeemenu') . ' ' . esc_html($branch_name) . "\n";
            }
            if (!empty($slot)) {
                echo esc_html__('Preferred Time:', 'yeemenu') . ' ' . esc_html(self::format_stored_slot($slot)) . "\n";
            }
            if ($service_type === 'dine_in' && !empty($guest_count)) {
                echo esc_html__('Guests:', 'yeemenu') . ' ' . esc_html($guest_count) . "\n";
            }
            if (!empty($order_note)) {
                echo esc_html__('Note:', 'yeemenu') . ' ' . esc_html($order_note) . "\n";
            }
            if (!empty($tip_amount) && floatval($tip_amount) > 0) {
                echo esc_html__('Tip:', 'yeemenu') . ' ' . wp_strip_all_tags(wc_price($tip_amount)) . "\n"; //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            }
            return;
        }
        $main_color = get_option('yeemenu_main_color', '#E4002B');
        ?>
        <div style="margin-bottom: 40px; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
            <h2
                style="color: <?php echo esc_attr($main_color); ?>; font-size: 18px; margin: 0 0 16px 0; padding-bottom: 8px; border-bottom: 2px solid <?php echo esc_attr($main_color); ?>;">
                <?php esc_html_e('Service Details', 'yeemenu'); ?>
            </h2>
            <table cellspacing="0" cellpadding="0" style="width: 100%; border-collapse: collapse;">
                <tr>
                    <td
                        style="padding: 10px 12px; color: #636363; font-size: 14px; border-bottom: 1px solid #e5e5e5; width: 40%;">
                        <?php esc_html_e('Service Type', 'yeemenu'); ?></td>
                    <td
                        style="padding: 10px 12px; color: #333333; font-size: 14px; font-weight: 600; border-bottom: 1px solid #e5e5e5;">
                        <?php echo esc_html($service_label); ?></td>
                </tr>
                <?php if (!empty($branch_name)): ?>
                    <tr>
                        <td style="padding: 10px 12px; color: #636363; font-size: 14px; border-bottom: 1px solid #e5e5e5;">
                            <?php esc_html_e('Location', 'yeemenu'); ?></td>
                        <td style="padding: 10px 12px; color: #333333; font-size: 14px; border-bottom: 1px solid #e5e5e5;">
                            <?php echo esc_html($branch_name); ?></td>
                    </tr>
                <?php endif; ?>
                <?php if (!empty($slot)): ?>
                    <tr>
                        <td style="padding: 10px 12px; color: #636363; font-size: 14px; border-bottom: 1px solid #e5e5e5;">
                            <?php esc_html_e('Preferred Time', 'yeemenu'); ?></td>
                        <td style="padding: 10px 12px; color: #333333; font-size: 14px; border-bottom: 1px solid #e5e5e5;">
                            <?php echo esc_html(self::format_stored_slot($slot)); ?></td>
                    </tr>
                <?php endif; ?>
                <?php if ($service_type === 'dine_in' && !empty($guest_count)): ?>
                    <tr>
                        <td style="padding: 10px 12px; color: #636363; font-size: 14px; border-bottom: 1px solid #e5e5e5;">
                            <?php esc_html_e('Guests', 'yeemenu'); ?></td>
                        <td style="padding: 10px 12px; color: #333333; font-size: 14px; border-bottom: 1px solid #e5e5e5;">
                            <?php echo esc_html($guest_count); ?></td>
                    </tr>
                <?php endif; ?>
                <?php if (!empty($order_note)): ?>
                    <tr>
                        <td style="padding: 10px 12px; color: #636363; font-size: 14px; border-bottom: 1px solid #e5e5e5;">
                            <?php esc_html_e('Note', 'yeemenu'); ?></td>
                        <td style="padding: 10px 12px; color: #333333; font-size: 14px; border-bottom: 1px solid #e5e5e5;">
                            <?php echo esc_html($order_note); ?></td>
                    </tr>
                <?php endif; ?>
                <?php if (!empty($tip_amount) && floatval($tip_amount) > 0): ?>
                    <tr>
                        <td style="padding: 10px 12px; color: #636363; font-size: 14px;"><?php esc_html_e('Tip', 'yeemenu'); ?></td>
                        <td style="padding: 10px 12px; color: #333333; font-size: 14px; font-weight: 600;">
                            <?php echo wp_kses_post(wc_price($tip_amount)); ?></td>
                    </tr>
                <?php endif; ?>
            </table>
        </div>
        <?php
    }

    /**
     * Register Custom Meta Box for YeeMenu Service Details in WooCommerce Orders
     */
    public static function admin_order_service_details_metabox($post_type, $post_or_order_object)
    {
        $screen = class_exists('\Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController') && wc_get_container()->get(\Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController::class)->custom_orders_table_usage_is_enabled()
            ? wc_get_page_screen_id('shop-order')
            : 'shop_order';
        add_meta_box(
            'yeemenu_order_service_details',
            __('Menu Service Type', 'yeemenu'),
            array(__CLASS__, 'render_admin_order_service_details_metabox'),
            $screen,
            'normal',
            'high'
        );
    }
    // Call the registration method, assuming this class is instantiated or hooks are added statically
    // This might be called in the plugin's main file or constructor.
    // Yeemenu_Core_Functions::register_display_hooks(); // Example of how it might be called
    /**
     * Render add-ons on the single product page before the add-to-cart button.
     */
    public static function render_single_product_addons()
    {
        global $product;
        if (!$product) {
            return;
        }
        $addons = get_post_meta($product->get_id(), '_yeemenu_addons', true);
        if (empty($addons) || !is_array($addons)) {
            return;
        }
        $template = YEEKIT_MENU_PATH . 'templates/frontend/single-product-addons.php';
        if (file_exists($template)) {
            include $template;
        }
    }
    /**
     * Capture add-on data from the standard WooCommerce add-to-cart form.
     *
     * @param array $cart_item_data Cart item data.
     * @param int   $product_id    Product ID.
     * @return array
     */
    public static function capture_addons_from_form($cart_item_data, $product_id)
    {
        if (isset($_POST['yeemenu_addons_json']) && !empty($_POST['yeemenu_addons_json'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
            $raw = wp_unslash($_POST['yeemenu_addons_json']); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
            $addons_array = json_decode($raw, true);
            if (is_array($addons_array) && !empty($addons_array)) {
                $cart_item_data['yeemenu_addons'] = map_deep($addons_array, 'sanitize_text_field');
            }
        }
        return $cart_item_data;
    }
    /**
     * When yeemenu_allow_preorder is enabled, bypass the is_purchasable time restriction.
     * (check_restaurant_is_open returns true so the product stays purchasable).
     * The slot selection is handled at checkout instead.
     */
    /**
     * Override WooCommerce templates if they exist in the plugin's /woocommerce/templates/ folder.
     */
    public static function locate_woocommerce_template($located, $template_name, $args, $template_path, $default_path)
    {
        if ('cart/mini-cart.php' === $template_name) {
            $plugin_template = YEEKIT_MENU_PATH . 'woocommerce/templates/cart/mini-cart.php';
            if (file_exists($plugin_template)) {
                return $plugin_template;
            }
        }
        return $located;
    }
    /**
     * Handle custom AJAX Add to Cart (especially for variations)
     */
    public static function ajax_add_to_cart()
    {
        check_ajax_referer('yeemenu-nonce', 'nonce');
        $product_id = isset($_POST['product_id']) ? absint($_POST['product_id']) : 0;
        $variation_id = isset($_POST['variation_id']) ? absint($_POST['variation_id']) : 0;
        $quantity = isset($_POST['quantity']) ? sanitize_text_field(wp_unslash($_POST['quantity'])) : 1;
        $raw_addons = isset($_POST['addons']) ? wp_unslash($_POST['addons']) : ''; //phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $addons_array = !empty($raw_addons) ? json_decode($raw_addons, true) : array();
        $addons = is_array($addons_array) ? map_deep($addons_array, 'sanitize_text_field') : array();
        // Sync service session info during add to cart to ensure it persists
        if (!WC()->session) {
            WC()->session = new WC_Session_Handler();
            WC()->session->init();
        }
        $service_type = isset($_POST['service_type']) ? sanitize_text_field(wp_unslash($_POST['service_type'])) : '';
        $branch = isset($_POST['branch']) ? sanitize_text_field(wp_unslash($_POST['branch'])) : '';
        $slot = isset($_POST['slot']) ? sanitize_text_field(wp_unslash($_POST['slot'])) : '';
        $guest_count = isset($_POST['guest_count']) ? sanitize_text_field(wp_unslash($_POST['guest_count'])) : '1';
        if (!empty($service_type)) {
            WC()->session->set('yeemenu_service_type', $service_type);
            WC()->session->set('yeemenu_branch', $branch);
            WC()->session->set('yeemenu_preorder_slot', $slot);
            WC()->session->set('yeemenu_guest_count', $guest_count);
        }
        if (empty($product_id)) {
            wp_send_json_error(array('message' => esc_html__('Invalid product ID.', 'yeemenu')));
        }
        // Fetch variation attributes if variation_id is present
        $variations = array();
        if ($variation_id > 0) {
            // Read chosen attributes directly from the POST payload
            // This properly handles "Any..." wildcard attributes which would otherwise return empty from get_variation_attributes()
            foreach ($_POST as $key => $value) {
                if (strpos($key, 'attribute_') === 0) {
                    $variations[$key] = sanitize_text_field(wp_unslash($value));
                }
            }
        }
        $cart_item_data = array();
        if (!empty($addons) && is_array($addons)) {
            $cart_item_data['yeemenu_addons'] = $addons;
        }
        $passed_validation = apply_filters('woocommerce_add_to_cart_validation', true, $product_id, $quantity, $variation_id, $variations, $cart_item_data);
        if ($passed_validation && WC()->cart->add_to_cart($product_id, $quantity, $variation_id, $variations, $cart_item_data)) {
            do_action('woocommerce_ajax_added_to_cart', $product_id);
            // Get standard WC fragments so the mini-cart updates
            ob_start();
            woocommerce_mini_cart();
            $mini_cart = ob_get_clean();
            $data = array(
                'fragments' => apply_filters('woocommerce_add_to_cart_fragments', array(
                    'div.widget_shopping_cart_content' => '<div class="widget_shopping_cart_content">' . $mini_cart . '</div>'
                )),
                'cart_hash' => apply_filters('woocommerce_add_to_cart_hash', WC()->cart->get_cart_hash() ? WC()->cart->get_cart_hash() : ''),
            );
            wp_send_json_success($data);
        } else {
            wp_send_json_error(array('message' => esc_html__('Sorry, this product could not be added to your cart.', 'yeemenu')));
        }
    }
    /**
     * Adjust the cart item price to include selected Custom Add-ons.
     */
    public static function calculate_cart_totals_addons($cart)
    {
        if (is_admin() && !defined('DOING_AJAX')) {
            return;
        }
        // Did Custom Price already get applied to prevent double addition?
        if (did_action('woocommerce_before_calculate_totals') >= 2) {
            return;
        }
        foreach ($cart->get_cart() as $cart_item_key => $cart_item) {
            if (isset($cart_item['yeemenu_addons']) && !empty($cart_item['yeemenu_addons'])) {
                $base_price = $cart_item['data']->get_price(); // Base product price
                $addons_price = 0;
                foreach ($cart_item['yeemenu_addons'] as $addon) {
                    $addons_price += floatval($addon['price']);
                    if (!empty($addon['size']) && isset($addon['size']['price'])) {
                        $addons_price += floatval($addon['size']['price']);
                    }
                }
                if ($addons_price > 0) {
                    $cart_item['data']->set_price($base_price + $addons_price);
                }
            }
        }
    }
    /**
     * Display Custom Add-ons under the product name in the Cart / Checkout.
     */
    public static function display_cart_item_addons($item_data, $cart_item)
    {
        if (isset($cart_item['yeemenu_addons']) && !empty($cart_item['yeemenu_addons'])) {
            $grouped_addons = array();
            foreach ($cart_item['yeemenu_addons'] as $addon) {
                $group_key = !empty($addon['group_name']) ? trim(str_replace('*', '', $addon['group_name'])) : esc_html__('Extra', 'yeemenu');
                $display_value = $addon['name'];
                $total_item_price = floatval($addon['price']);
                if (!empty($addon['size'])) {
                    $display_value .= ' ' . $addon['size']['name'];
                    $total_item_price += floatval($addon['size']['price']);
                }
                if ($total_item_price > 0) {
                    $display_value .= ' (+' . wc_price($total_item_price) . ')';
                }
                $grouped_addons[$group_key][] = $display_value;
            }
            foreach ($grouped_addons as $label => $values) {
                $item_data[] = array(
                    'key' => $label,
                    'value' => implode('<br>', $values),
                    'display' => '',
                );
            }
        }
        return $item_data;
    }
    /**
     * Save Custom Add-ons to the final Order Line Item so they show in backend and emails.
     */
    public static function save_addons_to_order_items($item, $cart_item_key, $values, $order)
    {
        if (isset($values['yeemenu_addons']) && !empty($values['yeemenu_addons'])) {
            $grouped_addons = array();
            foreach ($values['yeemenu_addons'] as $addon) {
                $group_key = !empty($addon['group_name']) ? trim(str_replace('*', '', $addon['group_name'])) : __('Extras', 'yeemenu');
                $meta_value = $addon['name'];
                $total_item_price = floatval($addon['price']);
                if (!empty($addon['size'])) {
                    $meta_value .= ' ' . $addon['size']['name'];
                    $total_item_price += floatval($addon['size']['price']);
                }
                if ($total_item_price > 0) {
                    $meta_value .= ' (+' . wc_price($total_item_price) . ')';
                }
                $grouped_addons[$group_key][] = $meta_value;
            }
            foreach ($grouped_addons as $label => $values) {
                $item->add_meta_data($label, implode('<br>', $values), true);
            }
        }
    }
    /**
     * Handle AJAX quickview request.
     */
    public static function ajax_quickview()
    {
        check_ajax_referer('yeemenu-nonce', 'nonce');
        $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
        if (!$product_id) {
            wp_send_json_error(array('message' => esc_html__('Invalid product.', 'yeemenu')));
        }
        global $post, $product;
        $post = get_post($product_id);
        $product = wc_get_product($product_id); //phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
        if (!$product) {
            wp_send_json_error(array('message' => esc_html__('Product not found.', 'yeemenu')));
        }
        setup_postdata($post);
        ob_start();
        $template = YEEKIT_MENU_PATH . 'templates/frontend/quickview-product.php';
        if (file_exists($template)) {
            include $template;
        }
        ?>
        <?php
        $html = ob_get_clean();
        wp_reset_postdata();
        wp_send_json_success(array('html' => $html));
    }
    /**
     * Handle AJAX filter products request.
     */
    public static function ajax_filter_products()
    {
        check_ajax_referer('yeemenu-nonce', 'nonce');
        $category = isset($_POST['category']) ? sanitize_text_field(wp_unslash($_POST['category'])) : '';
        $search = isset($_POST['search']) ? sanitize_text_field(wp_unslash($_POST['search'])) : '';
        $limit = isset($_POST['limit']) ? intval(wp_unslash($_POST['limit'])) : 10;
        $args = array(
            'status' => 'publish',
            'limit' => $limit,
            'orderby' => 'meta_value_num',
            'meta_key' => 'total_sales',
            'order' => 'DESC',
        );

        $include_cats = get_option('yeemenu_include_cats', array());
        $exclude_cats = get_option('yeemenu_exclude_cats', array());
        $include_prods = get_option('yeemenu_include_prods', array());
        $exclude_prods = get_option('yeemenu_exclude_prods', array());

        if (!empty($category)) {
            if ('top-selling' === $category) {
                // Top Selling Logic (matching shortcode)
                $is_custom = get_option('yeemenu_custom_top_selling', 'no') === 'yes';
                if ($is_custom) {
                    $custom_ids = get_option('yeemenu_top_selling_prods', array());
                    if (!empty($custom_ids)) {
                        $args['include'] = $custom_ids;
                        $args['orderby'] = 'post__in';
                    }
                }
            } else {
                $args['category'] = array($category);
            }
        } elseif (!empty($include_cats)) {
            // Apply global category whitelisting if no specific category is selected
            $args['category'] = $include_cats;
        }

        if (!empty($exclude_cats)) {
            $args['tax_query'] = array(
                array(
                    'taxonomy' => 'product_cat',
                    'field' => 'slug',
                    'terms' => $exclude_cats,
                    'operator' => 'NOT IN',
                ),
            );
        }

        if (!empty($include_prods)) {
            // If custom top-selling already set 'include', intersect them to respect both constraints,
            // otherwise just use the global include list.
            if (isset($args['include']) && is_array($args['include'])) {
                $args['include'] = array_intersect($args['include'], $include_prods);
                if (empty($args['include'])) {
                    $args['include'] = array(-1); // Force empty result if intersection is empty
                }
            } else {
                $args['include'] = $include_prods;
            }
        }

        if (!empty($exclude_prods)) {
            $args['exclude'] = $exclude_prods;
        }

        if (!empty($search)) {
            // Use 's' for WooCommerce product search by keyword
            $args['s'] = $search;
        }
        $products = wc_get_products($args);
        ob_start();
        $located = YEEKIT_MENU_PATH . 'templates/frontend/products-loop.php';
        if (file_exists($located)) {
            include $located;
        }
        $html = ob_get_clean();
        wp_send_json_success(array('html' => $html));
    }
    /**
     * AJAX handler to add/update tip amount in WC session.
     */
    public static function ajax_add_tip()
    {
        check_ajax_referer('yeemenu-nonce', 'nonce');
        $tip_amount = isset($_POST['tip_amount']) ? floatval($_POST['tip_amount']) : 0;
        if (WC()->session) {
            WC()->session->set('yeemenu_tip_amount', $tip_amount);
        }
        wp_send_json_success(array('message' => __('Tip updated successfully.', 'yeemenu'), 'amount' => $tip_amount));
    }
    /**
     * Add Tip as WooCommerce Fee based on session.
     */
    public static function add_tip_fee($cart)
    {
        if (is_admin() && !defined('DOING_AJAX')) {
            return;
        }
        if (WC()->session) {
            $tip_amount = WC()->session->get('yeemenu_tip_amount');
            if ($tip_amount && floatval($tip_amount) > 0) {
                // Apply tip fee. Assuming tips are non-taxable (last arg is false)
                $cart->add_fee(esc_html__('Tip', 'yeemenu'), floatval($tip_amount), false);
            }
        }
    }
    /**
     * Enqueue frontend scripts.
     */
    public static function enqueue_frontend_scripts()
    {
        wp_enqueue_style('yeemenu-public-css', YEEKIT_MENU_URL . 'assets/css/yeemenu-public.css', array(), YEEKIT_MENU_VERSION);
        $primary_color = get_option('yeemenu_main_color', '#E4002B');
        wp_add_inline_style('yeemenu-public-css', ':root {
                --yeemenu-main-color: ' . esc_attr($primary_color) . ';
                --yeemenu-main-color-hover: ' . esc_attr(self::adjust_brightness($primary_color, -20)) . ';
                --yeemenu-main-color-alpha: ' . esc_attr($primary_color) . '33;
                /* 20% alpha */
            }');
        wp_enqueue_style('yeemenu-material-icons', YEEKIT_MENU_URL . 'assets/css/material-icons.css', array(), YEEKIT_MENU_VERSION);
        wp_enqueue_script('yeemenu-public-js', YEEKIT_MENU_URL . 'assets/js/yeemenu-public.js', array('jquery'), YEEKIT_MENU_VERSION, true);
        $prefs = array();
        if (WC()->session) {
            $prefs = array(
                'service_type' => WC()->session->get('yeemenu_service_type'),
                'branch' => WC()->session->get('yeemenu_branch'),
                'slot' => WC()->session->get('yeemenu_preorder_slot'),
                'guest_count' => WC()->session->get('yeemenu_guest_count'),
            );
        }
        wp_localize_script('yeemenu-public-js', 'yeemenu_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('yeemenu-nonce'),
            'main_color' => get_option('yeemenu_main_color', '#E4002B'),
            'currency_symbol' => get_woocommerce_currency_symbol(),
            'currency_pos' => get_option('woocommerce_currency_pos'),
            'preferences' => $prefs,
            'clear_data' => is_wc_endpoint_url('order-received'),
            'i18n' => array(
                'search_results' => esc_html__('Search Results', 'yeemenu'),
                'top_selling' => esc_html__('Top Selling', 'yeemenu'),
                'select_option' => esc_html__('Please select an option.', 'yeemenu'),
                'select_service' => esc_html__('Please select a service type.', 'yeemenu'),
                'select_branch' => esc_html__('Please select a store location.', 'yeemenu'),
                'select_slot' => esc_html__('Please select a preferred time slot.', 'yeemenu'),
                'error_loading' => esc_html__('Error loading product.', 'yeemenu'),
                'error_server' => esc_html__('Error connecting to server.', 'yeemenu'),
                'add' => esc_html__('ADD', 'yeemenu'),
                'remove' => esc_html__('REMOVE', 'yeemenu'),
                'tip_added' => esc_html__('Tip added successfully!', 'yeemenu'),
                'tip_removed' => esc_html__('Tip removed successfully.', 'yeemenu'),
                'error_add_cart' => esc_html__('Error adding to cart.', 'yeemenu'),
                'server_error' => esc_html__('Server error. Please try again later.', 'yeemenu'),
                'closed_on_day' => esc_html__('Closed on this day', 'yeemenu'),
                'loading' => esc_html__('Loading...', 'yeemenu'),
                'select_time' => esc_html__('-- Select a time --', 'yeemenu'),
                'no_slots' => esc_html__('No slots available', 'yeemenu'),
                'select_date_first' => esc_html__('Select date first', 'yeemenu'),
            )
        ));
    }
    /**
     * Enqueue admin scripts.
     */
    public static function enqueue_admin_scripts($hook)
    {
        // Global admin scripts
        wp_enqueue_style('select2');
        wp_enqueue_script('select2');
        wp_enqueue_script('wc-enhanced-select');
        // Define admin asset paths
        $admin_css_url = YEEKIT_MENU_URL . 'assets/css/yeemenu-admin.css';
        $admin_css_path = YEEKIT_MENU_PATH . 'assets/css/yeemenu-admin.css';
        $admin_js_url = YEEKIT_MENU_URL . 'assets/js/yeekit-admin.js';
        $admin_js_path = YEEKIT_MENU_PATH . 'assets/js/yeekit-admin.js';
        $addons_js_url = YEEKIT_MENU_URL . 'assets/js/yeemenu-product-addons.js';
        $addons_js_path = YEEKIT_MENU_PATH . 'assets/js/yeemenu-product-addons.js';
        // Load on WooCommerce Settings → YeeMenu tab
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $is_yeemenu_settings = ($hook === 'woocommerce_page_wc-settings' && isset($_GET['tab']) && $_GET['tab'] === 'yeemenu');
        if ($is_yeemenu_settings) {
            wp_enqueue_style('yeemenu-admin', $admin_css_url, array(), filemtime($admin_css_path));
            wp_enqueue_script('yeekit-admin', $admin_js_url, array('jquery', 'wp-util'), filemtime($admin_js_path), true);
        }
        // Load on WooCommerce Order Pages (HPOS and Legacy)
        global $post_type;
        if (
            $hook === 'woocommerce_page_wc-orders' ||
            ($hook === 'post.php' && $post_type === 'shop_order') ||
            ($hook === 'post-new.php' && $post_type === 'shop_order') ||
            ($hook === 'edit.php' && $post_type === 'shop_order')
        ) {
            wp_enqueue_style('yeemenu-admin', $admin_css_url, array(), filemtime($admin_css_path));
            wp_enqueue_script('yeekit-admin', $admin_js_url, array('jquery'), filemtime($admin_js_path), true);
        }
        // Load on Product Edit Pages (for Add-ons)
        if (
            ($hook === 'post.php' && $post_type === 'product') ||
            ($hook === 'post-new.php' && $post_type === 'product')
        ) {
            wp_enqueue_style('yeemenu-admin', $admin_css_url, array(), filemtime($admin_css_path));
            wp_enqueue_script('yeemenu-product-addons', $addons_js_url, array('jquery', 'wp-util'), filemtime($addons_js_path), true);
            wp_localize_script('yeemenu-product-addons', 'yeemenuAddonsL10n', array(
                'confirmRemove' => __('Are you sure you want to remove this group?', 'yeemenu'),
            ));
        }
    }
    /**
     * Handle plugin activation.
     */
    public static function plugin_activated()
    {
        self::create_default_menu_page();
    }
    /**
     * Create default menu page if it doesn't exist.
     */
    private static function create_default_menu_page()
    {
        $shortcode = '[yeemenu]';
        if (get_option('yeemenu_page_setup')) {
            return;
        }
        // Create the page
        $page_data = array(
            'post_title' => 'Menu',
            'post_content' => $shortcode,
            'post_status' => 'publish',
            'post_type' => 'page',
            'post_author' => get_current_user_id() ? get_current_user_id() : 1,
        );
        wp_insert_post($page_data);
        update_option('yeemenu_page_setup', true);
    }
    public static function before_woocommerce_init()
    {
        if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
            \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
                'custom_order_tables',
                __FILE__,
                true
            );
        }
    }
    public static function add_link($actions)
    {
        $actions[] = '<a href="' . esc_url(get_admin_url(null, 'admin.php?page=wc-settings&tab=yeemenu&section=display')) . '">' . esc_html__("Settings", 'yeemenu') . '</a>';
        $actions[] = '<a href="https://yeeplugin.github.io/yeemenu/">' . esc_html__("Documentation", 'yeemenu') . '</a>';
        return $actions;
    }
    /**
     * Render Modals in Footer to avoid clipping and z-index issues.
     */
    public static function render_modals_in_footer()
    {
        // Only render if we haven't already rendered them (prevent double modals)
        if (defined('YEEMENU_MODALS_RENDERED')) {
            return;
        }
        // Only render on single product pages or pages with the [yeemenu] shortcode
        global $post;
        $should_render = false;
        if (is_product()) {
            $should_render = true;
        } elseif (is_a($post, 'WP_Post') && has_shortcode($post->post_content, 'yeemenu')) {
            $should_render = true;
        }
        if (!$should_render) {
            return;
        }
        define('YEEMENU_MODALS_RENDERED', true);
        $template = YEEKIT_MENU_PATH . 'templates/frontend/footer-modals.php';
        if (file_exists($template)) {
            include $template;
        }
    }
    /**
     * Get default restaurant timings (09:00 - 22:00 for each day).
     *
     * @return array
     */
    public static function get_default_restaurant_timings()
    {
        $days = array('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday');
        $default_timings = array();
        foreach ($days as $day) {
            if ($day == "Saturday" || $day == "Sunday") {
                $default_timings[$day] = array(
                    'closed' => true,
                    'slots' => array(),
                );
            } else {
                $default_timings[$day] = array(
                    'closed' => false,
                    'slots' => array(
                        array('open' => '09:00', 'close' => '22:00'),
                    ),
                );
            }
        }
        return $default_timings;
    }
    /**
     * Helper to adjust color brightness (Internal use).
     */
    private static function adjust_brightness($hex, $steps)
    {
        $steps = max(-255, min(255, $steps));
        $hex = str_replace('#', '', $hex);
        if (strlen($hex) == 3) {
            $hex = str_repeat(substr($hex, 0, 1), 2) . str_repeat(substr($hex, 1, 1), 2) . str_repeat(substr($hex, 2, 1), 2);
        }
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
        $r = max(0, min(255, $r + $steps));
        $g = max(0, min(255, $g + $steps));
        $b = max(0, min(255, $b + $steps));
        $r_hex = str_pad(dechex($r), 2, '0', STR_PAD_LEFT);
        $g_hex = str_pad(dechex($g), 2, '0', STR_PAD_LEFT);
        $b_hex = str_pad(dechex($b), 2, '0', STR_PAD_LEFT);
        return '#' . $r_hex . $g_hex . $b_hex;
    }
}
