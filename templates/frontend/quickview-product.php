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
            <?php echo wp_kses_post(apply_filters('woocommerce_short_description', get_post($product->get_id())->post_excerpt)); ?>
        </div>

        <div class="yeemenu-custom-addons yeemenu-variation-radios" data-product-id="<?php echo esc_attr($product->get_id()); ?>" data-base-price="<?php echo esc_attr($product->get_price()); ?>">

            <?php if ($product->is_type('variable')) : ?>
                <?php
                /** @var WC_Product_Variable $product */
                $variation_attributes = $product->get_variation_attributes();
                $available_variations = $product->get_available_variations();
                ?>
                <div class="yeemenu-variation-selectors" data-variations="<?php echo esc_attr(wp_json_encode($available_variations)); ?>">
                    <?php foreach ($variation_attributes as $taxonomy => $options) : ?>
                        <div class="yeemenu-variation-group" data-attribute-name="attribute_<?php echo esc_attr($taxonomy); ?>">
                            <h4 class="yeemenu-addon-group-title"><?php echo wc_attribute_label($taxonomy, $product); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 
                                                                    ?> <span class="yeemenu-required-asterisk">*</span></h4>
                            <div class="yeemenu-variation-list yeemenu-addon-options-list">
                                <?php foreach ($options as $option) : ?>
                                    <div class="yeemenu-addon-option-item">
                                        <label class="yeemenu-addon-label yeemenu-radio-label">
                                            <input type="radio" name="yeemenu_attribute_<?php echo esc_attr($taxonomy); ?>" value="<?php echo esc_attr($option); ?>">
                                            <div class="yeemenu-radio-content">
                                                <div class="yeemenu-radio-header">
                                                    <span class="yeemenu-radio-custom"></span>
                                                    <span class="yeemenu-radio-text">
                                                        <?php
                                                        if (taxonomy_exists($taxonomy)) {
                                                            $term = get_term_by('slug', $option, $taxonomy);
                                                            echo esc_html($term ? $term->name : $option);
                                                        } else {
                                                            echo esc_html($option);
                                                        }
                                                        ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <input type="hidden" name="yeemenu_variation_id" value="0">
            <?php endif; ?>

            <?php
            // Render Custom Add-ons
            $addons = get_post_meta($product->get_id(), '_yeemenu_addons', true);
            if (!empty($addons) && is_array($addons)) : ?>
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
                                                    data-price="<?php echo esc_attr($option['price'] ?? 0); ?>"
                                                    data-name="<?php echo esc_attr($option['name']); ?>">
                                                <div class="yeemenu-addon-content yeemenu-radio-content">
                                                    <div class="yeemenu-addon-header yeemenu-radio-header">
                                                        <span class="yeemenu-addon-custom yeemenu-<?php echo esc_attr($group['type']); ?>-custom"></span>
                                                        <span class="yeemenu-addon-text yeemenu-radio-text"><?php echo esc_html($option['name']); ?></span>
                                                    </div>
                                                    <?php if (!empty($option['price']) && $option['price'] > 0) : ?>
                                                        <div class="yeemenu-addon-price yeemenu-radio-price">
                                                            +<?php echo wc_price($option['price']); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 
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
                                                                <input id="yeemenu_size_<?php echo esc_attr($i); ?>_<?php echo esc_attr($option['id']); ?>" type="radio" name="yeemenu_size_<?php echo esc_attr($option['id']); ?>" value="<?php echo esc_attr($size['id']); ?>" data-price="<?php echo esc_attr($size['price']); ?>" data-name="<?php echo esc_attr($size['name']); ?>" <?php echo $i === 0 ? 'checked' : ''; ?>>
                                                                <div class="yeemenu-addon-header yeemenu-radio-header yeemenu-radio-content">
                                                                    <span class="yeemenu-addon-custom yeemenu-radio-custom"></span>
                                                                    <span class="yeemenu-addon-text yeemenu-radio-text"><?php echo esc_html($size['name']); ?></span>
                                                                </div>
                                                                <?php if (!empty($size['price']) && $size['price'] > 0) : ?>
                                                                    <div class="yeemenu-size-box">
                                                                        <span class="yeemenu-size-price">+<?php echo wc_price($size['price']); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 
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
                        <span class="yeemenu-calculated-price"><?php echo wc_price($product->get_price()); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 
                                                                ?></span>
                    </span>
                </button>
            </div>
        </div>
    </div>
</div>
<?php
//phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
