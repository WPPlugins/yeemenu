<?php
/**
 * Admin Settings Field Stores Template
 */

if (! defined('ABSPATH')) {
    exit;
}

//phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>
<div id="yeemenu-branches-wrapper">
    <div id="yeemenu-branch-rows" class="yeemenu-branches-list">
        <?php if (!empty($branches)) : ?>
            <?php foreach ($branches as $index => $branch) : ?>
                <div class="yeemenu-branch-card">
                    <div class="yeemenu-branch-drag"><span class="dashicons dashicons-menu yeemenu-drag-icon"></span></div>
                    <div class="yeemenu-branch-fields">
                        <div class="yeemenu-branch-field">
                            <label><?php esc_html_e('Name', 'yeemenu'); ?></label>
                            <input type="text" name="yeemenu_store_branches[<?php echo (int) $index; ?>][name]" value="<?php echo esc_attr($branch['name'] ?? ''); ?>" class="regular-text" placeholder="<?php esc_attr_e('e.g. Downtown Branch', 'yeemenu'); ?>" />
                        </div>
                        <div class="yeemenu-branch-field">
                            <label><?php esc_html_e('Address', 'yeemenu'); ?></label>
                            <input type="text" name="yeemenu_store_branches[<?php echo (int) $index; ?>][address]" value="<?php echo esc_attr($branch['address'] ?? ''); ?>" class="regular-text" placeholder="<?php esc_attr_e('123 Main St...', 'yeemenu'); ?>" />
                        </div>
                        <div class="yeemenu-branch-field-row">
                            <div class="yeemenu-branch-field">
                                <label><?php esc_html_e('Phone', 'yeemenu'); ?></label>
                                <input type="text" name="yeemenu_store_branches[<?php echo (int) $index; ?>][phone]" value="<?php echo esc_attr($branch['phone'] ?? ''); ?>" class="yeemenu-phone-input" placeholder="(555) 123-4567" />
                            </div>
                            <div class="yeemenu-branch-field">
                                <label><?php esc_html_e('Email', 'yeemenu'); ?></label>
                                <input type="email" name="yeemenu_store_branches[<?php echo (int) $index; ?>][email]" value="<?php echo esc_attr($branch['email'] ?? ''); ?>" class="regular-text" placeholder="store@example.com" />
                            </div>
                        </div>
                    </div>
                    <div class="yeemenu-branch-actions">
                        <label class="yeemenu-branch-status">
                            <input type="checkbox" name="yeemenu_store_branches[<?php echo (int) $index; ?>][enabled]" value="yes" <?php checked(!empty($branch['enabled']) && $branch['enabled'] === 'yes'); ?> />
                            <?php esc_html_e('Enabled', 'yeemenu'); ?>
                        </label>
                        <button type="button" class="button yeemenu-remove-branch" title="Remove"><span class="dashicons dashicons-trash"></span></button>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <p><button type="button" class="button button-secondary yeemenu-add-btn" id="yeemenu-add-branch"><span class="dashicons dashicons-plus-alt"></span> <?php esc_html_e('Add Branch', 'yeemenu'); ?></button></p>
</div>

<script type="text/template" id="tmpl-yeemenu-branch-row">
    <div class="yeemenu-branch-card">
        <div class="yeemenu-branch-drag"><span class="dashicons dashicons-menu yeemenu-drag-icon"></span></div>
        <div class="yeemenu-branch-fields">
            <div class="yeemenu-branch-field">
                <label><?php esc_html_e('Name', 'yeemenu'); ?></label>
                <input type="text" name="yeemenu_store_branches[{{data.index}}][name]" value="" class="regular-text" placeholder="<?php esc_attr_e('e.g. Downtown Branch', 'yeemenu'); ?>" />
            </div>
            <div class="yeemenu-branch-field">
                <label><?php esc_html_e('Address', 'yeemenu'); ?></label>
                <input type="text" name="yeemenu_store_branches[{{data.index}}][address]" value="" class="regular-text" placeholder="<?php esc_attr_e('123 Main St...', 'yeemenu'); ?>" />
            </div>
            <div class="yeemenu-branch-field-row">
                <div class="yeemenu-branch-field">
                    <label><?php esc_html_e('Phone', 'yeemenu'); ?></label>
                    <input type="text" name="yeemenu_store_branches[{{data.index}}][phone]" value="" class="yeemenu-phone-input" placeholder="(555) 123-4567" />
                </div>
                <div class="yeemenu-branch-field">
                    <label><?php esc_html_e('Email', 'yeemenu'); ?></label>
                    <input type="email" name="yeemenu_store_branches[{{data.index}}][email]" value="" class="regular-text" placeholder="store@example.com" />
                </div>
            </div>
        </div>
        <div class="yeemenu-branch-actions">
            <label class="yeemenu-branch-status">
                <input type="checkbox" name="yeemenu_store_branches[{{data.index}}][enabled]" value="yes" checked />
                <?php esc_html_e('Enabled', 'yeemenu'); ?>
            </label>
            <button type="button" class="button yeemenu-remove-branch" title="Remove"><span class="dashicons dashicons-trash"></span></button>
        </div>
    </div>
</script>
<?php
//phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
