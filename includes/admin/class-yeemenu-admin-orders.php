<?php

/**
 * YeeMenu Admin Orders - Custom Columns for WooCommerce Orders List
 *
 * Adds "Service Type" and "Time Slot" columns to the WooCommerce orders table.
 *
 * @package YeeMenu
 */
if (!defined('ABSPATH')) {
    exit;
}
/**
 * Class Yeemenu_Admin_Orders
 */
class Yeemenu_Admin_Orders
{
    /**
     * Initialize hooks.
     */
    public static function init()
    {
        // HPOS (High-Performance Order Storage) columns
        add_filter('woocommerce_shop_order_list_table_columns', array(__CLASS__, 'add_custom_columns'));
        add_action('woocommerce_shop_order_list_table_custom_column', array(__CLASS__, 'render_custom_column_hpos'), 10, 2);
        add_filter('woocommerce_shop_order_list_table_sortable_columns', array(__CLASS__, 'sortable_columns'));
        // Legacy (CPT-based) columns
        add_filter('manage_edit-shop_order_columns', array(__CLASS__, 'add_custom_columns'));
        add_action('manage_shop_order_posts_custom_column', array(__CLASS__, 'render_custom_column_legacy'), 10, 2);
        add_filter('manage_edit-shop_order_sortable_columns', array(__CLASS__, 'sortable_columns'));
        // Hidden by default
        add_filter('default_hidden_columns', array(__CLASS__, 'hide_columns_by_default'), 10, 2);
        // Filters (Branch, Service, Time Slot)
        add_action('woocommerce_order_list_table_restrict_manage_orders', array(__CLASS__, 'render_extra_filters'), 10, 2);
        add_action('restrict_manage_posts', array(__CLASS__, 'render_extra_filters_legacy'), 10, 2);
        // Sorting & Filtering query handlers
        add_action('pre_get_posts', array(__CLASS__, 'handle_legacy_query'));
        add_action('woocommerce_order_list_table_prepare_items_query_args', array(__CLASS__, 'handle_order_query_customization'));
        // Admin Notification
        add_action('admin_footer', array(__CLASS__, 'render_admin_audio_notification'));
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue_admin_assets'));
        add_action('wp_ajax_yeemenu_check_new_orders', array(__CLASS__, 'ajax_check_new_orders'));
        add_action('wp_ajax_yeemenu_mark_order_status', array(__CLASS__, 'ajax_mark_order_status'));
    }
    /**
     * Enqueue admin assets.
     */
    public static function enqueue_admin_assets()
    {
        // Only for people who work with orders (before 1.2.0 every user of the dashboard polled the server for new orders).
        if (!current_user_can('edit_shop_orders')) {
            return;
        }
        // With the new order alert switched off the script is still needed on the orders list: it runs the
        // Served / Skip buttons and the "Custom Date" filter (they did nothing while the alert was off).
        $alert = get_option('yeemenu_notify_admin_new_order', 'yes') === 'yes';
        if (!$alert) {
            $screen = function_exists('get_current_screen') ? get_current_screen() : null;
            $screen_id = $screen ? $screen->id : '';
            if (!in_array($screen_id, array('woocommerce_page_wc-orders', 'edit-shop_order'), true)) {
                return;
            }
        }

        wp_enqueue_style('yeemenu-admin-orders', YEEKIT_MENU_URL . 'assets/css/yeemenu-admin-orders.css', array(), YEEKIT_MENU_VERSION);
        wp_enqueue_script('yeemenu-admin-orders', YEEKIT_MENU_URL . 'assets/js/yeemenu-admin-orders.js', array('jquery'), YEEKIT_MENU_VERSION, true);
        wp_localize_script(
            'yeemenu-admin-orders',
            'yeemenu_admin_orders',
            array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('yeemenu_admin_orders_nonce'),
                'last_id' => self::get_latest_order_id(),
                'confirm_text' => __('Are you sure you want to update this order status?', 'yeemenu'),
            )
        );
    }
    /**
     * Get the latest order ID.
     *
     * @return int Latest order ID.
     */
    private static function get_latest_order_id()
    {
        // Real orders only: no refunds, and not the drafts the block checkout creates while a customer is
        // still filling in the form (they made the "new order" sound ring too early).
        $statuses = array_diff(array_keys(wc_get_order_statuses()), array('wc-checkout-draft'));
        $args = array(
            'type' => 'shop_order',
            'status' => array_values($statuses),
            'limit' => 1,
            // The newest order is the one with the highest number (an imported or re-dated order can carry any date).
            'orderby' => 'ID',
            'order' => 'DESC',
            'return' => 'ids',
        );
        $orders = wc_get_orders($args);
        return !empty($orders) ? $orders[0] : 0;
    }
    /**
     * AJAX handler to check for new orders.
     */
    public static function ajax_check_new_orders()
    {
        check_ajax_referer('yeemenu_admin_orders_nonce', 'nonce');
        if (!current_user_can('edit_shop_orders')) {
            wp_send_json_error(array('message' => __('Permission denied.', 'yeemenu')));
        }
        $last_id = isset($_POST['last_id']) ? absint($_POST['last_id']) : 0;
        $current_latest = self::get_latest_order_id();
        $order = ($current_latest > $last_id) ? wc_get_order($current_latest) : false;
        if ($order) {
            wp_send_json_success(
                array(
                    'new_order' => true,
                    'last_id' => $current_latest,
                    'order_url' => $order->get_edit_order_url(),
                    /* translators: %s: order number */
                    'message' => sprintf(__('New Order #%s received!', 'yeemenu'), $order->get_order_number()),
                )
            );
        }
        wp_send_json_success(array('new_order' => false));
    }
    /**
     * Render the audio notification template.
     */
    public static function render_admin_audio_notification()
    {
        // Only load if the new order alert is enabled
        if (get_option('yeemenu_notify_admin_new_order', 'yes') !== 'yes' || !current_user_can('edit_shop_orders')) {
            return;
        }

        $template_path = YEEKIT_MENU_PATH . 'templates/admin/admin-order-notification.php';
        if (file_exists($template_path)) {
            include $template_path;
        }
    }
    /**
     * AJAX handler to mark an order status.
     */
    public static function ajax_mark_order_status()
    {
        check_ajax_referer('yeemenu_admin_orders_nonce', 'nonce');

        $order_id = isset($_POST['order_id']) ? absint($_POST['order_id']) : 0;
        if (!current_user_can('manage_woocommerce') || ($order_id && !current_user_can('edit_shop_order', $order_id))) {
            wp_send_json_error(array('message' => __('Permission denied.', 'yeemenu')));
        }

        $status = isset($_POST['status']) ? sanitize_text_field(wp_unslash($_POST['status'])) : '';

        if (!$order_id || !$status) {
            wp_send_json_error(array('message' => __('Invalid data.', 'yeemenu')));
        }

        $order = wc_get_order($order_id);
        if (!$order) {
            wp_send_json_error(array('message' => __('Order not found.', 'yeemenu')));
        }

        $allowed_statuses = array('completed', 'cancelled');
        if (!in_array($status, $allowed_statuses, true)) {
            wp_send_json_error(array('message' => __('Status not allowed.', 'yeemenu')));
        }

        $order->update_status($status, __('Order updated via YeeMenu Quick Actions.', 'yeemenu'));

        wp_send_json_success(array(
            'message' => __('Order status updated!', 'yeemenu'),
            'id' => $order_id
        ));
    }
    /**
     * Add custom columns to the orders list table.
     *
     * @param array $columns Existing columns.
     * @return array Modified columns.
     */
    public static function add_custom_columns($columns)
    {
        $new_columns = array();
        foreach ($columns as $key => $label) {
            $new_columns[$key] = $label;
            // Insert after the "order_status" column
            if ($key === 'order_status') {
                $new_columns['yeemenu_service_type'] = __('Service', 'yeemenu');
                $new_columns['yeemenu_branch'] = __('Branch', 'yeemenu');
                $new_columns['yeemenu_guests'] = __('Guests', 'yeemenu');
                $new_columns['yeemenu_time_slot'] = __('Time Slot', 'yeemenu');
                $new_columns['yeemenu_actions'] = __('Actions', 'yeemenu');
            }
        }
        return $new_columns;
    }
    /**
     * Hide specific columns by default.
     *
     * @param array     $hidden List of hidden columns.
     * @param WP_Screen $screen Current screen object.
     * @return array Modified list of hidden columns.
     */
    public static function hide_columns_by_default($hidden, $screen)
    {
        if (isset($screen->id) && (strpos($screen->id, 'shop_order') !== false || strpos($screen->id, 'wc-orders') !== false)) {
            if (!in_array('yeemenu_branch', $hidden, true) && !in_array('yeemenu_guests', $hidden, true)) {
                $hidden[] = 'yeemenu_branch';
                $hidden[] = 'yeemenu_guests';
            }
        }
        return $hidden;
    }
    /**
     * Render custom column content for HPOS orders.
     *
     * @param string   $column_name Column identifier.
     * @param WC_Order $order       WooCommerce order object.
     */
    public static function render_custom_column_hpos($column_name, $order)
    {
        switch ($column_name) {
            case 'yeemenu_service_type':
                self::render_service_type_column($order);
                break;
            case 'yeemenu_branch':
                self::render_branch_column($order);
                break;
            case 'yeemenu_guests':
                self::render_guests_column($order);
                break;
            case 'yeemenu_time_slot':
                self::render_time_slot_column($order);
                break;
            case 'yeemenu_actions':
                self::render_actions_column($order);
                break;
        }
    }
    /**
     * Render custom column content for Legacy (CPT) orders.
     *
     * @param string $column_name Column identifier.
     * @param int    $post_id     Post ID.
     */
    public static function render_custom_column_legacy($column_name, $post_id)
    {
        $order = wc_get_order($post_id);
        if (!$order) {
            return;
        }
        switch ($column_name) {
            case 'yeemenu_service_type':
                self::render_service_type_column($order);
                break;
            case 'yeemenu_branch':
                self::render_branch_column($order);
                break;
            case 'yeemenu_guests':
                self::render_guests_column($order);
                break;
            case 'yeemenu_time_slot':
                self::render_time_slot_column($order);
                break;
            case 'yeemenu_actions':
                self::render_actions_column($order);
                break;
        }
    }
    /**
     * Render the Service Type column content.
     *
     * @param WC_Order $order WooCommerce order object.
     */
    private static function render_service_type_column($order)
    {
        $service_type = $order->get_meta('_yeemenu_service_type');
        if (empty($service_type)) {
            echo '<span class="yeemenu-col-badge yeemenu-col-badge--empty">—</span>';
            return;
        }
        $labels = array(
            'delivery' => __('Delivery', 'yeemenu'),
            'takeaway' => __('Takeaway', 'yeemenu'),
            'dine_in' => __('Dine-In', 'yeemenu'),
        );
        $label = $labels[$service_type] ?? $service_type;
        $icons = array(
            'delivery' => 'dashicons-car',
            'takeaway' => 'dashicons-clipboard',
            'dine_in' => 'dashicons-food',
        );
        $icon = $icons[$service_type] ?? 'dashicons-food';
        printf(
            '<span class="yeemenu-col-badge yeemenu-col-badge--%s"><span class="dashicons %s"></span> %s</span>',
            esc_attr($service_type),
            esc_attr($icon),
            esc_html($label)
        );
    }
    /**
     * Render the Branch column content.
     *
     * @param WC_Order $order WooCommerce order object.
     */
    private static function render_branch_column($order)
    {
        $branch_id = $order->get_meta('_yeemenu_branch');
        if (empty($branch_id)) {
            echo '<span class="yeemenu-col-badge yeemenu-col-badge--empty">—</span>';
            return;
        }

        $branches = get_option('yeemenu_store_branches', array());
        $branch_name = '';
        if (strpos($branch_id, 'branch_') === 0) {
            $index = str_replace('branch_', '', $branch_id);
            $branch_name = $branches[$index]['name'] ?? $branch_id;
        } elseif ($branch_id === 'main_branch') {
            $branch_name = __('Main Branch', 'yeemenu');
        } else {
            $branch_name = $branch_id;
        }

        printf(
            '<span class="yeemenu-col-badge yeemenu-col-badge--branch"><span class="dashicons dashicons-location"></span> %s</span>',
            esc_html($branch_name)
        );
    }

    /**
     * Render the Guest Count column content.
     *
     * @param WC_Order $order WooCommerce order object.
     */
    private static function render_guests_column($order)
    {
        $guests = $order->get_meta('_yeemenu_guest_count');
        if (empty($guests)) {
            echo '<span class="yeemenu-col-badge yeemenu-col-badge--empty">—</span>';
            return;
        }

        printf(
            '<span class="yeemenu-col-badge yeemenu-col-badge--guests"><span class="dashicons dashicons-groups"></span> %s</span>',
            esc_html($guests)
        );
    }

    /**
     * Render the Quick Actions column content.
     *
     * @param WC_Order $order WooCommerce order object.
     */
    private static function render_actions_column($order)
    {
        // Don't show actions for terminal order statuses
        $terminal_statuses = array('completed', 'cancelled', 'refunded', 'failed');
        if (in_array($order->get_status(), $terminal_statuses, true)) {
            echo '<span class="yeemenu-col-badge yeemenu-col-badge--empty">—</span>';
            return;
        }

        echo '<div class="yeemenu-quick-actions">';
        // Served Button
        printf(
            '<button type="button" class="button button-small yeemenu-quick-action yeemenu-action-serve" data-order-id="%d" data-status="completed" title="%s"><span class="dashicons dashicons-yes-alt"></span> %s</button>',
            $order->get_id(), //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            esc_attr__('Mark as Served/Completed', 'yeemenu'),
            esc_html__('Served', 'yeemenu')
        );
        // No-show Button
        printf(
            '<button type="button" class="button button-small yeemenu-quick-action yeemenu-action-skip" data-order-id="%d" data-status="cancelled" title="%s"><span class="dashicons dashicons-no-alt"></span> %s</button>',
            $order->get_id(), //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            esc_attr__('Mark as No-show/Cancel', 'yeemenu'),
            esc_html__('Skip', 'yeemenu')
        );
        echo '</div>';
    }
    /**
     * Render the Time Slot column content with countdown.
     *
     * @param WC_Order $order WooCommerce order object.
     */
    private static function render_time_slot_column($order)
    {
        // Don't show countdown for terminal order statuses
        $skip_statuses = array('failed', 'refunded', 'cancelled');
        if (in_array($order->get_status(), $skip_statuses, true)) {
            echo '<span class="yeemenu-col-badge yeemenu-col-badge--empty">—</span>';
            return;
        }
        $slot = $order->get_meta('_yeemenu_preorder_slot');
        if (empty($slot) || strpos($slot, '|') === false) {
            echo '<span class="yeemenu-col-badge yeemenu-col-badge--empty">—</span>';
            return;
        }
        list($date_part, $time_part) = explode('|', $slot);
        $times = explode('-', $time_part);
        // Use the start time for the countdown
        $slot_start_str = $date_part . ' ' . trim($times[0]);
        $slot_timestamp = strtotime($slot_start_str);
        if (!$slot_timestamp) {
            echo '<span class="yeemenu-col-badge yeemenu-col-badge--empty">—</span>';
            return;
        }
        $now = Yeemenu_Init::now();
        $diff = $slot_timestamp - $now;
        // Format the displayed time
        $time_format = get_option('time_format', 'H:i');
        $start_fmt = date_i18n($time_format, strtotime($times[0]));
        $end_fmt = isset($times[1]) ? date_i18n($time_format, strtotime(trim($times[1]))) : '';
        $time_display = $end_fmt ? ($start_fmt . '–' . $end_fmt) : $start_fmt;
        // Determine if the slot end time has also passed (for "in progress" state)
        $slot_end_timestamp = isset($times[1]) ? strtotime($date_part . ' ' . trim($times[1])) : $slot_timestamp;
        $is_in_progress = ($now >= $slot_timestamp && $now < $slot_end_timestamp);
        if ($is_in_progress) {
            // Currently in the time window
            printf(
                '<div class="yeemenu-timeslot-col">'
                    . '<span class="yeemenu-timeslot-time">%s</span>'
                    . '<span class="yeemenu-timeslot-countdown yeemenu-timeslot--active">%s</span>'
                    . '</div>',
                esc_html($time_display),
                esc_html__('Now', 'yeemenu')
            );
        } elseif ($diff > 0) {
            // Future - show countdown
            $countdown_text = self::format_time_diff($diff);
            printf(
                '<div class="yeemenu-timeslot-col">'
                    . '<span class="yeemenu-timeslot-time">%s</span>'
                    . '<span class="yeemenu-timeslot-countdown yeemenu-timeslot--upcoming">%s %s</span>'
                    . '</div>',
                esc_html($time_display),
                esc_html__('In', 'yeemenu'),
                esc_html($countdown_text)
            );
        } else {
            // Past - show overdue
            $overdue_text = self::format_time_diff(abs($diff));
            printf(
                '<div class="yeemenu-timeslot-col">'
                    . '<span class="yeemenu-timeslot-time">%s</span>'
                    . '<span class="yeemenu-timeslot-countdown yeemenu-timeslot--overdue">%s %s</span>'
                    . '</div>',
                esc_html($time_display),
                esc_html($overdue_text),
                esc_html__('ago', 'yeemenu')
            );
        }
    }
    /**
     * Format a time difference in seconds to a human-readable string.
     *
     * @param int $seconds The time difference in seconds.
     * @return string Formatted time difference.
     */
    private static function format_time_diff($seconds)
    {
        if ($seconds < 60) {
            /* translators: %d: number of seconds */
            return sprintf(_n('%d sec', '%d secs', $seconds, 'yeemenu'), $seconds);
        }
        $minutes = round($seconds / 60);
        if ($minutes < 60) {
            /* translators: %d: number of minutes */
            return sprintf(_n('%d min', '%d mins', $minutes, 'yeemenu'), $minutes);
        }
        $hours = floor($minutes / 60);
        $remaining_mins = $minutes % 60;
        if ($hours < 24) {
            if ($remaining_mins > 0) {
                /* translators: %1$d: hours, %2$d: minutes */
                return sprintf(__('%1$dh %2$dm', 'yeemenu'), $hours, $remaining_mins);
            }
            /* translators: %d: number of hours */
            return sprintf(_n('%d hour', '%d hours', $hours, 'yeemenu'), $hours);
        }
        $days = floor($hours / 24);
        $remaining_hours = $hours % 24;
        if ($remaining_hours > 0) {
            /* translators: %1$d: days, %2$d: hours */
            return sprintf(__('%1$dd %2$dh', 'yeemenu'), $days, $remaining_hours);
        }
        /* translators: %d: number of days */
        return sprintf(_n('%d day', '%d days', $days, 'yeemenu'), $days);
    }
    /**
     * Define sortable columns.
     *
     * @param array $columns Existing sortable columns.
     * @return array Modified sortable columns.
     */
    public static function sortable_columns($columns)
    {
        $columns['yeemenu_service_type'] = 'yeemenu_service_type';
        $columns['yeemenu_branch'] = 'yeemenu_branch';
        $columns['yeemenu_guests'] = 'yeemenu_guests';
        $columns['yeemenu_time_slot'] = 'yeemenu_time_slot';
        return $columns;
    }
    /**
     * Render all extra filters (HPOS).
     *
     * @param string $order_type Order type.
     * @param string $which      Top or bottom.
     */
    public static function render_extra_filters($order_type, $which)
    {
        if ($order_type !== 'shop_order' || $which !== 'top') {
            return;
        }
        self::output_filter_dropdowns();
    }
    /**
     * Render all extra filters (Legacy CPT).
     *
     * @param string $post_type Post type.
     * @param string $which     Top or bottom.
     */
    public static function render_extra_filters_legacy($post_type, $which)
    {
        if ($post_type !== 'shop_order' || $which !== 'top') {
            return;
        }
        self::output_filter_dropdowns();
    }
    /**
     * Output all filter dropdowns HTML.
     */
    private static function output_filter_dropdowns()
    {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended
        $current_timeslot = isset($_GET['yeemenu_timeslot_filter']) ? sanitize_text_field(wp_unslash($_GET['yeemenu_timeslot_filter'])) : '';
        $custom_date = isset($_GET['yeemenu_timeslot_date']) ? sanitize_text_field(wp_unslash($_GET['yeemenu_timeslot_date'])) : '';
        $current_service = isset($_GET['yeemenu_service_filter']) ? sanitize_text_field(wp_unslash($_GET['yeemenu_service_filter'])) : '';
        $current_branch = isset($_GET['yeemenu_branch_filter']) ? sanitize_text_field(wp_unslash($_GET['yeemenu_branch_filter'])) : '';
        $is_chef_view = !empty($_GET['yeemenu_chef_view']);

        // Chef View Button
        $status_key = 'status';
        $base_url = admin_url('admin.php');
        if (get_option('woocommerce_custom_orders_table_enabled') === 'yes') {
            $base_url = admin_url('admin.php?page=wc-orders');
        } else {
            $base_url = admin_url('edit.php?post_type=shop_order');
            $status_key = 'post_status';
        }

        $chef_url = add_query_arg(array(
            'yeemenu_timeslot_filter' => 'today',
            'orderby' => 'yeemenu_time_slot',
            'order' => 'asc',
            'yeemenu_chef_view' => '1',
            // Pre-select active statuses for convenience
            $status_key => 'wc-pending,wc-processing,wc-on-hold,wc-yee-reservation,wc-yee-confirmed'
        ), $base_url);

        printf(
            '<a href="%s" class="button %s" style="margin-right:10px;"><span class="dashicons dashicons-bell" style="margin-top:4px;"></span> %s</a>',
            esc_url($chef_url),
            $is_chef_view ? 'button-primary yeemenu-chef-active' : '',
            esc_html__(' Chef View', 'yeemenu')
        );

        // 1. Service Type Filter
?>
        <select name="yeemenu_service_filter" id="yeemenu_service_filter">
            <option value=""><?php esc_html_e('All Services', 'yeemenu'); ?></option>
            <option value="delivery" <?php selected($current_service, 'delivery'); ?>>
                <?php esc_html_e('Delivery', 'yeemenu'); ?></option>
            <option value="takeaway" <?php selected($current_service, 'takeaway'); ?>>
                <?php esc_html_e('Takeaway', 'yeemenu'); ?></option>
            <option value="dine_in" <?php selected($current_service, 'dine_in'); ?>><?php esc_html_e('Dine-In', 'yeemenu'); ?>
            </option>
        </select>
        <?php
        // 2. Branch Filter
        $branches = get_option('yeemenu_store_branches', array());
        ?>
        <select name="yeemenu_branch_filter" id="yeemenu_branch_filter">
            <option value=""><?php esc_html_e('All Branches', 'yeemenu'); ?></option>
            <option value="main_branch" <?php selected($current_branch, 'main_branch'); ?>>
                <?php esc_html_e('Main Branch', 'yeemenu'); ?></option>
            <?php
            if (is_array($branches)) {
                foreach ($branches as $index => $branch) {
                    if (empty($branch['name']))
                        continue;
                    $val = 'branch_' . $index;
                    echo '<option value="' . esc_attr($val) . '" ' . selected($current_branch, $val, false) . '>' . esc_html($branch['name']) . '</option>';
                }
            }
            ?>
        </select>
        <?php
        // 3. Time Slot Filter
        ?>
        <select name="yeemenu_timeslot_filter" id="yeemenu_timeslot_filter">
            <option value=""><?php esc_html_e('All Time Slots', 'yeemenu'); ?></option>
            <option value="today" <?php selected($current_timeslot, 'today'); ?>><?php esc_html_e('Today', 'yeemenu'); ?>
            </option>
            <option value="tomorrow" <?php selected($current_timeslot, 'tomorrow'); ?>>
                <?php esc_html_e('Tomorrow', 'yeemenu'); ?></option>
            <option value="custom" <?php selected($current_timeslot, 'custom'); ?>>
                <?php esc_html_e('Custom Date', 'yeemenu'); ?></option>
        </select>
        <input type="date" name="yeemenu_timeslot_date" id="yeemenu_timeslot_date" value="<?php echo esc_attr($custom_date); ?>"
            style="display: <?php echo esc_attr(($current_timeslot === 'custom') ? 'inline-block' : 'none'); ?>;" />
<?php
        // phpcs:enable WordPress.Security.NonceVerification.Recommended
    }
    /**
     * Handle sorting and filtering for HPOS orders.
     *
     * @param array $query_args WooCommerce order query arguments.
     * @return array Modified query arguments.
     */
    // public static function handle_hpos_query($query_args)
    // {
    //     // Sorting
    //     if (isset($query_args['orderby'])) {
    //         if ($query_args['orderby'] === 'yeemenu_service_type') {
    //             $query_args['meta_key'] = '_yeemenu_service_type';
    //             $query_args['orderby']  = 'meta_value';
    //         }
    //         if ($query_args['orderby'] === 'yeemenu_time_slot') {
    //             $query_args['meta_key'] = '_yeemenu_preorder_slot';
    //             $query_args['orderby']  = 'meta_value';
    //         }
    //     }
    //     // Filtering
    //     if (!empty($_GET['yeemenu_timeslot_filter'])) {
    //         $filter = sanitize_text_field(wp_unslash($_GET['yeemenu_timeslot_filter']));
    //         $date   = self::get_filter_date($filter);
    //         if ($date) {
    //             $query_args['meta_query'] = isset($query_args['meta_query']) ? $query_args['meta_query'] : array();
    //             $query_args['meta_query'][] = array(
    //                 'key'     => '_yeemenu_preorder_slot',
    //                 'value'   => $date . '|',
    //                 'compare' => 'LIKE',
    //             );
    //         }
    //     }
    //     return $query_args;
    // }
    /**
     * Handle sorting and filtering for Legacy (CPT) orders.
     *
     * @param WP_Query $query WordPress query object.
     */
    public static function handle_legacy_query($query)
    {
        //phpcs:disable WordPress.Security.NonceVerification.Recommended
        if (!is_admin() || !$query->is_main_query()) {
            return;
        }
        if (!current_user_can('edit_shop_orders')) {
            return;
        }
        if ($query->get('post_type') !== 'shop_order') {
            return;
        }
        // Sorting
        $orderby = $query->get('orderby');
        if ($orderby === 'yeemenu_service_type') {
            $query->set('meta_key', '_yeemenu_service_type');
            $query->set('orderby', 'meta_value');
        }
        if ($orderby === 'yeemenu_time_slot') {
            $query->set('meta_key', '_yeemenu_preorder_slot');
            $query->set('orderby', 'meta_value');
        }
        // Filtering
        $meta_query = $query->get('meta_query') ?: array();

        if (!empty($_GET['yeemenu_service_filter'])) {
            $meta_query[] = array(
                'key'     => '_yeemenu_service_type',
                'value'   => sanitize_text_field(wp_unslash($_GET['yeemenu_service_filter'])),
                'compare' => '=',
            );
        }

        if (!empty($_GET['yeemenu_branch_filter'])) {
            $meta_query[] = array(
                'key'     => '_yeemenu_branch',
                'value'   => sanitize_text_field(wp_unslash($_GET['yeemenu_branch_filter'])),
                'compare' => '=',
            );
        }

        if (!empty($_GET['yeemenu_timeslot_filter'])) {
            $filter = sanitize_text_field(wp_unslash($_GET['yeemenu_timeslot_filter']));
            $date   = self::get_filter_date($filter);
            if ($date) {
                $meta_query[] = array(
                    'key'     => '_yeemenu_preorder_slot',
                    'value'   => $date . '|',
                    'compare' => 'LIKE',
                );
            }
        }

        if (!empty($meta_query)) {
            $query->set('meta_query', $meta_query);
        }
        //phpcs:enable WordPress.Security.NonceVerification.Recommended
    }
    /**
     * Handle Order Sorting and Filtering (HPOS Compatible)
     * * @param array $query_vars The query variables.
     * @return array Updated query variables.
     */
    public static function handle_order_query_customization($query_vars)
    {
        if (!is_admin()) {
            return $query_vars;
        }
        //phpcs:disable WordPress.Security.NonceVerification.Recommended
        // --- 1. Security Check (Nonce & Permissions) ---
        // WooCommerce admin pages use 'woocommerce-orders' nonce for filtering
        if (isset($_GET['yeemenu_timeslot_filter'])) {
            if (!current_user_can('manage_woocommerce')) {
                return $query_vars;
            }
            // Nonce is usually handled by WC Table, but we sanitize inputs strictly
        }
        // --- 2. Sorting & Status Logic ---
        if (!empty($_GET['status']) && strpos($_GET['status'], ',') !== false) { //phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
            $query_vars['status'] = explode(',', sanitize_text_field(wp_unslash($_GET['status'])));
        }
        $orderby = isset($_GET['orderby']) ? sanitize_text_field(wp_unslash($_GET['orderby'])) : '';
        if ('yeemenu_service_type' === $orderby) {
            $query_vars['meta_key'] = '_yeemenu_service_type';
            $query_vars['orderby'] = 'meta_value';
        } elseif ('yeemenu_branch' === $orderby) {
            $query_vars['meta_key'] = '_yeemenu_branch';
            $query_vars['orderby'] = 'meta_value';
        } elseif ('yeemenu_guests' === $orderby) {
            $query_vars['meta_key'] = '_yeemenu_guest_count';
            $query_vars['orderby'] = 'meta_value_num';
        } elseif ('yeemenu_time_slot' === $orderby) {
            $query_vars['meta_key'] = '_yeemenu_preorder_slot';
            $query_vars['orderby'] = 'meta_value';
        }
        // --- 3. Filtering Logic ---
        // Service Filter
        if (!empty($_GET['yeemenu_service_filter'])) {
            $query_vars['meta_query'][] = array(
                'key' => '_yeemenu_service_type',
                'value' => sanitize_text_field(wp_unslash($_GET['yeemenu_service_filter'])),
                'compare' => '=',
            );
        }
        // Branch Filter
        if (!empty($_GET['yeemenu_branch_filter'])) {
            $query_vars['meta_query'][] = array(
                'key' => '_yeemenu_branch',
                'value' => sanitize_text_field(wp_unslash($_GET['yeemenu_branch_filter'])),
                'compare' => '=',
            );
        }
        // Time Slot Filter
        if (!empty($_GET['yeemenu_timeslot_filter'])) {
            $filter_val = sanitize_text_field(wp_unslash($_GET['yeemenu_timeslot_filter']));
            $date = self::get_filter_date($filter_val);
            if ($date) {
                $query_vars['meta_query'][] = array(
                    'key' => '_yeemenu_preorder_slot',
                    'value' => $date . '|',
                    'compare' => 'LIKE',
                );
            }
        }
        return $query_vars;
        //phpcs:enable WordPress.Security.NonceVerification.Recommended
    }
    /**
     * Convert filter value to a date string (YYYY-MM-DD).
     *
     * @param string $filter Filter value (today|tomorrow).
     * @return string|false Date string or false if invalid.
     */
    private static function get_filter_date($filter)
    {
        //phpcs:disable WordPress.Security.NonceVerification.Recommended -- Get route is safe
        switch ($filter) {
            case 'today':
                // The same clock as the time slots themselves (Yeemenu_Init::now() is the site's local time).
                return gmdate('Y-m-d', Yeemenu_Init::now());
            case 'tomorrow':
                return gmdate('Y-m-d', Yeemenu_Init::now() + DAY_IN_SECONDS);
            case 'custom':
                if (!empty($_GET['yeemenu_timeslot_date'])) {
                    $date = sanitize_text_field(wp_unslash($_GET['yeemenu_timeslot_date']));
                    // Validate YYYY-MM-DD format
                    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                        return $date;
                    }
                }
                return false;
            default:
                return false;
        }
        //phpcs:enable WordPress.Security.NonceVerification.Recommended
    }
}
