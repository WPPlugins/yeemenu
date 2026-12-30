<?php

/**
 * YeeMenu Blocks Integration
 */
if (!defined('ABSPATH')) {
    exit;
}

use Automattic\WooCommerce\Blocks\Integrations\IntegrationInterface;

class Yeemenu_Blocks implements IntegrationInterface
{
    /**
     * The name of the integration.
     *
     * @return string
     */
    public function get_name()
    {
        return 'yeemenu';
    }

    /**
     * When called, this method should register all scripts used by this integration.
     */
    public function initialize()
    {
        $this->register_scripts();
    }

    /**
     * Register scripts.
     */
    private function register_scripts()
    {
        $script_path = 'assets/js/yeemenu-block-checkout.js';
        $script_url = YEEKIT_MENU_URL . $script_path;

        wp_register_script(
            'yeemenu-block-checkout',
            $script_url,
            array(
                'wp-plugins',
                'wp-element',
                'wp-i18n',
                'wp-data',
                'wc-blocks-checkout',
                'wc-settings'
            ),
            YEEKIT_MENU_VERSION,
            true
        );
        wp_localize_script('yeemenu-block-checkout', 'yeemenuBlockData', $this->get_script_data());
    }
    /**
     * Get data for the script.
     */
    public function get_script_data()
    {
        $service_type = WC()->session ? WC()->session->get('yeemenu_service_type') : '';
        $branch_id = WC()->session ? WC()->session->get('yeemenu_branch') : '';
        $slot = WC()->session ? WC()->session->get('yeemenu_preorder_slot') : '';
        $guest_count = WC()->session ? WC()->session->get('yeemenu_guest_count') : '';

        $formatted_slot = '';
        $slots = array();
        if (class_exists('Yeemenu_Init')) {
            $formatted_slot = Yeemenu_Init::format_stored_slot($slot);
            $slots = Yeemenu_Init::get_all_available_slots();
        }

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

        return array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('yeemenu-nonce'),
            'service_type' => $service_type,
            'branch_id' => $branch_id,
            'slot' => $slot,
            'formatted_slot' => $formatted_slot,
            'guest_count' => $guest_count,
            'selected_branch_name' => $branch_name, // Direct name if needed
            'branches' => self::get_public_branches(),
            'slots' => $slots,
            'settings' => array(
                'main_color' => sanitize_hex_color(get_option('yeemenu_main_color', '#E4002B')) ?: '#E4002B',
                // Real booleans: the strings "yes" and "no" are both truthy in JavaScript.
                'enable_delivery' => Yeemenu_Init::is_enabled('yeemenu_enable_delivery'),
                'enable_takeaway' => Yeemenu_Init::is_enabled('yeemenu_enable_takeaway'),
                'enable_dinein' => Yeemenu_Init::is_enabled('yeemenu_enable_dinein'),
                'dinein_guest_count' => Yeemenu_Init::is_enabled('yeemenu_dinein_guest_count')
            ),
            'labels' => array(
                'title' => __('Service', 'yeemenu'),
                'service' => __('Service Type', 'yeemenu'),
                'location' => __('Location', 'yeemenu'),
                'time' => __('Preferred Time', 'yeemenu'),
                'guests' => __('Guests', 'yeemenu'),
                'edit' => __('Edit Choice', 'yeemenu'),
                'delivery' => __('Delivery', 'yeemenu'),
                'takeaway' => __('Takeaway', 'yeemenu'),
                'dine_in' => __('Dine-In', 'yeemenu'),
                'main_branch' => __('Main Branch', 'yeemenu'),
                'error_service' => __('Please select a service type.', 'yeemenu'),
                'error_location' => __('Please choose a Store Location.', 'yeemenu'),
                'error_time' => __('Please select a Preferred Time Slot.', 'yeemenu'),
                'complete' => __('Complete Your Order Details', 'yeemenu'),
                'choose_service' => __('-- Choose a service type --', 'yeemenu'),
                'choose_store' => __('-- Choose a store --', 'yeemenu'),
                'choose_slot' => __('-- Select a time slot --', 'yeemenu'),
                'cancel' => __('Cancel', 'yeemenu'),
                'save' => __('Save Details', 'yeemenu'),
                'saving' => __('Saving...', 'yeemenu'),
            )
        );
    }

    /**
     * The enabled branches for the checkout panel: index => name. (The whole option, with the address,
     * phone and e-mail of every branch, disabled ones included, was printed in the page before 1.2.0.)
     *
     * @return array
     */
    private static function get_public_branches()
    {
        $branches = array();
        foreach (Yeemenu_Init::get_enabled_branches() as $id => $branch) {
            if ('main_branch' === $id) {
                continue;
            }
            $branches[str_replace('branch_', '', $id)] = array(
                'name' => $branch['name'],
                'enabled' => 'yes',
            );
        }
        return $branches;
    }

    /**
     * Returns an array of script handles to enqueue for this integration in the frontend context.
     *
     * @return string[]
     */
    public function get_script_handles()
    {
        return array('yeemenu-block-checkout');
    }

    /**
     * Returns an array of script handles to enqueue for this integration in the editor context.
     *
     * @return string[]
     */
    public function get_editor_script_handles()
    {
        return array('yeemenu-block-checkout');
    }

    /**
     * An array of key, value pairs of data made available to the block on the client side.
     *
     * @return array
     */
    public function get_script_data_hash()
    {
        return $this->get_script_data();
    }
}

/**
 * Register the integration.
 */
add_action('woocommerce_blocks_checkout_block_registration', function ($integration_registry) {
    $integration_registry->register(new Yeemenu_Blocks());
});
