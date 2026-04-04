<?php

/**
 * Admin Product Addon Group Template
 */

if (! defined('ABSPATH')) {
    exit;
}

//phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>
<div class="yeemenu-addon-group" data-index="<?php echo esc_attr($group_index); ?>">
    <div class="yeemenu-addon-group-header">
        <input type="text" name="yeemenu_addons[<?php echo esc_attr($group_index); ?>][name]"
            value="<?php echo esc_attr($group['name']); ?>"
            placeholder="<?php esc_attr_e('Group Name (e.g. Choose Drink, Size)', 'yeemenu'); ?>" />

        <select name="yeemenu_addons[<?php echo esc_attr($group_index); ?>][type]">
            <option value="radio" <?php selected($group['type'], 'radio'); ?>><?php esc_html_e('Radio (Choose 1)', 'yeemenu'); ?></option>
            <option value="checkbox" <?php selected($group['type'], 'checkbox'); ?>><?php esc_html_e('Checkbox (Multiple)', 'yeemenu'); ?></option>
        </select>

        <div>
            <input type="checkbox" name="yeemenu_addons[<?php echo esc_attr($group_index); ?>][required]" value="1" <?php checked(isset($group['required']) && $group['required'] ? 1 : 0, 1); ?> />
            <?php esc_html_e('Required', 'yeemenu'); ?>
        </div>

        <span class="yeemenu-remove-group button"><?php esc_html_e('Remove', 'yeemenu'); ?></span>
    </div>

    <div class="yeemenu-addon-options">
        <strong><?php esc_html_e('Options', 'yeemenu'); ?></strong>
        <div class="yeemenu-addon-options-list" style="margin-top: 8px;">
            <?php
            if (!empty($group['options'])) {
                foreach ($group['options'] as $option_index => $option) {
                    self::render_addon_option($group_index, $option_index, $option);
                }
            }
            ?>
        </div>
        <button type="button" class="button button-small yeemenu-add-option" style="margin-top: 8px;">
            <?php esc_html_e('+ Add Option', 'yeemenu'); ?>
        </button>
    </div>
</div>
<?php
//phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
