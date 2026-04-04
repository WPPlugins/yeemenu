<?php
/**
 * Admin Product Addon Size Template
 */

if (! defined('ABSPATH')) {
    exit;
}

//phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>
<div class="yeemenu-addon-size">
    <input type="text" name="yeemenu_addons[<?php echo esc_attr($group_index); ?>][options][<?php echo esc_attr($option_index); ?>][sizes][<?php echo esc_attr($size_index); ?>][name]"
        value="<?php echo esc_attr($size['name'] ?? ''); ?>" placeholder="<?php esc_attr_e('Size (e.g. Small)', 'yeemenu'); ?>" />
    <input type="number" step="0.01" name="yeemenu_addons[<?php echo esc_attr($group_index); ?>][options][<?php echo esc_attr($option_index); ?>][sizes][<?php echo esc_attr($size_index); ?>][price]"
        value="<?php echo esc_attr($size['price'] ?? ''); ?>" placeholder="<?php esc_attr_e('Price', 'yeemenu'); ?>" />
    <a href="#" class="yeemenu-remove-size">&times;</a>
</div>
<?php
//phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
