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
            time(),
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
            'branches' => get_option('yeemenu_store_branches', array()),
            'slots' => $slots,
            'settings' => array(
                'main_color' => get_option('yeemenu_main_color', '#E4002B'),
                'enable_delivery' => get_option('yeemenu_enable_delivery', true),
                'enable_takeaway' => get_option('yeemenu_enable_takeaway', true),
                'enable_dinein' => get_option('yeemenu_enable_dinein', true),
                'dinein_guest_count' => get_option('yeemenu_dinein_guest_count', "yes")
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
            )
        );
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
