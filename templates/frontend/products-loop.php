<?php

/**
 * Product Loop Template
 *
 * @var array $products Array of WC_Product objects
 */

if (! defined('ABSPATH')) {
    exit;
}
//phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
$yeemenu_previous_product = isset($GLOBALS['product']) ? $GLOBALS['product'] : null;
if (! empty($products)) : ?>
    <?php foreach ($products as $wc_product) : ?>
        <?php
        global $product;
        if (! is_a($wc_product, 'WC_Product')) {
            continue;
        }
        $product = $wc_product;
        ?>
        <div class="yeemenu-product-card">
            <?php
            $addons = Yeemenu_Init::get_product_addons($product->get_id());
            $has_addons = !empty($addons);
            $product_id = $product->get_id();
            ?>
            <div class="yeemenu-product-image-wrap yeemenu-quickview-btn" data-product_id="<?php echo esc_attr($product_id); ?>" style="cursor:pointer;">
                <?php echo $product->get_image('woocommerce_thumbnail', array('class' => 'yeemenu-product-image')); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 
                ?>
                <?php if ($product->is_on_sale()) : ?>
                    <div class="yeemenu-sale-badge">
                        <span class="material-icons-outlined">sell</span>
                    </div>
                <?php endif; ?>
            </div>
            <div class="yeemenu-product-info">
                <span class="yeemenu-product-badge">
                    <?php
                    $section_label = get_post_meta($product_id, '_yeemenu_addons_label', true);
                    if (!empty($section_label)) : ?>
                        <?php echo esc_html($section_label); ?>
                    <?php endif; ?>
                </span>
                <h4 class="yeemenu-product-title yeemenu-quickview-btn" data-product_id="<?php echo esc_attr($product_id); ?>"><?php echo esc_html($product->get_name()); ?></h4>
                <p class="yeemenu-product-desc"><?php echo esc_html(wp_trim_words($product->get_short_description(), 10)); ?></p>
                <div class="yeemenu-product-footer">
                    <span class="yeemenu-product-price"><?php echo wp_kses_post($product->get_price_html()); ?></span>
                    <?php if (! $product->is_purchasable() || ! $product->is_in_stock()) : ?>
                        <button class="yeemenu-product-add-btn yeemenu-out-of-stock" disabled title="<?php esc_attr_e('Out of stock', 'yeemenu'); ?>">
                            <span class="material-icons-outlined">remove_shopping_cart</span>
                        </button>
                    <?php else :
                        $is_complex = $product->is_type('variable') || $has_addons;
                        $btn_class = 'yeemenu-product-add-btn';
                        if ($is_complex) {
                            $btn_class .= ' yeemenu-quickview-btn';
                        } else {
                            $btn_class .= ' ajax_add_to_cart add_to_cart_button';
                        }
                    ?>
                        <button class="<?php echo esc_attr($btn_class); ?>"
                            data-product_id="<?php echo esc_attr($product_id); ?>"
                            data-quantity="1"
                            title="<?php esc_attr_e('Add to Cart', 'yeemenu'); ?>">
                            <span class="material-icons-outlined"><?php echo esc_html($is_complex ? 'add' : 'add'); ?></span>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
<?php else : ?>
    <p class="yeemenu-no-products"><?php esc_html_e('No items found for this category.', 'yeemenu'); ?></p>
<?php endif;
// Give the page its own product back (the menu can be printed on a product page).
$GLOBALS['product'] = $yeemenu_previous_product; //phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
//phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>