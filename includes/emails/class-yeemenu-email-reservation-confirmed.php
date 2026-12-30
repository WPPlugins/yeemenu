<?php
if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('WC_Email')) {
    return;
}

class Yeemenu_Email_Reservation_Confirmed extends WC_Email
{
    /**
     * Constructor.
     */
    public function __construct()
    {
        $this->id             = 'yeemenu_reservation_confirmed';
        $this->customer_email = true;
        $this->title          = __('Reservation Confirmed', 'yeemenu');
        $this->description    = __('Reservation confirmed emails are sent to customers when their table reservation is approved.', 'yeemenu');
        $this->heading        = __('Reservation Confirmed', 'yeemenu');
        $this->subject        = __('[{site_title}] Your reservation at {site_title} is confirmed!', 'yeemenu');
        $this->template_html  = 'emails/customer-reservation-confirmed.php';
        $this->template_plain = 'emails/plain/customer-reservation-confirmed.php';
        $this->placeholders   = array(
            '{site_title}'   => $this->get_blogname(),
            '{order_date}'   => '',
            '{order_number}' => '',
        );

        // Triggers
        add_action('woocommerce_order_status_yee-reservation_to_yee-confirmed_notification', array($this, 'trigger'), 10, 2);
        add_action('woocommerce_order_status_yee-reservation_to_processing_notification', array($this, 'trigger'), 10, 2);
        add_action('yeemenu_reservation_auto_confirmed_notification', array($this, 'trigger'), 10, 2);

        // Call parent constructor
        parent::__construct();
    }

    /**
     * Trigger the sending of this email.
     *
     * @param int $order_id The order ID.
     * @param WC_Order $order Order object.
     */
    public function trigger($order_id, $order = false)
    {
        // One e-mail per reservation and request (status hook + direct call of the reservation form).
        static $sent = array();
        if ($order_id && isset($sent[(int) $order_id])) {
            return;
        }
        $sent[(int) $order_id] = true;

        $this->setup_locale();

        if ($order_id && !is_a($order, 'WC_Order')) {
            $order = wc_get_order($order_id);
        }

        if (is_a($order, 'WC_Order')) {
            $this->object       = $order;
            $this->recipient    = $this->object->get_billing_email();
            $this->placeholders['{order_date}']   = wc_format_datetime($this->object->get_date_created());
            $this->placeholders['{order_number}'] = $this->object->get_order_number();
        }

        // Only send if it's a dine-in reservation (and the order exists)
        if (!is_a($order, 'WC_Order') || $order->get_meta('_yeemenu_service_type') !== 'dine_in') {
            $this->restore_locale();
            return;
        }

        if ($this->is_enabled() && $this->get_recipient()) {
            $this->send($this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments());
        }

        $this->restore_locale();
    }

    /**
     * Get content html.
     *
     * @return string
     */
    public function get_content_html()
    {
        return wc_get_template_html($this->template_html, array(
            'order'              => $this->object,
            'email_heading'      => $this->get_heading(),
            'additional_content' => $this->get_additional_content(),
            'sent_to_admin'      => false,
            'plain_text'         => false,
            'email'              => $this,
        ), '', YEEKIT_MENU_PATH . 'templates/');
    }

    /**
     * Get content plain.
     *
     * @return string
     */
    public function get_content_plain()
    {
        return wc_get_template_html($this->template_plain, array(
            'order'              => $this->object,
            'email_heading'      => $this->get_heading(),
            'additional_content' => $this->get_additional_content(),
            'sent_to_admin'      => false,
            'plain_text'         => true,
            'email'              => $this,
        ), '', YEEKIT_MENU_PATH . 'templates/');
    }

    /**
     * Initialize Settings Form Fields.
     */
    public function init_form_fields()
    {
        $this->form_fields = array(
            'enabled' => array(
                'title'   => __('Enable/Disable', 'yeemenu'),
                'type'    => 'checkbox',
                'label'   => __('Enable this email notification', 'yeemenu'),
                'default' => 'yes',
            ),
            'subject' => array(
                'title'       => __('Subject', 'yeemenu'),
                'type'        => 'text',
                'desc_tip'    => true,
                /* translators: %s: list of available placeholders */
                'description' => sprintf(__('Available placeholders: %s', 'yeemenu'), '<code>{site_title}, {order_date}, {order_number}</code>'),
                'placeholder' => $this->get_default_subject(),
                'default'     => '',
            ),
            'heading' => array(
                'title'       => __('Email heading', 'yeemenu'),
                'type'        => 'text',
                'desc_tip'    => true,
                /* translators: %s: list of available placeholders */
                'description' => sprintf(__('Available placeholders: %s', 'yeemenu'), '<code>{site_title}, {order_date}, {order_number}</code>'),
                'placeholder' => $this->get_default_heading(),
                'default'     => '',
            ),
            'additional_content' => array(
                'title'       => __('Additional content', 'yeemenu'),
                'description' => __('Text to appear below the main email content.', 'yeemenu'),
                'css'         => 'width:400px; height: 75px;',
                'placeholder' => __('We look forward to hosting you!', 'yeemenu'),
                'type'        => 'textarea',
                'default'     => $this->get_default_additional_content(),
                'desc_tip'    => true,
            ),
            'email_type' => array(
                'title'       => __('Email type', 'yeemenu'),
                'type'        => 'select',
                'description' => __('Choose which format of email to send.', 'yeemenu'),
                'default'     => 'html',
                'class'       => 'email_type wc-enhanced-select',
                'options'     => $this->get_email_type_options(),
                'desc_tip'    => true,
            ),
        );
    }
}
