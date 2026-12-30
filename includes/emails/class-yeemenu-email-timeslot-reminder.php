<?php

/**
 * YeeMenu Time Slot Reminder Email
 *
 * Sends a reminder email to the customer before their preferred time slot.
 *
 * @package YeeMenu
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Yeemenu_Email_Timeslot_Reminder
 *
 * @extends WC_Email
 */
class Yeemenu_Email_Timeslot_Reminder extends WC_Email
{
    /**
     * Service type for this order.
     *
     * @var string
     */
    public $service_type = '';

    /**
     * Service type label.
     *
     * @var string
     */
    public $service_label = '';

    /**
     * Branch name.
     *
     * @var string
     */
    public $branch_name = '';

    /**
     * Formatted time slot.
     *
     * @var string
     */
    public $timeslot = '';

    /**
     * Constructor.
     */
    public function __construct()
    {
        $this->id = 'yeemenu_timeslot_reminder';
        $this->customer_email = true;
        $this->title = __('Menu Time Slot Reminder', 'yeemenu');
        $this->description = __('This email is sent to the customer before their preferred time slot as a reminder.', 'yeemenu');

        $this->template_html = 'emails/customer-timeslot-reminder.php';
        $this->template_plain = 'emails/plain/customer-timeslot-reminder.php';
        $this->template_base = YEEKIT_MENU_PATH . 'templates/';

        $this->placeholders = array(
            '{order_date}' => '',
            '{order_number}' => '',
            '{timeslot}' => '',
        );

        // Default values.
        $this->heading = __('Your time slot is coming up!', 'yeemenu');
        $this->subject = __('[{site_title}]: Reminder for Order #{order_number} – Time Slot at {timeslot}', 'yeemenu');

        // Call parent constructor.
        parent::__construct();
    }

    /**
     * Get default subject.
     *
     * @return string
     */
    public function get_default_subject()
    {
        return __('[{site_title}]: Reminder for Order #{order_number} – Time Slot at {timeslot}', 'yeemenu');
    }

    /**
     * Get default heading.
     *
     * @return string
     */
    public function get_default_heading()
    {
        return __('Your time slot is coming up!', 'yeemenu');
    }

    /**
     * Trigger the email.
     *
     * @param int      $order_id Order ID.
     * @param WC_Order $order    Order object.
     */
    public function trigger($order_id, $order = null)
    {
        $this->setup_locale();

        if ($order_id && !is_a($order, 'WC_Order')) {
            $order = wc_get_order($order_id);
        }

        if (!$order) {
            $this->restore_locale();
            return;
        }

        $this->object = $order;
        $this->recipient = $order->get_billing_email();

        // Populate service details.
        $this->service_type = $order->get_meta('_yeemenu_service_type');
        $service_labels = array(
            'delivery' => __('Delivery', 'yeemenu'),
            'takeaway' => __('Takeaway', 'yeemenu'),
            'dine_in' => __('Dine-In', 'yeemenu'),
        );
        $this->service_label = $service_labels[$this->service_type] ?? $this->service_type;

        // Branch name.
        $branch_id = $order->get_meta('_yeemenu_branch');
        $this->branch_name = '';
        if (!empty($branch_id)) {
            if ($branch_id === 'main_branch') {
                $this->branch_name = __('Main Branch', 'yeemenu');
            } else {
                $branches = get_option('yeemenu_store_branches', array());
                $idx = str_replace('branch_', '', $branch_id);
                $this->branch_name = $branches[$idx]['name'] ?? $branch_id;
            }
        }

        // Time slot.
        $slot = $order->get_meta('_yeemenu_preorder_slot');
        if (class_exists('Yeemenu_Init') && method_exists('Yeemenu_Init', 'format_stored_slot')) {
            $this->timeslot = Yeemenu_Init::format_stored_slot($slot);
        } else {
            $this->timeslot = $slot;
        }

        // Set placeholders.
        $this->placeholders['{order_date}'] = wc_format_datetime($order->get_date_created());
        $this->placeholders['{order_number}'] = $order->get_order_number();
        $this->placeholders['{timeslot}'] = $this->timeslot;

        if (!$this->is_enabled() || !$this->get_recipient()) {
            $this->restore_locale();
            return;
        }

        $this->send(
            $this->get_recipient(),
            $this->get_subject(),
            $this->get_content(),
            $this->get_headers(),
            $this->get_attachments()
        );

        $this->restore_locale();
    }

    /**
     * Get content HTML.
     *
     * @return string
     */
    public function get_content_html()
    {
        return wc_get_template_html(
            $this->template_html,
            array(
                'order' => $this->object,
                'email_heading' => $this->get_heading(),
                'service_type' => $this->service_type,
                'service_label' => $this->service_label,
                'branch_name' => $this->branch_name,
                'timeslot' => $this->timeslot,
                'additional_content' => $this->get_additional_content(),
                'sent_to_admin' => false,
                'plain_text' => false,
                'email' => $this,
            ),
            '',
            $this->template_base
        );
    }

    /**
     * Get content plain text.
     *
     * @return string
     */
    public function get_content_plain()
    {
        return wc_get_template_html(
            $this->template_plain,
            array(
                'order' => $this->object,
                'email_heading' => $this->get_heading(),
                'service_type' => $this->service_type,
                'service_label' => $this->service_label,
                'branch_name' => $this->branch_name,
                'timeslot' => $this->timeslot,
                'additional_content' => $this->get_additional_content(),
                'sent_to_admin' => false,
                'plain_text' => true,
                'email' => $this,
            ),
            '',
            $this->template_base
        );
    }

    /**
     * Initialize Settings Form Fields.
     */
    public function init_form_fields()
    {
        /* translators: %s: list of available placeholders */
        $placeholder_text = sprintf(__('Available placeholders: %s', 'yeemenu'), '<code>{site_title}, {order_number}, {order_date}, {timeslot}</code>');

        $this->form_fields = array(
            'enabled' => array(
                'title' => __('Enable/Disable', 'yeemenu'),
                'type' => 'checkbox',
                'label' => __('Enable this email notification', 'yeemenu'),
                'default' => 'no',
            ),
            'minutes_before' => array(
                'title' => __('Minutes Before', 'yeemenu'),
                'type' => 'number',
                'description' => __('How many minutes before the time slot should the reminder be sent?', 'yeemenu'),
                'default' => '60',
                'desc_tip' => true,
                'custom_attributes' => array(
                    'min' => '5',
                    'step' => '5',
                ),
            ),
            'service_types' => array(
                'title' => __('Service Types', 'yeemenu'),
                'type' => 'multiselect',
                'description' => __('Select which service types should receive this reminder.', 'yeemenu'),
                'default' => array('delivery', 'takeaway', 'dine_in'),
                'options' => array(
                    'delivery' => __('Delivery', 'yeemenu'),
                    'takeaway' => __('Takeaway', 'yeemenu'),
                    'dine_in' => __('Dine-In', 'yeemenu'),
                ),
                'desc_tip' => true,
                'class' => 'wc-enhanced-select',
            ),
            'subject' => array(
                'title' => __('Subject', 'yeemenu'),
                'type' => 'text',
                'desc_tip' => true,
                'description' => $placeholder_text,
                'placeholder' => $this->get_default_subject(),
                'default' => '',
            ),
            'heading' => array(
                'title' => __('Email Heading', 'yeemenu'),
                'type' => 'text',
                'desc_tip' => true,
                'description' => $placeholder_text,
                'placeholder' => $this->get_default_heading(),
                'default' => '',
            ),
            'additional_content' => array(
                'title' => __('Additional content', 'yeemenu'),
                'description' => __('Text to appear below the main email content.', 'yeemenu') . ' ' . $placeholder_text,
                'css' => 'width:400px; height: 75px;',
                'placeholder' => __('N/A', 'yeemenu'),
                'type' => 'textarea',
                'default' => __('We look forward to serving you!', 'yeemenu'),
                'desc_tip' => true,
            ),
            'email_type' => array(
                'title' => __('Email type', 'yeemenu'),
                'type' => 'select',
                'description' => __('Choose which format of email to send.', 'yeemenu'),
                'default' => 'html',
                'class' => 'email_type wc-enhanced-select',
                'options' => $this->get_email_type_options(),
                'desc_tip' => true,
            ),
        );
    }

    /**
     * Get the configured minutes before value.
     *
     * @return int
     */
    public function get_minutes_before()
    {
        return absint($this->get_option('minutes_before', 60));
    }

    /**
     * Get the configured service types.
     *
     * @return array
     */
    public function get_service_types()
    {
        $types = $this->get_option('service_types', array('delivery', 'takeaway', 'dine_in'));
        return is_array($types) ? $types : array('delivery', 'takeaway', 'dine_in');
    }
}
