<?php

/**
 * WC Settings – Display Section (Category/Product Filters).
 *
 * Variables available:
 *   $include_cats, $exclude_cats, $include_prods, $exclude_prods
 *   $all_categories (WP_Term[]), $all_products (WC_Product[])
 *
 * @package YeeMenu
 */

if (! defined('ABSPATH')) {
    exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>
<tr valign="top" id="yeemenu-top-selling-prods-row">
    <th scope="row" class="titledesc">
        <label><?php esc_html_e('Top Selling Products', 'yeemenu'); ?></label>
    </th>
    <td class="forminp">
        <select name="yeemenu_top_selling_prods[]" class="wc-enhanced-select" multiple="multiple" data-placeholder="<?php esc_attr_e('Select products', 'yeemenu'); ?>" style="width:400px;">
            <?php if (!empty($all_products)) : ?>
                <?php foreach ($all_products as $prod) : ?>
                    <option value="<?php echo esc_attr($prod->get_id()); ?>" <?php echo in_array($prod->get_id(), array_map('intval', (array) $top_selling_prods), true) ? 'selected' : ''; ?>><?php echo esc_html($prod->get_name()); ?></option>
                <?php endforeach; ?>
            <?php endif; ?>
        </select>
        <p class="description"><?php esc_html_e('Manually select products to feature in the Top Selling section.', 'yeemenu'); ?></p>
    </td>
</tr>
<tr valign="top">
    <th scope="row" class="titledesc">
        <label><?php esc_html_e('Include Categories', 'yeemenu'); ?></label>
    </th>
    <td class="forminp">
        <select name="yeemenu_include_cats[]" class="wc-enhanced-select" multiple="multiple" data-placeholder="<?php esc_attr_e('All categories', 'yeemenu'); ?>" style="width:400px;">
            <?php if (!empty($all_categories) && !is_wp_error($all_categories)) : ?>
                <?php foreach ($all_categories as $cat) : ?>
                    <option value="<?php echo esc_attr($cat->slug); ?>" <?php echo in_array($cat->slug, (array) $include_cats, true) ? 'selected' : ''; ?>><?php echo esc_html($cat->name); ?></option>
                <?php endforeach; ?>
            <?php endif; ?>
        </select>
        <p class="description"><?php esc_html_e('Only show products from these categories. Leave empty to show all.', 'yeemenu'); ?></p>
    </td>
</tr>

<tr valign="top">
    <th scope="row" class="titledesc">
        <label><?php esc_html_e('Exclude Categories', 'yeemenu'); ?></label>
    </th>
    <td class="forminp">
        <select name="yeemenu_exclude_cats[]" class="wc-enhanced-select" multiple="multiple" data-placeholder="<?php esc_attr_e('None', 'yeemenu'); ?>" style="width:400px;">
            <?php if (!empty($all_categories) && !is_wp_error($all_categories)) : ?>
                <?php foreach ($all_categories as $cat) : ?>
                    <option value="<?php echo esc_attr($cat->slug); ?>" <?php echo in_array($cat->slug, (array) $exclude_cats, true) ? 'selected' : ''; ?>><?php echo esc_html($cat->name); ?></option>
                <?php endforeach; ?>
            <?php endif; ?>
        </select>
        <p class="description"><?php esc_html_e('Hide products from these categories.', 'yeemenu'); ?></p>
    </td>
</tr>

<tr valign="top">
    <th scope="row" class="titledesc">
        <label><?php esc_html_e('Include Products', 'yeemenu'); ?></label>
    </th>
    <td class="forminp">
        <select name="yeemenu_include_prods[]" class="wc-enhanced-select" multiple="multiple" data-placeholder="<?php esc_attr_e('All products', 'yeemenu'); ?>" style="width:400px;">
            <?php if (!empty($all_products)) : ?>
                <?php foreach ($all_products as $prod) : ?>
                    <option value="<?php echo esc_attr($prod->get_id()); ?>" <?php echo in_array($prod->get_id(), array_map('intval', (array) $include_prods), true) ? 'selected' : ''; ?>><?php echo esc_html($prod->get_name()); ?></option>
                <?php endforeach; ?>
            <?php endif; ?>
        </select>
        <p class="description"><?php esc_html_e('Only show these specific products. Leave empty to show all.', 'yeemenu'); ?></p>
    </td>
</tr>

<tr valign="top">
    <th scope="row" class="titledesc">
        <label><?php esc_html_e('Exclude Products', 'yeemenu'); ?></label>
    </th>
    <td class="forminp">
        <select name="yeemenu_exclude_prods[]" class="wc-enhanced-select" multiple="multiple" data-placeholder="<?php esc_attr_e('None', 'yeemenu'); ?>" style="width:400px;">
            <?php if (!empty($all_products)) : ?>
                <?php foreach ($all_products as $prod) : ?>
                    <option value="<?php echo esc_attr($prod->get_id()); ?>" <?php echo in_array($prod->get_id(), array_map('intval', (array) $exclude_prods), true) ? 'selected' : ''; ?>><?php echo esc_html($prod->get_name()); ?></option>
                <?php endforeach; ?>
            <?php endif; ?>
        </select>
        <p class="description"><?php esc_html_e('Hide these specific products from the menu.', 'yeemenu'); ?></p>
    </td>
</tr>



<?php
// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>