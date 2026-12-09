<?php

/**
 * Add-ons Marketplace Template
 *
 * @package YeeMenu
 */

if (! defined('ABSPATH')) {
    exit;
}

$addons = array(
    array(
        'id'          => 'yeemenu_addon_yeepos',
        'title'       => __('YeePOS – Point of Sale', 'yeemenu'),
        'slug'        => 'yeepos',
        'description' => __('Transform your WooCommerce store into a complete Point of Sale system. Take orders, manage tables, process payments, and sync everything in real-time — right from your browser.', 'yeemenu'),
        'features'    => array(
            __('Real-time order sync', 'yeemenu'),
            __('Multi-branch management', 'yeemenu'),
            __('Table layout & QR ordering', 'yeemenu'),
            __('20+ language support', 'yeemenu'),
        ),
        'icon'        => 'dashicons-store',
        'color'       => '#6366f1',
        'demo_url'    => 'http://demo.add-ons.org/demo',
        'url'         => 'https://www.dropbox.com/scl/fi/a5fv49loyjh8rfdbbcyoi/yeepos.zip?rlkey=ur892nhqit6unz0lv2qvkclzy&dl=1',
    ),
    array(
        'id'          => 'yeemenu_addon_product_addons',
        'title'       => __('Product Extra Add-ons', 'yeemenu'),
        'slug'        => 'product-addons',
        'description' => __('Add custom extra options to your products — radio buttons, checkboxes, sizes, and more. Perfect for restaurants, cafes, and any shop that needs configurable products.', 'yeemenu'),
        'features'    => array(
            __('Radio & checkbox groups', 'yeemenu'),
            __('Size / variant pricing', 'yeemenu'),
            __('Per-product configuration', 'yeemenu'),
            __('Quickview integration', 'yeemenu'),
        ),
        'icon'        => 'dashicons-plus-alt',
        'color'       => '#f59e0b',
        'demo_url'    => '#',
        'url'         => 'https://www.dropbox.com/scl/fi/y1fd0d058oe5qd19k3hd7/yeeextra.zip?rlkey=wdyaud4vlt3p5p8dy6wqe7s92&st=drfhvyr6&dl=1',
    ),
);
?>
<div class="yeemenu-addons-page">
    <div class="yeemenu-addons-header">
        <h2><?php esc_html_e('Add-ons & Extensions', 'yeemenu'); ?></h2>
        <p><?php esc_html_e('Extend the power of YeeMenu with official add-ons.', 'yeemenu'); ?></p>
    </div>

    <div class="yeemenu-addons-grid">
        <?php foreach ($addons as $addon) : ?>
            <div class="yeemenu-addon-card">
                <div class="yeemenu-addon-card-banner" style="background: linear-gradient(135deg, <?php echo esc_attr($addon['color']); ?>10 0%, <?php echo esc_attr($addon['color']); ?>25 100%); color: <?php echo esc_attr($addon['color']); ?>;">
                    <span class="dashicons <?php echo esc_attr($addon['icon']); ?>"></span>
                </div>

                <div class="yeemenu-addon-card-body">
                    <div class="yeemenu-addon-card-title-row">
                        <h3 class="yeemenu-addon-card-title"><?php echo esc_html($addon['title']); ?></h3>
                    </div>

                    <p class="yeemenu-addon-card-desc"><?php echo esc_html($addon['description']); ?></p>

                    <ul class="yeemenu-addon-features">
                        <?php foreach ($addon['features'] as $feature) : ?>
                            <li>
                                <span class="dashicons dashicons-yes-alt"></span>
                                <?php echo esc_html($feature); ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <div class="yeemenu-addon-card-actions">
                        <a href="<?php echo esc_url($addon['demo_url']); ?>" target="_blank" class="yeemenu-addon-demo-btn" style="background: <?php echo esc_attr($addon['color']); ?>;">
                            <span class="dashicons dashicons-visibility"></span>
                            <?php esc_html_e('Live Demo', 'yeemenu'); ?>
                        </a>

                        <a href="<?php echo esc_url($addon['url']); ?>" target="_blank" class="yeemenu-addon-learn-more" style="color: <?php echo esc_attr($addon['color']); ?>;">
                            <?php esc_html_e('Download', 'yeemenu'); ?>
                            <span class="dashicons dashicons-arrow-right-alt2"></span>
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>