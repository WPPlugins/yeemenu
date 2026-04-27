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
                'limit'         => 10,
                'layout'        => '',
                'enable_search' => '',
                'columns'       => '',
                'show_timings'  => '',
            ),
            $atts,
            'yeemenu'
        );
        // Pull display settings from WooCommerce Settings (global options).
        if (empty($atts['layout'])) {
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
        $include_cats  = get_option('yeemenu_include_cats', array());
        $exclude_cats  = get_option('yeemenu_exclude_cats', array());
        $include_prods = get_option('yeemenu_include_prods', array());
        $exclude_prods = get_option('yeemenu_exclude_prods', array());
        // Base Query Args
        $args = array(
            'status' => 'publish',
            'limit'  => intval($atts['limit']),
        );
        // Apply shortcode category override FIRST, else fallback to CPT included categories
        if (! empty($atts['category'])) {
            $args['category'] = array(sanitize_title($atts['category']));
        } elseif (!empty($include_cats)) {
            $args['category'] = $include_cats;
        }
        if (!empty($exclude_cats)) {
            $args['tax_query'] = array(
                array(
                    'taxonomy' => 'product_cat',
                    'field'    => 'slug',
                    'terms'    => $exclude_cats,
                    'operator' => 'NOT IN',
                ),
            );
        }
        if (!empty($include_prods)) {
            $args['include'] = $include_prods;
            // When specific products are passed manually, we often want to ignore category filters,
            // but for include/exclude combo, we just pass the IDs.
        }
        if (!empty($exclude_prods)) {
            $args['exclude'] = $exclude_prods;
        }
        $products = wc_get_products($args);
        // Get product categories for the Frontend Tabs
        $cat_args = array(
            'taxonomy'   => 'product_cat',
            'hide_empty' => true,
        );
        // If shortcode override
        if (!empty($atts['category'])) {
            $cat_args['slug'] = array(sanitize_title($atts['category']));
        } elseif (!empty($include_cats)) {
            // If categories were specially included
            $cat_args['slug'] = $include_cats;
        }
        if (!empty($exclude_cats)) {
            $excluded_term_ids = get_terms(array(
                'taxonomy'   => 'product_cat',
                'slug'       => $exclude_cats,
                'fields'     => 'ids',
                'hide_empty' => false,
            ));
            if (!empty($excluded_term_ids) && !is_wp_error($excluded_term_ids)) {
                $cat_args['exclude'] = $excluded_term_ids;
            }
        }
        $categories = get_terms($cat_args);
        // --- Top Selling Products Logic ---
        $show_top_selling = get_option('yeemenu_show_top_selling', 'yes') === 'yes';
        $top_selling_products = array();
        if ($show_top_selling) {
            $is_custom = get_option('yeemenu_custom_top_selling', 'no') === 'yes';
            $top_args = array(
                'status' => 'publish',
            );
            if ($is_custom) {
                $custom_ids = get_option('yeemenu_top_selling_prods', array());
                if (!empty($custom_ids)) {
                    $top_args['include'] = $custom_ids;
                    $top_args['orderby'] = 'post__in';
                } else {
                    $show_top_selling = false; // Nothing to show
                }
            } else {
                $top_args['orderby']  = 'meta_value_num';
                $top_args['meta_key'] = 'total_sales';
                $top_args['order']    = 'DESC';
            }
            if ($show_top_selling) {
                $top_selling_products = wc_get_products($top_args);
            }
        }
        ob_start();
        $this->load_template('frontend/menu-layout.php', array(
            'atts'                 => $atts,
            'products'             => $products,
            'categories'           => $categories,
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
