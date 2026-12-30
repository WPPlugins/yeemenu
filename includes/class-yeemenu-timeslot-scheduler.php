<?php
/**
 * YeeMenu Time Slot Scheduler
 *
 * Manages WP-Cron events to send reminder emails before time slots.
 *
 * @package YeeMenu
 */

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Class Yeemenu_Timeslot_Scheduler
 */
class Yeemenu_Timeslot_Scheduler
{
    /**
     * Cron hook name.
     */
    const CRON_HOOK = 'yeemenu_check_timeslot_reminders';

    /**
     * Custom cron interval name.
     */
    const CRON_INTERVAL = 'yeemenu_every_five_minutes';

    /**
     * Initialize the scheduler.
     */
    public static function init()
    {
        add_filter('cron_schedules', array(__CLASS__, 'add_cron_interval'));
        add_action(self::CRON_HOOK, array(__CLASS__, 'check_and_send_reminders'));

        // Schedule the event if not already scheduled.
        if (!wp_next_scheduled(self::CRON_HOOK)) {
            wp_schedule_event(time(), self::CRON_INTERVAL, self::CRON_HOOK);
        }
    }

    /**
     * Add a custom 5-minute cron interval.
     *
     * @param array $schedules Existing cron schedules.
     * @return array Modified schedules.
     */
    public static function add_cron_interval($schedules)
    {
        $schedules[self::CRON_INTERVAL] = array(
            'interval' => 300, // 5 minutes in seconds.
            'display'  => __('Every 5 Minutes', 'yeemenu'),
        );
        return $schedules;
    }

    /**
     * Check for orders with upcoming time slots and send reminders.
     */
    public static function check_and_send_reminders()
    {
        // Get the email instance from WooCommerce.
        $mailer = WC()->mailer();
        $emails = $mailer->get_emails();

        if (!isset($emails['Yeemenu_Email_Timeslot_Reminder'])) {
            return;
        }

        $email_instance = $emails['Yeemenu_Email_Timeslot_Reminder'];

        // Check if enabled.
        if ($email_instance->is_enabled() !== true) {
            return;
        }

        $minutes_before = $email_instance->get_minutes_before();
        $service_types  = $email_instance->get_service_types();

        if (empty($service_types)) {
            return;
        }

        $now = Yeemenu_Init::now();
        $window_start = $now;
        $window_end   = $now + ($minutes_before * 60);

        // Query orders that have a preorder slot and haven't been reminded yet.
        $args = array(
            // 1.2.0: confirmed table reservations too.
            'status'     => array('wc-processing', 'wc-on-hold', 'wc-pending', 'wc-yee-confirmed'),
            'limit'      => 50,
            'meta_query' => array(
                'relation' => 'AND',
                // Only the orders whose slot is on the day(s) of the reminder window. Before 1.2.0 every order
                // with a slot that never got a reminder (all the past ones) was read, 50 at a time, so newer
                // orders were never reached.
                array(
                    'relation' => 'OR',
                    array(
                        'key'     => '_yeemenu_preorder_slot',
                        'value'   => gmdate('Y-m-d', $window_start) . '|',
                        'compare' => 'LIKE',
                    ),
                    array(
                        'key'     => '_yeemenu_preorder_slot',
                        'value'   => gmdate('Y-m-d', $window_end) . '|',
                        'compare' => 'LIKE',
                    ),
                ),
                array(
                    'key'     => '_yeemenu_reminder_sent',
                    'compare' => 'NOT EXISTS',
                ),
            ),
        );

        $orders = wc_get_orders($args);

        if (empty($orders)) {
            return;
        }

        foreach ($orders as $order) {
            $service_type = $order->get_meta('_yeemenu_service_type');

            // Skip if this service type is not configured for reminders.
            if (!in_array($service_type, $service_types, true)) {
                continue;
            }

            $slot = $order->get_meta('_yeemenu_preorder_slot');
            if (empty($slot) || strpos($slot, '|') === false) {
                continue;
            }

            list($date_part, $time_part) = explode('|', $slot);
            $times = explode('-', $time_part);
            $slot_start_str = $date_part . ' ' . trim($times[0]);
            $slot_timestamp = strtotime($slot_start_str);

            if (!$slot_timestamp) {
                continue;
            }

            // Check if the slot start time is within our reminder window.
            // The slot should be in the future AND within `minutes_before` from now.
            if ($slot_timestamp >= $window_start && $slot_timestamp <= $window_end) {
                // Send the reminder email.
                $email_instance->trigger($order->get_id(), $order);

                // Mark the order so we don't send again.
                $order->update_meta_data('_yeemenu_reminder_sent', 1);
                $order->save();
            }
        }
    }

    /**
     * Unschedule the cron event (called on plugin deactivation).
     */
    public static function deactivate()
    {
        $timestamp = wp_next_scheduled(self::CRON_HOOK);
        if ($timestamp) {
            wp_unschedule_event($timestamp, self::CRON_HOOK);
        }
    }
}
