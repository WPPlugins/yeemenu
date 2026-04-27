<?php
/**
 * Admin Settings Field Timings Template
 */

if (! defined('ABSPATH')) {
    exit;
}

//phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>
<div id="yeemenu-timings-wrapper">
    <?php foreach ($days as $day) :
        $day_data = isset($timings[$day]) ? $timings[$day] : array();
        $closed = !empty($day_data['closed']);
        $slots  = isset($day_data['slots']) ? $day_data['slots'] : array();
        if (empty($slots) && !$closed) {
            // Legacy format
            if (isset($day_data[0])) {
                $slots = $day_data;
            } else {
                $slots = array(array('open' => '', 'close' => ''));
            }
        }
        if (empty($slots)) {
            $slots = array(array('open' => '', 'close' => ''));
        }
    ?>
        <div class="yeemenu-day-block <?php echo $closed ? 'is-closed' : ''; ?>">
            <div class="yeemenu-day-header">
                <strong class="yeemenu-day-title"><?php echo esc_html($day); ?></strong>
                <label class="yeemenu-day-toggle">
                    <input type="checkbox" class="yeemenu-closed-toggle" name="yeemenu_restaurant_timings[<?php echo esc_attr($day); ?>][closed]" value="1" <?php checked($closed); ?> />
                    <?php esc_html_e('Closed', 'yeemenu'); ?>
                </label>
            </div>
            <div class="yeemenu-slots-container" style="<?php echo $closed ? 'display:none;' : ''; ?>">
                <?php foreach ($slots as $si => $slot) : ?>
                    <div class="yeemenu-slot-row">
                        <input type="time" name="yeemenu_restaurant_timings[<?php echo esc_attr($day); ?>][slots][<?php echo (int) $si; ?>][open]" value="<?php echo esc_attr($slot['open'] ?? ''); ?>" />
                        <span>→</span>
                        <input type="time" name="yeemenu_restaurant_timings[<?php echo esc_attr($day); ?>][slots][<?php echo (int) $si; ?>][close]" value="<?php echo esc_attr($slot['close'] ?? ''); ?>" />
                        <button type="button" class="button yeemenu-remove-slot" title="Remove Slot"><span class="dashicons dashicons-no-alt"></span></button>
                    </div>
                <?php endforeach; ?>
            </div>
            <button type="button" class="button button-link yeemenu-add-slot" data-day="<?php echo esc_attr($day); ?>" style="<?php echo $closed ? 'display:none;' : ''; ?>">
                + <?php esc_html_e('Add Slot', 'yeemenu'); ?>
            </button>
        </div>
    <?php endforeach; ?>
</div>
<?php
//phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
