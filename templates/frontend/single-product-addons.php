<?php

/**
 * Frontend Single Product Add-ons Template
 *
 * Displays add-on groups on the WooCommerce single product page.
 *
 * @package YeeMenu
 * @var WC_Product $product
 * @var array      $addons
 */

if (! defined('ABSPATH')) {
    exit;
}

//phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>
<div class="yeemenu-single-product-addons yeemenu-custom-addons"
    data-product-id="<?php echo esc_attr($product->get_id()); ?>"
    data-base-price="<?php echo esc_attr(Yeemenu_Init::get_display_price($product)); ?>">

    <div class="yeemenu-addons-list-wrapper">
        <?php foreach ($addons as $group) : ?>
            <div class="yeemenu-addon-group-frontend"
                data-group-id="<?php echo esc_attr($group['id']); ?>"
                data-required="<?php echo esc_attr($group['required']); ?>"
                data-type="<?php echo esc_attr($group['type']); ?>">
                <h4 class="yeemenu-addon-group-title">
                    <?php echo esc_html($group['name']); ?>
                    <?php if ($group['required']) : ?>
                        <span class="yeemenu-required-asterisk">*</span>
                    <?php endif; ?>
                </h4>
                <div class="yeemenu-addon-options-list yeemenu-variation-list">
                    <?php foreach ($group['options'] as $option) : ?>
                        <div class="yeemenu-addon-option-frontend-wrapper">
                            <div class="yeemenu-addon-option-item">
                                <label class="yeemenu-addon-label yeemenu-radio-label <?php echo $group['type'] === 'radio' ? '' : 'yeemenu-checkbox-label'; ?>">
                                    <input type="<?php echo esc_attr($group['type']); ?>"
                                        name="yeemenu_addon_<?php echo esc_attr($group['id']); ?><?php echo $group['type'] === 'checkbox' ? '[]' : ''; ?>"
                                        value="<?php echo esc_attr($option['id']); ?>"
                                        data-price="<?php echo esc_attr(Yeemenu_Init::get_display_price($product, $option['price'])); ?>"
                                        data-name="<?php echo esc_attr($option['name']); ?>">
                                    <div class="yeemenu-addon-content yeemenu-radio-content">
                                        <div class="yeemenu-addon-header yeemenu-radio-header">
                                            <span class="yeemenu-addon-custom yeemenu-<?php echo esc_attr($group['type']); ?>-custom"></span>
                                            <span class="yeemenu-addon-text yeemenu-radio-text"><?php echo esc_html($option['name']); ?></span>
                                        </div>
                                        <?php if (!empty($option['price']) && $option['price'] > 0) : ?>
                                            <div class="yeemenu-addon-price yeemenu-radio-price">
                                                +<?php echo wc_price(Yeemenu_Init::get_display_price($product, $option['price'])); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </label>
                                <?php if (!empty($option['sizes'])) : ?>
                                    <div class="yeemenu-addon-sizes-frontend">
                                        <div class="yeemenu-addon-sizes-list-frontend yeemenu-addon-sizes-list-frontend-inner">
                                            <?php
                                            $i = 0;
                                            foreach ($option['sizes'] as $size) : ?>
                                                <label class="yeemenu-size-label yeemenu-size-label-inner yeemenu-radio-label <?php echo $i === 0 ? 'active' : ''; ?>"
                                                    for="yeemenu_sp_size_<?php echo esc_attr($i); ?>_<?php echo esc_attr($option['id']); ?>">
                                                    <input id="yeemenu_sp_size_<?php echo esc_attr($i); ?>_<?php echo esc_attr($option['id']); ?>"
                                                        type="radio"
                                                        name="yeemenu_size_<?php echo esc_attr($option['id']); ?>"
                                                        value="<?php echo esc_attr($size['id']); ?>"
                                                        data-price="<?php echo esc_attr(Yeemenu_Init::get_display_price($product, $size['price'])); ?>"
                                                        data-name="<?php echo esc_attr($size['name']); ?>"
                                                        <?php echo $i === 0 ? 'checked' : ''; ?>>
                                                    <div class="yeemenu-addon-header yeemenu-radio-header yeemenu-radio-content">
                                                        <span class="yeemenu-addon-custom yeemenu-radio-custom"></span>
                                                        <span class="yeemenu-addon-text yeemenu-radio-text"><?php echo esc_html($size['name']); ?></span>
                                                    </div>
                                                    <?php if (!empty($size['price']) && $size['price'] > 0) : ?>
                                                        <div class="yeemenu-size-box">
                                                            <span class="yeemenu-size-price">+<?php echo wc_price(Yeemenu_Init::get_display_price($product, $size['price'])); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                                                        </div>
                                                    <?php endif; ?>
                                                </label>
                                            <?php $i++;
                                            endforeach; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <input type="hidden" name="yeemenu_addons_json" value="" />
</div>
<?php
//phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
