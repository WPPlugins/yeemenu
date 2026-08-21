<?php

/**
 * YeeMenu WooCommerce Settings Tab.
 *
 * Adds a "YeeMenu" tab under WooCommerce → Settings.
 *
 * @package YeeMenu
 */
if (! defined('ABSPATH')) {
    exit;
}
/**
 * WC Settings Tab for YeeMenu.
 */
class Yeemenu_WC_Settings extends WC_Settings_Page
{
    /**
     * Constructor.
     */
    public function __construct()
    {
        $this->id    = 'yeemenu';
        $this->label = __('Restaurant Menu', 'yeemenu');
        // Custom field renderers for Stores and Timings sections.
        add_action('woocommerce_admin_field_yeemenu_stores', array($this, 'render_stores_field'));
        add_action('woocommerce_admin_field_yeemenu_timings', array($this, 'render_timings_field'));
        add_action('woocommerce_admin_field_yeemenu_display', array($this, 'render_display_field'));
        add_action('woocommerce_admin_field_yeemenu_addons', array($this, 'render_addons_field'));
        // Custom save handlers for complex fields.
        add_action('woocommerce_update_options_' . $this->id, array($this, 'save'));
        add_action('woocommerce_update_options_' . $this->id . '_stores', array($this, 'save_stores'));
        add_action('woocommerce_update_options_' . $this->id . '_timings', array($this, 'save_timings'));
        add_action('woocommerce_update_options_' . $this->id . '_display', array($this, 'save_display'));
        add_action('woocommerce_update_options_' . $this->id . '_addons', array($this, 'save_addons'));
        parent::__construct();
    }
    /**
     * Get sections.
     *
     * @return array
     */
    public function get_sections()
    {
        $sections = array(
            ''              => __('General', 'yeemenu'),
            'display'       => __('Shortcode Display', 'yeemenu'),
            'shipping'      => __('Service Types', 'yeemenu'),
            'stores'        => __('Stores', 'yeemenu'),
            'timings'       => __('Timings', 'yeemenu'),
            'reservations'  => __('Reservations', 'yeemenu'),
            'notifications' => __('Notifications', 'yeemenu'),
            'addons'        => __('Add-ons', 'yeemenu'),
        );
        return apply_filters('woocommerce_get_sections_' . $this->id, $sections);
    }
    /**
     * Get settings for the current section.
     *
     * @param string $current_section Current section slug.
     * @return array
     */
    public function get_settings($current_section = '')
    {
        switch ($current_section) {
            case 'display':
                $settings = $this->get_display_settings();
                break;
            case 'shipping':
                $settings = $this->get_shipping_settings();
                break;
            case 'stores':
                $settings = $this->get_stores_settings();
                break;
            case 'timings':
                $settings = $this->get_timings_settings();
                break;
            case 'reservations':
                $settings = $this->get_reservations_settings();
                break;
            case 'notifications':
                $settings = $this->get_notifications_settings();
                break;
            case 'addons':
                $settings = $this->get_addons_settings();
                break;
            default:
                $settings = $this->get_general_settings();
                break;
        }
        return apply_filters('woocommerce_get_settings_' . $this->id, $settings, $current_section);
    }
    // ─── General Settings ─────────────────────────────────────────
    /**
     * General settings fields.
     *
     * @return array
     */
    private function get_general_settings()
    {
        return array(
            array(
                'title' => __('General Settings', 'yeemenu'),
                'type'  => 'title',
                'desc'  => __('Configure general YeeMenu options.', 'yeemenu'),
                'id'    => 'yeemenu_general_options',
            ),
            array(
                'title'   => __('Main Color', 'yeemenu'),
                'desc'    => __('Primary accent color used across the menu frontend.', 'yeemenu'),
                'id'      => 'yeemenu_main_color',
                'type'    => 'color',
                'default' => '#E4002B',
            ),
            array(
                'title'   => __('Enable Tip', 'yeemenu'),
                'desc'    => __('Allow customers to leave a tip from the cart sidebar.', 'yeemenu'),
                'id'      => 'yeemenu_enable_tip',
                'type'    => 'checkbox',
                'default' => 'yes',
            ),
            array(
                'title'   => __('Enable Order Notes', 'yeemenu'),
                'desc'    => __('Allow customers to add notes to their order.', 'yeemenu'),
                'id'      => 'yeemenu_enable_order_notes',
                'type'    => 'checkbox',
                'default' => 'yes',
            ),
            array(
                'title'   => __('Service Selection Modal', 'yeemenu'),
                'desc'    => __('Show a modal asking the customer to choose their service type when they first visit the menu page.', 'yeemenu'),
                'id'      => 'yeemenu_enable_service_modal',
                'type'    => 'checkbox',
                'default' => 'yes',
            ),
            array(
                'type' => 'sectionend',
                'id'   => 'yeemenu_general_options',
            ),
        );
    }
    // ─── Display Settings (ex-CPT fields) ─────────────────────────
    /**
     * Display / shortcode settings fields.
     *
     * @return array
     */
    private function get_display_settings()
    {
        return array(
            array(
                'title' => __('Shortcode Display', 'yeemenu'),
                'type'  => 'title',
                'desc'  => sprintf(
                    /* translators: %s: shortcode tag */
                    __('These options control how the %s shortcode renders on the frontend.', 'yeemenu'),
                    '<code>[yeemenu]</code>'
                ),
                'id'    => 'yeemenu_display_options',
            ),
            array(
                'title'    => __('Layout', 'yeemenu'),
                'desc'     => __('Choose the position of the cart sidebar.', 'yeemenu') . '<div id="yeemenu-layout-full-notice" style="display:none; color: #d63638; font-weight: bold; margin-top: 5px;">' . __('Note: Mini-cart is disabled in Full Width mode.', 'yeemenu') . '</div>',
                'id'       => 'yeemenu_layout',
                'type'     => 'select',
                'default'  => 'right',
                'options'  => array(
                    'left'  => __('3 Column', 'yeemenu'),
                    'right' => __('Right Sidebar', 'yeemenu'),
                    'top'   => __('Full Width', 'yeemenu'),
                ),
            ),
            array(
                'title'   => __('Enable Search', 'yeemenu'),
                'desc'    => __('Show search bar in menu header.', 'yeemenu'),
                'id'      => 'yeemenu_enable_search',
                'type'    => 'checkbox',
                'default' => 'yes',
            ),
            array(
                'title'   => __('Show Restaurant Timings', 'yeemenu'),
                'desc'    => __('Display open/close hours in the cart sidebar.', 'yeemenu'),
                'id'      => 'yeemenu_show_timings',
                'type'    => 'checkbox',
                'default' => 'no',
            ),
            array(
                'title'             => __('Products Per Row (Desktop)', 'yeemenu'),
                'desc'              => __('Number of products per row on desktop screens.', 'yeemenu'),
                'id'                => 'yeemenu_products_per_row_desktop',
                'type'              => 'number',
                'default'           => 4,
                'custom_attributes' => array('min' => 1, 'max' => 6),
                'css'               => 'width:80px;',
            ),
            array(
                'title'             => __('Products Per Row (Tablet)', 'yeemenu'),
                'desc'              => __('Number of products per row on tablet screens.', 'yeemenu'),
                'id'                => 'yeemenu_products_per_row_tablet',
                'type'              => 'number',
                'default'           => 3,
                'custom_attributes' => array('min' => 1, 'max' => 4),
                'css'               => 'width:80px;',
            ),
            array(
                'title'             => __('Products Per Row (Mobile)', 'yeemenu'),
                'desc'              => __('Number of products per row on mobile screens.', 'yeemenu'),
                'id'                => 'yeemenu_products_per_row_mobile',
                'type'              => 'number',
                'default'           => 2,
                'custom_attributes' => array('min' => 1, 'max' => 3),
                'css'               => 'width:80px;',
            ),
            array(
                'title'   => __('Show Top Selling', 'yeemenu'),
                'desc'    => __('Display a "Top Selling" tab at the beginning of the menu.', 'yeemenu'),
                'id'      => 'yeemenu_show_top_selling',
                'type'    => 'checkbox',
                'default' => 'yes',
            ),
            array(
                'title'   => __('Customize Top Selling', 'yeemenu'),
                'desc'    => __('Manually select products for the Top Selling section.', 'yeemenu'),
                'id'      => 'yeemenu_custom_top_selling',
                'type'    => 'checkbox',
                'default' => 'no',
            ),
            // Custom field type for category/product inclusions and exclusions.
            array(
                'type' => 'yeemenu_display',
                'id'   => 'yeemenu_display_filters',
            ),
            array(
                'type' => 'sectionend',
                'id'   => 'yeemenu_display_options',
            ),
        );
    }
    // ─── Service Types (Shipping) ─────────────────────────────────
    /**
     * Shipping / service type settings.
     *
     * @return array
     */
    private function get_shipping_settings()
    {
        return array(
            array(
                'title' => __('Service Types', 'yeemenu'),
                'type'  => 'title',
                'desc'  => __('Enable or disable the service types available to customers.', 'yeemenu'),
                'id'    => 'yeemenu_shipping_options',
            ),
            array(
                'title'   => __('Delivery', 'yeemenu'),
                'desc'    => __('Allow customers to order for delivery.', 'yeemenu'),
                'id'      => 'yeemenu_enable_delivery',
                'type'    => 'checkbox',
                'default' => 'yes',
            ),
            array(
                'title'   => __('Takeaway', 'yeemenu'),
                'desc'    => __('Allow customers to order for pickup.', 'yeemenu'),
                'id'      => 'yeemenu_enable_takeaway',
                'type'    => 'checkbox',
                'default' => 'yes',
            ),
            array(
                'title'   => __('Dine-In', 'yeemenu'),
                'desc'    => __('Allow customers to order for dine-in.', 'yeemenu'),
                'id'      => 'yeemenu_enable_dinein',
                'type'    => 'checkbox',
                'default' => 'yes',
            ),
            array(
                'title'   => __('Dine-In Guest Count', 'yeemenu'),
                'desc'    => __('Show a guest count selector for dine-in orders.', 'yeemenu'),
                'id'      => 'yeemenu_dinein_guest_count',
                'type'    => 'checkbox',
                'default' => 'yes',
            ),
            array(
                'type' => 'sectionend',
                'id'   => 'yeemenu_shipping_options',
            ),
        );
    }
    // ─── Stores ───────────────────────────────────────────────────
    /**
     * Stores settings (uses custom field type).
     *
     * @return array
     */
    private function get_stores_settings()
    {
        return array(
            array(
                'title' => __('Store Branches', 'yeemenu'),
                'type'  => 'title',
                'desc'  => __('Manage your restaurant branches.', 'yeemenu'),
                'id'    => 'yeemenu_stores_options',
            ),
            array(
                'type' => 'yeemenu_stores',
                'id'   => 'yeemenu_store_branches',
            ),
            array(
                'type' => 'sectionend',
                'id'   => 'yeemenu_stores_options',
            ),
        );
    }
    // ─── Timings ──────────────────────────────────────────────────
    /**
     * Timings settings (uses custom field type).
     *
     * @return array
     */
    private function get_timings_settings()
    {
        return array(
            array(
                'title' => __('Restaurant Timings', 'yeemenu'),
                'type'  => 'title',
                'desc'  => __('Set your restaurant opening hours and time-slot preferences.', 'yeemenu'),
                'id'    => 'yeemenu_timings_options',
            ),
            array(
                'type' => 'yeemenu_timings',
                'id'   => 'yeemenu_restaurant_timings',
            ),
            array(
                'title'             => __('Time Slot Duration', 'yeemenu'),
                'desc'              => __('minutes – Duration of each generated time slot.', 'yeemenu'),
                'id'                => 'yeemenu_slot_duration',
                'type'              => 'number',
                'default'           => 60,
                'custom_attributes' => array('min' => 15, 'max' => 240, 'step' => 15),
                'css'               => 'width:80px;',
            ),
            array(
                'title'   => __('Allow Pre-Orders', 'yeemenu'),
                'desc'    => __('Allow customers to place orders outside opening hours for a future time slot.', 'yeemenu'),
                'id'      => 'yeemenu_allow_preorder',
                'type'    => 'checkbox',
                'default' => 'yes',
            ),
            array(
                'type' => 'sectionend',
                'id'   => 'yeemenu_timings_options',
            ),
        );
    }
    // ─── Reservations ─────────────────────────────────────────────
    /**
     * Reservations settings.
     *
     * @return array
     */
    private function get_reservations_settings()
    {
        return array(
            array(
                'title' => __('Table Reservations', 'yeemenu'),
                'type'  => 'title',
                'desc'  => __('Configure table reservation settings for your restaurant.', 'yeemenu'),
                'id'    => 'yeemenu_reservations_options',
            ),
            array(
                'title'             => __('Max Party Size', 'yeemenu'),
                'desc'              => __('Maximum number of guests per reservation.', 'yeemenu'),
                'id'                => 'yeemenu_reservation_max_party',
                'type'              => 'number',
                'default'           => 10,
                'custom_attributes' => array('min' => 1, 'max' => 50),
                'css'               => 'width:80px;',
            ),
            array(
                'title'             => __('Advance Booking (days)', 'yeemenu'),
                'desc'              => __('How many days in advance customers can make a reservation.', 'yeemenu'),
                'id'                => 'yeemenu_reservation_advance_days',
                'type'              => 'number',
                'default'           => 14,
                'custom_attributes' => array('min' => 1, 'max' => 90),
                'css'               => 'width:80px;',
            ),
            array(
                'title'   => __('Auto-Confirm', 'yeemenu'),
                'desc'    => __('Automatically confirm reservations without manual approval.', 'yeemenu'),
                'id'      => 'yeemenu_reservation_auto_confirm',
                'type'    => 'checkbox',
                'default' => 'no',
            ),
            array(
                'type' => 'sectionend',
                'id'   => 'yeemenu_reservations_options',
            ),
        );
    }
    // ─── Notifications ────────────────────────────────────────────
    /**
     * Notifications settings.
     *
     * @return array
     */
    private function get_notifications_settings()
    {
        return array(
            array(
                'title' => __('Admin Notifications', 'yeemenu'),
                'type'  => 'title',
                'desc'  => __('Configure admin-facing notifications.', 'yeemenu'),
                'id'    => 'yeemenu_notifications_admin_options',
            ),
            array(
                'title'   => __('New Order Alert', 'yeemenu'),
                'desc'    => __('Show a new order notification in the admin panel.', 'yeemenu'),
                'id'      => 'yeemenu_notify_admin_new_order',
                'type'    => 'checkbox',
                'default' => 'yes',
            ),
            array(
                'title'   => __('Sound Alert', 'yeemenu'),
                'desc'    => __('Play a sound when a new order is received.', 'yeemenu'),
                'id'      => 'yeemenu_notify_admin_sound',
                'type'    => 'checkbox',
                'default' => 'yes',
            ),
            array(
                'title'   => __('Custom Sound URL', 'yeemenu'),
                'desc'    => __('Enter the URL of a custom audio file (e.g. .mp3, .wav) to play for the notification. Leave blank to use the default sound.', 'yeemenu'),
                'id'      => 'yeemenu_notify_admin_sound_url',
                'type'    => 'text',
                'default' => '',
                'css'     => 'width:400px;',
            ),
            array(
                'type' => 'sectionend',
                'id'   => 'yeemenu_notifications_admin_options',
            ),
            array(
                'title' => __('Customer Notifications', 'yeemenu'),
                'type'  => 'title',
                'desc'  => sprintf(
                    /* translators: %s: URL to WooCommerce Email settings */
                    __(
                        'All notifications are managed in <a href="%s">Email settings</a>, you can enable or disable them there.',
                        'yeemenu'
                    ),
                    admin_url('admin.php?page=wc-settings&tab=email')
                ),
                'id'    => 'yeemenu_notifications_customer_options',
            ),
            array(
                'type' => 'sectionend',
                'id'   => 'yeemenu_notifications_customer_options',
            ),
        );
    }
    /**
     * Add-ons settings fields.
     *
     * @return array
     */
    private function get_addons_settings()
    {
        return array(
            array(
                'type' => 'yeemenu_addons',
            ),
        );
    }
    // ─── Custom Field Renderers ───────────────────────────────────
    /**
     * Render the Stores custom field (branch repeater).
     *
     * @param array $value Field args.
     */
    public function render_stores_field($value)
    {
        $branches = get_option('yeemenu_store_branches', array());
        $template = YEEKIT_MENU_PATH . 'templates/admin/settings-field-stores.php';
        if (file_exists($template)) {
            include $template;
        }
    }
    /**
     * Render the Timings custom field (day-slot repeater).
     *
     * @param array $value Field args.
     */
    public function render_timings_field($value)
    {
        $timings = get_option('yeemenu_restaurant_timings', Yeemenu_Init::get_default_restaurant_timings());
        $days    = array_keys(Yeemenu_Init::get_default_restaurant_timings());
        $template = YEEKIT_MENU_PATH . 'templates/admin/settings-field-timings.php';
        if (file_exists($template)) {
            include $template;
        }
    }
    /**
     * Render the Display custom field (category/product select boxes).
     *
     * @param array $value Field args.
     */
    public function render_display_field($value)
    {
        $include_cats  = get_option('yeemenu_include_cats', array());
        $exclude_cats  = get_option('yeemenu_exclude_cats', array());
        $include_prods      = get_option('yeemenu_include_prods', array());
        $exclude_prods      = get_option('yeemenu_exclude_prods', array());
        $top_selling_prods  = get_option('yeemenu_top_selling_prods', array());

        $all_categories = get_terms(array(
            'taxonomy'   => 'product_cat',
            'hide_empty' => false,
        ));
        $all_products = wc_get_products(array(
            'limit'  => -1,
            'status' => 'publish',
        ));
        $template = YEEKIT_MENU_PATH . 'templates/admin/wc-settings-display.php';
        if (file_exists($template)) {
            include $template;
        }
    }
    // ─── Custom Save Handlers ─────────────────────────────────────
    /**
     * Save stores data.
     */
    public function save_stores()
    {
        // phpcs:disable WordPress.Security.NonceVerification.Missing -- WC handles nonce.
        if (!current_user_can('manage_woocommerce')) {
            return;
        }
        if (isset($_POST['yeemenu_store_branches'])) {
            $raw = wp_unslash($_POST['yeemenu_store_branches']); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
            $sanitised = array();
            if (is_array($raw)) {
                foreach ($raw as $branch) {
                    $sanitised[] = array(
                        'name'    => sanitize_text_field($branch['name'] ?? ''),
                        'address' => sanitize_text_field($branch['address'] ?? ''),
                        'phone'   => sanitize_text_field($branch['phone'] ?? ''),
                        'email'   => sanitize_email($branch['email'] ?? ''),
                        'enabled' => !empty($branch['enabled']) ? 'yes' : 'no',
                    );
                }
            }
            update_option('yeemenu_store_branches', $sanitised);
        } else {
            update_option('yeemenu_store_branches', array());
        }
        //phpcs:enable WordPress.Security.NonceVerification.Missing
    }
    /**
     * Save timings data.
     */
    public function save_timings()
    {
        // phpcs:disable WordPress.Security.NonceVerification.Missing -- WC handles nonce.
        if (!current_user_can('manage_woocommerce')) {
            return;
        }
        if (isset($_POST['yeemenu_restaurant_timings'])) {
            $raw = wp_unslash($_POST['yeemenu_restaurant_timings']); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
            $sanitised = array();
            $days_of_week = array('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday');
            if (is_array($raw)) {
                foreach ($days_of_week as $day) {
                    if (!isset($raw[$day])) {
                        continue;
                    }
                    $day_data = $raw[$day];
                    $closed   = !empty($day_data['closed']);
                    $slots    = array();
                    if (isset($day_data['slots']) && is_array($day_data['slots'])) {
                        foreach ($day_data['slots'] as $slot) {
                            $open  = sanitize_text_field($slot['open'] ?? '');
                            $close = sanitize_text_field($slot['close'] ?? '');
                            if (!empty($open) && !empty($close)) {
                                $slots[] = array('open' => $open, 'close' => $close);
                            }
                        }
                    }
                    $sanitised[$day] = array('closed' => $closed, 'slots' => $slots);
                }
            }
            update_option('yeemenu_restaurant_timings', $sanitised);
        }
        //phpcs:enable WordPress.Security.NonceVerification.Missing
    }
    /**
     * Save display filter data.
     */
    public function save_display()
    {
        // phpcs:disable WordPress.Security.NonceVerification.Missing -- WC handles nonce.
        // Include Categories
        if (!current_user_can('manage_woocommerce')) {
            return;
        }
        if (isset($_POST['yeemenu_include_cats'])) {
            $cats = array_map('sanitize_text_field', wp_unslash($_POST['yeemenu_include_cats'])); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
            update_option('yeemenu_include_cats', $cats);
        } else {
            delete_option('yeemenu_include_cats');
        }
        // Exclude Categories
        if (isset($_POST['yeemenu_exclude_cats'])) {
            $cats = array_map('sanitize_text_field', wp_unslash($_POST['yeemenu_exclude_cats'])); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
            update_option('yeemenu_exclude_cats', $cats);
        } else {
            delete_option('yeemenu_exclude_cats');
        }
        // Include Products
        if (isset($_POST['yeemenu_include_prods'])) {
            $prods = array_map('intval', wp_unslash($_POST['yeemenu_include_prods'])); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
            update_option('yeemenu_include_prods', $prods);
        } else {
            delete_option('yeemenu_include_prods');
        }
        // Exclude Products
        if (isset($_POST['yeemenu_exclude_prods'])) {
            $prods = array_map('intval', wp_unslash($_POST['yeemenu_exclude_prods'])); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
            update_option('yeemenu_exclude_prods', $prods);
        } else {
            delete_option('yeemenu_exclude_prods');
        }

        // Top Selling Products
        if (isset($_POST['yeemenu_top_selling_prods'])) {
            $prods = array_map('intval', wp_unslash($_POST['yeemenu_top_selling_prods'])); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
            update_option('yeemenu_top_selling_prods', $prods);
        } else {
            delete_option('yeemenu_top_selling_prods');
        }
        //phpcs:enable WordPress.Security.NonceVerification.Missing
    }
    // ─── Add-ons Renderer ────────────────────────────────────────
    /**
     * Render the Add-ons marketplace field.
     *
     * @param array $value Field args.
     */
    public function render_addons_field($value)
    {
        $template = YEEKIT_MENU_PATH . 'templates/admin/wc-settings-addons.php';
        if (file_exists($template)) {
            include $template;
        }
    }
    /**
     * Save add-ons activation states.
     */
    public function save_addons()
    {
        // phpcs:disable WordPress.Security.NonceVerification.Missing -- WC handles nonce.
        if (!current_user_can('manage_woocommerce')) {
            return;
        }
        $addon_keys = array('yeemenu_addon_yeepos', 'yeemenu_addon_product_addons');
        foreach ($addon_keys as $key) {
            $val = isset($_POST[$key]) ? 'yes' : 'no';
            update_option($key, $val);
        }
        // phpcs:enable WordPress.Security.NonceVerification.Missing
    }
}
