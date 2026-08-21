<?php

/**
 * Yeemenu Product Label.
 *
 * Adds a custom label field to the WooCommerce product general tab.
 *
 * @package YeeMenu
 */

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Product Label class.
 */
class Yeemenu_Product_Label
{
    /**
     * Initialize hooks.
     */
    public static function init()
    {
        // Add field to the General tab
        add_action('woocommerce_product_options_general_product_data', array(__CLASS__, 'add_label_field'));

        // Save the field value
        add_action('woocommerce_admin_process_product_object', array(__CLASS__, 'save_label_field'));
    }

    /**
     * Render the custom label field in the General tab.
     */
    public static function add_label_field()
    {
        global $post;
        $post_id = $post->ID;

        echo '<div class="options_group">';

        woocommerce_wp_text_input(array(
            'id'          => '_yeemenu_addons_label',
            'label'       => __('Label product', 'restaurant-menu'),
            'placeholder' => __('E.g. hot, new, combo', 'restaurant-menu'),
            'description' => __('This text will appear as a title on the product on the frontend.', 'restaurant-menu'),
            'desc_tip'    => true,
            'value'       => get_post_meta($post_id, '_yeemenu_addons_label', true),
        ));

        echo '</div>';
    }

    /**
     * Save the custom label field value.
     *
     * @param WC_Product $product The product object.
     */
    public static function save_label_field($product)
    {
        if (isset($_POST['_yeemenu_addons_label'])) {
            $label = sanitize_text_field(wp_unslash($_POST['_yeemenu_addons_label']));
            $product->update_meta_data('_yeemenu_addons_label', $label);
        }
    }
}

// Initialize the class
Yeemenu_Product_Label::init();
