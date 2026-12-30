<?php

/**
 * YeeMenu Product Add-ons editor.
 *
 * A "Menu Add-ons" tab in the Product data box: groups (name, single/multiple choice, required) with
 * options (name, extra price) and optional sizes per option. It writes the `_yeemenu_addons` product meta
 * in the format the menu popup, the product page and the cart already read.
 *
 * @package YeeMenu
 * @since 1.2.0
 */

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Product Add-ons editor class.
 */
class Yeemenu_Product_Addons
{
    /**
     * False when another plugin already provides the tab.
     *
     * @var bool
     */
    private static $active = true;

    /**
     * Initialize hooks.
     */
    public static function init()
    {
        add_filter('woocommerce_product_data_tabs', array(__CLASS__, 'add_tab'), 99);
        add_action('woocommerce_product_data_panels', array(__CLASS__, 'render_panel'));
        add_action('woocommerce_admin_process_product_object', array(__CLASS__, 'save'), 20);
    }

    /**
     * Whether the built-in editor is used. Return false on `yeemenu_enable_addons_editor` to switch it off
     * (for example when another plugin edits `_yeemenu_addons`).
     *
     * @return bool
     */
    public static function is_enabled()
    {
        return self::$active && (bool) apply_filters('yeemenu_enable_addons_editor', true);
    }

    /**
     * Add the tab to the Product data box.
     *
     * @param array $tabs Tabs.
     * @return array
     */
    public static function add_tab($tabs)
    {
        if (isset($tabs['yeemenu_addons'])) {
            // Another plugin already has an add-ons tab: do not show two editors for the same data.
            self::$active = false;
            return $tabs;
        }
        if (!self::is_enabled()) {
            return $tabs;
        }
        $tabs['yeemenu_addons'] = array(
            'label'    => __('Menu Add-ons', 'yeemenu'),
            'target'   => 'yeemenu_addons_product_data',
            'class'    => array('show_if_simple', 'show_if_variable'),
            'priority' => 75,
        );
        return $tabs;
    }

    /**
     * Print the panel and the row templates.
     */
    public static function render_panel()
    {
        if (!self::is_enabled()) {
            return;
        }
        global $post;
        $groups = array();
        if ($post && !empty($post->ID)) {
            $groups = get_post_meta($post->ID, '_yeemenu_addons', true);
        }
        if (!is_array($groups)) {
            $groups = array();
        }
        $groups = array_values($groups);
?>
        <div id="yeemenu_addons_product_data" class="panel wc-metaboxes-wrapper hidden">
            <div class="yeemenu-addons-container" style="padding: 12px;">
                <p class="description" style="margin: 0 0 12px;">
                    <?php esc_html_e('Extras the customer can choose in the menu popup and on the product page, for example "Extra toppings" or "Choose your side". The price of an option is added to the price of the dish.', 'yeemenu'); ?>
                </p>
                <input type="hidden" name="yeemenu_addons_editor" value="1">
                <div id="yeemenu-addon-groups" data-group-count="<?php echo esc_attr(count($groups)); ?>">
                    <?php
                    foreach ($groups as $group_index => $group) {
                        if (is_array($group)) {
                            self::render_group((string) $group_index, $group);
                        }
                    }
                    ?>
                </div>
                <button type="button" id="yeemenu-add-group" class="button button-primary yeemenu-add-group-btn"><?php esc_html_e('Add group', 'yeemenu'); ?></button>
            </div>
        </div>
        <script type="text/html" id="tmpl-yeemenu-addon-group">
            <?php self::render_group('{{data.group_index}}', array()); ?>
        </script>
        <script type="text/html" id="tmpl-yeemenu-addon-option">
            <?php self::render_option('{{data.group_index}}', '{{data.option_index}}', array()); ?>
        </script>
        <script type="text/html" id="tmpl-yeemenu-addon-size">
            <?php self::render_size('{{data.group_index}}', '{{data.option_index}}', '{{data.size_index}}', array()); ?>
        </script>
    <?php
    }

    /**
     * One group.
     *
     * @param string $g     Group index (or the template placeholder).
     * @param array  $group Group data.
     */
    private static function render_group($g, $group)
    {
        $name = 'yeemenu_addons[' . $g . ']';
        $type = (isset($group['type']) && 'radio' === $group['type']) ? 'radio' : 'checkbox';
        $options = (isset($group['options']) && is_array($group['options'])) ? array_values($group['options']) : array();
    ?>
        <div class="yeemenu-addon-group" data-index="<?php echo esc_attr($g); ?>">
            <div class="yeemenu-addon-group-header">
                <input type="hidden" name="<?php echo esc_attr($name); ?>[id]" value="<?php echo esc_attr($group['id'] ?? ''); ?>">
                <input type="text" name="<?php echo esc_attr($name); ?>[name]" value="<?php echo esc_attr($group['name'] ?? ''); ?>" placeholder="<?php esc_attr_e('Group name, e.g. Extra toppings', 'yeemenu'); ?>">
                <select name="<?php echo esc_attr($name); ?>[type]">
                    <option value="checkbox" <?php selected($type, 'checkbox'); ?>><?php esc_html_e('Multiple choice', 'yeemenu'); ?></option>
                    <option value="radio" <?php selected($type, 'radio'); ?>><?php esc_html_e('Single choice', 'yeemenu'); ?></option>
                </select>
                <label style="white-space: nowrap;">
                    <input type="checkbox" name="<?php echo esc_attr($name); ?>[required]" value="1" <?php checked(!empty($group['required'])); ?>>
                    <?php esc_html_e('Required', 'yeemenu'); ?>
                </label>
                <button type="button" class="button yeemenu-remove-group"><?php esc_html_e('Remove group', 'yeemenu'); ?></button>
            </div>
            <div class="yeemenu-addon-options">
                <strong><?php esc_html_e('Options', 'yeemenu'); ?></strong>
                <div class="yeemenu-addon-options-list">
                    <?php
                    foreach ($options as $option_index => $option) {
                        if (is_array($option)) {
                            self::render_option($g, (string) $option_index, $option);
                        }
                    }
                    ?>
                </div>
                <button type="button" class="button yeemenu-add-option" style="margin-top: 10px;"><?php esc_html_e('Add option', 'yeemenu'); ?></button>
            </div>
        </div>
    <?php
    }

    /**
     * One option of a group.
     *
     * @param string $g      Group index.
     * @param string $o      Option index.
     * @param array  $option Option data.
     */
    private static function render_option($g, $o, $option)
    {
        $name = 'yeemenu_addons[' . $g . '][options][' . $o . ']';
        $sizes = (isset($option['sizes']) && is_array($option['sizes'])) ? array_values($option['sizes']) : array();
    ?>
        <div class="yeemenu-addon-option-wrapper" data-group-index="<?php echo esc_attr($g); ?>" data-option-index="<?php echo esc_attr($o); ?>">
            <div class="yeemenu-addon-option">
                <input type="hidden" name="<?php echo esc_attr($name); ?>[id]" value="<?php echo esc_attr($option['id'] ?? ''); ?>">
                <input type="text" name="<?php echo esc_attr($name); ?>[name]" value="<?php echo esc_attr($option['name'] ?? ''); ?>" placeholder="<?php esc_attr_e('Option name, e.g. Extra cheese', 'yeemenu'); ?>">
                <input type="number" name="<?php echo esc_attr($name); ?>[price]" value="<?php echo esc_attr(isset($option['price']) ? (float) $option['price'] : ''); ?>" min="0" step="any" placeholder="<?php
                                                                                                                                                                                                                    /* translators: %s: currency symbol */
                                                                                                                                                                                                                    echo esc_attr(sprintf(__('Extra price (%s)', 'yeemenu'), html_entity_decode(get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8'))); ?>">
                <button type="button" class="button yeemenu-add-size"><?php esc_html_e('Add size', 'yeemenu'); ?></button>
                <a href="#" class="yeemenu-remove-option" title="<?php esc_attr_e('Remove option', 'yeemenu'); ?>">&times;</a>
            </div>
            <div class="yeemenu-addon-sizes" <?php echo empty($sizes) ? 'style="display:none;"' : ''; ?>>
                <div class="yeemenu-addon-sizes-list">
                    <?php
                    foreach ($sizes as $size_index => $size) {
                        if (is_array($size)) {
                            self::render_size($g, $o, (string) $size_index, $size);
                        }
                    }
                    ?>
                </div>
            </div>
        </div>
    <?php
    }

    /**
     * One size of an option.
     *
     * @param string $g    Group index.
     * @param string $o    Option index.
     * @param string $s    Size index.
     * @param array  $size Size data.
     */
    private static function render_size($g, $o, $s, $size)
    {
        $name = 'yeemenu_addons[' . $g . '][options][' . $o . '][sizes][' . $s . ']';
    ?>
        <div class="yeemenu-addon-size" data-size-index="<?php echo esc_attr($s); ?>">
            <input type="hidden" name="<?php echo esc_attr($name); ?>[id]" value="<?php echo esc_attr($size['id'] ?? ''); ?>">
            <input type="text" name="<?php echo esc_attr($name); ?>[name]" value="<?php echo esc_attr($size['name'] ?? ''); ?>" placeholder="<?php esc_attr_e('Size, e.g. Large', 'yeemenu'); ?>">
            <input type="number" name="<?php echo esc_attr($name); ?>[price]" value="<?php echo esc_attr(isset($size['price']) ? (float) $size['price'] : ''); ?>" min="0" step="any" placeholder="<?php esc_attr_e('Extra price', 'yeemenu'); ?>">
            <a href="#" class="yeemenu-remove-size" title="<?php esc_attr_e('Remove size', 'yeemenu'); ?>">&times;</a>
        </div>
<?php
    }

    /**
     * An id to keep (letters, digits, "_" and "-"), or a new one.
     *
     * @param mixed  $id     Posted id.
     * @param string $prefix Prefix of a new id.
     * @param array  $used   Ids already used in this product (by reference).
     * @return string
     */
    private static function clean_id($id, $prefix, &$used)
    {
        $id = is_scalar($id) ? (string) $id : '';
        if (!preg_match('/^[A-Za-z0-9_\-]{1,64}$/', $id) || isset($used[$id])) {
            do {
                $id = uniqid($prefix);
            } while (isset($used[$id]));
        }
        $used[$id] = true;
        return $id;
    }

    /**
     * A price: a number, never negative.
     *
     * @param mixed $price Posted price.
     * @return float
     */
    private static function clean_price($price)
    {
        $price = is_scalar($price) ? (float) wc_format_decimal((string) $price) : 0;
        return (is_finite($price) && $price > 0) ? $price : 0.0;
    }

    /**
     * Turn the posted rows into the `_yeemenu_addons` format:
     * array( array( id, name, type: radio|checkbox, required: 0|1, options: array( array( id, name, price, sizes: array( array( id, name, price ) ) ) ) ) ).
     * Options without a name and groups without options are dropped.
     *
     * @param mixed $raw Posted `yeemenu_addons` (unslashed).
     * @return array
     */
    public static function sanitize_groups($raw)
    {
        $groups = array();
        if (!is_array($raw)) {
            return $groups;
        }
        $used = array();
        foreach ($raw as $group) {
            if (!is_array($group) || empty($group['options']) || !is_array($group['options'])) {
                continue;
            }
            $options = array();
            foreach ($group['options'] as $option) {
                if (!is_array($option)) {
                    continue;
                }
                $option_name = isset($option['name']) && is_scalar($option['name']) ? sanitize_text_field((string) $option['name']) : '';
                if ('' === $option_name) {
                    continue;
                }
                $sizes = array();
                if (!empty($option['sizes']) && is_array($option['sizes'])) {
                    foreach ($option['sizes'] as $size) {
                        if (!is_array($size)) {
                            continue;
                        }
                        $size_name = isset($size['name']) && is_scalar($size['name']) ? sanitize_text_field((string) $size['name']) : '';
                        if ('' === $size_name) {
                            continue;
                        }
                        $sizes[] = array(
                            'id'    => self::clean_id($size['id'] ?? '', 'addon_size_', $used),
                            'name'  => $size_name,
                            'price' => self::clean_price($size['price'] ?? 0),
                        );
                    }
                }
                $options[] = array(
                    'id'    => self::clean_id($option['id'] ?? '', 'addon_opt_', $used),
                    'name'  => $option_name,
                    'price' => self::clean_price($option['price'] ?? 0),
                    'sizes' => $sizes,
                );
            }
            if (empty($options)) {
                continue;
            }
            $group_name = isset($group['name']) && is_scalar($group['name']) ? sanitize_text_field((string) $group['name']) : '';
            if ('' === $group_name) {
                $group_name = __('Options', 'yeemenu');
            }
            $groups[] = array(
                'id'       => self::clean_id($group['id'] ?? '', 'addon_group_', $used),
                'name'     => $group_name,
                'type'     => (isset($group['type']) && 'radio' === $group['type']) ? 'radio' : 'checkbox',
                'required' => empty($group['required']) ? 0 : 1,
                'options'  => $options,
            );
        }
        return $groups;
    }

    /**
     * Save the add-ons with the product. (WooCommerce has checked the nonce and the permission before this hook.)
     *
     * @param WC_Product $product The product object.
     */
    public static function save($product)
    {
        // phpcs:disable WordPress.Security.NonceVerification.Missing
        if (!self::is_enabled() || empty($_POST['yeemenu_addons_editor'])) {
            return;
        }
        $raw = (isset($_POST['yeemenu_addons']) && is_array($_POST['yeemenu_addons'])) ? wp_unslash($_POST['yeemenu_addons']) : array(); //phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        // phpcs:enable WordPress.Security.NonceVerification.Missing
        $groups = self::sanitize_groups($raw);
        if (empty($groups)) {
            $product->delete_meta_data('_yeemenu_addons');
        } else {
            $product->update_meta_data('_yeemenu_addons', $groups);
        }
    }
}

// Initialize the class
Yeemenu_Product_Addons::init();
