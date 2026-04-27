<?php

/**
 * Admin Product Add-ons Panel Template
 */
if (! defined('ABSPATH')) {
    exit;
}
//phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>
<div id="yeemenu_addons_product_data" class="panel woocommerce_options_panel hidden">
    <div class="options_group">
        <?php
        woocommerce_wp_text_input(array(
            'id'          => '_yeemenu_addons_label',
            'label'       => __('Label product', 'yeemenu'),
            'placeholder' => __('E.g. hot, new, combo', 'yeemenu'),
            'description' => __('This text will appear as a title on the product on the frontend.', 'yeemenu'),
            'desc_tip'    => true,
            'value'       => get_post_meta($post_id, '_yeemenu_addons_label', true),
        ));
        ?>
        <p class="form-field">
            <strong><?php esc_html_e('Extra product', 'yeemenu'); ?></strong><br>
            <span class="description"><?php esc_html_e('Create extra product that will appear on the product on the frontend.', 'yeemenu'); ?></span>
        </p>
        <div class="yeemenu-addons-container">
            <div id="yeemenu-addon-groups" data-group-count="<?php echo count($addons); ?>">
                <?php
                if (!empty($addons)) {
                    foreach ($addons as $group_index => $group) {
                        self::render_addon_group($group_index, $group);
                    }
                }
                ?>
            </div>
            <button type="button" class="button yeemenu-add-group-btn" id="yeemenu-add-group">
                <?php esc_html_e('+ Add extra product', 'yeemenu'); ?>
            </button>
        </div>
    </div>
</div>
<script type="text/template" id="tmpl-yeemenu-addon-group">
    <?php
    // Render an empty template for JS
    self::render_addon_group('{{data.group_index}}', array(
        'name'     => '',
        'type'     => 'radio',
        'required' => '0',
        'options'  => array()
    ));
    ?>
</script>
<script type="text/template" id="tmpl-yeemenu-addon-option">
    <?php
    // Render empty option for JS
    self::render_addon_option('{{data.group_index}}', '{{data.option_index}}', array(
        'name'  => '',
        'price' => ''
    ));
    ?>
</script>
<script type="text/template" id="tmpl-yeemenu-addon-size">
    <?php
    // Render empty size for JS
    self::render_addon_size('{{data.group_index}}', '{{data.option_index}}', '{{data.size_index}}', array(
        'name'  => '',
        'price' => ''
    ));
    ?>
</script>
<?php
//phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
