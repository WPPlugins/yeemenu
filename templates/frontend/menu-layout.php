<?php

/**
 * Yeekit Menu Layout Template
 *
 * Variables passed from logic:
 * @var array        $atts                 Shortcode attributes
 * @var WC_Product[] $products             Products of the menu
 * @var WP_Term[]    $categories           Categories shown as tabs
 * @var string       $active_category_slug Slug of the only category of the menu, or ''
 * @var string       $active_category_name Its name
 * @var bool         $show_top_selling     Whether the "Top Selling" tab is shown
 * @var WC_Product[] $top_selling_products Its products
 */
if (! defined('ABSPATH')) {
    exit;
}
//phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>
<div class="yeemenu-container">
    <div class="yeemenu-header">
        <?php if ($atts['enable_search'] === 'yes') : ?>
            <div class="yeemenu-search">
                <span class="material-icons-outlined yeemenu-search-icon">search</span>
                <input class="yeemenu-search-input" placeholder="<?php esc_attr_e('Search...', 'yeemenu'); ?>" type="text">
            </div>
        <?php endif; ?>
        <?php
        // The cart icon (WooCommerce Mini-Cart block) is the only cart on phones, tablets and in the Full Width
        // layout: it is printed whether the search box is shown or not.
        if (function_exists('render_block')) :
            $rendered_block = render_block([
                'blockName' => 'woocommerce/mini-cart',
                'attrs' => [
                    'productCountVisibility' => 'always',
                    'isPreview' => true,
                    'addToCartBehaviour' => 'open_drawer',
                    'onCartClickBehaviour' => 'open_drawer',
                    'cartAndCheckoutRenderStyle' => 'drawer'
                ]
            ]);
            echo $rendered_block; //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 
        endif; ?>
    </div>
    <div class="yeemenu-body-layout">
        <div class="yeemenu-main-content yeemenu-layout-<?php echo esc_attr($atts['layout']); ?>">
            <?php if ($atts['show_timings'] === 'yes') :
                $timings = get_option('yeemenu_restaurant_timings', Yeemenu_Init::get_default_restaurant_timings());
                $weekdays = array(
                    'Monday' => __('Monday', 'yeemenu'),
                    'Tuesday' => __('Tuesday', 'yeemenu'),
                    'Wednesday' => __('Wednesday', 'yeemenu'),
                    'Thursday' => __('Thursday', 'yeemenu'),
                    'Friday' => __('Friday', 'yeemenu'),
                    'Saturday' => __('Saturday', 'yeemenu'),
                    'Sunday' => __('Sunday', 'yeemenu'),
                );
                // Current open/closed status
                $restaurant_status = class_exists('Yeemenu_Init') ? Yeemenu_Init::get_restaurant_status() : 'closed';
                $today_key = Yeemenu_Init::day_key(Yeemenu_Init::now()); // always the English name ("Monday"): the timings use English keys
            ?>
                <div class="yeemenu-empty-cart-timings">
                    <?php if (!empty($timings)) : ?>
                        <div class="yeemenu-timings-card">
                            <div class="yeemenu-timings-header">
                                <h4 class="yeemenu-timings-title">
                                    <span class="material-icons-outlined yeemenu-timings-title-icon">schedule</span>
                                    <?php esc_html_e('Restaurant Timings', 'yeemenu'); ?>
                                </h4>
                                <?php
                                $status_class = 'badge-closed';
                                $status_label = __('Closed Now', 'yeemenu');
                                if ($restaurant_status === 'open') {
                                    $status_class = 'badge-open';
                                    $status_label = __('Open Now', 'yeemenu');
                                } elseif ($restaurant_status === 'pre-order') {
                                    $status_class = 'badge-preorder';
                                    $status_label = __('Pre-Order', 'yeemenu');
                                }
                                ?>
                                <span class="yeemenu-status-badge <?php echo esc_attr($status_class); ?>">
                                    <span class="yeemenu-status-dot"></span>
                                    <?php echo esc_html($status_label); ?>
                                </span>
                            </div>
                            <div class="yeemenu-timings-list-more">
                                <span><?php esc_attr_e('See other days timings', 'yeemenu'); ?></span>
                                <span class="material-icons-outlined yeemenu-timings-expand-icon">expand_more</span>
                            </div>
                            <ul class="yeemenu-timings-list">
                                <?php foreach ($weekdays as $day_key => $day_label) :
                                    $day_data  = isset($timings[$day_key]) ? $timings[$day_key] : null;
                                    $is_closed = empty($day_data) || !empty($day_data['closed']);
                                    $slots     = (!$is_closed && isset($day_data['slots'])) ? $day_data['slots'] : array();
                                    // Legacy: direct slots array without 'slots' key
                                    if (!$is_closed && empty($slots) && isset($day_data[0]['open'])) {
                                        $slots = $day_data;
                                    }
                                ?>
                                    <li class="yeemenu-timings-row <?php echo $is_closed ? 'is-closed' : 'is-open'; ?> <?php echo ($day_key === $today_key) ? 'is-today' : ''; ?>">
                                        <span class="yeemenu-timings-day"><?php echo esc_html($day_label); ?></span>
                                        <span class="yeemenu-timings-hours">
                                            <?php if ($is_closed) : ?>
                                                <span class="yeemenu-closed-badge"><?php esc_html_e('Closed', 'yeemenu'); ?></span>
                                            <?php else : ?>
                                                <?php foreach ($slots as $i => $slot) :
                                                    if (empty($slot['open']) || empty($slot['close'])) continue;
                                                    if ($i > 0) echo '<br>';
                                                    echo esc_html($slot['open']) . ' – ' . esc_html($slot['close']);
                                                endforeach; ?>
                                            <?php endif; ?>
                                        </span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <div class="yeemenu-layout-wrapper">
                <section class="yeemenu-section yeemenu-categories-section">
                    <div class="yeemenu-section-header">
                        <h3 class="yeemenu-section-title"><?php esc_html_e('Categories', 'yeemenu'); ?></h3>
                    </div>
                    <div class="yeemenu-categories-list">
                        <?php
                        // $active_category_slug is set by the shortcode: the slug of the menu's only category, or ''.
                        $active_category_slug = isset($active_category_slug) ? $active_category_slug : '';
                        $active_category_name = isset($active_category_name) ? $active_category_name : '';
                        ?>
                        <?php if ($show_top_selling) : ?>
                            <div class="yeemenu-category-item <?php echo empty($active_category_slug) ? 'yeemenu-category-active' : ''; ?>" data-category-slug="top-selling">
                                <div class="yeemenu-category-icon <?php echo empty($active_category_slug) ? 'yeemenu-category-active' : ''; ?>">
                                    <span class="material-icons-outlined">local_fire_department</span>
                                </div>
                                <span class="yeemenu-category-name"><?php esc_html_e('Top Selling', 'yeemenu'); ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if (! empty($categories) && ! is_wp_error($categories)) : ?>
                            <?php foreach ($categories as $cat) : ?>
                                <?php
                                $is_active = ($active_category_slug === $cat->slug) ? 'yeemenu-category-active' : '';
                                // Retrieve category thumbnail if available
                                $thumbnail_id = get_term_meta($cat->term_id, 'thumbnail_id', true);
                                $image_url    = $thumbnail_id ? wp_get_attachment_url($thumbnail_id) : '';
                                ?>
                                <div class="yeemenu-category-item <?php echo esc_attr($is_active); ?>" data-category-slug="<?php echo esc_attr($cat->slug); ?>">
                                    <div class="yeemenu-category-icon <?php echo esc_attr($is_active); ?>">
                                        <?php if ($image_url) : ?>
                                            <img class="yeemenu-category-img" src="<?php echo esc_url($image_url); ?>" alt="<?php echo esc_attr($cat->name); ?>">
                                        <?php else : ?>
                                            <span class="material-icons-outlined">filter_none</span>
                                        <?php endif; ?>
                                    </div>
                                    <span class="yeemenu-category-name"><?php echo esc_html($cat->name); ?></span>
                                </div>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <p><?php esc_html_e('No categories found.', 'yeemenu'); ?></p>
                        <?php endif; ?>
                    </div>
                </section>
                <section class="yeemenu-section yeemenu-products-section">
                    <div class="yeemenu-section-header">
                        <?php if ($show_top_selling && empty($active_category_slug)) : ?>
                            <h3 class="yeemenu-section-title yeemenu-section-title-products"><?php esc_html_e('Top Selling', 'yeemenu'); ?></h3>
                        <?php else : ?>
                            <h3 class="yeemenu-section-title yeemenu-section-title-products"><?php echo !empty($active_category_slug) ? esc_html($active_category_name) : esc_html__('All Products', 'yeemenu'); ?></h3>
                        <?php endif; ?>
                        <div class="yeemenu-view-toggle">
                            <button class="yeemenu-view-btn yeemenu-view-grid active" data-view="grid" title="<?php esc_attr_e('Grid View', 'yeemenu'); ?>">
                                <span class="material-icons-outlined">grid_view</span>
                            </button>
                            <button class="yeemenu-view-btn yeemenu-view-list" data-view="list" title="<?php esc_attr_e('List View', 'yeemenu'); ?>">
                                <span class="material-icons-outlined">view_list</span>
                            </button>
                        </div>
                    </div>
                    <?php
                    // Fetch responsive column settings
                    $desktop = max(1, absint($atts['columns']));
                    $tablet  = max(1, absint(get_option('yeemenu_products_per_row_tablet', 3)));
                    $mobile  = max(1, absint(get_option('yeemenu_products_per_row_mobile', 2)));
                    ?>
                    <div class="yeemenu-products-grid" id="yeemenu-products-grid-<?php echo !empty($active_category_slug) ? esc_attr($active_category_slug) : ($show_top_selling ? 'top-selling' : 'all'); ?>" data-limit="<?php echo esc_attr($atts['limit']); ?>" data-category="<?php echo esc_attr($atts['category']); ?>" style="--yeemenu-cols-desktop: <?php echo esc_attr($desktop); ?>; --yeemenu-cols-tablet: <?php echo esc_attr($tablet); ?>; --yeemenu-cols-mobile: <?php echo esc_attr($mobile); ?>;">
                        <?php
                        // If we are showing Top Selling by default
                        if ($show_top_selling && empty($active_category_slug)) {
                            $products = $top_selling_products;
                        }
                        include YEEKIT_MENU_PATH . 'templates/frontend/products-loop.php';
                        ?>
                    </div>
                </section>
            </div> <!-- .yeemenu-layout-wrapper -->
        </div> <!-- .yeemenu-main-content -->
        <?php if ($atts['layout'] === 'right' || $atts['layout'] === 'left') : ?>
            <div class="yeemenu-desktop-sidebar wp-block-woocommerce-checkout-order-summary-block">
                <div class="wc-block-components-checkout-order-summary__title">
                    <p class="wc-block-components-checkout-order-summary__title-text" role="heading"><?php esc_html_e('Order summary', 'yeemenu'); ?></p>
                </div>
                <div class="yeemenu-sidebar-cart wc-block-components-checkout-order-summary__content">
                    <div class="wp-block-woocommerce-checkout-order-summary-cart-items-block wc-block-components-totals-wrapper">
                        <div class="wc-block-components-order-summary is-large">
                            <div class="widget_shopping_cart_content">
                                <?php woocommerce_mini_cart(); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div> <!-- .yeemenu-body-layout -->
</div> <!-- .yeemenu-container -->
<?php //phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound 
?>