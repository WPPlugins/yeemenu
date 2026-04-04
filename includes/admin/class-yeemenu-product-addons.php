<?php

/**
 * Yeekit Menu Product Add-ons.
 * Handles the backend UI for creating custom product options.
 */

if (!defined('ABSPATH')) {
    exit;
}

class Yeemenu_Product_Addons
{
    /**
     * Initialize hooks.
     */
    public static function init()
    {
        // Add tab to product data
        add_filter('woocommerce_product_data_tabs', array(__CLASS__, 'add_product_data_tab'));

        // Add panel to product data
        add_action('woocommerce_product_data_panels', array(__CLASS__, 'add_product_data_panel'));

        // Save custom product data
        add_action('woocommerce_admin_process_product_object', array(__CLASS__, 'save_product_options'), 10, 1);

        // Enqueue admin scripts for the repeater
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue_admin_scripts'));
    }

    /**
     * Enqueue JS/CSS for the Product Add-ons UI.
     */
    public static function enqueue_admin_scripts($hook)
    {
        global $post;
        if (($hook === 'post.php' || $hook === 'post-new.php') && isset($post) && $post->post_type === 'product') {
            wp_enqueue_script('wp-util');
        }
    }

    /**
     * Add the "YeeMenu Options" tab.
     */
    public static function add_product_data_tab($tabs)
    {
        $tabs['yeemenu_addons'] = array(
            'label'  => __('Menu Options', 'yeemenu'),
            'target' => 'yeemenu_addons_product_data',
            'class'  => array('show_if_simple'), // Only show for simple products for now
        );
        return $tabs;
    }

    /**
     * Render the "YeeMenu Options" panel content.
     */
    public static function add_product_data_panel()
    {
        global $post;
        $post_id = $post->ID;

        // Retrieve existing add-ons
        $addons = get_post_meta($post_id, '_yeemenu_addons', true);
        if (!is_array($addons)) {
            $addons = array();
        }

        wp_nonce_field('save_yeemenu_addons', '_yeemenu_addons_nonce');

        $template = YEEKIT_MENU_PATH . 'templates/admin/product-addons-panel.php';
        if (file_exists($template)) {
            include $template;
        }
    }

    /**
     * Render single group HTML
     */
    private static function render_addon_group($group_index, $group)
    {
        $template = YEEKIT_MENU_PATH . 'templates/admin/addon-group.php';
        if (file_exists($template)) {
            include $template;
        }
    }

    /**
     * Render single option HTML
     */
    private static function render_addon_option($group_index, $option_index, $option)
    {
        $template = YEEKIT_MENU_PATH . 'templates/admin/addon-option.php';
        if (file_exists($template)) {
            include $template;
        }
    }

    /**
     * Render single size HTML
     */
    private static function render_addon_size($group_index, $option_index, $size_index, $size)
    {
        $template = YEEKIT_MENU_PATH . 'templates/admin/addon-size.php';
        if (file_exists($template)) {
            include $template;
        }
    }

    /**
     * Save the product options.
     */
    public static function save_product_options($product)
    {
        // We will process $_POST['yeemenu_addons'] here and save to meta
        // Save Section Label
        if (isset($_POST['_yeemenu_addons_label'])) {
            update_post_meta($product->get_id(), '_yeemenu_addons_label', sanitize_text_field(wp_unslash($_POST['_yeemenu_addons_label'])));
        }

        if (isset($_POST['_yeemenu_addons_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_yeemenu_addons_nonce'])), 'save_yeemenu_addons')) {

            $addons = isset($_POST['yeemenu_addons']) ? (array) wp_unslash($_POST['yeemenu_addons']) : array(); // phpcs:ignore
            $sanitized_addons = array();

            foreach ($addons as $group) {
                // Skip empty group names
                if (empty($group['name'])) {
                    continue;
                }

                $sanitized_group = array(
                    'id'       => uniqid('addon_group_'),
                    'name'     => sanitize_text_field($group['name']),
                    'type'     => sanitize_text_field($group['type']),
                    'required' => isset($group['required']) ? 1 : 0,
                    'options'  => array(),
                );

                if (!empty($group['options']) && is_array($group['options'])) {
                    foreach ($group['options'] as $option) {
                        // Skip empty option names
                        if (empty($option['name'])) {
                            continue;
                        }

                        $sanitized_option = array(
                            'id'    => uniqid('addon_opt_'),
                            'name'  => sanitize_text_field($option['name']),
                            'price' => isset($option['price']) && $option['price'] !== '' ? floatval($option['price']) : 0,
                            'sizes' => array(),
                        );

                        if (!empty($option['sizes']) && is_array($option['sizes'])) {
                            foreach ($option['sizes'] as $size) {
                                if (empty($size['name'])) {
                                    continue;
                                }
                                $sanitized_option['sizes'][] = array(
                                    'id'    => uniqid('addon_size_'),
                                    'name'  => sanitize_text_field($size['name']),
                                    'price' => isset($size['price']) && $size['price'] !== '' ? floatval($size['price']) : 0,
                                );
                            }
                        }

                        $sanitized_group['options'][] = $sanitized_option;
                    }
                }

                // Only save group if it has at least one valid option
                if (!empty($sanitized_group['options'])) {
                    $sanitized_addons[] = $sanitized_group;
                }
            }

            $product->update_meta_data('_yeemenu_addons', $sanitized_addons);
        }
    }
}
