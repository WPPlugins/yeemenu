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
     * "Max Party Size" setting.
     *
     * @return int
     */
    public static function get_max_party()
    {
        $max = absint(get_option('yeemenu_reservation_max_party', 10));
        return $max > 0 ? $max : 10;
    }

    /**
     * "Advance Booking (days)" setting.
     *
     * @return int
     */
    public static function get_advance_days()
    {
        $days = absint(get_option('yeemenu_reservation_advance_days', 14));
        return $days > 0 ? $days : 14;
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
        $enabled_branches = Yeemenu_Init::get_enabled_branches();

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

        // 1.2.0: the two settings of the Reservations tab are used (they were ignored before).
        $guest_max = self::get_max_party();
        $date_min = gmdate('Y-m-d', Yeemenu_Init::now());
        $date_max = gmdate('Y-m-d', Yeemenu_Init::now() + self::get_advance_days() * DAY_IN_SECONDS);
        $main_color = sanitize_hex_color(get_option('yeemenu_main_color', '#E4002B'));

        ob_start();
        $template = YEEKIT_MENU_PATH . 'templates/frontend/reservation-form.php';
        if (file_exists($template)) {
            include $template;
        }
        return ob_get_clean();
    }

    /**
     * The time slots that can be booked on a date.
     *
     * @param string $date_str Date, Y-m-d.
     * @return array|WP_Error slot value ("Y-m-d|HH:MM-HH:MM") => label. WP_Error for a date that cannot be booked.
     */
    public static function get_slots_for_date($date_str)
    {
        $date_str = (string) $date_str;
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date_str, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return new WP_Error('yeemenu_invalid_date', __('Invalid date format.', 'yeemenu'));
        }
        $timestamp = strtotime($date_str . ' 00:00:00 UTC');
        $now = Yeemenu_Init::now();
        $today = gmdate('Y-m-d', $now);
        if ($date_str < $today) {
            return new WP_Error('yeemenu_past_date', __('Please choose a date that is not in the past.', 'yeemenu'));
        }
        $advance_days = self::get_advance_days();
        if ($date_str > gmdate('Y-m-d', $now + $advance_days * DAY_IN_SECONDS)) {
            /* translators: %d: number of days */
            return new WP_Error('yeemenu_too_far', sprintf(_n('Reservations can be made up to %d day in advance.', 'Reservations can be made up to %d days in advance.', $advance_days, 'yeemenu'), $advance_days));
        }

        // The timings are saved under the English day names, whatever the site language is.
        $day_name = Yeemenu_Init::day_key($timestamp);
        $timings = get_option('yeemenu_restaurant_timings', Yeemenu_Init::get_default_restaurant_timings());
        $duration = intval(get_option('yeemenu_slot_duration', 60));
        if ($duration < 1) {
            $duration = 60;
        }
        $time_format = get_option('time_format', 'H:i');

        $slots = array();

        if (is_array($timings) && isset($timings[$day_name]) && is_array($timings[$day_name]) && empty($timings[$day_name]['closed'])) {
            $day_data = $timings[$day_name];
            $day_slots = isset($day_data['slots']) ? $day_data['slots'] : $day_data;

            $is_today = ($date_str === $today);
            $current_minutes = $is_today ? Yeemenu_Init::minutes_of_day($now) : 0;

            foreach ((array) $day_slots as $slot) {
                if (!is_array($slot) || empty($slot['open']) || empty($slot['close'])) {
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

                    $full_value = $date_str . '|' . sprintf('%02d:%02d-%02d:%02d', $start_h, $start_m, $end_h, $end_m);
                    $slots[$full_value] = $time_label;

                    $t += $duration;
                }
            }
        }

        return $slots;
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

        $slots = self::get_slots_for_date($date_str);
        if (is_wp_error($slots)) {
            wp_send_json_error(array('message' => $slots->get_error_message()));
        }

        wp_send_json_success(array('slots' => $slots));
    }

    /**
     * Check and clean what the reservation form sent.
     *
     * @param array $input Raw (unslashed) values: first_name, last_name, phone, email, branch, slot, guests, notes.
     * @return array|WP_Error Clean values, or the error(s) to show.
     */
    public static function validate_submission($input)
    {
        $get = function ($key) use ($input) {
            return (isset($input[$key]) && is_scalar($input[$key])) ? (string) $input[$key] : '';
        };
        $first_name = self::clean_name($get('first_name'));
        $last_name = self::clean_name($get('last_name'));
        $phone = sanitize_text_field($get('phone'));
        $email = sanitize_email($get('email'));
        $branch = sanitize_text_field($get('branch'));
        $slot = sanitize_text_field($get('slot'));
        $guests = absint($get('guests'));
        $notes = sanitize_textarea_field($get('notes'));
        if (function_exists('mb_substr')) {
            $notes = mb_substr($notes, 0, 500);
        } else {
            $notes = substr($notes, 0, 500);
        }

        $errors = array();
        if ('' === $first_name) {
            $errors[] = __('First name is required.', 'yeemenu');
        }
        if ('' === $last_name) {
            $errors[] = __('Last name is required.', 'yeemenu');
        }
        // A name is a name: no links (the name is printed in the e-mails the site sends).
        if (self::looks_like_link($first_name . ' ' . $last_name)) {
            $errors[] = __('Please enter your name without links.', 'yeemenu');
        }
        if ('' === $phone) {
            $errors[] = __('Phone number is required.', 'yeemenu');
        } elseif (!preg_match('/^[0-9+()\-\.\/ ]{4,25}$/', $phone) || !preg_match('/[0-9]{4,}/', preg_replace('/[^0-9]/', '', $phone))) {
            $errors[] = __('Please enter a valid phone number.', 'yeemenu');
        }
        if (empty($email) || !is_email($email)) {
            $errors[] = __('A valid email address is required.', 'yeemenu');
        }
        // The time slot must be one the form offers for that date (opening hours, not in the past, not too far ahead).
        $slot_ok = false;
        if ('' === $slot) {
            $errors[] = __('Please select a date and time slot.', 'yeemenu');
        } else {
            $date_part = strpos($slot, '|') !== false ? substr($slot, 0, strpos($slot, '|')) : '';
            $slots = self::get_slots_for_date($date_part);
            if (is_wp_error($slots)) {
                $errors[] = $slots->get_error_message();
            } elseif (!isset($slots[$slot])) {
                $errors[] = __('This time slot is not available. Please choose another one.', 'yeemenu');
            } else {
                $slot_ok = true;
            }
        }
        $max_party = self::get_max_party();
        if ($guests < 1) {
            $errors[] = __('Number of guests must be at least 1.', 'yeemenu');
        } elseif ($guests > $max_party) {
            /* translators: %d: maximum number of guests */
            $errors[] = sprintf(__('We accept reservations for up to %d guests online. Please contact us for a larger party.', 'yeemenu'), $max_party);
        }
        // The location must be one of the enabled branches.
        $branches = Yeemenu_Init::get_enabled_branches();
        if ('' === $branch && 1 === count($branches)) {
            $branch = (string) array_key_first($branches);
        }
        if (!isset($branches[$branch])) {
            $errors[] = __('Please choose a location.', 'yeemenu');
        }
        if (!empty($errors)) {
            return new WP_Error('yeemenu_reservation_invalid', implode(' ', $errors));
        }
        return compact('first_name', 'last_name', 'phone', 'email', 'branch', 'slot', 'guests', 'notes');
    }

    /**
     * A person's name for the order: one line, no markup, at most 60 characters.
     *
     * @param string $name Raw name.
     * @return string
     */
    private static function clean_name($name)
    {
        $name = sanitize_text_field($name);
        $name = trim(str_replace(array('<', '>', '"', ',', ';', ':'), ' ', $name));
        $name = preg_replace('/\s+/', ' ', $name);
        return function_exists('mb_substr') ? mb_substr($name, 0, 60) : substr($name, 0, 60);
    }

    /**
     * Whether a text contains something that looks like a web or e-mail address.
     *
     * @param string $text Text.
     * @return bool
     */
    private static function looks_like_link($text)
    {
        return (bool) preg_match('#(https?:|www\.|//|@|\.[a-z]{2,10}(/|\s|$))#i', $text);
    }

    /**
     * The address of the visitor, for the rate limit.
     *
     * @return string
     */
    private static function get_client_ip()
    {
        $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
        // Sites behind a proxy or CDN can return the real visitor address here.
        return (string) apply_filters('yeemenu_reservation_client_ip', $ip);
    }

    /**
     * Rate limit of the form: by default 5 reservations per 15 minutes per visitor address and 3 per hour per
     * e-mail address. Counted with transients; a limit of 0 switches that check off.
     *
     * @param string $email  E-mail address of the reservation.
     * @param bool   $record True: count this reservation. False: only check.
     * @return bool True when the reservation may go on.
     */
    public static function check_rate_limit($email, $record = false)
    {
        $limits = wp_parse_args((array) apply_filters('yeemenu_reservation_rate_limit', array()), array(
            'ip' => 5,
            'ip_window' => 15 * MINUTE_IN_SECONDS,
            'email' => 3,
            'email_window' => HOUR_IN_SECONDS,
        ));
        $ip = self::get_client_ip();
        $buckets = array();
        if ((int) $limits['ip'] > 0 && '' !== $ip) {
            $buckets['yeemenu_res_ip_' . md5($ip)] = array((int) $limits['ip'], (int) $limits['ip_window']);
        }
        if ((int) $limits['email'] > 0 && '' !== $email) {
            $buckets['yeemenu_res_em_' . md5(strtolower($email))] = array((int) $limits['email'], (int) $limits['email_window']);
        }
        $now = time();
        foreach ($buckets as $key => $rule) {
            $data = get_transient($key);
            if (!is_array($data) || empty($data['until']) || $data['until'] <= $now) {
                $data = array('count' => 0, 'until' => $now + max(60, $rule[1]));
            }
            if ($data['count'] >= $rule[0]) {
                return false;
            }
            if ($record) {
                $data['count']++;
                set_transient($key, $data, max(1, $data['until'] - $now));
            }
        }
        return true;
    }

    /**
     * AJAX: Submit a reservation and create a WooCommerce order.
     */
    public static function ajax_submit_reservation()
    {
        check_ajax_referer('yeemenu-nonce', 'nonce');

        // Collect, sanitize and validate
        $data = self::validate_submission(wp_unslash($_POST)); //phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        if (is_wp_error($data)) {
            wp_send_json_error(array('message' => $data->get_error_message()));
        }
        // The form creates an order and sends e-mails: not more than a few per visitor.
        if (!self::check_rate_limit($data['email'], true)) {
            wp_send_json_error(array('message' => __('Too many reservation requests. Please try again later or contact us by phone.', 'yeemenu')));
        }
        $first_name = $data['first_name'];
        $last_name = $data['last_name'];
        $phone = $data['phone'];
        $email = $data['email'];
        $branch = $data['branch'];
        $slot = $data['slot'];
        $guests = $data['guests'];
        $notes = $data['notes'];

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

        // Directly trigger admin email — WC hooks are unreliable in AJAX for custom statuses.
        // (The e-mail classes send one e-mail per order and request, also when the status hook has fired too.)
        if (isset($emails['Yeemenu_Email_New_Reservation'])) {
            $emails['Yeemenu_Email_New_Reservation']->trigger($order->get_id(), $order);
        }

        // If auto-confirmed, also trigger customer confirmed email
        if ($initial_status === 'yee-confirmed' && isset($emails['Yeemenu_Email_Reservation_Confirmed'])) {
            $emails['Yeemenu_Email_Reservation_Confirmed']->trigger($order->get_id(), $order);
        }

        if ($initial_status === 'yee-confirmed') {
            $title = __('Reservation Confirmed!', 'yeemenu');
            $message = __('Your table has been reserved successfully!', 'yeemenu');
        } else {
            // Not confirmed yet: the restaurant still has to approve it.
            $title = __('Reservation Request Sent', 'yeemenu');
            $message = __('We have received your request and will confirm your table by email.', 'yeemenu');
        }
        wp_send_json_success(array(
            'title' => $title,
            'message' => $message,
            'order_id' => $order->get_id(),
        ));
    }
}
