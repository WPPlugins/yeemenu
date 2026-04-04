<?php

/**
 * YeeMenu Table Reservation.
 *
 * Handles the [yeemenu_reservation] shortcode and AJAX submission.
 * Reservations are stored as WooCommerce orders with service_type = dine_in.
 */
if (!defined('ABSPATH')) {
    exit;
}

class Yeemenu_Reservation
{
    /**
     * Init hooks.
     */
    public static function init()
    {
        add_shortcode('yeemenu_reservation', array(__CLASS__, 'render_shortcode'));
        add_action('wp_ajax_yeemenu_submit_reservation', array(__CLASS__, 'ajax_submit_reservation'));
        add_action('wp_ajax_nopriv_yeemenu_submit_reservation', array(__CLASS__, 'ajax_submit_reservation'));
        add_action('wp_ajax_yeemenu_get_slots_for_date', array(__CLASS__, 'ajax_get_slots_for_date'));
        add_action('wp_ajax_nopriv_yeemenu_get_slots_for_date', array(__CLASS__, 'ajax_get_slots_for_date'));
    }

    /**
     * Render the [yeemenu_reservation] shortcode.
     *
     * @param array $atts Shortcode attributes.
     * @return string HTML output.
     */
    public static function render_shortcode($atts)
    {
        $atts = shortcode_atts(array(
            'title' => __('Reserve a Table', 'yeemenu'),
        ), $atts, 'yeemenu_reservation');

        // Gather data for the template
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
            $fallback_addr = trim($store_address . (!empty($store_city) ? ', ' . $store_city : ''));
            $enabled_branches['main_branch'] = array(
                'name' => __('Main Branch', 'yeemenu'),
                'address' => $fallback_addr,
            );
        }

        // Get available days (which days have timings)
        $timings = get_option('yeemenu_restaurant_timings', Yeemenu_Init::get_default_restaurant_timings());
        $available_days = array();
        if (is_array($timings)) {
            foreach ($timings as $day => $data) {
                if (empty($data['closed'])) {
                    $available_days[] = $day;
                }
            }
        }

        $guest_max = 20;
        $main_color = get_option('yeemenu_main_color', '#E4002B');

        ob_start();
        $template = YEEKIT_MENU_PATH . 'templates/frontend/reservation-form.php';
        if (file_exists($template)) {
            include $template;
        }
        return ob_get_clean();
    }

    /**
     * AJAX: Get available time slots for a specific date.
     */
    public static function ajax_get_slots_for_date()
    {
        check_ajax_referer('yeemenu-nonce', 'nonce');

        $date_str = isset($_POST['date']) ? sanitize_text_field(wp_unslash($_POST['date'])) : '';
        if (empty($date_str)) {
            wp_send_json_error(array('message' => __('Date is required.', 'yeemenu')));
        }

        $timestamp = strtotime($date_str);
        if (!$timestamp) {
            wp_send_json_error(array('message' => __('Invalid date format.', 'yeemenu')));
        }

        $day_name = date_i18n('l', $timestamp);
        $timings = get_option('yeemenu_restaurant_timings', Yeemenu_Init::get_default_restaurant_timings());
        $duration = intval(get_option('yeemenu_slot_duration', 60));
        $time_format = get_option('time_format', 'H:i');

        $slots = array();

        if (isset($timings[$day_name]) && empty($timings[$day_name]['closed'])) {
            $day_data = $timings[$day_name];
            $day_slots = isset($day_data['slots']) ? $day_data['slots'] : $day_data;

            $is_today = (gmdate('Y-m-d', $timestamp) === gmdate('Y-m-d', current_time('timestamp')));
            $current_minutes = 0;
            if ($is_today) {
                $current_minutes = intval(date_i18n('H', current_time('timestamp'))) * 60
                    + intval(date_i18n('i', current_time('timestamp')));
            }

            foreach ($day_slots as $slot) {
                if (empty($slot['open']) || empty($slot['close'])) {
                    continue;
                }
                $open_parts = explode(':', $slot['open']);
                $close_parts = explode(':', $slot['close']);
                $open_min = intval($open_parts[0]) * 60 + intval($open_parts[1] ?? 0);
                $close_min = intval($close_parts[0]) * 60 + intval($close_parts[1] ?? 0);

                $t = $open_min;
                if ($is_today && $current_minutes > $open_min) {
                    $passed = floor(($current_minutes - $open_min) / $duration);
                    $t = $open_min + (($passed + 1) * $duration);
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

                    $full_value = gmdate('Y-m-d', $timestamp) . '|' . sprintf('%02d:%02d-%02d:%02d', $start_h, $start_m, $end_h, $end_m);
                    $slots[$full_value] = $time_label;

                    $t += $duration;
                }
            }
        }

        wp_send_json_success(array('slots' => $slots));
    }

    /**
     * AJAX: Submit a reservation and create a WooCommerce order.
     */
    public static function ajax_submit_reservation()
    {
        check_ajax_referer('yeemenu-nonce', 'nonce');

        // Collect and sanitize
        $first_name = isset($_POST['first_name']) ? sanitize_text_field(wp_unslash($_POST['first_name'])) : '';
        $last_name = isset($_POST['last_name']) ? sanitize_text_field(wp_unslash($_POST['last_name'])) : '';
        $phone = isset($_POST['phone']) ? sanitize_text_field(wp_unslash($_POST['phone'])) : '';
        $email = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
        $branch = isset($_POST['branch']) ? sanitize_text_field(wp_unslash($_POST['branch'])) : '';
        $slot = isset($_POST['slot']) ? sanitize_text_field(wp_unslash($_POST['slot'])) : '';
        $guests = isset($_POST['guests']) ? absint($_POST['guests']) : 1;
        $notes = isset($_POST['notes']) ? sanitize_textarea_field(wp_unslash($_POST['notes'])) : '';

        // Validate
        $errors = array();
        if (empty($first_name)) {
            $errors[] = __('First name is required.', 'yeemenu');
        }
        if (empty($last_name)) {
            $errors[] = __('Last name is required.', 'yeemenu');
        }
        if (empty($phone)) {
            $errors[] = __('Phone number is required.', 'yeemenu');
        }
        if (empty($email) || !is_email($email)) {
            $errors[] = __('A valid email address is required.', 'yeemenu');
        }
        if (empty($slot)) {
            $errors[] = __('Please select a date and time slot.', 'yeemenu');
        }
        if ($guests < 1) {
            $errors[] = __('Number of guests must be at least 1.', 'yeemenu');
        }
        if (!empty($errors)) {
            wp_send_json_error(array('message' => implode(' ', $errors)));
        }

        // Create WooCommerce order
        $order = wc_create_order(array(
            'status' => 'pending',
        ));

        if (is_wp_error($order)) {
            wp_send_json_error(array('message' => __('Could not create reservation. Please try again.', 'yeemenu')));
        }

        // Set billing details
        $order->set_billing_first_name($first_name);
        $order->set_billing_last_name($last_name);
        $order->set_billing_phone($phone);
        $order->set_billing_email($email);

        // If user is logged in, associate the order
        if (is_user_logged_in()) {
            $order->set_customer_id(get_current_user_id());
        }

        // Save YeeMenu meta (reuses existing infrastructure)
        $order->update_meta_data('_yeemenu_service_type', 'dine_in');
        $order->update_meta_data('_yeemenu_preorder_slot', $slot);
        $order->update_meta_data('_yeemenu_guest_count', $guests);
        $order->update_meta_data('_yeemenu_is_reservation', 'yes');

        if (!empty($branch)) {
            $order->update_meta_data('_yeemenu_branch', $branch);
        }
        if (!empty($notes)) {
            $order->update_meta_data('_yeemenu_order_note', $notes);
        }

        // Add a line item note for clarity in the order
        $item = new WC_Order_Item_Fee();
        $item->set_name(__('Table Reservation', 'yeemenu'));
        $item->set_total(0);
        $order->add_item($item);

        $order->set_total(0);
        $order->add_order_note(
            sprintf(
                /* translators: 1: guest first name, 2: guest last name, 3: number of guests */
                __('Table reservation by %1$s %2$s for %3$d guest(s).', 'yeemenu'),
                $first_name,
                $last_name,
                $guests
            )
        );

        $order->save();

        // Initialize WC Mailer so custom email classes are instantiated and bound to hooks
        $mailer = WC()->mailer();
        $emails = $mailer->get_emails();

        // Handle Status and Emails
        $auto_confirm = get_option('yeemenu_reservation_auto_confirm', 'no');
        $initial_status = ($auto_confirm === 'yes') ? 'yee-confirmed' : 'yee-reservation';

        $order->update_status($initial_status, __('Reservation created.', 'yeemenu'));

        // Directly trigger admin email — WC hooks are unreliable in AJAX for custom statuses
        if (isset($emails['Yeemenu_Email_New_Reservation'])) {
            $emails['Yeemenu_Email_New_Reservation']->trigger($order->get_id(), $order);
        }

        // If auto-confirmed, also trigger customer confirmed email
        if ($initial_status === 'yee-confirmed' && isset($emails['Yeemenu_Email_Reservation_Confirmed'])) {
            $emails['Yeemenu_Email_Reservation_Confirmed']->trigger($order->get_id(), $order);
        }

        wp_send_json_success(array(
            'message' => __('Your table has been reserved successfully!', 'yeemenu'),
            'order_id' => $order->get_id(),
        ));
    }
}
