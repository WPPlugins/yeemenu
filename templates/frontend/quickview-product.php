<?php

/**
 * Frontend Quick View Product Template
 */
if (! defined('ABSPATH')) {
    exit;
}
//phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>
<div class="yeemenu-quickview-layout">
    <div class="yeemenu-quickview-image">
        <?php echo $product->get_image(); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 
        ?>
    </div>
    <div class="yeemenu-quickview-details">
        <h2 class="product_title entry-title"><?php echo esc_html($product->get_name()); ?></h2>
        <div class="price"><?php echo wp_kses_post($product->get_price_html()); ?></div>
        <div class="woocommerce-product-details__short-description">
            <?php echo wp_kses_post(apply_filters('woocommerce_short_description', $product->get_short_description())); ?>
        </div>

        <div class="yeemenu-custom-addons yeemenu-variation-radios" data-product-id="<?php echo esc_attr($product->get_id()); ?>" data-base-price="<?php echo esc_attr(Yeemenu_Init::get_display_price($product)); ?>">

            <?php if ($product->is_type('variable')) : ?>
                <?php
                /** @var WC_Product_Variable $product */
                // One row per choice. A variation saved with "Any ..." is listed once per value, so that a
                // complete set of attributes is always sent to WooCommerce.
                $variation_rows = Yeemenu_Init::get_variation_rows($product);
                ?>
                <div class="yeemenu-variation-selectors">
                    <h4 class="yeemenu-addon-group-title">
                        <?php esc_html_e('Options', 'yeemenu'); ?> <span class="yeemenu-required-asterisk">*</span>
                    </h4>
                    <div class="yeemenu-variation-list yeemenu-addon-options-list">
                        <?php foreach ($variation_rows as $variation_data) :
                            $variation = $variation_data['variation'];
                            $is_in_stock = $variation->is_in_stock();
                            // Build variation name from attributes
                            $attr_values = array();
                            foreach ($variation_data['attributes'] as $attr_key => $attr_value) {
                                $taxonomy = str_replace('attribute_', '', $attr_key);
                                if ($attr_value === '') {
                                    $attr_values[] = __('Any', 'yeemenu');
                                } elseif (taxonomy_exists($taxonomy)) {
                                    $term = get_term_by('slug', $attr_value, $taxonomy);
                                    $attr_values[] = $term ? $term->name : $attr_value;
                                } else {
                                    $attr_values[] = $attr_value;
                                }
                            }
                            $variation_name = implode(' - ', $attr_values);
                            $variation_price = Yeemenu_Init::get_display_price($variation);
                        ?>
                            <div class="yeemenu-addon-option-item <?php echo !$is_in_stock ? 'yeemenu-out-of-stock' : ''; ?>">
                                <label class="yeemenu-addon-label yeemenu-radio-label <?php echo !$is_in_stock ? 'yeemenu-out-of-stock' : ''; ?>">
                                    <input type="radio"
                                        name="yeemenu_variation_select"
                                        value="<?php echo esc_attr($variation_data['variation_id']); ?>"
                                        data-price="<?php echo esc_attr($variation_price); ?>"
                                        data-attributes="<?php echo esc_attr(wp_json_encode($variation_data['attributes'])); ?>"
                                        <?php echo !$is_in_stock ? 'disabled' : ''; ?>>
                                    <div class="yeemenu-radio-content">
                                        <div class="yeemenu-radio-header">
                                            <span class="yeemenu-radio-custom"></span>
                                            <span class="yeemenu-radio-text">
                                                <?php echo esc_html($variation_name); ?>
                                                <?php if (!$is_in_stock) : ?>
                                                    <span class="yeemenu-stock-badge">(<?php esc_html_e('Out of stock', 'yeemenu'); ?>)</span>
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                        <div class="yeemenu-radio-price">
                                            <?php echo wp_kses_post(wc_price($variation_price)); ?>
                                        </div>
                                    </div>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <input type="hidden" name="yeemenu_variation_id" value="0">
            <?php endif; ?>

            <?php
            // Render Custom Add-ons
            $addons = Yeemenu_Init::get_product_addons($product->get_id());
            if (!empty($addons)) : ?>
                <div class="yeemenu-addons-list-wrapper">
                    <?php foreach ($addons as $group) : ?>
                        <div class="yeemenu-addon-group-frontend" data-group-id="<?php echo esc_attr($group['id']); ?>" data-required="<?php echo esc_attr($group['required']); ?>" data-type="<?php echo esc_attr($group['type']); ?>">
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
                                                            +<?php echo wc_price(Yeemenu_Init::get_display_price($product, $option['price'])); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 
                                                                ?>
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
                                                            <label class="yeemenu-size-label yeemenu-size-label-inner yeemenu-radio-label <?php echo $i === 0 ? 'active' : ''; ?>" for="yeemenu_size_<?php echo esc_attr($i); ?>_<?php echo esc_attr($option['id']); ?>">
                                                                <input id="yeemenu_size_<?php echo esc_attr($i); ?>_<?php echo esc_attr($option['id']); ?>" type="radio" name="yeemenu_size_<?php echo esc_attr($option['id']); ?>" value="<?php echo esc_attr($size['id']); ?>" data-price="<?php echo esc_attr(Yeemenu_Init::get_display_price($product, $size['price'])); ?>" data-name="<?php echo esc_attr($size['name']); ?>" <?php echo $i === 0 ? 'checked' : ''; ?>>
                                                                <div class="yeemenu-addon-header yeemenu-radio-header yeemenu-radio-content">
                                                                    <span class="yeemenu-addon-custom yeemenu-radio-custom"></span>
                                                                    <span class="yeemenu-addon-text yeemenu-radio-text"><?php echo esc_html($size['name']); ?></span>
                                                                </div>
                                                                <?php if (!empty($size['price']) && $size['price'] > 0) : ?>
                                                                    <div class="yeemenu-size-box">
                                                                        <span class="yeemenu-size-price">+<?php echo wc_price(Yeemenu_Init::get_display_price($product, $size['price'])); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 
                                                                                                            ?></span>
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
            <?php endif; ?>

            <div class="yeemenu-quickview-actions">
                <div class="yeemenu-qty-wrapper">
                    <a href="#" class="yeemenu-qty-btn minus">-</a>
                    <input type="number" class="yeemenu-qty-input" name="quantity" value="1" min="1" readonly>
                    <a href="#" class="yeemenu-qty-btn plus">+</a>
                </div>
                <button class="yeemenu-custom-add-to-cart yeemenu-btn-disabled" disabled>
                    <span class="material-icons-outlined">add_shopping_cart</span>
                    <span class="yeemenu-btn-text">
                        <?php echo esc_html__('Add to Cart', 'yeemenu'); ?> -
                        <span class="yeemenu-calculated-price"><?php echo wc_price(Yeemenu_Init::get_display_price($product)); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 
                                                                ?></span>
                    </span>
                </button>
            </div>
        </div>
    </div>
</div>
<?php
//phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
