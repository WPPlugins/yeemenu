<?php

/**
 * Plugin Name: YeeMenu - Restaurant Menu for WooCommerce
 * Description: The Ultimate Restaurant Menu Solution for WooCommerce
 * Version:     1.2.0
 * Author:      add-ons.org
 * Requires Plugins: woocommerce
 * Author URI: https://add-ons.org/
 * Tested up to: 7.2
 * WC requires at least: 4.0
 * WC tested up to: 11.4
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 */
if (! defined('ABSPATH')) {
    exit;
}
// Define constants.
define('YEEKIT_MENU_VERSION', '1.2.0');
define('YEEKIT_MENU_PATH', plugin_dir_path(__FILE__));
define('YEEKIT_MENU_URL', plugin_dir_url(__FILE__));
/**
 * Main Plugin Class
 */
final class Yeemenu_Load
{
    /**
     * Instance of this class.
     *
     * @var Yeemenu_Load
     */
    protected static $instance = null;
    /**
     * Return an instance of this class.
     *
     * @return Yeemenu_Load A single instance of this class.
     */
    public static function get_instance()
    {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    /**
     * Constructor.
     */
    private function __construct()
    {
        add_filter('plugin_action_links_' . plugin_basename(__FILE__), array($this, 'add_link'));
        $this->load();
        add_action('woocommerce_loaded', array($this, 'load_after'));
        register_activation_hook(__FILE__, array('Yeemenu_Init', 'plugin_activated'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        add_action('before_woocommerce_init', array($this, 'declare_hpos_compatibility'));
        require_once YEEKIT_MENU_PATH . 'yeekit/document.php';
    }
    public function load_after()
    {
        if (interface_exists('Automattic\\WooCommerce\\Blocks\\Integrations\\IntegrationInterface')) {
            require_once YEEKIT_MENU_PATH . 'includes/class-yeemenu-blocks.php';
        }
    }
    public function load()
    {
        $this->includes();
        $this->init_hooks();
    }
    /**
     * Declare HPOS Compatibility.
     */
    public function declare_hpos_compatibility()
    {
        if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
            \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
                'custom_order_tables',
                __FILE__,
                true
            );
            \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
                'cart_checkout_blocks',
                __FILE__,
                true
            );
        }
    }
    public function add_link($actions)
    {
        $actions[] = '<a href="' . esc_url(get_admin_url(null, 'admin.php?page=wc-settings&tab=yeemenu&section=display')) . '">' . esc_html__("Settings", 'yeemenu') . '</a>';
        $actions[] = '<a href="https://woocommerce.com/document/restaurant-menu/">' . esc_html__("Documentation", 'yeemenu') . '</a>';
        return $actions;
    }
    /**
     * Include required files.
     */
    private function includes()
    {
        require_once YEEKIT_MENU_PATH . 'includes/class-yeemenu-shortcode.php';
        require_once YEEKIT_MENU_PATH . 'includes/class-yeemenu-init.php';
        require_once YEEKIT_MENU_PATH . 'includes/admin/class-yeemenu-admin-orders.php';
        require_once YEEKIT_MENU_PATH . 'includes/class-yeemenu-timeslot-scheduler.php';
    }
    /**
     * Initialize hooks.
     */
    private function init_hooks()
    {
        add_action('plugins_loaded', array('Yeemenu_Init', 'init'));
        add_action('admin_init', array('Yeemenu_Admin_Orders', 'init'));
        add_filter('woocommerce_email_classes', array($this, 'register_emails'));
        add_action('init', array('Yeemenu_Timeslot_Scheduler', 'init'));
        add_filter('woocommerce_get_settings_pages', array($this, 'add_wc_settings_tab'));
    }

    /**
     * Add YeeMenu settings tab to WooCommerce Settings.
     *
     * @param array $settings Existing settings pages.
     * @return array Modified settings pages.
     */
    public function add_wc_settings_tab($settings)
    {
        require_once YEEKIT_MENU_PATH . 'includes/admin/class-yeemenu-wc-settings.php';
        $settings[] = new Yeemenu_WC_Settings();
        return $settings;
    }

    /**
     * Register custom WooCommerce email classes.
     *
     * @param array $email_classes Existing email classes.
     * @return array Modified email classes.
     */
    public function register_emails($email_classes)
    {
        require_once YEEKIT_MENU_PATH . 'includes/emails/class-yeemenu-email-timeslot-reminder.php';
        $email_classes['Yeemenu_Email_Timeslot_Reminder'] = new Yeemenu_Email_Timeslot_Reminder();
        return $email_classes;
    }
    public function deactivate()
    {
        wp_clear_scheduled_hook('yeemenu_check_timeslot_reminders');
    }
}
// Instantiate the plugin.
Yeemenu_Load::get_instance();
