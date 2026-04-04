<?php

/**
 * Admin Product Addon Option Template
 */

if (! defined('ABSPATH')) {
    exit;
}

//phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>
<div class="yeemenu-addon-option-wrapper" data-group-index="<?php echo esc_attr($group_index); ?>" data-option-index="<?php echo esc_attr($option_index); ?>">
    <div class="yeemenu-addon-option">
        <input type="text" name="yeemenu_addons[<?php echo esc_attr($group_index); ?>][options][<?php echo esc_attr($option_index); ?>][name]"
            value="<?php echo esc_attr($option['name'] ?? ''); ?>" placeholder="<?php esc_attr_e('Option Name (e.g. Coke, Small, Medium, Large)', 'yeemenu'); ?>" />
        <input type="number" step="0.01" name="yeemenu_addons[<?php echo esc_attr($group_index); ?>][options][<?php echo esc_attr($option_index); ?>][price]"
            value="<?php echo esc_attr($option['price'] ?? ''); ?>" placeholder="<?php esc_attr_e('Price (optional)', 'yeemenu'); ?>" />
        <a href="#" class="yeemenu-remove-option">&times;</a>
    </div>

    <div class="yeemenu-addon-sizes">
        <div class="yeemenu-addon-sizes-list">
            <?php
            if (!empty($option['sizes'])) {
                foreach ($option['sizes'] as $size_index => $size) {
                    self::render_addon_size($group_index, $option_index, $size_index, $size);
                }
            }
            ?>
        </div>
        <button type="button" class="button button-secondary yeemenu-add-size">
            <?php esc_html_e('+ Add', 'yeemenu'); ?>
        </button>
    </div>
</div>
<?php
//phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
