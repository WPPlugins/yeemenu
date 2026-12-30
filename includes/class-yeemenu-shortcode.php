<?php

/**
 * Yeekit Menu Shortcode Handler.
 */
if (! defined('ABSPATH')) {
    exit;
}
/**
 * Shortcode class.
 */
class Yeemenu_Shortcode
{
    /**
     * Constructor.
     */
    public function __construct()
    {
        add_shortcode('yeemenu', array($this, 'render_menu_shortcode'));
    }
    /**
     * Category slugs of the `category` attribute. Several slugs can be given, separated by commas.
     *
     * @param string $category Attribute value.
     * @return string[]
     */
    public static function parse_category_slugs($category): array
    {
        $slugs = array();
        foreach (explode(',', (string) $category) as $slug) {
            $slug = sanitize_title(trim($slug));
            if ('' !== $slug) {
                $slugs[] = $slug;
            }
        }
        return array_values(array_unique($slugs));
    }
    /**
     * Product query arguments shared by the shortcode and the AJAX filter: the category of the shortcode
     * (or the "Include Categories" setting), "Exclude Categories", "Include Products" and "Exclude Products".
     *
     * @param string $category `category` attribute of the shortcode (slug, or slugs separated by commas).
     * @return array Arguments for wc_get_products().
     */
    public static function get_base_query_args($category = ''): array
    {
        $include_cats  = array_filter((array) get_option('yeemenu_include_cats', array()));
        $exclude_cats  = array_filter((array) get_option('yeemenu_exclude_cats', array()));
        $include_prods = array_filter(array_map('intval', (array) get_option('yeemenu_include_prods', array())));
        $exclude_prods = array_filter(array_map('intval', (array) get_option('yeemenu_exclude_prods', array())));
        $args = array(
            'status' => 'publish',
        );
        // Apply shortcode category override FIRST, else fallback to the included categories of the settings
        $slugs = self::parse_category_slugs($category);
        if (! empty($slugs)) {
            $args['category'] = $slugs;
        } elseif (! empty($include_cats)) {
            $args['category'] = array_values($include_cats);
        }
        if (! empty($exclude_cats)) {
            $args['tax_query'] = array( //phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
                array(
                    'taxonomy' => 'product_cat',
                    'field'    => 'slug',
                    'terms'    => array_values($exclude_cats),
                    'operator' => 'NOT IN',
                ),
            );
        }
        if (! empty($include_prods)) {
            $args['include'] = array_values($include_prods);
        }
        if (! empty($exclude_prods)) {
            $args['exclude'] = array_values($exclude_prods);
        }
        return $args;
    }
    /**
     * Products of the "Top Selling" tab.
     *
     * "Customize Top Selling" on: the hand-picked products, in the chosen order.
     * Off: the best sellers among the products of the menu (same category and product filters as the menu).
     *
     * @param string $category `category` attribute of the shortcode.
     * @return WC_Product[]
     */
    public static function get_top_selling_products($category = ''): array
    {
        if (get_option('yeemenu_custom_top_selling', 'no') === 'yes') {
            $custom_ids = array_filter(array_map('intval', (array) get_option('yeemenu_top_selling_prods', array())));
            if (empty($custom_ids)) {
                return array();
            }
            $products = wc_get_products(array(
                'status'  => 'publish',
                'include' => array_values($custom_ids),
                'orderby' => 'post__in',
                'limit'   => -1,
            ));
        } else {
            $args = self::get_base_query_args($category);
            $args['orderby']  = 'meta_value_num';
            $args['meta_key'] = 'total_sales'; //phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
            $args['order']    = 'DESC';
            $args['limit']    = (int) apply_filters('yeemenu_top_selling_limit', 10);
            $products = wc_get_products($args);
        }
        return is_array($products) ? $products : array();
    }
    /**
     * Categories shown as tabs.
     *
     * - `category` attribute with one parent category: its sub-categories (the category itself when it has none).
     * - `category` attribute with several slugs: these categories.
     * - No attribute: the "Include Categories" setting, or every category with products.
     *
     * @param string $category `category` attribute of the shortcode.
     * @return WP_Term[]
     */
    public static function get_menu_categories($category = ''): array
    {
        $include_cats = array_filter((array) get_option('yeemenu_include_cats', array()));
        $exclude_cats = array_filter((array) get_option('yeemenu_exclude_cats', array()));
        $cat_args = array(
            'taxonomy'   => 'product_cat',
            'hide_empty' => true,
        );
        if (! empty($exclude_cats)) {
            $excluded_term_ids = get_terms(array(
                'taxonomy'   => 'product_cat',
                'slug'       => array_values($exclude_cats),
                'fields'     => 'ids',
                'hide_empty' => false,
            ));
            if (! empty($excluded_term_ids) && ! is_wp_error($excluded_term_ids)) {
                $cat_args['exclude'] = $excluded_term_ids;
            }
        }
        $slugs = self::parse_category_slugs($category);
        if (1 === count($slugs)) {
            $parent = get_term_by('slug', $slugs[0], 'product_cat');
            if ($parent && ! is_wp_error($parent)) {
                $children = get_terms(array_merge($cat_args, array('parent' => $parent->term_id)));
                if (! empty($children) && ! is_wp_error($children)) {
                    return array_values($children);
                }
            }
        }
        if (! empty($slugs)) {
            $cat_args['slug'] = $slugs;
        } elseif (! empty($include_cats)) {
            // If categories were specially included
            $cat_args['slug'] = array_values($include_cats);
        }
        $categories = get_terms($cat_args);
        return (is_array($categories)) ? array_values($categories) : array();
    }
    /**
     * Render the [yeemenu] shortcode.
     *
     * @param array $atts Shortcode attributes.
     * @return string HTML output.
     */
    public function render_menu_shortcode($atts): string
    {
        $atts = shortcode_atts(
            array(
                'category'      => '',
                // 1.2.0: every dish is listed by default. Before, only 10 were shown and there is no paging.
                'limit'         => -1,
                'layout'        => '',
                'enable_search' => '',
                'columns'       => '',
                'show_timings'  => '',
            ),
            $atts,
            'yeemenu'
        );
        if (! function_exists('wc_get_products')) {
            return '';
        }
        // Pull display settings from WooCommerce Settings (global options).
        if (empty($atts['layout']) || ! in_array($atts['layout'], array('left', 'right', 'top'), true)) {
            $atts['layout'] = get_option('yeemenu_layout', 'right');
        }
        if (empty($atts['enable_search'])) {
            $atts['enable_search'] = get_option('yeemenu_enable_search', 'yes');
        }
        if (empty($atts['show_timings'])) {
            $atts['show_timings'] = get_option('yeemenu_show_timings', 'yes');
        }
        if (empty($atts['columns'])) {
            $atts['columns'] = get_option('yeemenu_products_per_row_desktop', '3');
        }
        $atts['columns'] = max(1, absint($atts['columns']));
        $atts['limit']   = intval($atts['limit']);
        if ($atts['limit'] < 1) {
            $atts['limit'] = -1; // no limit
        }
        $slugs = self::parse_category_slugs($atts['category']);
        $atts['category'] = implode(',', $slugs);
        // Base Query Args
        $args = self::get_base_query_args($atts['category']);
        $args['limit'] = $atts['limit'];
        $products = wc_get_products($args);
        // Get product categories for the Frontend Tabs
        $categories = self::get_menu_categories($atts['category']);
        // One category was asked for and it is the only tab: it is the active one.
        $active_category_slug = '';
        $active_category_name = '';
        if (1 === count($slugs) && 1 === count($categories) && $categories[0]->slug === $slugs[0]) {
            $active_category_slug = $categories[0]->slug;
            $active_category_name = $categories[0]->name;
        }
        // --- Top Selling Products Logic ---
        $show_top_selling = get_option('yeemenu_show_top_selling', 'yes') === 'yes';
        $top_selling_products = array();
        if ($show_top_selling) {
            $top_selling_products = self::get_top_selling_products($atts['category']);
            if (empty($top_selling_products) && get_option('yeemenu_custom_top_selling', 'no') === 'yes') {
                $show_top_selling = false; // Nothing to show
            }
        }
        // The popup and the service modal are printed in the footer, also when a page builder runs the shortcode.
        Yeemenu_Init::$menu_rendered = true;
        // The "+" buttons of simple dishes use WooCommerce's AJAX add to cart, also when
        // "Enable AJAX add to cart buttons on archives" is switched off in the WooCommerce settings.
        wp_enqueue_script('wc-add-to-cart');
        wp_enqueue_script('wc-cart-fragments');
        ob_start();
        $this->load_template('frontend/menu-layout.php', array(
            'atts'                 => $atts,
            'products'             => $products,
            'categories'           => $categories,
            'active_category_slug' => $active_category_slug,
            'active_category_name' => $active_category_name,
            'show_top_selling'     => $show_top_selling,
            'top_selling_products' => $top_selling_products,
        ));
        return ob_get_clean();
    }
    /**
     * Load template and pass variables.
     *
     * @param string $template_name Example: 'frontend/menu-layout.php'.
     * @param array  $args          Variables to pass to template.
     */
    private function load_template(string $template_name, array $args = array()): void
    {
        if (! empty($args) && is_array($args)) {
            extract($args); // Extract variables for the template
        }
        $located = YEEKIT_MENU_PATH . 'templates/' . $template_name;
        if (file_exists($located)) {
            include $located;
        }
    }
}
new Yeemenu_Shortcode();
